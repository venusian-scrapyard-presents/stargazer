<?php

namespace App\SpaceWeather;

use DateTimeImmutable;

/**
 * One eruption on its way out from the Sun, as the newest model run that holds it describes it.
 * Its longitude is counted from the line from the Sun to Earth, west positive, in degrees.
 */
final readonly class Front
{
    /**
     * @param DateTimeImmutable $leftAt when it crossed 21.5 solar radii, a tenth of the way to Earth
     * @param float $speed kilometres a second, as measured near the Sun
     * @param ?DateTimeImmutable $arrival when the model has it reach Earth; null when it misses
     * @param list<array{location: string, arrival: ?DateTimeImmutable, glancing: bool}> $targets what else the model has it reach
     */
    public function __construct(
        public string $id,
        public DateTimeImmutable $leftAt,
        public float $longitude,
        public float $halfAngle,
        public float $speed,
        public ?DateTimeImmutable $arrival,
        public bool $glancing,
        public array $targets,
    ) {}

    /** Whether the model has it reach Earth. */
    public function reachesEarth(): bool
    {
        return ! is_null($this->arrival);
    }

    /**
     * How far from the Sun its leading edge is at $at, in astronomical units; null before it left.
     * One that reaches Earth keeps the pace that gets it there when the model says; any other
     * keeps the speed it was measured at.
     */
    public function distance(DateTimeImmutable $at): ?float
    {
        $seconds = $at->getTimestamp() - $this->leftAt->getTimestamp();
        if ($seconds < 0) {
            return null;
        }

        return self::startAu() + $this->pace() * $seconds;
    }

    /** How fast its leading edge moves out, in astronomical units a second. */
    public function pace(): float
    {
        $crossing = is_null($this->arrival) ? 0 : $this->arrival->getTimestamp() - $this->leftAt->getTimestamp();

        return $crossing > 0 ? (1.0 - self::startAu()) / $crossing : $this->speed / self::kilometresInAu();
    }

    /** 21.5 solar radii, in astronomical units. */
    public static function startAu(): float
    {
        return 21.5 * 695_700.0 / self::kilometresInAu();
    }

    public static function kilometresInAu(): float
    {
        return 149_597_870.7;
    }
}
