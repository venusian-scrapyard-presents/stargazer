<?php

namespace App\Apod;

use Closure;
use DateTimeZone;
use Throwable;
use DateTimeImmutable;
use App\Discover\HeroTemplate;
use App\Models\ApodDay;
use App\Exceptions\Offline;
use App\Network\Connection;
use App\Models\PersistentVariable;
use App\Settings\Setting;
use App\Settings\Timezone;
use ProjectSaturnStudios\Stargazer\APOD\ApodAPIService;
use ProjectSaturnStudios\Stargazer\APOD\DataObjects\AstronomyPicture;

/**
 * Every APOD day the app has seen, and the one rule for when to ask NASA.
 *
 * The catalog answers first. NASA is asked only when today is not covered yet (no row for
 * today, and the last check is older than apod.recheck_minutes), or the picture to show has no
 * file on disk. Nothing here is asked twice: rows and files stay between launches.
 */
final class ApodCatalog
{
    /** The first APOD (config/apod.php). */
    public static function firstDay(): string
    {
        return (string) config('apod.first_day', '1995-06-16');
    }

    /** A whole number in config/apod.php. */
    private static function int(string $key): int
    {
        return (int) config("apod.{$key}");
    }

    public function __construct(private readonly string $directory) {}

    public static function make(): self
    {
        return new self(storage_path('app/apod'));
    }

    /**
     * The newest day the hero has a template for (heroTemplate()), a picture's file on disk; null
     * when NASA has none in the days looked at. A video day needs no file: it is played from NASA.
     * What is not stored is asked of NASA and waited for on the event loop: in a task of the
     * loop's, or before the loop runs.
     *
     * @throws Offline When the network is needed and there is none.
     */
    public function heroPicture(): ?ApodDay
    {
        $today = $this->today();
        $pick = $this->pick($today);

        if ($this->covered($today) && $this->heroReady($pick)) {
            return $pick;
        }

        $this->ensureOnline();

        $recent = $today->modify('-'.(self::int('recent_days') - 1).' days');
        if (! $this->covered($today)) {
            $this->catalog($recent, $today);
            PersistentVariable::remember(Setting::APOD_CHECKED_AT->value, now('UTC')->toAtomString());
        }
        $this->measure($recent, $today);
        $pick = $this->pick($today);

        if (is_null($pick)) {
            $end = $today->modify('-'.self::int('recent_days').' days');
            $deeper = $end->modify('-'.(self::int('deeper_days') - 1).' days');
            $this->catalog($deeper, $end);
            $this->measure($deeper, $end);
            $pick = $this->pick($today);
        }

        if (! is_null($pick) && ! $this->heroReady($pick)) {
            $this->download($pick, self::int('hero.max_width'));
        }

        return $pick;
    }

    /** The newest day the hero can show from what is stored, with nothing asked of NASA; null when there is none. */
    public function storedHero(): ?ApodDay
    {
        return ApodDay::query()
            ->where('date', '<=', $this->today()->format('Y-m-d'))
            ->orderBy('date', 'desc')
            ->get()
            ->first(fn (ApodDay $day): bool => ! is_null($this->heroTemplate($day)) && $this->heroReady($day));
    }

    /** How the hero lays a day out by config/apod.php, or null when it has no place for it. */
    public function heroTemplate(?ApodDay $day): ?HeroTemplate
    {
        return is_null($day) ? null : HeroTemplate::for($day, (array) config('apod.hero'));
    }

    /** The hero's day needs nothing more: a video, or a picture whose file is on disk. */
    private function heroReady(?ApodDay $day): bool
    {
        return ! is_null($day) && ($day->media_type === 'video' || $this->hasFile($day, self::int('hero.max_width')));
    }

    /**
     * The newest day NASA has published, of any kind, up to today; null when the catalog has
     * none. Asked after heroPicture(), which is what brings the catalog up to today.
     */
    public function latestDay(): ?ApodDay
    {
        return ApodDay::query()
            ->where('date', '<=', $this->today()->format('Y-m-d'))
            ->orderBy('date', 'desc')
            ->first();
    }

    /**
     * Today, in the timezone the app keeps.
     */
    public function today(): DateTimeImmutable
    {
        $zone = new DateTimeZone((string) PersistentVariable::recall(Setting::TIMEZONE->value, Timezone::fallback()));

        return now($zone)->startOfDay()->toDateTimeImmutable();
    }

