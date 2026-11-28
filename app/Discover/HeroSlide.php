<?php

namespace App\Discover;

/**
 * One slide of the Discover hero: its copy, the picture behind it (a file, or null for the
 * card's plain background), and the APOD day a click opens (Y-m-d), null when there is none.
 * That day is the newest one, not always the picture's.
 */
final readonly class HeroSlide
{
    public function __construct(
        public string $label,
        public string $title,
        public string $subtitle,
        public ?string $image = null,
        public ?string $opens = null,
    ) {}
}
