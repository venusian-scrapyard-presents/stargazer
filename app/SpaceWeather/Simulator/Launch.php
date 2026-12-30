<?php

namespace App\SpaceWeather\Simulator;

use DateTimeImmutable;

/**
 * One eruption as the engine is given it: where it is headed, how wide and how fast, at the
 * moment it crosses 21.5 solar radii. Longitude is counted from the line from the Sun to Earth,
 * west positive, and latitude from the plane of Earth's orbit, north positive, both in degrees,
 * as DONKI gives them.
 */
final readonly class Launch
{
    public function __construct(
        public string $id,
        public DateTimeImmutable $leftAt,
        public float $longitude,
        public float $latitude,
        public float $halfAngle,
        public float $speed,
    ) {}

    /** The same eruption with some of its values changed, for a run that asks "what if". */
    public function with(?float $longitude = null, ?float $latitude = null, ?float $halfAngle = null, ?float $speed = null): self
    {
        return new self($this->id, $this->leftAt, $longitude ?? $this->longitude, $latitude ?? $this->latitude, $halfAngle ?? $this->halfAngle, $speed ?? $this->speed);
    }
}