    /**
     * Today is covered when its row is in, or the last look was recent enough.
     */
    private function covered(DateTimeImmutable $today): bool
    {
        if (ApodDay::query()->where('date', $today->format('Y-m-d'))->exists()) {
            return true;
        }

        $checked = PersistentVariable::recall(Setting::APOD_CHECKED_AT->value);

        return is_string($checked) && (now()->getTimestamp() - strtotime($checked)) < self::int('recheck_minutes') * 60;
    }

    private function pick(DateTimeImmutable $today): ?ApodDay
    {
        return ApodDay::query()
            ->where('date', '<=', $today->format('Y-m-d'))
            ->orderBy('date', 'desc')
            ->get()
            ->first(fn (ApodDay $day) => ! is_null($this->heroTemplate($day)));
    }

    /**
     * The day's picture is on disk at least $width pixels wide, or as wide as the original
     * when that is narrower. With no size in NASA's link, the file NASA gave is the one there
     * is.
     */
    public function hasFile(?ApodDay $day, ?int $width = null): bool
    {
        $width ??= self::int('story_width');

        if (is_null($day) || is_null($day->image_path) || ! is_file($day->image_path)) {
            return false;
        }

        $size = @getimagesize($day->image_path);
        if ($size === false) {
            return false;
        }

        return (int) $day->width <= 0 || $size[0] >= min($width, (int) $day->width) - 1;
    }

    /**
     * The stored day for $date, or null.
     */
    public function day(string $date): ?ApodDay
    {
        return ApodDay::query()->where('date', $date)->first();
    }

    /**
     * In a task of the loop's, or before the loop runs: the story for $date ready to show, its picture and the
     * pictures of its related days on disk. Asks NASA only for what is missing.
     *
     * @return list<ApodDay> the related days, nearer first
     * @throws Offline When the network is needed and there is none.
     */
    public function prepareStory(string $date): array
    {
        $online = false;
        $needs = function () use (&$online): void {
            $online || $this->ensureOnline();
            $online = true;
        };

        [$before, $after] = $this->relatedDates($date);

        if (! is_null($before) && ! $this->stored($before)) {
            $needs();
            $this->catalog(...$this->span($before));
        }

        $related = $this->chosen($before, $after);
        if (is_null($related) && $after !== []) {
            if (! $this->stored($after)) {
                $needs();
                $this->catalog(...$this->span($after));
            }
            $related = $this->rows($after);
        }

        foreach ([$this->day($date), ...($related ?? [])] as $day) {
            if ($this->showsPicture($day) && ! $this->hasFile($day)) {
                $needs();
                $this->download($day, self::int('story_width'));
            }
        }

        return $related ?? [];
    }

    /**
     * The same as prepareStory(), for a page that is not in a task. $done is given the related days once their rows and every picture are in
     * (at once, when nothing is missing); with no network it is given what is stored. Its
     * second argument says whether NASA answered every request: false when one never came
     * back.
     *
     * @param Closure(list<ApodDay>, bool): void $done
     */
    public function loadStory(string $date, Closure $done): void
    {
        [$before, $after] = $this->relatedDates($date);
        $answered = true;

        $pictures = function (array $related) use ($date, $done, &$answered): void {
            $days = array_values(array_filter(
                [$this->day($date), ...$related],
                fn (?ApodDay $day): bool => $this->showsPicture($day) && ! $this->hasFile($day),
            ));

            $left = count($days);
            if ($left === 0) {
                $done($related, $answered);

                return;
            }

            foreach ($days as $day) {
                $this->downloadLater($day, self::int('story_width'), function (bool $came) use (&$left, &$answered, $done, $related): void {
                    $answered = $answered && $came;
                    if (--$left === 0) {
                        $done(array_map(fn (ApodDay $day): ApodDay => $day->fresh() ?? $day, $related), $answered);
                    }
                });
            }
        };

        $after_days = function () use ($after, $pictures, &$answered): void {
            if ($after === []) {
                $pictures([]);

                return;
            }
            $this->catalogLater($after, function (bool $came) use ($after, $pictures, &$answered): void {
                $answered = $answered && $came;
                $pictures($this->rows($after));
            });
        };

        if (is_null($before)) {
            $after_days();

            return;
        }

        $this->catalogLater($before, function (bool $came) use ($before, $after, $pictures, $after_days, &$answered): void {
            $answered = $answered && $came;
            $related = $this->chosen($before, $after);
            is_null($related) ? $after_days() : $pictures($related);
        });
    }

