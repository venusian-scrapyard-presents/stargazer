<?php

namespace App\Worlds;

/**
 * What astronomers have of what crosses a star: its size in Earths, its orbit in hours, how far from
 * the star's middle it crosses, and the year it was announced, where those are known; how long it
 * takes to cross, in hours; what it was settled as, null for one nobody has settled, whose size is
 * then a first estimate; and the day the archive last changed any of it.
 */
final readonly class Published
{
    public function __construct(
        public float $size,
        public float $hours,
        public ?float $path = null,
        public ?int $year = null,
        public ?Outcome $outcome = null,
        public ?float $crossing = null,
        public ?string $updated = null,
    ) {}
}
