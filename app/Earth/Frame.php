<?php

namespace App\Earth;

/**
 * A rectangle of Earth in degrees, as a picture shows it: longitude across, latitude up, every
 * degree the same size. It never crosses the 180th meridian or a pole: a frame that would is
 * slid back to stop at it.
 */
final readonly class Frame
{
    public function __construct(
        public float $west,
        public float $south,
        public float $east,
        public float $north,
    ) {}

    /**
     * The frame $span degrees of latitude tall and $shape times as wide, with $longitude and
     * $latitude at its middle, or as near its middle as the map's edges allow.
     */
    public static function around(float $longitude, float $latitude, float $span, float $shape): self
    {
        $tall = min(180.0, max(0.1, $span));
        $wide = min(360.0, $tall * $shape);
        // No wider than the map: a frame that hit that is made shorter to keep its shape.
        $tall = min($tall, $wide / $shape);

        $south = max(-90.0, min(90.0 - $tall, $latitude - $tall / 2));
        $west = max(-180.0, min(180.0 - $wide, $longitude - $wide / 2));

        return new self($west, $south, $west + $wide, $south + $tall);
    }

    public function width(): float
    {
        return $this->east - $this->west;
    }

    public function height(): float
    {
        return $this->north - $this->south;
    }

    public function holds(float $longitude, float $latitude): bool
    {
        return $longitude >= $this->west && $longitude <= $this->east && $latitude >= $this->south && $latitude <= $this->north;
    }

    /**
     * Where a place falls in a picture of the frame $width by $height, from its top left.
     *
     * @return array{float, float}
     */
    public function place(float $longitude, float $latitude, float $width, float $height): array
    {
        return [
            ($longitude - $this->west) / $this->width() * $width,
            ($this->north - $latitude) / $this->height() * $height,
        ];
    }

    /** Kilometres across the frame at its middle latitude. */
    public function kilometresWide(): float
    {
        return $this->width() * 111.32 * cos(deg2rad(($this->north + $this->south) / 2));
    }

    /** A name for a file of this frame's picture. */
    public function key(): string
    {
        return sprintf('%.3f_%.3f_%.3f_%.3f', $this->west, $this->south, $this->east, $this->north);
    }
}