    /**
     * The days a story on $date shows beside it: apod.related_days before it, or, when the
     * archive does not reach back that far, after it (only those NASA has published).
     *
     * @return array{?list<string>, list<string>} the days before (null when before the first
     *         APOD), and the days after up to today
     */
    public function relatedDates(string $date): array
    {
        $day = new DateTimeImmutable($date);
        $today = $this->today()->format('Y-m-d');

        $before = array_map(fn (int $n): string => $day->modify("-{$n} days")->format('Y-m-d'), (array) config('apod.related_days'));
        $after = array_map(fn (int $n): string => $day->modify("+{$n} days")->format('Y-m-d'), (array) config('apod.related_days'));

        return [
            min($before) < self::firstDay() ? null : $before,
            array_values(array_filter($after, fn (string $d): bool => $d <= $today)),
        ];
    }

    /**
     * Every day NASA has from $from to $to (Y-m-d), newest first, on the event loop: from the
     * catalog when it holds them all (today may be missing while NASA has not published it),
     * else from NASA, PAGE_LIMIT days a request. $done is told whether NASA answered every
     * request; when one never came back it is given what is stored.
     *
     * @param Closure(list<ApodDay>, bool): void $done
     */
    public function between(string $from, string $to, Closure $done): void
    {
        $dates = self::dates($from, $to);
        $newest = fn (): array => ApodDay::query()->whereBetween('date', [$from, $to])->orderByDesc('date')->get()->all();

        if ($this->complete($dates)) {
            $done($newest(), true);

            return;
        }

        $spans = array_chunk($dates, ApodAPIService::PAGE_LIMIT);
        [$left, $answered] = [count($spans), true];
        $today = $this->today()->format('Y-m-d');
        foreach ($spans as $span) {
            nasa()->apod()->range($span[0], $span[count($span) - 1])->timeout(self::int('request_seconds'))->async()->then(
                function (iterable $pictures) use (&$left, &$answered, $done, $newest, $span, $today): void {
                    $this->store($pictures);
                    // Asked up to today: today is covered, as heroPicture() records it.
                    in_array($today, $span, true) && PersistentVariable::remember(Setting::APOD_CHECKED_AT->value, now('UTC')->toAtomString());
                    --$left === 0 && $done($newest(), $answered);
                },
                static function () use (&$left, &$answered, $done, $newest): void {
                    $answered = false;
                    --$left === 0 && $done($newest(), $answered);
                },
            );
        }
    }

    /**
     * The nearest day NASA has from $date on, going back ($by -1) or forward ($by +1), $date
     * itself included, on the event loop; null past APOD's first day or today. $done is told
     * whether NASA answered.
     *
     * @param Closure(?string, bool): void $done
     */
    public function nearest(string $date, int $by, Closure $done): void
    {
        $today = $this->today()->format('Y-m-d');
        if ($date < self::firstDay() || $date > $today) {
            $done(null, true);

            return;
        }

        if (! is_null($this->day($date))) {
            $done($date, true);

            return;
        }

        $reach = (new DateTimeImmutable($date))->modify(($by < 0 ? '-' : '+').(ApodAPIService::PAGE_LIMIT - 1).' days')->format('Y-m-d');
        $dates = $by < 0 ? self::dates(max(self::firstDay(), $reach), $date) : self::dates($date, min($today, $reach));

        $this->catalogLater($dates, function (bool $came) use ($dates, $by, $done): void {
            $found = ApodDay::query()->whereIn('date', $dates)->orderBy('date', $by < 0 ? 'desc' : 'asc')->value('date');
            $done(is_null($found) ? null : (string) $found, $came);
        });
    }

    /**
     * The day's card picture on disk, or null until it is.
     */
    public function cardFile(ApodDay $day): ?string
    {
        $path = $this->cardPathFor($day);

        return is_file($path) ? $path : null;
    }

