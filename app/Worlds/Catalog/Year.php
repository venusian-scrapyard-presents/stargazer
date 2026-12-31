<?php

namespace App\Worlds\Catalog;

/** How long what crosses the star takes to come round again. */
enum Year: int
{
    case ANY = 0;
    case HOURS = 1;
    case DAYS = 2;
    case WEEK = 3;
    case LONGER = 4;

    public function label(): string
    {
        return match ($this) {
            self::ANY => 'Any Orbit',
            self::HOURS => 'Under a Day',
            self::DAYS => '1 to 3 Days',
            self::WEEK => '3 to 9 Days',
            self::LONGER => 'Over 9 Days',
        };
    }

    /** @return ?array{float, float} from and up to, in hours */
    public function between(): ?array
    {
        return match ($this) {
            self::ANY => null,
            self::HOURS => [0.0, 24.0],
            self::DAYS => [24.0, 72.0],
            self::WEEK => [72.0, 216.0],
            self::LONGER => [216.0, INF],
        };
    }

    /** @return list<string> */
    public static function labels(): array
    {
        return array_map(static fn (self $year): string => $year->label(), self::cases());
    }
}
