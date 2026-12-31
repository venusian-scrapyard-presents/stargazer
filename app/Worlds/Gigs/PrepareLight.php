<?php

namespace App\Worlds\Gigs;

use App\Worlds\Light;
use App\Worlds\RawLight;
use Voyager\Contracts\IOPools\WorkerPools\ShouldPool;

/**
 * A star's light as TESS recorded it, made ready to be measured by a worker: averaged to ten
 * minutes, its slow drift taken out, and kept as the app reads it. The download is deleted.
 */
final readonly class PrepareLight implements ShouldPool
{
    /** @param float $days the days between dips, as they are published */
    public function __construct(
        public string $from,
        public string $to,
        public float $days,
        public float $windowHours,
    ) {}

    /** @return bool whether the dips stand out enough to be told by eye */
    public function handle(): bool
    {
        $light = RawLight::read((string) file_get_contents($this->from))->ready();
        $start = $light->deepestStart($this->days, $this->windowHours);

        // Whole or not at all: a file that is there is one that can be read.
        $light->write("{$this->to}.part", $start);
        rename("{$this->to}.part", $this->to);
        unlink($this->from);

        return $light->stands($this->days, $start, $this->windowHours) >= (float) config('worlds.measurable.stands_out');
    }
}