    /**
     * Fetch the card pictures of $days not on disk, apod.cards_at_once at a time, at apod.card_width
     * pixels; $each gets the date of every one that landed, with its file.
     *
     * @param list<ApodDay> $days
     * @param Closure(string, string): void $each
     */
    public function cards(array $days, Closure $each): void
    {
        $waiting = array_values(array_filter($days, fn (ApodDay $day): bool => $this->showsPicture($day) && is_null($this->cardFile($day))));

        $next = function () use (&$waiting, &$next, $each): void {
            $day = array_shift($waiting);
            if (is_null($day)) {
                return;
            }

            $path = $this->cardPathFor($day);
            $part = "{$path}.part";
            app('http')->async()->timeout(self::int('download_seconds'))->sink($part)->get(self::sized($day, self::int('card_width')))->then(
                function ($response) use ($day, $part, $path, $each, &$next): void {
                    if ($response->successful() && @getimagesize($part) !== false) {
                        rename($part, $path);
                        $each($day->date, $path);
                    } else {
                        @unlink($part);
                    }
                    $next();
                },
                static function () use ($part, &$next): void {
                    @unlink($part);
                    $next();
                },
            );
        };

        for ($i = 0; $i < self::int('cards_at_once'); $i++) {
            $next();
        }
    }

    /**
     * The address of the day's picture at its own full size; null on a day with none.
     */
    public function original(ApodDay $day): ?string
    {
        return $day->media_type === 'image' && ! is_null($day->hdurl) ? (string) $day->hdurl : null;
    }

    /** "2026-11-27-Plenilunio1_2048r.jpg": the name an original is saved as. */
    public static function originalName(ApodDay $day, string $href): string
    {
        return $day->date.'-'.basename((string) parse_url($href, PHP_URL_PATH));
    }

    /**
     * Download an original ($href) to $path, where the user chose, on the event loop. $then
     * gets whether the file is there.
     *
     * @param Closure(bool): void $then
     */
    public function saveOriginal(string $href, string $path, Closure $then): void
    {
        $part = "{$path}.part";
        app('http')->async()->timeout(self::int('download_seconds'))->sink($part)->get($href)->then(
            static function ($response) use ($part, $path, $then): void {
                if (! $response->successful()) {
                    @unlink($part);
                    $then(false);

                    return;
                }
                $then(rename($part, $path));
            },
            static function () use ($part, $then): void {
                @unlink($part);
                $then(false);
            },
        );
    }

    /**
     * "Recently" for this month, else "October, 2026".
     *
     * @param string $month Y-m
     */
    public function monthTitle(string $month): string
    {
        return $month === $this->today()->format('Y-m') ? 'Recently' : (new DateTimeImmutable("{$month}-01"))->format('F, Y');
    }

    /**
     * The month before $month (Y-m), or null before APOD's first month.
     */
    public static function previousMonth(string $month): ?string
    {
        return $month <= substr(self::firstDay(), 0, 7) ? null : (new DateTimeImmutable("{$month}-01"))->modify('-1 month')->format('Y-m');
    }

    /**
     * Every date from $from to $to, oldest first.
     *
     * @return list<string>
     */
    public static function dates(string $from, string $to): array
    {
        $dates = [];
        for ($day = new DateTimeImmutable($from), $end = new DateTimeImmutable($to); $day <= $end; $day = $day->modify('+1 day')) {
            $dates[] = $day->format('Y-m-d');
        }

        return $dates;
    }

    /**
     * The days before, when NASA has every one of them; else null, and the days after are
     * shown instead.
     *
     * @param ?list<string> $before
     * @param list<string> $after
     * @return ?list<ApodDay>
     */
    private function chosen(?array $before, array $after): ?array
    {
        if (is_null($before)) {
            return null;
        }

        $rows = $this->rows($before);

        return count($rows) === count($before) ? $rows : null;
    }

    /**
     * @param list<string> $dates
     * @return list<ApodDay> the stored ones, in the order given
     */
    private function rows(array $dates): array
    {
        $found = ApodDay::query()->whereIn('date', $dates)->get()->keyBy('date');

        return array_values(array_filter(array_map(fn (string $d): ?ApodDay => $found[$d] ?? null, $dates)));
    }

    /**
     * @param list<string> $dates
     */
    private function stored(array $dates): bool
    {
        return count($this->rows($dates)) === count($dates);
    }

