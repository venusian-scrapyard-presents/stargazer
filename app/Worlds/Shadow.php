<?php

namespace App\Worlds;

/**
 * The shadow a planet casts as it crosses its star. Its size and its path are the person's to set;
 * how fast it goes is not: the star's gravity and the length of the orbit set that.
 */
final readonly class Shadow
{
    /**
     * @param float $size in Earths across
     * @param float $path how far from the star's middle it crosses: 0 the middle, 1 the edge
     * @param float $days the days between crossings
     * @param float $gravity what the orbit's size is taken to be of what the star's mass and radius say
     */
    public function __construct(
        public Star $star,
        public float $size,
        public float $path,
        public float $days,
        public float $gravity = 1.0,
    ) {}

    /** The shadow of what astronomers have published, on the path that takes as long to cross as they found. */
    public static function published(Star $star): self
    {
        $published = $star->published;
        $days = $published->hours / 24;
        $straight = new self($star, $published->size, 0.0, $days);
        $half = $straight->along(($published->crossing ?? 0.0) / 2);

        return new self($star, $published->size, $published->path ?? sqrt(max(0.0, (1 + $straight->width()) ** 2 - $half ** 2)), $days);
    }

    /** The planet's width as a part of its star's. */
    public function width(): float
    {
        return $this->size / $this->star->radiusInEarths();
    }

    /** The orbit's radius, in the star's radii, by Kepler's third law. */
    public function orbit(): float
    {
        return 4.208 * $this->star->mass ** (1 / 3) * $this->days ** (2 / 3) / $this->star->radius * $this->gravity;
    }

    /** How far along its path the planet is $hours from the middle of the crossing, in the star's radii. */
    public function along(float $hours): float
    {
        return $this->orbit() * sin(2 * M_PI * $hours / ($this->days * 24));
    }

    /** How long the crossing takes, in hours; zero for a planet that misses its star. */
    public function hours(): float
    {
        $reach = (1 + $this->width()) ** 2 - $this->path ** 2;

        return $reach <= 0.0 ? 0.0 : asin(min(1.0, sqrt($reach) / $this->orbit())) / M_PI * $this->days * 24;
    }

    /** The light lost $hours from the middle of the crossing, in percent, below zero: averaged as the readings are, over ten minutes. */
    public function light(float $hours): float
    {
        $sum = 0.0;
        foreach (self::moments() as $moment) {
            // Half an orbit on, the planet passes behind its star and hides nothing.
            if (cos(2 * M_PI * ($hours + $moment) / ($this->days * 24)) < 0.0) {
                continue;
            }
            $sum += self::lost(sqrt($this->path ** 2 + $this->along($hours + $moment) ** 2), $this->width());
        }

        return $sum / count(self::moments());
    }

    /** @return list<float> hours either side of a reading's own moment that it was gathered over */
    public static function moments(): array
    {
        return [-0.09, -0.06, -0.03, 0.0, 0.03, 0.06, 0.09];
    }

    /**
     * The light lost with a planet $width of its star across, $away star radii from the star's middle,
     * in percent. A star is dimmer toward its edge, so a planet there hides less of its light.
     */
    public static function lost(float $away, float $width): float
    {
        if ($away >= 1 + $width) {
            return 0.0;
        }

        if ($away <= 1 - $width) {
            $covered = $width ** 2;
        } else {
            $planet = acos(max(-1.0, min(1.0, ($away ** 2 + $width ** 2 - 1) / (2 * $away * $width))));
            $star = acos(max(-1.0, min(1.0, ($away ** 2 + 1 - $width ** 2) / (2 * $away))));
            $kite = sqrt(max(0.0, (-$away + $width + 1) * ($away + $width - 1) * ($away - $width + 1) * ($away + $width + 1)));
            $covered = ($width ** 2 * $planet + $star - $kite / 2) / M_PI;
        }

        $edge = 1 - sqrt(1 - min($away, 0.97) ** 2);

        return -100 * $covered * (1 - 0.24 * $edge - 0.22 * $edge ** 2) / (1 - 0.24 / 3 - 0.22 / 6);
    }
}
