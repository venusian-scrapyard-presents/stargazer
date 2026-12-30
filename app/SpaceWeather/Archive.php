<?php

namespace App\SpaceWeather;

use Closure;
use Throwable;
use DateTimeZone;
use DateTimeImmutable;
use App\Models\SpaceWeatherSpan;
use App\Models\SpaceWeatherRecord;

/**
 * What the app keeps of DONKI's catalog. Every record it is given is stored as NASA sent it, so
 * a time already looked at opens without asking again, and can be searched and exported. DONKI
 * answers for at most 60 days at once, and its catalog starts in April 2010: a longer stretch is
 * asked for in windows, on the event loop, and nothing that asks is held up.
 */
final class Archive
{
    /** The most days DONKI answers for in one request. */
    public static function windowDays(): int
    {
        return (int) config('space-weather.window_days');
    }

    /** The first day DONKI has anything for. */
    public static function firstDay(): string
    {
        return (string) config('space-weather.first_day');
    }

    /**
     * Keeps a feed's rows, as NASA sent them, and that the feed was asked for $from to $to. A row
     * kept before is replaced: DONKI revises its records.
     *
     * @param list<array<string, mixed>> $rows
     */
    public function keep(Feed $feed, array $rows, string $from, string $to): void
    {
        foreach ($rows as $row) {
            $id = $feed->id($row);
            $at = Report::time($feed->moment($row));
            if (is_null($id) || is_null($at)) {
                continue;
            }

            SpaceWeatherRecord::query()->updateOrCreate(['record_id' => $feed->value.':'.$id], [
                'feed' => $feed->value,
                'at' => $at->format('Y-m-d H:i:s'),
                'strength' => $feed->strength($row),
                'words' => $feed->words($row),
                // A whole number NASA wrote as 9.0 stays 9.0.
                'payload' => json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
            ]);
        }

        SpaceWeatherSpan::query()->create(['feed' => $feed->value, 'from' => $from, 'to' => $to, 'fetched_at' => gmdate('Y-m-d H:i:s')]);
    }

    /**
     * The windows of $from to $to, each no longer than DONKI answers for, that some feed has not
     * been asked for. A day is held once every feed was asked for it; a day of the last two weeks
     * is asked for again after 'recheck_minutes', since DONKI is still adding to it.
     *
     * @return list<array{string, string}> each a first and a last day
     */
    public function missing(string $from, string $to): array
    {
        $day = new DateTimeImmutable($from, new DateTimeZone('UTC'));
        $last = new DateTimeImmutable($to, new DateTimeZone('UTC'));

        $spans = [];
        foreach (SpaceWeatherSpan::query()->where('to', '>=', $from)->where('from', '<=', $to)->get() as $span) {
            $spans[$span->feed][] = [$span->from, $span->to, strtotime($span->fetched_at.' UTC')];
        }

        $settled = time() - (int) config('space-weather.days_back') * 86_400;
        $fresh = time() - (int) config('space-weather.recheck_minutes') * 60;

        $windows = [];
        $open = null;
        for (; $day <= $last; $day = $day->modify('+1 day')) {
            $date = $day->format('Y-m-d');
            $held = true;
            foreach (Feed::cases() as $feed) {
                $covered = false;
                foreach ($spans[$feed->value] ?? [] as [$a, $b, $fetched]) {
                    // Asked for after the day had settled, or asked for just now.
                    if ($a <= $date && $date <= $b && ($fetched >= $fresh || $day->getTimestamp() < min($settled, $fetched - 86_400))) {
                        $covered = true;
                        break;
                    }
                }
                $held = $held && $covered;
            }

            if ($held) {
                $open = null;

                continue;
            }
            if (is_null($open) || $day->diff(new DateTimeImmutable($windows[$open][0], new DateTimeZone('UTC')))->days >= self::windowDays()) {
                $windows[] = [$date, $date];
                $open = count($windows) - 1;
            } else {
                $windows[$open][1] = $date;
            }
        }

        return $windows;
    }

    /**
     * Asks DONKI for what of $from to $to is not held, window by window, each window's eleven feeds
     * at once, in a task of the event loop. $progress is told after each window how many are done
     * of how many; $done is told at the end whether every feed of every window answered.
     *
     * @param Closure(int, int): void $progress
     * @param Closure(bool): void $done
     */
    public function fetch(string $from, string $to, Closure $progress, Closure $done): void
    {
        $windows = $this->missing($from, $to);
        $loop = app('event-loop');

        if ($windows === []) {
            $loop->at(0.0, static fn () => $done(true));

            return;
        }

        $loop->async(function () use ($windows, $loop, $progress, $done): void {
            $whole = true;
            try {
                foreach ($windows as $index => [$first, $last]) {
                    $whole = $this->ask($loop, $first, $last) && $whole;
                    $progress($index + 1, count($windows));
                }
            } catch (Throwable) {
                $whole = false;
            } finally {
                $done($whole);
            }
        });
    }

