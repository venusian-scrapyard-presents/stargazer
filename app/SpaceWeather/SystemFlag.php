<?php

namespace App\SpaceWeather;

/** One thing on Earth that space weather affects, whether it is affected now, and why. */
final readonly class SystemFlag
{
    public function __construct(
        public string $name,
        public bool $flagged,
        public string $reason,
    ) {}
}
