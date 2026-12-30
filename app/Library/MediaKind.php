<?php

namespace App\Library;

use ProjectSaturnStudios\Stargazer\ImageLibrary\Enums\ImageMediaType;

/**
 * What a search looks among, and what My Library shows: every kind NASA's library has, or one.
 * Each case's value is its place in a control that lists them, and what the search route takes
 * as its kind.
 */
enum MediaKind: int
{
    case ALL = 0;
    case IMAGES = 1;
    case VIDEOS = 2;
    case AUDIO = 3;

    /** The kind at $index in a control; every kind for an index no control has. */
    public static function at(int $index): self
    {
        return self::tryFrom($index) ?? self::ALL;
    }

    /**
     * @param string $all what the control calls every kind together
     */
    public function label(string $all = 'All'): string
    {
        return match ($this) {
            self::ALL => $all,
            self::IMAGES => 'Images',
            self::VIDEOS => 'Videos',
            self::AUDIO => 'Audio',
        };
    }

    /** Its entry in config/icons.php. */
    public function icon(): string
    {
        return match ($this) {
            self::ALL => 'search',
            self::IMAGES => 'images',
            self::VIDEOS => 'videos',
            self::AUDIO => 'audio',
        };
    }

    /** NASA's media type for one kind; null for every kind. */
    public function type(): ?ImageMediaType
    {
        return match ($this) {
            self::ALL => null,
            self::IMAGES => ImageMediaType::IMAGE,
            self::VIDEOS => ImageMediaType::VIDEO,
            self::AUDIO => ImageMediaType::AUDIO,
        };
    }

    /** @return list<ImageMediaType> the media types a search for this kind looks among */
    public function types(): array
    {
        return is_null($this->type()) ? ImageMediaType::cases() : [$this->type()];
    }

    /**
     * @param string $all what the control calls every kind together
     * @return list<string> every kind's label, in a control's order
     */
    public static function labels(string $all = 'All'): array
    {
        return array_map(static fn (self $kind): string => $kind->label($all), self::cases());
    }
}