    /**
     * One window: every feed asked at once, each waited for and kept. Inside a task of the loop's,
     * or before the loop runs. A feed that fails is left out, and the window is not whole.
     *
     * @return bool whether every feed answered
     */
    public function ask(object $loop, string $from, string $to, ?int $seconds = null): bool
    {
        $seconds ??= (int) config('space-weather.request_seconds');

        $promises = [];
        foreach (Feed::cases() as $feed) {
            $promises[$feed->value] = $feed->request($from, $to)->raw()->timeout($seconds)->async();
        }

        $whole = true;
        foreach ($promises as $name => $promise) {
            try {
                $rows = $loop->await($promise);
                $this->keep(Feed::from($name), is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [], $from, $to);
            } catch (Throwable) {
                $whole = false;
            }
        }

        return $whole;
    }

    /**
     * The feeds of $from to $to as the archive holds them, each row made into its data object: what
     * Report::from() and a catalog are made from. $from and $to are dates; a record belongs to the
     * day it happened on, in UTC.
     *
     * @return array<string, list<object>>
     */
    public function feeds(string $from, string $to): array
    {
        $feeds = array_fill_keys(array_map(static fn (Feed $feed): string => $feed->value, Feed::cases()), []);
        $rows = SpaceWeatherRecord::query()->where('at', '>=', $from.' 00:00:00')->where('at', '<=', $to.' 23:59:59')->get();
        foreach ($rows as $row) {
            $feed = Feed::tryFrom((string) $row->feed);
            $payload = json_decode((string) $row->payload, true);
            if (! is_null($feed) && is_array($payload)) {
                $feeds[$feed->value][] = $feed->make($payload);
            }
        }

        return $feeds;
    }

    /**
     * The rows of $from to $to as NASA sent them, under each feed's own name: what a recording holds.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function rows(string $from, string $to): array
    {
        $rows = array_fill_keys(array_map(static fn (Feed $feed): string => $feed->value, Feed::cases()), []);
        $kept = SpaceWeatherRecord::query()->where('at', '>=', $from.' 00:00:00')->where('at', '<=', $to.' 23:59:59')->orderBy('at')->get();
        foreach ($kept as $record) {
            $payload = json_decode((string) $record->payload, true);
            if (isset($rows[$record->feed]) && is_array($payload)) {
                $rows[$record->feed][] = $payload;
            }
        }

        return $rows;
    }

    /** The stretch $from to $to as a period: its records as a catalog. */
    public function period(string $from, string $to): Period
    {
        return new Period(new Catalog($this->feeds($from, $to)), new DateTimeImmutable('now', new DateTimeZone('UTC')), $from, $to);
    }

    /**
     * The ids of the records of $from to $to that a search finds, the strongest first when a
     * strength is asked for, else the newest: those whose words hold every word of $text, of the
     * place asked for (EvidenceKind::place()), at least $strength strong.
     *
     * @return list<string>
     */
    public function search(string $from, string $to, string $text = '', ?string $place = null, ?float $strength = null, int $limit = 200): array
    {
        $query = SpaceWeatherRecord::query()->where('at', '>=', $from.' 00:00:00')->where('at', '<=', $to.' 23:59:59');

        $feeds = [];
        foreach (Feed::cases() as $feed) {
            $kind = $feed->kind();
            if (! is_null($kind) && (is_null($place) || $kind->place() === $place)) {
                $feeds[] = $feed->value;
            }
        }
        $query->whereIn('feed', $feeds);

        foreach (preg_split('/\s+/', mb_strtolower(trim($text)), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where('words', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $word).'%');
        }
        if (! is_null($strength)) {
            $query->where('strength', '>=', $strength)->orderByDesc('strength');
        }

        $ids = [];
        foreach ($query->orderByDesc('at')->limit($limit)->get() as $row) {
            $ids[] = substr((string) $row->record_id, strlen((string) $row->feed) + 1);
        }

        return $ids;
    }

    /**
     * What is held: how many records, of how many days asked for, and the first and last moments.
     *
     * @return array{records: int, first: ?string, last: ?string}
     */
    public function held(): array
    {
        return [
            'records' => (int) SpaceWeatherRecord::query()->count(),
            'first' => SpaceWeatherRecord::query()->orderBy('at')->first()?->at,
            'last' => SpaceWeatherRecord::query()->orderByDesc('at')->first()?->at,
        ];
    }

    /** Everything held is deleted: the records, and what was asked for. */
    public function wipe(): void
    {
        SpaceWeatherRecord::query()->delete();
        SpaceWeatherSpan::query()->delete();
    }
}
