<?php

namespace App\Worlds;

/** How a planet's shadow stands against the light, and what to try next. */
enum Verdict
{
    case FITS;
    case TOO_SMALL;
    case TOO_BIG;
    case TOO_LONG;
    case TOO_SOON;
    case NEARLY;

    /** @param list<array{float, float}> $dots Beat::$dots */
    public static function on(Shadow $shadow, array $dots, bool $fits): self
    {
        if ($fits) {
            return self::FITS;
        }

        $window = $shadow->star->windowHours;
        $middle = array_filter($dots, static fn (array $dot): bool => abs($dot[0]) < $window * 0.08);
        $measured = array_sum(array_column($middle, 1));
        $cast = array_sum(array_map(static fn (array $dot): float => $shadow->light($dot[0]), $middle));
        if ($cast > $measured * 0.91) {
            return self::TOO_SMALL;
        }
        if ($cast < $measured * 1.09) {
            return self::TOO_BIG;
        }

        $half = min(array_column($dots, 1)) / 2;
        $longer = count(array_filter($dots, static fn (array $dot): bool => $shadow->light($dot[0]) < $half))
            <=> count(array_filter($dots, static fn (array $dot): bool => $dot[1] < $half));

        return match ($longer) {
            1 => self::TOO_LONG,
            -1 => self::TOO_SOON,
            default => self::NEARLY,
        };
    }

    public function headline(): string
    {
        return match ($this) {
            self::FITS => 'It fits the light.',
            self::TOO_SMALL, self::TOO_BIG => 'Not this planet.',
            default => 'Close.',
        };
    }

    public function advice(bool $settled): string
    {
        return match ($this) {
            self::FITS => $settled ? 'Keep it, then see what the astronomers found.' : 'Keep it, then say what you think it is.',
            self::TOO_SMALL => 'The light drops further than this. The planet blocks too little.',
            self::TOO_BIG => 'It blocks more light than was lost.',
            self::TOO_LONG => 'Your planet takes too long to cross. A path nearer the edge is shorter.',
            self::TOO_SOON => 'Your planet is across too soon. A path nearer the middle is longer.',
            self::NEARLY => 'Nearly there. Small changes now.',
        };
    }

    /** The color it is told in (config/colors.php). */
    public function color(): string
    {
        return match ($this) {
            self::FITS => 'calm',
            self::TOO_SMALL, self::TOO_BIG => 'danger',
            default => 'caution',
        };
    }
}
