<?php

namespace App\SpaceWeather\Simulator;

/**
 * What an eruption carries to Earth besides its speed, and what that does there. An eruption's
 * magnetic field and density at Earth are not in DONKI and cannot be known from the Sun, so they
 * are a run's settings. Two published relations turn them into events:
 *
 * - Kp, by Newell et al. (2008): Kp = 0.05 + 2.244e-4 dΦ/dt + 2.844e-6 √n v², where
 *   dΦ/dt = v^(4/3) B^(2/3) sin^(8/3)(θ/2) is the rate the solar wind opens Earth's magnetic field
 *   (Newell et al. 2007), v in km/s, B in nT, n per cm³ and θ the field's clock angle.
 * - The magnetopause's distance toward the Sun, by Shue et al. (1998):
 *   r0 = (10.22 + 1.29 tanh(0.184 (Bz + 8.14))) P^(-1/6.6) Earth radii, P the wind's dynamic
 *   pressure in nPa. It was fitted for pressures to 8.5 nPa and reads too far out when pressed
 *   harder than that, so a crossing it gives is one the real shield would also have had.
 */
final readonly class Effects
{
    /**
     * @param float $field the magnetic field's strength at Earth, in nanotesla
     * @param float $tilt the field's clock angle in degrees: 0 points north with Earth's own, 180 south against it
     * @param float $density protons per cubic centimetre at Earth
     * @param ?string $flare the class of the flare the eruption left with, "M5" or "X1.0"; null for none
     */
    public function __construct(
        public float $field,
        public float $tilt,
        public float $density,
        public ?string $flare = null,
    ) {}

    /** Kp for a wind arriving at $speed kilometres a second, kept to the scale's 0 to 9. */
    public function kp(float $speed): float
    {
        $opening = $speed ** (4 / 3) * $this->field ** (2 / 3) * abs(sin(deg2rad($this->tilt) / 2)) ** (8 / 3);

        return max(0.0, min(9.0, 0.05 + 2.244e-4 * $opening + 2.844e-6 * sqrt($this->density) * $speed ** 2));
    }

    /** How far toward the Sun Earth's magnetic shield reaches under a wind of $speed, in Earth radii. */
    public function standoff(float $speed): float
    {
        $pressure = 1.6726e-6 * $this->density * $speed ** 2;
        $northward = $this->field * cos(deg2rad($this->tilt));

        return (10.22 + 1.29 * tanh(0.184 * ($northward + 8.14))) * $pressure ** (-1 / 6.6);
    }

    /** NOAA's storm level for a Kp: 5 is G1, 6 G2, 7 G3, 8 G4, 9 G5; null below a storm. */
    public static function storm(float $kp): ?string
    {
        return $kp < 5.0 ? null : 'G'.min(5, (int) floor($kp) - 4);
    }

    /** The orbit of the geostationary satellites, in Earth radii from Earth's centre. */
    public static function geostationary(): float
    {
        return 6.6;
    }
}
