<?php

namespace App\Worlds\Gigs;

use App\Worlds\Star;
use App\Worlds\Sizes;
use Voyager\Contracts\IOPools\WorkerPools\ShouldPool;

/** Every size a star's light allows, worked out in a worker: thousands of planets against its dots. */
final readonly class MeasureSizes implements ShouldPool
{
    /** @param list<array{float, float}> $dots Beat::$dots */
    public function __construct(
        public Star $star,
        public float $days,
        public array $dots,
    ) {}

    public function handle(): Sizes
    {
        return Sizes::measure($this->star, $this->days, $this->dots);
    }
}
