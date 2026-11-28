<?php

namespace App\Apod;

use Closure;
use DateTimeZone;
use Throwable;
use DateTimeImmutable;
use App\Models\ApodDay;
use App\Exceptions\Offline;
use App\Network\Connection;
use App\Models\PersistentVariable;
use ProjectSaturnStudios\Stargazer\APOD\ApodAPIService;
use ProjectSaturnStudios\Stargazer\APOD\DataObjects\AstronomyPicture;

/**
 * Every APOD day the app has seen, and the one rule for when to ask NASA.
 *
 * The catalog answers first. NASA is asked only when today is not covered yet (no row for
 * today, and the last check is older than RECHECK_MINUTES), or the picture to show has no
 * file on disk. Nothing here is asked twice: rows and files stay between launches.
 */
final class ApodCatalog
{
    /** Narrowest picture worth a hero: the card is about 800 points wide, 1600 pixels on Retina. */
    public const int MIN_WIDTH = 1600;

    /** Squarest picture worth a hero: the card is a wide band, so portraits and squares crop badly. */
    public const float MIN_ASPECT = 4 / 3;

    /** Widest file asked for: the window full-screen on a 4K-wide display. */
    public const int MAX_WIDTH = 3840;

    /** Days asked for at once; and further back when none of them will do. */
    public const int RECENT_DAYS = 7;

    public const int DEEPER_DAYS = 25;

    /** How long a check stands while NASA has not published today's day yet. */
    public const int RECHECK_MINUTES = 30;

    /** Widest file a story or a card needs: the 780-point story column on a Retina display. */
    public const int STORY_WIDTH = 1560;

    /** The days a story shows beside its own: these many days away, nearer first. */
    public const array RELATED_DAYS = [7, 14];

    /** The first APOD. */
    public const string FIRST_DAY = '1995-06-16';

    /** Widest file an archive card asks for: what the library's cards ask for. */
    public const int CARD_WIDTH = 640;

    /** Card pictures fetched at a time: what a browser opens to one host. */
    public const int CARDS_AT_ONCE = 6;

    /** How long a picture's download may take, in seconds. */
    public const int DOWNLOAD_SECONDS = 60;

    public function __construct(private readonly string $directory) {}

    public static function make(): self
    {
        return new self(storage_path('app/apod'));
    }

    /**
     * The newest day that is a landscape picture (at least MIN_ASPECT) at least MIN_WIDTH
     * wide, with its file on disk; null
     * when NASA has none in the days looked at.
     *
     * @throws Offline When the network is needed and there is none.
     */
    public function heroPicture(): ?ApodDay
    {
        $today = $this->today();
        $pick = $this->pick($today);

        if ($this->covered($today) && $this->hasFile($pick, self::MAX_WIDTH)) {
            return $pick;
        }

        $this->ensureOnline();

        if (! $this->covered($today)) {
            $this->catalog($today->modify('-'.(self::RECENT_DAYS - 1).' days'), $today);
            PersistentVariable::remember('apod.checked_at', gmdate(DATE_ATOM));
            $pick = $this->pick($today);
        }

        if (is_null($pick)) {
            $end = $today->modify('-'.self::RECENT_DAYS.' days');
            $this->catalog($end->modify('-'.(self::DEEPER_DAYS - 1).' days'), $end);
            $pick = $this->pick($today);
        }

        if (! is_null($pick) && ! $this->hasFile($pick, self::MAX_WIDTH)) {
            $this->download($pick, self::MAX_WIDTH);
        }

        return $pick;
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
        $zone = new DateTimeZone((string) PersistentVariable::recall('app.timezone', 'America/New_York'));

        return new DateTimeImmutable('today', $zone);
    }

    /**
     * Today is covered when its row is in, or the last look was recent enough.
     */
    private function covered(DateTimeImmutable $today): bool
    {
        if (ApodDay::query()->where('date', $today->format('Y-m-d'))->exists()) {
            return true;
        }

        $checked = PersistentVariable::recall('apod.checked_at');

        return is_string($checked) && (time() - strtotime($checked)) < self::RECHECK_MINUTES * 60;
    }

    private function pick(DateTimeImmutable $today): ?ApodDay
    {
        return ApodDay::query()
            ->where('date', '<=', $today->format('Y-m-d'))
            ->where('media_type', 'image')
            ->where('width', '>=', self::MIN_WIDTH)
            ->orderBy('date', 'desc')
            ->get()
            ->first(fn (ApodDay $day) => (int) $day->height > 0 && $day->width / $day->height >= self::MIN_ASPECT);
    }

