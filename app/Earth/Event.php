<?php

namespace App\Earth;

use Throwable;
use DateTimeZone;
use DateTimeImmutable;
use ProjectSaturnStudios\Stargazer\EONET\DataObjects\EonetEvent;

/**
 * A natural event under way, as EONET lists it: what it is, every report of where it was, and
 * who reported it. EONET is a curated list for finding imagery, not a warning service; the
 * agencies it names as sources give the warnings.
 */
final readonly class Event
{
    /**
     * @param list<Sighting> $sightings every report, the oldest first; never empty
     * @param list<array{name: string, url: ?string}> $sources who reported it
     */
    public function __construct(
        public string $id,
        public string $title,
        public EventKind $kind,
        public array $sightings,
        public array $sources,
        public ?string $link,
    ) {}

    /** The event from EONET's own; null for one with no place to show. */
    public static function from(EonetEvent $event): ?self
    {
        $sightings = [];
        foreach ($event->geometry as $geometry) {
            $at = self::time($geometry->date);
            $place = self::middle($geometry->coordinates);
            if (! is_null($at) && ! is_null($place)) {
                $sightings[] = new Sighting($at, $place[0], $place[1], $geometry->magnitudeValue, $geometry->magnitudeUnit);
            }
        }
        if ($sightings === []) {
            return null;
        }
        usort($sightings, static fn (Sighting $a, Sighting $b): int => $a->at <=> $b->at);

        $sources = [];
        foreach ($event->sources as $source) {
            $sources[] = ['name' => $source->id, 'url' => $source->url];
        }

        return new self(
            $event->id,
            trim((string) ($event->title ?? 'Unnamed event')),
            EventKind::of($event->categories->first()?->id),
            $sightings,
            $sources,
            $event->link,
        );
    }

    public function first(): Sighting
    {
        return $this->sightings[0];
    }

    public function latest(): Sighting
    {
        return $this->sightings[array_key_last($this->sightings)];
    }

    /** Whether it has been reported at more than one place: it has a path. */
    public function moved(): bool
    {
        $first = $this->first();
        foreach ($this->sightings as $sighting) {
            if (abs($sighting->longitude - $first->longitude) > 0.01 || abs($sighting->latitude - $first->latitude) > 0.01) {
                return true;
            }
        }

        return false;
    }

    /**
     * The reports of its last $days days, counted back from the latest: the path its picture draws.
     *
     * @return list<Sighting>
     */
    public function path(int $days): array
    {
        $since = $this->latest()->at->getTimestamp() - $days * 86400;

        return array_values(array_filter($this->sightings, static fn (Sighting $sighting): bool => $sighting->at->getTimestamp() >= $since));
    }

    /**
     * The reports that measured it, the oldest first.
     *
     * @return list<Sighting>
     */
    public function measured(): array
    {
        return array_values(array_filter($this->sightings, static fn (Sighting $sighting): bool => ! is_null($sighting->magnitude)));
    }

    /**
     * The part of Earth its picture shows, $shape times as wide as it is tall: the latest report
     * in the middle, grown to take in the path of its last days.
     *
     * @param array<string, mixed> $rules config/earth.php
     */
    public function frame(array $rules, float $shape): Frame
    {
        $latest = $this->latest();
        $span = $this->kind->span((array) $rules['span']);

        [$west, $east, $south, $north] = [$latest->longitude, $latest->longitude, $latest->latitude, $latest->latitude];
        foreach ($this->path((int) $rules['track_days']) as $sighting) {
            // A path that crosses the 180th meridian is not followed across it.
            if (abs($sighting->longitude - $latest->longitude) > 180.0) {
                continue;
            }
            [$west, $east] = [min($west, $sighting->longitude), max($east, $sighting->longitude)];
            [$south, $north] = [min($south, $sighting->latitude), max($north, $sighting->latitude)];
        }

        // Room around the path: half the kind's own span on every side of it.
        $tall = min((float) $rules['most_span'], max($span, ($north - $south) + $span / 2, (($east - $west) + $span / 2) / $shape));
        $grown = $tall > $span;

        return Frame::around($grown ? ($west + $east) / 2 : $latest->longitude, $grown ? ($south + $north) / 2 : $latest->latitude, $tall, $shape);
    }

    /** What is known of it in a line: "Winds of 65 knots, 2 hours ago". */
    public function summary(DateTimeImmutable $now): string
    {
        $latest = $this->latest();
        $measure = $latest->measure();
        $said = match (true) {
            is_null($measure) => null,
            $latest->unit === 'kts' => 'Winds of '.$measure,
            default => ucfirst($measure),
        };

        return implode(', ', array_filter([$said, ($this->moved() ? 'last reported ' : 'reported ').self::ago($latest->at, $now)]));
    }

    /** "3 hours ago", "yesterday", "12 days ago", "on 4 March 2024". */
    public static function ago(DateTimeImmutable $at, DateTimeImmutable $now): string
    {
        $seconds = max(0, $now->getTimestamp() - $at->getTimestamp());

        return match (true) {
            $seconds < 3600 => 'in the last hour',
            $seconds < 2 * 3600 => 'an hour ago',
            $seconds < 86400 => floor($seconds / 3600).' hours ago',
            $seconds < 2 * 86400 => 'yesterday',
            $seconds < 60 * 86400 => floor($seconds / 86400).' days ago',
            default => 'on '.$at->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('j F Y'),
        };
    }

    /**
     * The events worth seeing first: by kind, then the one reported most lately.
     *
     * @param list<self> $events
     * @return list<self>
     */
    public static function ordered(array $events): array
    {
        usort($events, static fn (self $a, self $b): int => [$a->kind->rank(), $b->latest()->at] <=> [$b->kind->rank(), $a->latest()->at]);

        return $events;
    }

    private static function time(?string $stamp): ?DateTimeImmutable
    {
        if (is_null($stamp) || $stamp === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($stamp, new DateTimeZone('UTC'));
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * The longitude and latitude a geometry stands at: a point's own, or the middle of a shape's corners.
     *
     * @param array<int, mixed>|null $coordinates
     * @return array{float, float}|null
     */
    private static function middle(?array $coordinates): ?array
    {
        if (is_null($coordinates)) {
            return null;
        }

        $points = [];
        array_walk_recursive($coordinates, static function (mixed $value) use (&$points): void {
            if (is_int($value) || is_float($value)) {
                $points[] = (float) $value;
            }
        });
        if (count($points) < 2 || count($points) % 2 !== 0) {
            return null;
        }

        $pairs = array_chunk($points, 2);
        $longitude = array_sum(array_column($pairs, 0)) / count($pairs);
        $latitude = array_sum(array_column($pairs, 1)) / count($pairs);

        return abs($longitude) <= 180.0 && abs($latitude) <= 90.0 ? [$longitude, $latitude] : null;
    }
}