    /**
     * Every one of $dates is stored, today aside while NASA has not published it.
     *
     * @param list<string> $dates
     */
    private function complete(array $dates): bool
    {
        $today = $this->today()->format('Y-m-d');
        $missing = count($dates) - count($this->rows($dates));

        return $missing === 0 || ($missing === 1 && in_array($today, $dates, true) && is_null($this->day($today)) && $this->covered($this->today()));
    }

    /**
     * The one request that covers $dates, from the earliest to the latest.
     *
     * @param list<string> $dates
     * @return array{DateTimeImmutable, DateTimeImmutable}
     */
    private function span(array $dates): array
    {
        return [new DateTimeImmutable(min($dates)), new DateTimeImmutable(max($dates))];
    }

    /**
     * A day with a picture to show: an image, or a video's still.
     */
    public function showsPicture(?ApodDay $day): bool
    {
        return ! is_null($day) && in_array($day->media_type, ['image', 'video'], true) && ! is_null($day->hdurl);
    }

    /**
     * catalog() on the event loop, when a day of $dates is not stored; $then runs after, also
     * when NASA could not be reached, and is told whether NASA answered.
     *
     * @param list<string> $dates
     * @param Closure(bool): void $then
     */
    private function catalogLater(array $dates, Closure $then): void
    {
        if ($this->stored($dates)) {
            $then(true);

            return;
        }

        [$from, $to] = $this->span($dates);
        nasa()->apod()->range($from->format('Y-m-d'), $to->format('Y-m-d'))->timeout(self::int('request_seconds'))->async()->then(
            function (iterable $pictures) use ($then): void {
                $this->store($pictures);
                $then(true);
            },
            static fn () => $then(false),
        );
    }

    /**
     * Store every day NASA has between $from and $to that the catalog does not, with its
     * picture's original size read from the HD link.
     */
    private function catalog(DateTimeImmutable $from, DateTimeImmutable $to): void
    {
        try {
            $pictures = app('event-loop')->await(nasa()->apod()->range($from->format('Y-m-d'), $to->format('Y-m-d'))->timeout(self::int('request_seconds'))->async());
        } catch (Throwable $e) {
            throw Offline::needed('the Astronomy Picture of the Day', $e);
        }

        $this->store($pictures);
    }

    /**
     * @param iterable<AstronomyPicture> $pictures
     */
    private function store(iterable $pictures): void
    {
        foreach ($pictures as $picture) {
            // A link without the size says nothing about it: a size already measured stays.
            [$width, $height] = self::size($picture->hdurl);
            $size = is_null($width) || is_null($height) ? [] : ['width' => $width, 'height' => $height];

            ApodDay::query()->updateOrCreate(['date' => $picture->date], [...$picture->toArray(), ...$size]);
        }
    }

    /**
     * The original size of every picture between $from and $to whose HD link does not carry it,
     * read from the head of its file: a JPEG and a PNG state their size there, so a few
     * kilobytes of a file of megabytes are asked for. A file that does not state it in
     * the bytes asked for stays unmeasured.
     *
     * @throws Offline When NASA cannot be reached.
     */
    private function measure(DateTimeImmutable $from, DateTimeImmutable $to): void
    {
        $days = ApodDay::query()
            ->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->where('media_type', 'image')
            ->whereNull('width')
            ->whereNotNull('hdurl')
            ->get();

        foreach ($days as $day) {
            foreach ((array) config('apod.measure_bytes', [65536]) as $bytes) {
                try {
                    $response = app('event-loop')->await(app('http')->async()
                        ->timeout(self::int('request_seconds'))
                        ->withHeaders(['Range' => 'bytes=0-'.((int) $bytes - 1)])
                        ->get((string) $day->hdurl));
                } catch (Throwable $e) {
                    throw Offline::needed("the picture for {$day->date}", $e);
                }

                $size = $response->successful() ? @getimagesizefromstring($response->body()) : false;
                if ($size !== false) {
                    $day->update(['width' => $size[0], 'height' => $size[1]]);

                    break;
                }
            }
        }
    }

    /**
     * The original's size from an HD link like ...jpg?w=3709&h=2772&fit=clip.
     *
     * @return array{?int, ?int}
     */
    public static function size(?string $hdurl): array
    {
        parse_str((string) parse_url((string) $hdurl, PHP_URL_QUERY), $query);
        $width = isset($query['w']) && ctype_digit((string) $query['w']) ? (int) $query['w'] : null;
        $height = isset($query['h']) && ctype_digit((string) $query['h']) ? (int) $query['h'] : null;

        return [$width, $height];
    }

