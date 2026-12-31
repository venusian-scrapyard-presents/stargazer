<?php

namespace App\Worlds;

use Closure;

/**
 * Every planet a star's light allows: the least and the most size, in Earths, and the paths they
 * take. It counts the scatter in the light, how well the star's own size is known, and how well
 * its gravity is. 'allowed' is how far a shadow may be from the light and still fit it.
 */
final readonly class Sizes
{
    public function __construct(
        public float $least,
        public float $most,
        public float $leastPath,
        public float $mostPath,
        public float $gravity,
        public float $allowed,
    ) {}

    /**
     * Thousands of planets tried against the dots, the best path found for each size: for a worker.
     *
     * @param list<array{float, float}> $dots Beat::$dots
     */
    public static function measure(Star $star, float $days, array $dots): self
    {
        [$from, $to] = $star->sizes;
        $gravities = [1 - $star->gravitySpread, 1.0, 1 + $star->gravitySpread];

        // How far along the planet is at each dot does not depend on its size or its path: worked out once.
        $along = [];
        foreach ($gravities as $g => $gravity) {
            $shadow = new Shadow($star, 1.0, 0.0, $days, $gravity);
            foreach ($dots as $i => [$hours]) {
                $along[$g][$i] = array_map(static fn (float $moment): float => $shadow->along($hours + $moment) ** 2, Shadow::moments());
            }
        }

        $tried = [];
        for ($i = 0; $i <= 70; $i++) {
            $size = $from * ($to / $from) ** ($i / 70);
            $width = $size / $star->radiusInEarths();
            $best = null;
            foreach ($gravities as $g => $gravity) {
                // Widely spaced paths first, then closely round the best: near the star's edge a hair's breadth decides.
                $off = static fn (float $path): float => self::apart($dots, $along[$g], $path, $width);
                $about = self::nearest($off, range(0.0, 1.28, 0.08));
                $path = self::nearest($off, range(max(0.0, $about - 0.07), $about + 0.07, 0.01));
                if (is_null($best) || $off($path) < $best['off']) {
                    $best = ['off' => $off($path), 'size' => $size, 'path' => $path, 'gravity' => $gravity];
                }
            }
            $tried[] = $best;
        }

        return self::from($tried, $star, count($dots), abs(min(array_column($dots, 1))));
    }

    /**
     * How far the shadow of a planet $width of its star across, crossing at $path, is from the dots.
     *
     * @param list<list<float>> $along for each dot, the squares of how far along the planet is as the reading is gathered
     */
    private static function apart(array $dots, array $along, float $path, float $width): float
    {
        $off = 0.0;
        foreach ($dots as $i => [, $percent]) {
            $sum = 0.0;
            foreach ($along[$i] as $squared) {
                $sum += Shadow::lost(sqrt($path * $path + $squared), $width);
            }
            $off += ($sum / count($along[$i]) - $percent) ** 2;
        }

        return $off;
    }

    /**
     * The one of $paths with the least $off.
     *
     * @param Closure(float): float $off
     * @param list<float> $paths
     */
    private static function nearest(Closure $off, array $paths): float
    {
        $offs = array_map($off, $paths);

        return $paths[array_search(min($offs), $offs, true)];
    }

    /** Whether $shadow fits the light. */
    public function fits(Shadow $shadow, array $dots): bool
    {
        return self::off($shadow, $dots) <= $this->allowed;
    }

    public function holds(float $size): bool
    {
        return $size >= $this->least && $size <= $this->most;
    }

    /** How far $shadow is from the dots, in all. */
    public static function off(Shadow $shadow, array $dots): float
    {
        return array_sum(array_map(static fn (array $dot): float => ($shadow->light($dot[0]) - $dot[1]) ** 2, $dots));
    }

    /**
     * The sizes whose best planet fits the light, widened by what is not known of the star.
     *
     * @param list<array{off: float, size: float, path: float, gravity: float}> $tried the best planet of each size
     */
    public static function from(array $tried, Star $star, int $count, float $depth): self
    {
        $off = min(array_column($tried, 'off'));
        $best = $tried[array_search($off, array_column($tried, 'off'), true)];
        // Nobody is held closer than the dots' own scatter, nor than a hand can set a slider. What fits the
        // light and what the light allows are one thing: a planet that fits is never outside the range.
        $allowed = max($off * (1 + 9 / max(1, $count - 3)), $count * (0.035 * $depth) ** 2);
        $close = array_filter($tried, static fn (array $one): bool => $one['off'] <= $allowed);
        [$sizes, $paths] = [array_column($close, 'size'), array_column($close, 'path')];
        $spread = $best['size'] * $star->radiusSpread;

        return new self(
            least: $best['size'] - hypot($best['size'] - min($sizes), $spread),
            most: $best['size'] + hypot(max($sizes) - $best['size'], $spread),
            leastPath: min($paths),
            mostPath: max($paths),
            gravity: $best['gravity'],
            allowed: $allowed,
        );
    }
}
