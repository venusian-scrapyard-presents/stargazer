<?php

namespace App\Worlds\Gigs;

use App\Worlds\Beat;
use App\Worlds\Light;
use Voyager\Contracts\IOPools\WorkerPools\ShouldPool;

/** The beat two marks mean, found in a worker: every reading of the star's light against hundreds of beats. */
final readonly class FindBeat implements ShouldPool
{
    /** @param string $light the file of the star's light, read in the worker so the readings do not travel */
    public function __construct(
        public string $light,
        public float $first,
        public float $second,
        public float $windowHours,
    ) {}

    public function handle(): Beat
    {
        return Beat::find(Light::read($this->light), $this->first, $this->second, $this->windowHours);
    }
}
