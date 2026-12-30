<?php

namespace App\Discover;

/**
 * One slide of the Discover hero: its copy, how it is laid out, what it shows (a picture's
 * file, or a video's address; neither for the card's plain background), and the APOD day a
 * click opens (Y-m-d), null when there is none. That day is the newest one, not always the
 * one shown.
 */
final readonly class HeroSlide
{
    public function __construct(
        public string $label,
        public string $title,
        public string $subtitle,
        public ?string $image = null,
        public ?string $opens = null,
        public ?string $video = null,
        public HeroTemplate $template = HeroTemplate::FULL,
    ) {}
}
