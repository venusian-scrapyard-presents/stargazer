<?php

namespace App\SpaceWeather;

use DateTimeZone;
use DateTimeImmutable;
use App\Settings\NasaKey;
use App\Models\SpaceWeatherFollow;
use App\Models\SpaceWeatherRecord;

/**
 * What the user follows, and what has come of it. An eruption that is followed is watched for
 * how it ended: DONKI ties the shock or the storm it caused back to it, and the model's arrival
 * can be set against when it came. A kind that is followed is watched for every new record of
 * it. A record is new to the user when the archive first stored it after they last looked.
 * Following is for a key of the user's own, as History is.
 */
final class Following
{
    /** Counted up at every change, so a page knows what it worked out before no longer stands. */
    private int $version = 0;

    /** @var ?array{int, int, int} the unseen count, the version it was counted at, and when */
    private ?array $counted = null;

    public function enabled(): bool
    {
        return ! NasaKey::isDemo();
    }

    public function version(): int
    {
        return $this->version;
    }

    /** The kinds that can be followed whole, in the order they are offered. */
    public static function kinds(): array
    {
        return [EvidenceKind::FLARE, EvidenceKind::ERUPTION, EvidenceKind::SHOCK, EvidenceKind::STORM, EvidenceKind::PARTICLES, EvidenceKind::STREAM];
    }

    /**
     * Everything followed, the newest first.
     *
     * @return list<SpaceWeatherFollow>
     */
    public function all(): array
    {
        return $this->enabled() ? SpaceWeatherFollow::query()->orderByDesc('id')->get()->all() : [];
    }

    public function follows(Evidence $evidence): bool
    {
        return ! is_null($this->find('record', $evidence->id));
    }

    public function followsKind(EvidenceKind $kind): bool
    {
        return ! is_null($this->find('kind', $kind->value));
    }

    /** One record is followed from now: what is tied to it already is not new. */
    public function follow(Evidence $evidence): void
    {
        if (! $this->enabled() || $evidence->kind === EvidenceKind::PERIOD || $this->follows($evidence)) {
            return;
        }

        SpaceWeatherFollow::query()->create([
            'what' => 'record',
            'target' => $evidence->id,
            'label' => $evidence->kind->label().': '.$evidence->summary,
            'day' => $evidence->at->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d'),
            'seen_at' => time(),
        ]);
        $this->version++;
    }

    /** Every record of a kind is followed from now. */
    public function followKind(EvidenceKind $kind): void
    {
        if (! $this->enabled() || $this->followsKind($kind)) {
            return;
        }

        SpaceWeatherFollow::query()->create(['what' => 'kind', 'target' => $kind->value, 'label' => 'Every '.lcfirst($kind->label()), 'seen_at' => time()]);
        $this->version++;
    }

    public function unfollow(Evidence $evidence): void
    {
        $this->drop($this->find('record', $evidence->id));
    }

    public function unfollowKind(EvidenceKind $kind): void
    {
        $this->drop($this->find('kind', $kind->value));
    }

    public function drop(?SpaceWeatherFollow $follow): void
    {
        if (! is_null($follow)) {
            SpaceWeatherFollow::query()->where('id', $follow->id)->delete();
            $this->version++;
        }
    }

    /** The user has looked: nothing of this follow is new to them now. */
    public function seen(SpaceWeatherFollow $follow): void
    {
        SpaceWeatherFollow::query()->where('id', $follow->id)->update(['seen_at' => time()]);
        $this->version++;
    }

    /**
     * The stretch of days everything followed needs from the archive: from the day of the oldest
     * followed record to today; null with nothing followed that needs any.
     *
     * @return ?array{string, string}
     */
    public function days(): ?array
    {
        $first = null;
        foreach ($this->all() as $follow) {
            $day = $follow->what === 'record' ? $follow->day : gmdate('Y-m-d', time() - (int) config('space-weather.days_back') * 86_400);
            $first = is_null($first) || $day < $first ? $day : $first;
        }

        return is_null($first) ? null : [max($first, Archive::firstDay()), gmdate('Y-m-d')];
    }

