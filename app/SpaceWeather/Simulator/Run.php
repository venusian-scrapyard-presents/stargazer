<?php

namespace App\SpaceWeather\Simulator;

use DateTimeImmutable;
use App\SpaceWeather\Catalog;
use App\SpaceWeather\Evidence;
use App\SpaceWeather\EvidenceKind;

/**
 * A run of the simulator worked from a real eruption: that eruption, the eruptions that left in
 * the days before it and are still on their way, and nothing that came after. Its pivot is the
 * moment the eruption crossed 21.5 solar radii; from there on the engine makes the future, and
 * what DONKI recorded later is held back to be compared with it.
 */
final readonly class Run
{
    /**
     * @param string $subject the id of the eruption the run is worked from
     * @param list<Launch> $launches the subject and its past, oldest first
     */
    public function __construct(
        public string $subject,
        public DateTimeImmutable $pivot,
        public array $launches,
        public Conditions $conditions,
    ) {}

    /**
     * The run for the eruption with $id in $catalog; null when $id is not an eruption with a
     * measured direction, width and speed.
     *
     * @param int $pastDays how many days before the eruption another counts as its past
     */
    public static function from(Catalog $catalog, string $id, Conditions $conditions, int $pastDays = 5): ?self
    {
        $subject = self::launch($catalog, $catalog->evidence($id));
        if (is_null($subject)) {
            return null;
        }

        $launches = [$subject];
        $earliest = $subject->leftAt->modify("-{$pastDays} days");
        foreach ($catalog->all() as $record) {
            $other = $record->id === $id ? null : self::launch($catalog, $record);
            if (! is_null($other) && $other->leftAt >= $earliest && $other->leftAt < $subject->leftAt) {
                $launches[] = $other;
            }
        }
        usort($launches, static fn (Launch $a, Launch $b): int => $a->leftAt <=> $b->leftAt);

        return new self($id, $subject->leftAt, $launches, $conditions);
    }

    /** The eruption the run is worked from. */
    public function subject(): Launch
    {
        foreach ($this->launches as $launch) {
            if ($launch->id === $this->subject) {
                return $launch;
            }
        }

        return $this->launches[0];
    }

    /**
     * The run with its subject's values changed and everything else as it was: "what if it had
     * left faster, or turned toward Earth".
     */
    public function withSubject(Launch $changed): self
    {
        return new self($this->subject, $this->pivot, array_map(fn (Launch $launch): Launch => $launch->id === $this->subject ? $changed : $launch, $this->launches), $this->conditions);
    }

    /** The run under other conditions. */
    public function under(Conditions $conditions): self
    {
        return new self($this->subject, $this->pivot, $this->launches, $conditions);
    }

    /**
     * An eruption's record as a launch: its place on the map, with the latitude of the measurement
     * DONKI marks most accurate. Null for anything else, and for an eruption with no place on the map.
     */
    private static function launch(Catalog $catalog, ?Evidence $record): ?Launch
    {
        if (is_null($record) || $record->kind !== EvidenceKind::ERUPTION || $record->fronts === []) {
            return null;
        }

        $latitude = 0.0;
        foreach ($catalog->record($record->id)?->cmeAnalyses ?? [] as $analysis) {
            if (! is_null($analysis->latitude) && ($analysis->isMostAccurate || $latitude === 0.0)) {
                $latitude = (float) $analysis->latitude;
            }
        }

        return Engine::launchOf($record->fronts[0], $latitude);
    }
}
