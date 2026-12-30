<?php

namespace App\SpaceWeather;

use DateTimeImmutable;

/**
 * A stretch of the past: its records as a catalog, and the moment the evidence opened from it
 * counts "now" from. From the archive, or from a recording that was opened.
 */
final readonly class Period
{
    /** @param ?string $name a recording's name; null for a stretch of the archive */
    public function __construct(
        public Catalog $catalog,
        public DateTimeImmutable $at,
        public string $from,
        public string $to,
        public ?string $name = null,
    ) {}

    /** "7 to 13 May 2024", "28 Apr 2024 to 3 May 2024". */
    public function days(): string
    {
        [$from, $to] = [new DateTimeImmutable($this->from), new DateTimeImmutable($this->to)];

        return match (true) {
            $this->from === $this->to => $from->format('j F Y'),
            $from->format('Y-m') === $to->format('Y-m') => $from->format('j').' to '.$to->format('j F Y'),
            default => $from->format('j M Y').' to '.$to->format('j M Y'),
        };
    }

    /**
     * The whole stretch as one piece of evidence, to play all of it at once: every eruption that
     * can be placed on the map, how many of each kind of record there are, and as doors what
     * reached Earth. With more eruptions than $most, only those the model has reach Earth are drawn.
     */
    public function evidence(int $most): Evidence
    {
        $counts = [];
        $fronts = [];
        $linked = [];
        foreach ($this->catalog->all() as $record) {
            $counts[$record->kind->label()] = ($counts[$record->kind->label()] ?? 0) + 1;
            if ($record->kind === EvidenceKind::ERUPTION) {
                array_push($fronts, ...$record->fronts);
                if (($record->fronts[0] ?? null)?->reachesEarth()) {
                    $linked[] = $record->id;
                }
            }
            if (in_array($record->kind, [EvidenceKind::STORM, EvidenceKind::SHOCK, EvidenceKind::PARTICLES], true)) {
                $linked[] = $record->id;
            }
        }
        if (count($fronts) > $most) {
            $fronts = array_values(array_filter($fronts, static fn (Front $front): bool => $front->reachesEarth()));
        }

        arsort($counts);
        $facts = [];
        foreach ($counts as $kind => $count) {
            $facts[] = [$kind, number_format($count)];
        }

        $total = array_sum($counts);

        return new Evidence(
            id: 'period:'.$this->from.':'.$this->to,
            kind: EvidenceKind::PERIOD,
            at: new DateTimeImmutable($this->from),
            summary: ($this->name ?? $this->days()).': '.($total === 1 ? '1 record' : number_format($total).' records').($fronts === [] ? ', none that can be drawn on the map.' : '.'),
            facts: $facts,
            linked: array_slice($linked, 0, 40),
            fronts: $fronts,
            caption: $fronts === [] ? null : 'Every eruption of these days that could be placed on the map, each at the pace the model gave it or its speed as measured near the Sun.',
        );
    }
}