    /**
     * What has come of one follow, from what the archive holds: the record followed, how it
     * stands in a line, what is tied to it or of its kind, which of that is new to the user, and
     * the stretch of the archive it was read from, which is what its records open in.
     *
     * @return array{evidence: ?Evidence, status: string, related: list<Evidence>, unseen: list<Evidence>, period: Period}
     */
    public function news(SpaceWeatherFollow $follow, Archive $archive): array
    {
        $today = gmdate('Y-m-d');

        if ($follow->what === 'kind') {
            $period = $archive->period(gmdate('Y-m-d', time() - (int) config('space-weather.days_back') * 86_400), $today);
            $kind = EvidenceKind::tryFrom((string) $follow->target);
            $related = array_values(array_filter($period->catalog->all(), static fn (Evidence $record): bool => $record->kind === $kind));
            $unseen = $this->newTo($follow, $related);

            return [
                'evidence' => null,
                'status' => match (true) {
                    $related === [] => 'None in the last '.(int) config('space-weather.days_back').' days.',
                    $unseen === [] => count($related).' in the last '.(int) config('space-weather.days_back').' days, none new since you last looked.',
                    default => count($unseen).' new since you last looked.',
                },
                'related' => array_slice($related, 0, 12),
                'unseen' => $unseen,
                'period' => $period,
            ];
        }

        // An eruption takes up to a week to cross to Mars' orbit: its outcome is looked for over ten days.
        $day = new DateTimeImmutable((string) $follow->day, new DateTimeZone('UTC'));
        $period = $archive->period($day->modify('-1 day')->format('Y-m-d'), min($day->modify('+10 days')->format('Y-m-d'), $today));
        $evidence = $period->catalog->evidence((string) $follow->target);
        $related = is_null($evidence) ? [] : $period->catalog->doors($evidence);

        return [
            'evidence' => $evidence,
            'status' => is_null($evidence) ? 'The archive no longer holds this record. Look at its days in History to fetch it again.' : self::outcome($evidence, $related, $period->at),
            'related' => $related,
            'unseen' => $this->newTo($follow, $related),
            'period' => $period,
        ];
    }

    /**
     * How many records are new to the user across everything followed. Worked out at most once a
     * minute, and again after any change.
     */
    public function unseenCount(Archive $archive): int
    {
        if (! $this->enabled()) {
            return 0;
        }
        if (! is_null($this->counted) && $this->counted[1] === $this->version && time() - $this->counted[2] < 60) {
            return $this->counted[0];
        }

        $count = 0;
        foreach ($this->all() as $follow) {
            $count += count($this->news($follow, $archive)['unseen']);
        }
        $this->counted = [$count, $this->version, time()];

        return $count;
    }

    /** The archive holds something new: what was counted no longer stands. */
    public function touch(): void
    {
        $this->counted = null;
    }

    /**
     * How a followed record stands, in a line. For an eruption: whether it has arrived, set
     * against when the model had it, or when it is expected, or that the model has it miss.
     *
     * @param list<Evidence> $related
     */
    public static function outcome(Evidence $evidence, array $related, DateTimeImmutable $now): string
    {
        if ($evidence->kind !== EvidenceKind::ERUPTION) {
            return $evidence->summary;
        }

        foreach ($related as $record) {
            if ($record->kind === EvidenceKind::STORM) {
                return 'It arrived. '.$record->summary;
            }
        }
        foreach ($related as $record) {
            if ($record->kind === EvidenceKind::SHOCK && $record->where === 'Earth') {
                $model = array_column($record->facts, 1, 0)['The model had it'] ?? null;

                return 'It arrived: a shock passed Earth '.Report::away($record->at, $now).'.'.(is_null($model) ? '' : ' The model had it '.$model.'.');
            }
        }

        $arrival = ($evidence->fronts[0] ?? null)?->arrival;

        return match (true) {
            is_null($arrival) => 'The model does not have it reach Earth.',
            $arrival > $now => 'Expected at Earth '.Report::away($arrival, $now).'. Nothing has been recorded arriving yet.',
            default => 'It was expected at Earth '.Report::away($arrival, $now).'. No shock or storm has been tied to it.',
        };
    }

    /**
     * Those of $records the archive first stored after the user last looked at the follow.
     *
     * @param list<Evidence> $records
     * @return list<Evidence>
     */
    private function newTo(SpaceWeatherFollow $follow, array $records): array
    {
        $keys = [];
        foreach ($records as $record) {
            $feed = Feed::of($record->kind);
            if (! is_null($feed)) {
                $keys[$feed->value.':'.$record->id] = $record;
            }
        }
        if ($keys === []) {
            return [];
        }

        $new = [];
        foreach (SpaceWeatherRecord::query()->whereIn('record_id', array_keys($keys))->get() as $stored) {
            if (strtotime((string) $stored->created_at) > (int) $follow->seen_at) {
                $new[] = $keys[$stored->record_id];
            }
        }
        usort($new, static fn (Evidence $a, Evidence $b): int => $b->at <=> $a->at);

        return $new;
    }

    private function find(string $what, string $target): ?SpaceWeatherFollow
    {
        return SpaceWeatherFollow::query()->where('what', $what)->where('target', $target)->first();
    }
}
