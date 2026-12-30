<?php

namespace App\SpaceWeather\Simulator;

use DateTimeImmutable;
use App\SpaceWeather\Front;

/**
 * What a run of the engine found: where each eruption's leading edge was hour by hour, and what
 * it reached.
 */
final readonly class Outcome
{
    /**
     * @param array<string, list<array{int, float, float}>> $tracks by eruption: a time (a timestamp), the leading edge's distance (astronomical units) and its speed (kilometres a second)
     * @param list<Arrival> $arrivals in the order they happened
     */
    public function __construct(
        public Conditions $conditions,
        public array $tracks,
        public array $arrivals,
        public int $steps,
    ) {}

    /** The first time $launch reaches $target, or null when it never does. */
    public function arrival(string $launch, string $target): ?Arrival
    {
        foreach ($this->arrivals as $arrival) {
            if ($arrival->launch === $launch && $arrival->target === $target) {
                return $arrival;
            }
        }

        return null;
    }

    /**
     * How far from the Sun $launch's leading edge is at $at, in astronomical units, between the
     * hours the engine kept; null before it left or after the run ended.
     */
    public function distance(string $launch, DateTimeImmutable $at): ?float
    {
        $moment = $at->getTimestamp();
        $before = null;
        foreach ($this->tracks[$launch] ?? [] as $sample) {
            if ($sample[0] >= $moment) {
                if (is_null($before)) {
                    return $sample[0] === $moment ? $sample[1] : null;
                }

                return $before[1] + ($sample[1] - $before[1]) * ($moment - $before[0]) / ($sample[0] - $before[0]);
            }
            $before = $sample;
        }

        return null;
    }

    /**
     * $launch as the map draws an eruption, with the engine's own arrival at Earth in place of a
     * model run's.
     */
    public function front(Launch $launch): Front
    {
        $earth = $this->arrival($launch->id, 'Earth');
        $targets = [];
        foreach ($this->arrivals as $arrival) {
            if ($arrival->launch === $launch->id) {
                $targets[] = ['location' => $arrival->target, 'arrival' => $arrival->at, 'glancing' => $arrival->headOn < 0.5];
            }
        }

        return new Front($launch->id, $launch->leftAt, $launch->longitude, $launch->halfAngle, $launch->speed, $earth?->at, ! is_null($earth) && $earth->headOn < 0.5, $targets);
    }
}
