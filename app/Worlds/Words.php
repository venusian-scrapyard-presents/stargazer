<?php

namespace App\Worlds;

/** How Other Worlds says a size, a time and a place on a star. */
final class Words
{
    /** "1.3" for a small planet, "14" for a large one: no more digits than are known. */
    public static function earths(float $size): string
    {
        return number_format($size, $size < 3.0 ? 1 : 0);
    }

    /** "1.2 to 1.4 Earths", or "about 14 Earths" when both ends say the same. */
    public static function range(Sizes $sizes): string
    {
        [$least, $most] = [self::earths($sizes->least), self::earths($sizes->most)];

        return $least === $most ? "about {$least} Earths" : "{$least} to {$most} Earths";
    }

    /** "22.6 hours", "2.79 days". */
    public static function every(float $hours): string
    {
        return $hours >= 48.0 ? number_format($hours / 24, 2).' days' : number_format($hours, 1).' hours';
    }

    /** "31 minutes", "2.2 hours". */
    public static function crossing(float $hours): string
    {
        return $hours < 1.5 ? round($hours * 60).' minutes' : number_format($hours, 1).' hours';
    }

    public static function place(float $path): string
    {
        return match (true) {
            $path < 0.15 => 'the middle',
            $path < 0.5 => 'off center',
            $path < 0.85 => 'near the edge',
            default => 'the very edge',
        };
    }

    /** "The middle to off center": every place the light allows. */
    public static function places(Sizes $sizes): string
    {
        [$least, $most] = [self::place($sizes->leastPath), self::place($sizes->mostPath)];

        return ucfirst($least === $most ? $least : "{$least} to {$most}");
    }
}
