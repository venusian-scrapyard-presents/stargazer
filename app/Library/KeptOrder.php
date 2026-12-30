<?php

namespace App\Library;

/**
 * How My Library orders what it shows. The cases are in the order the page's dropdown lists
 * them.
 */
enum KeptOrder: string
{
    case ADDED = 'added';
    case NEWEST = 'newest';
    case OLDEST = 'oldest';

    public function label(): string
    {
        return match ($this) {
            self::ADDED => 'Recently Added',
            self::NEWEST => 'Newest',
            self::OLDEST => 'Oldest',
        };
    }

    /** @return list<string> every order's label, in the dropdown's order */
    public static function labels(): array
    {
        return array_map(static fn (self $order): string => $order->label(), self::cases());
    }
}
