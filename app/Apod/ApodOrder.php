<?php

namespace App\Apod;

/**
 * How the archive's Favorites can be ordered.
 */
enum ApodOrder: string
{
    case LIKED = 'liked';
    case NEWEST = 'newest';
    case OLDEST = 'oldest';

    public function label(): string
    {
        return match ($this) {
            self::LIKED => 'Recently Liked',
            self::NEWEST => 'Newest Posts',
            self::OLDEST => 'Oldest Posts',
        };
    }

    /** @return list<string> every order's label, in the order a dropdown lists them */
    public static function labels(): array
    {
        return array_map(static fn (self $order): string => $order->label(), self::cases());
    }
}
