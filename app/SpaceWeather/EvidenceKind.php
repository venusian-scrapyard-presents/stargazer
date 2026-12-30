<?php

namespace App\SpaceWeather;

/** What a record of DONKI's catalog is. */
enum EvidenceKind: string
{
    case FLARE = 'flare';
    case ERUPTION = 'eruption';
    case RUN = 'run';
    case SHOCK = 'shock';
    case STORM = 'storm';
    case PARTICLES = 'particles';
    case BELTS = 'belts';
    case CROSSING = 'crossing';
    case STREAM = 'stream';
    case NOTICE = 'notice';

    /** Not a record of DONKI's: a stretch of days taken together, to play all of it at once. */
    case PERIOD = 'period';

    public function label(): string
    {
        return match ($this) {
            self::FLARE => 'Solar flare',
            self::ERUPTION => 'Coronal mass ejection',
            self::RUN => 'Model run',
            self::SHOCK => 'Interplanetary shock',
            self::STORM => 'Geomagnetic storm',
            self::PARTICLES => 'Solar energetic particles',
            self::BELTS => 'Radiation belt enhancement',
            self::CROSSING => 'Magnetopause crossing',
            self::STREAM => 'High speed stream',
            self::NOTICE => 'Forecasters\' notice',
            self::PERIOD => 'These days',
        };
    }

    /** Whether it happened at the Sun, on the way, or at Earth: how the activity list groups what it holds. */
    public function place(): string
    {
        return match ($this) {
            self::FLARE, self::ERUPTION => 'sun',
            self::RUN, self::NOTICE, self::PERIOD => 'forecast',
            default => 'earth',
        };
    }

    /** The colour its mark is drawn in, by name in config/colors.php. */
    public function colour(): string
    {
        return match ($this) {
            self::FLARE => 'sun',
            self::ERUPTION => 'caution',
            self::STORM, self::PARTICLES => 'danger',
            self::RUN, self::NOTICE, self::PERIOD => 'text-tertiary',
            default => 'earth',
        };
    }
}
