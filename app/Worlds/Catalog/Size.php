<?php

namespace App\Worlds\Catalog;

/** How large what crosses the star is, by its published size or the first estimate. */
enum Size: int
{
    case ANY = 0;
    case ROCKY = 1;
    case MIDDLING = 2;
    case GIANT = 3;
    case LARGER = 4;

    public function label(): string
    {
        return match ($this) {
            self::ANY => 'Any Size',
            self::ROCKY => 'Like Earth',
            self::MIDDLING => 'Up to Neptune',
            self::GIANT => 'Like Jupiter',
            self::LARGER => 'Larger Still',
        };
    }

    /** @return ?array{float, float} from and up to, in Earths */
    public function between(): ?array
    {
        return match ($this) {
            self::ANY => null,
            self::ROCKY => [0.0, 1.8],
            self::MIDDLING => [1.8, 6.0],
            self::GIANT => [6.0, 22.0],
            self::LARGER => [22.0, INF],
        };
    }

    /** @return list<string> */
    public static function labels(): array
    {
        return array_map(static fn (self $size): string => $size->label(), self::cases());
    }
}
