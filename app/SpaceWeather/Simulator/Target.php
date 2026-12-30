<?php

namespace App\SpaceWeather\Simulator;

use DateTimeImmutable;
use App\SpaceWeather\Planet;

/**
 * Something an eruption can reach: its name as DONKI writes a location, its distance from the Sun
 * in astronomical units, and its direction in the same frame as a Launch.
 */
final readonly class Target
{
    public function __construct(
        public string $name,
        public float $distance,
        public float $longitude,
        public float $latitude = 0.0,
    ) {}

    /**
     * The inner planets where they are at $at.
     *
     * @return list<self>
     */
    public static function planets(DateTimeImmutable $at): array
    {
        $targets = [];
        foreach (Planet::cases() as $planet) {
            [$distance, $longitude] = $planet->fromEarthLine($at);
            $targets[] = new self($planet->value, $distance, $longitude);
        }

        return $targets;
    }
}
