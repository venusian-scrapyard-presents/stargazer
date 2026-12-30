<?php

namespace App\SpaceWeather;

use DateTimeImmutable;

/**
 * The inner planets, placed by their mean orbits (JPL's approximate elements for 1800 to 2050,
 * good to about a degree). Each is placed in the plane of Earth's orbit.
 */
enum Planet: string
{
    case MERCURY = 'Mercury';
    case VENUS = 'Venus';
    case EARTH = 'Earth';
    case MARS = 'Mars';

    /**
     * Where the planet is at $at: its distance from the Sun in astronomical units, and its
     * longitude around the Sun in degrees, counted the way the planets go round.
     *
     * @return array{float, float}
     */
    public function place(DateTimeImmutable $at): array
    {
        [$a, $e, $l0, $lRate, $p0, $pRate] = $this->elements();
        $centuries = ($at->getTimestamp() - 946_728_000) / (36_525 * 86_400);

        $perihelion = $p0 + $pRate * $centuries;
        $mean = deg2rad(fmod($l0 + $lRate * $centuries - $perihelion, 360.0));

        // Kepler's equation, by Newton's method: five rounds settle it for these orbits.
        $eccentric = $mean;
        for ($round = 0; $round < 5; $round++) {
            $eccentric -= ($eccentric - $e * sin($eccentric) - $mean) / (1 - $e * cos($eccentric));
        }

        $true = 2 * atan2(sqrt(1 + $e) * sin($eccentric / 2), sqrt(1 - $e) * cos($eccentric / 2));
        $longitude = fmod(rad2deg($true) + $perihelion, 360.0);

        return [$a * (1 - $e * cos($eccentric)), $longitude < 0 ? $longitude + 360.0 : $longitude];
    }

    /**
     * Where the planet is at $at as seen from above the Sun's north pole with Earth held still:
     * its distance, and its longitude counted from the line from the Sun to Earth, west positive.
     * DONKI gives an eruption's direction the same way.
     *
     * @return array{float, float}
     */
    public function fromEarthLine(DateTimeImmutable $at): array
    {
        [$distance, $longitude] = $this->place($at);
        [, $earth] = self::EARTH->place($at);

        $from = fmod($longitude - $earth + 540.0, 360.0) - 180.0;

        return [$distance, $from];
    }

    /** The mean distance from the Sun, in astronomical units. */
    public function orbit(): float
    {
        return $this->elements()[0];
    }

    /**
     * Semi-major axis (au), eccentricity, mean longitude and its rate (degrees, degrees a century),
     * longitude of perihelion and its rate, at J2000.
     *
     * @return array{float, float, float, float, float, float}
     */
    private function elements(): array
    {
        return match ($this) {
            self::MERCURY => [0.38709927, 0.20563593, 252.25032350, 149472.67411175, 77.45779628, 0.16047689],
            self::VENUS => [0.72333566, 0.00677672, 181.97909950, 58517.81538729, 131.60246718, 0.00268329],
            self::EARTH => [1.00000261, 0.01671123, 100.46457166, 35999.37244981, 102.93768193, 0.32327364],
            self::MARS => [1.52371034, 0.09339410, -4.55343205, 19140.30268499, -23.94362959, 0.44441088],
        };
    }
}
