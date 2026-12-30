<?php

namespace App\SpaceWeather;

/** What the Sun has in store for Earth, in one word. */
enum Outlook: string
{
    /** Nothing is on its way and nothing is happening. */
    case QUIET = 'quiet';

    /** Something is on its way, or a system is affected, short of a storm. */
    case WATCH = 'watch';

    /** A geomagnetic storm is under way or forecast. */
    case STORM = 'storm';

    public function label(): string
    {
        return match ($this) {
            self::QUIET => 'QUIET',
            self::WATCH => 'WATCH',
            self::STORM => 'STORM',
        };
    }
}
