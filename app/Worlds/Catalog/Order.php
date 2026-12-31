<?php

namespace App\Worlds\Catalog;

/** What the catalog lists first. */
enum Order: int
{
    case UPDATED = 0;
    case BRIGHTEST = 1;
    case NEAREST = 2;
    case SMALLEST = 3;
    case LARGEST = 4;
    case QUICKEST = 5;

    public function label(): string
    {
        return match ($this) {
            self::UPDATED => 'Recently Updated',
            self::BRIGHTEST => 'Brightest',
            self::NEAREST => 'Nearest',
            self::SMALLEST => 'Smallest',
            self::LARGEST => 'Largest',
            self::QUICKEST => 'Quickest',
        };
    }

    /** @return array{string, string} the column, and which way */
    public function by(): array
    {
        return match ($this) {
            self::UPDATED => ['updated', 'desc'],
            // A brighter star has a smaller number.
            self::BRIGHTEST => ['brightness', 'asc'],
            self::NEAREST => ['light_years', 'asc'],
            self::SMALLEST => ['size', 'asc'],
            self::LARGEST => ['size', 'desc'],
            self::QUICKEST => ['hours', 'asc'],
        };
    }

    /** @return list<string> */
    public static function labels(): array
    {
        return array_map(static fn (self $order): string => $order->label(), self::cases());
    }
}
