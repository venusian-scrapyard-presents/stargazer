<?php

namespace App\SpaceWeather\Simulator;

/**
 * What an eruption travels through: the solar wind's speed and how hard it drags. These are the
 * two constants of the drag-based model (Vršnak et al. 2013), which holds from about 20 solar
 * radii outward.
 */
final readonly class Conditions
{
    /**
     * @param float $wind the solar wind's speed, in kilometres a second
     * @param float $drag the drag parameter, per kilometre
     */
    public function __construct(
        public float $wind,
        public float $drag,
    ) {}

    /** The conditions config/space-weather.php sets for a run that names none. */
    public static function usual(): self
    {
        return new self((float) config('space-weather.simulator.wind'), (float) config('space-weather.simulator.drag'));
    }
}