    /**
     * The address NASA's picture service answers at, asking for at most $at_most pixels wide.
     * With the original's size known, never more than the original (NASA answers a request
     * wider than its limit with a small fallback), at the original's shape; with it unknown,
     * $at_most wide at whatever height that gives. A link that is not on NASA's picture host
     * is returned as it is.
     */
    public static function sized(ApodDay $day, ?int $at_most = null): string
    {
        $at_most ??= self::int('hero.max_width');
        $hdurl = (string) $day->hdurl;

        if (! str_contains($hdurl, '//assets.science.nasa.gov/')) {
            return $hdurl;
        }

        // An HD link names the file under /content/dam/; the service that sizes it has it under /dynamicimage/assets/.
        $base = str_replace('/content/dam/science/', '/dynamicimage/assets/science/', (string) strtok($hdurl, '?'));

        if ((int) $day->width <= 0 || (int) $day->height <= 0) {
            return "{$base}?w={$at_most}&fit=clip";
        }

        $width = min((int) $day->width, $at_most);
        $height = (int) round((int) $day->height * $width / max(1, (int) $day->width));

        return "{$base}?w={$width}&h={$height}&fit=clip";
    }

    private function download(ApodDay $day, int $width): void
    {
        $path = $this->pathFor($day);
        $part = self::partOf($path);

        try {
            $response = app('event-loop')->await(app('http')->async()->timeout(self::int('download_seconds'))->sink($part)->get(self::sized($day, $width)));
        } catch (Throwable $e) {
            @unlink($part);
            throw Offline::needed("the picture for {$day->date}", $e);
        }

        if (! $this->landed($day, $response->successful(), $part, $path)) {
            throw Offline::needed("the picture for {$day->date} (NASA answered {$response->status()})");
        }
    }

    /**
     * download() on the event loop; $then runs after, whether the file landed or not, and is
     * told whether NASA answered.
     *
     * @param Closure(bool): void $then
     */
    private function downloadLater(ApodDay $day, int $width, Closure $then): void
    {
        $path = $this->pathFor($day);
        $part = self::partOf($path);

        app('http')->async()->timeout(self::int('download_seconds'))->sink($part)->get(self::sized($day, $width))->then(
            function ($response) use ($day, $part, $path, $then): void {
                $this->landed($day, $response->successful(), $part, $path);
                $then(true);
            },
            static function () use ($part, $then): void {
                @unlink($part);
                $then(false);
            },
        );
    }

    /** Where a download of $path is written until it is whole: its own file, as the hero and a story may fetch one day at once. */
    private static function partOf(string $path): string
    {
        return $path.'.'.bin2hex(random_bytes(4)).'.part';
    }

    private function cardPathFor(ApodDay $day): string
    {
        is_dir("{$this->directory}/cards") || mkdir("{$this->directory}/cards", 0755, true);

        $extension = strtolower(pathinfo((string) parse_url((string) $day->hdurl, PHP_URL_PATH), PATHINFO_EXTENSION)) ?: 'jpg';

        return "{$this->directory}/cards/{$day->date}.{$extension}";
    }

    private function pathFor(ApodDay $day): string
    {
        is_dir($this->directory) || mkdir($this->directory, 0755, true);

        $extension = strtolower(pathinfo((string) parse_url((string) $day->hdurl, PHP_URL_PATH), PATHINFO_EXTENSION)) ?: 'jpg';

        return "{$this->directory}/{$day->date}.{$extension}";
    }

    /**
     * Keep the file that came in as the day's picture, when it is one; else drop it. A wider one
     * already there stays.
     */
    private function landed(ApodDay $day, bool $ok, string $part, string $path): bool
    {
        $came = $ok ? @getimagesize($part) : false;
        if ($came === false) {
            @unlink($part);

            return false;
        }

        $kept = is_file($path) ? @getimagesize($path) : false;
        if ($kept !== false && $kept[0] > $came[0]) {
            unlink($part);
        } else {
            rename($part, $path);
        }
        $day->update(['image_path' => $path]);

        return true;
    }

    /**
     * @throws Offline When NASA cannot be reached.
     */
    private function ensureOnline(): void
    {
        if (! app(Connection::class)->available()) {
            throw Offline::needed('the Astronomy Picture of the Day');
        }
    }
}
