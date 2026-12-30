<?php

namespace App\Earth;

use DateTimeImmutable;

/** One report of an event: when, where, and how big it was if that was measured. */
final readonly class Sighting
{
    /**
     * @param ?string $unit the magnitude's unit as EONET words it: "kts", "acres", "NM^2"
     */
    public function __construct(
        public DateTimeImmutable $at,
        public float $longitude,
        public float $latitude,
        public ?float $magnitude = null,
        public ?string $unit = null,
    ) {}

    /** The magnitude in words: "65 knots", "939 acres"; null when none was measured. */
    public function measure(): ?string
    {
        if (is_null($this->magnitude)) {
            return null;
        }

        $number = number_format($this->magnitude, fmod($this->magnitude, 1.0) === 0.0 ? 0 : 1);

        return trim($number.' '.match ($this->unit) {
            'kts' => 'knots',
            'NM^2' => 'square nautical miles',
            'mb' => 'millibars',
            null => '',
            default => $this->unit,
        });
    }

    /** "13.6° S, 149.0° W" */
    public function where(): string
    {
        return sprintf(
            '%.1f° %s, %.1f° %s',
            abs($this->latitude), $this->latitude < 0 ? 'S' : 'N',
            abs($this->longitude), $this->longitude < 0 ? 'W' : 'E',
        );
    }
}
