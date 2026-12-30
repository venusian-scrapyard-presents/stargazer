<?php

namespace App\Apod;

/**
 * What the archive shows: every day, the liked days, or the days whose story opened. Each
 * case's value is its place in the archive's segmented control.
 */
enum ArchiveFilter: int
{
    case ALL = 0;
    case FAVORITES = 1;
    case DISCOVERED = 2;

    public function label(): string
    {
        return match ($this) {
            self::ALL => 'All',
            self::FAVORITES => 'Favorites',
            self::DISCOVERED => 'Discovered',
        };
    }

    /** @return list<string> every filter's label, in the control's order */
    public static function labels(): array
    {
        return array_map(static fn (self $filter): string => $filter->label(), self::cases());
    }
}
