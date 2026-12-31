<?php

namespace App\Worlds;

/**
 * How often something crosses a star: the days between crossings and the moment of one, found
 * from two dips somebody marked. 'between' is how many crossings lie from one mark to the next:
 * more than one when dips between them were passed over. A beat holds when the dips it predicts
 * are there all through the light.
 */
final readonly class Beat
{
    /** @param list<array{float, float}> $dots every crossing laid on top of each other (Light::fold()) */
    public function __construct(
        public float $days,
        public float $start,
        public int $between,
        public bool $holds,
        public array $dots,
    ) {}

    /**
     * The beat two marked dips mean: near the days between them, the one whose crossings have the
     * deepest light. Hundreds of beats are tried against every reading, so this is for a worker.
     */
    public static function find(Light $light, float $first, float $second, float $window): self
    {
        $gap = abs($second - $first);
        $width = $window > 2.0 ? 0.025 : 0.008;
        $deepest = [0.0, $gap, $first];

        // Near the gap first, then finely round the best of those.
        foreach ([[$gap * 0.0004, 112, 0.007, 2], [$gap * 0.00005, 8, 0.002, 6]] as [$step, $steps, $shift, $shifts]) {
            [, $about, $from] = $deepest;
            for ($i = -$steps; $i <= $steps; $i++) {
                for ($j = -$shifts; $j <= $shifts; $j++) {
                    $depth = self::depth($light, $about + $i * $step, $from + $j * $shift, $width);
                    if ($depth < $deepest[0]) {
                        $deepest = [$depth, $about + $i * $step, $from + $j * $shift];
                    }
                }
            }
        }
        [$depth, $days, $start] = $deepest;

        $between = 1;
        foreach ([2, 3, 4] as $parts) {
            $all = array_map(static fn (int $part): float => self::depth($light, $days, $start + $days * $part / $parts, $width), range(1, $parts - 1));
            if ($depth < 0.0 && max($all) < $depth * 0.55) {
                $between = $parts;
            }
        }

        $holds = $between === 1 && $depth < -1.3 * $light->scatter();
        if ($holds) {
            $start = self::centered($light, $days, $start, $window, $depth);
        }

        return new self($days, $start, $between, $holds, $light->fold($days, $start, $window));
    }

    public function hours(): float
    {
        return $this->days * 24;
    }

    /** The mean light $width days either side of every crossing. */
    private static function depth(Light $light, float $days, float $start, float $width): float
    {
        [$sum, $count] = [0.0, 0];
        foreach ($light->moments as $i => $day) {
            $laps = ($day - $start) / $days;
            if (abs($laps - round($laps)) * $days < $width) {
                $sum += $light->percents[$i];
                $count++;
            }
        }

        return $count === 0 ? 0.0 : $sum / $count;
    }

    /** The start moved so that the dip is as long before its middle as after it. */
    private static function centered(Light $light, float $days, float $start, float $window, float $depth): float
    {
        for ($i = 0; $i < 3; $i++) {
            $low = array_values(array_filter(
                $light->fold($days, $start, $window),
                static fn (array $dot): bool => $dot[1] < $depth * 0.4 && abs($dot[0]) < $window * 0.8,
            ));
            if ($low === []) {
                break;
            }
            $start += ($low[0][0] + $low[count($low) - 1][0]) / 2 / 24;
        }

        return $start;
    }
}
