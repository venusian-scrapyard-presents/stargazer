<?php

namespace App\Earth;

use DateTimeImmutable;

/**
 * One of EPIC's pictures of the whole sunlit Earth: when it was taken, the place on Earth at the
 * middle of the disc, and how much of the picture the disc fills. EPIC's pictures have north up
 * and the camera is a million miles off, so a place falls on the disc as on a globe seen from
 * far away, straight on.
 */
final readonly class DiscView
{
    /**
     * @param string $name EPIC's name for the picture: "epic_1b_20261221223540"
     * @param float $radius the disc's radius as a part of the picture's width
     */
    public function __construct(
        public string $name,
        public DateTimeImmutable $at,
        public float $longitude,
        public float $latitude,
        public float $radius,
        public string $address,
    ) {}

    /**
     * The disc's radius as a part of the picture's width, for a camera $kilometres from Earth's
     * centre whose picture is $field degrees across.
     */
    public static function radiusFrom(float $kilometres, float $field): float
    {
        return rad2deg(asin(min(1.0, 6378.137 / max(6378.137, $kilometres)))) / $field;
    }

    /**
     * Where a place falls in the picture drawn $size points square, from its top left; null when
     * the place is on the far side of Earth.
     *
     * @return array{float, float}|null
     */
    public function place(float $longitude, float $latitude, float $size): ?array
    {
        [$phi, $phi0, $around] = [deg2rad($latitude), deg2rad($this->latitude), deg2rad($longitude - $this->longitude)];

        if (sin($phi0) * sin($phi) + cos($phi0) * cos($phi) * cos($around) <= 0.0) {
            return null;
        }

        $radius = $this->radius * $size;

        return [
            $size / 2 + $radius * cos($phi) * sin($around),
            $size / 2 - $radius * (cos($phi0) * sin($phi) - sin($phi0) * cos($phi) * cos($around)),
        ];
    }

    /** How far round the globe $longitude is from the middle of the disc, in degrees, 0 to 180. */
    public function turnedFrom(float $longitude): float
    {
        $apart = fmod(abs($longitude - $this->longitude), 360.0);

        return $apart > 180.0 ? 360.0 - $apart : $apart;
    }
}
