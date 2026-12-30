<?php

namespace App\SpaceWeather\Simulator;

use DateTimeImmutable;

/**
 * An eruption's leading edge reaching a target, as the engine found it.
 */
final readonly class Arrival
{
    /**
     * @param float $speed the leading edge's speed there, in kilometres a second
     * @param float $offAxis degrees between the eruption's heading and the target
     * @param float $headOn 1 when the target is dead ahead, falling to 0 at the eruption's edge
     */
    public function __construct(
        public string $launch,
        public string $target,
        public DateTimeImmutable $at,
        public float $speed,
        public float $offAxis,
        public float $headOn,
    ) {}
}