    /**
     * The day's picture is on disk at least $width pixels wide, or as wide as the original
     * when that is narrower. With no size in NASA's link, the file NASA gave is the one there
     * is.
     */
    public function hasFile(?ApodDay $day, int $width = self::STORY_WIDTH): bool
    {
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
     * Before the window opens: the story for $date ready to show, its picture and the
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
                $this->download($day, self::STORY_WIDTH);
            }
        }

        return $related ?? [];
    }

    /**
     * While the app runs: the same as prepareStory(), on the event loop, so the window keeps
     * answering. $done is given the related days once their rows and every picture are in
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
                $this->downloadLater($day, self::STORY_WIDTH, function (bool $came) use (&$left, &$answered, $done, $related): void {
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
     * The days a story on $date shows beside it: RELATED_DAYS before it, or, when the
     * archive does not reach back that far, after it (only those NASA has published).
     *
     * @return array{?list<string>, list<string>} the days before (null when before the first
     *         APOD), and the days after up to today
     */
    public function relatedDates(string $date): array
    {
        $day = new DateTimeImmutable($date);
        $today = $this->today()->format('Y-m-d');

        $before = array_map(fn (int $n): string => $day->modify("-{$n} days")->format('Y-m-d'), self::RELATED_DAYS);
        $after = array_map(fn (int $n): string => $day->modify("+{$n} days")->format('Y-m-d'), self::RELATED_DAYS);

        return [
            min($before) < self::FIRST_DAY ? null : $before,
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
            nasa()->apod()->range($span[0], $span[count($span) - 1])->timeout(8)->async()->then(
                function (iterable $pictures) use (&$left, &$answered, $done, $newest, $span, $today): void {
                    $this->store($pictures);
                    // Asked up to today: today is covered, as heroPicture() records it.
                    in_array($today, $span, true) && PersistentVariable::remember('apod.checked_at', gmdate(DATE_ATOM));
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
        if ($date < self::FIRST_DAY || $date > $today) {
            $done(null, true);

            return;
        }

        if (! is_null($this->day($date))) {
            $done($date, true);

            return;
        }

        $reach = (new DateTimeImmutable($date))->modify(($by < 0 ? '-' : '+').(ApodAPIService::PAGE_LIMIT - 1).' days')->format('Y-m-d');
        $dates = $by < 0 ? self::dates(max(self::FIRST_DAY, $reach), $date) : self::dates($date, min($today, $reach));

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
     * Fetch the card pictures of $days not on disk, CARDS_AT_ONCE at a time, at CARD_WIDTH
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
            app('http')->async()->timeout(self::DOWNLOAD_SECONDS)->sink($part)->get(self::sized($day, self::CARD_WIDTH))->then(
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

        for ($i = 0; $i < self::CARDS_AT_ONCE; $i++) {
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
        app('http')->async()->timeout(self::DOWNLOAD_SECONDS)->sink($part)->get($href)->then(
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
        return $month <= substr(self::FIRST_DAY, 0, 7) ? null : (new DateTimeImmutable("{$month}-01"))->modify('-1 month')->format('Y-m');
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
        nasa()->apod()->range($from->format('Y-m-d'), $to->format('Y-m-d'))->timeout(8)->async()->then(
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
            $pictures = nasa()->apod()->range($from->format('Y-m-d'), $to->format('Y-m-d'))->timeout(8)->get();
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
            [$width, $height] = self::size($picture->hdurl);

            ApodDay::query()->updateOrCreate(
                ['date' => $picture->date],
                [...$picture->toArray(), 'width' => $width, 'height' => $height],
            );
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
     * The HD link asking for at most $at_most pixels wide, never more than the original: NASA
     * answers a wider request with a small fallback. With no size in the link, the link as is.
     */
    public static function sized(ApodDay $day, int $at_most = self::MAX_WIDTH): string
    {
        if ((int) $day->width <= 0 || (int) $day->height <= 0) {
            return (string) $day->hdurl;
        }

        $width = min((int) $day->width, $at_most);
        $height = (int) round((int) $day->height * $width / max(1, (int) $day->width));
        $base = strtok((string) $day->hdurl, '?');

        return "{$base}?w={$width}&h={$height}&fit=clip";
    }

    private function download(ApodDay $day, int $width): void
    {
        $path = $this->pathFor($day);
        $part = "{$path}.part";

        try {
            $response = app('http')->timeout(60)->sink($part)->get(self::sized($day, $width));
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
        $part = "{$path}.part";

        app('http')->async()->timeout(60)->sink($part)->get(self::sized($day, $width))->then(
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
     * Keep the file that came in as the day's picture, when it is one; else drop it.
     */
    private function landed(ApodDay $day, bool $ok, string $part, string $path): bool
    {
        if (! $ok || @getimagesize($part) === false) {
            @unlink($part);

            return false;
        }

        rename($part, $path);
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
