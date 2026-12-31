<?php

namespace App\Worlds;

/**
 * A star's light over some weeks: each reading's moment, in days from the first, and how far the
 * light was from its usual brightness, in percent (a dip is below zero). The two are flat lists, not
 * pairs: thousands of small arrays would have PHP's collector walk them whenever they are read.
 */
final readonly class Light
{
    /**
     * @param list<float> $moments in order
     * @param list<float> $percents one for each moment
     * @param ?float $start the moment of a dip, where the light was read for a published orbit
     */
    public function __construct(public array $moments, public array $percents, public ?float $start = null) {}

    public static function read(string $path): self
    {
        $kept = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $day = $kept['bin_minutes'] / 1440;

        return new self(
            array_map(static fn (array $point): float => $point[0] * $day, $kept['points']),
            array_map(static fn (array $point): float => (float) $point[1], $kept['points']),
            $kept['start'] ?? null,
        );
    }

    /** Kept as read() reads it, with the moment of a dip. */
    public function write(string $path, float $start): void
    {
        file_put_contents($path, json_encode([
            'bin_minutes' => 10,
            'start' => round($start, 4),
            'points' => array_map(static fn (float $moment, float $percent): array => [(int) round($moment * 144), $percent], $this->moments, $this->percents),
        ], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }

    /** The moment in the first orbit of $days that the deepest dips repeat from. */
    public function deepestStart(float $days, float $windowHours): float
    {
        $width = self::narrow($windowHours) * 1.5;
        $slots = max(1, (int) ceil($days / ($width / 2)));
        [$sums, $counts] = [array_fill(0, $slots, 0.0), array_fill(0, $slots, 0)];
        foreach ($this->moments as $i => $moment) {
            $slot = (int) (fmod($moment, $days) / $days * $slots);
            $sums[$slot] += $this->percents[$i];
            $counts[$slot]++;
        }

        // The deepest run of four slots, which goes round from the end of the orbit to its beginning.
        [$deepest, $at] = [INF, 0];
        for ($slot = 0; $slot < $slots; $slot++) {
            [$sum, $count] = [0.0, 0];
            for ($i = 0; $i < 4; $i++) {
                $sum += $sums[($slot + $i) % $slots];
                $count += $counts[($slot + $i) % $slots];
            }
            if ($count > 0 && $sum / $count < $deepest) {
                [$deepest, $at] = [$sum / $count, $slot];
            }
        }

        return fmod(($at + 2) / $slots * $days, $days);
    }

    /** How far the dips go below the light's scatter: 1 is no more than it, and 3 is plain to see. */
    public function stands(float $days, float $start, float $windowHours): float
    {
        $dip = array_filter($this->percents, fn (int $i): bool => abs(self::since($this->moments[$i], $days, $start)) < self::narrow($windowHours), ARRAY_FILTER_USE_KEY);

        return $dip === [] || $this->scatter() <= 0.0 ? 0.0 : -array_sum($dip) / count($dip) / $this->scatter();
    }

    /** How many days either side of a moment belong to one dip: less for a planet that is quick across. */
    public static function narrow(float $windowHours): float
    {
        return $windowHours > 2.0 ? 0.02 : 0.008;
    }

    /** How many days the readings span. */
    public function days(): float
    {
        return $this->moments === [] ? 0.0 : $this->moments[count($this->moments) - 1];
    }

    /** The lowest reading. */
    public function lowest(): float
    {
        return $this->percents === [] ? 0.0 : min($this->percents);
    }

    /** How far a reading usually is from the star's usual brightness when nothing crosses. */
    public function scatter(): float
    {
        $away = array_map(abs(...), $this->percents);
        sort($away);

        return $away === [] ? 0.0 : $away[intdiv(count($away), 2)] * 1.5;
    }

    /** The middle of the deepest dip within $reach days of $day: what a click near a dip means. */
    public function dipNear(float $day, float $reach, float $width): float
    {
        $near = array_filter($this->moments, static fn (float $moment): bool => abs($moment - $day) <= $reach + $width);
        [$deepest, $at] = [null, $day];
        foreach ($near as $moment) {
            if (abs($moment - $day) > $reach) {
                continue;
            }
            $within = array_intersect_key($this->percents, array_filter($near, static fn (float $other): bool => abs($other - $moment) < $width));
            $mean = array_sum($within) / count($within);
            if (is_null($deepest) || $mean < $deepest) {
                [$deepest, $at] = [$mean, $moment];
            }
        }

        return $at;
    }

    /**
     * Every crossing laid on top of each other: the readings within $window hours of a crossing, by
     * how far from it they are, averaged into dots, with the light either side brought to zero.
     *
     * @return list<array{float, float}> hours from the middle of the crossing, and percent
     */
    public function fold(float $period, float $start, float $window): array
    {
        $width = $window > 2.0 ? 0.1 : 0.05;
        $dots = [];
        foreach ($this->moments as $i => $day) {
            $hours = self::since($day, $period, $start) * 24;
            if (abs($hours) <= $window) {
                $dots[(int) round($hours / $width)][] = $this->percents[$i];
            }
        }
        ksort($dots);

        $folded = [];
        foreach ($dots as $at => $percents) {
            sort($percents);
            $folded[] = [$at * $width, $percents[intdiv(count($percents), 2)]];
        }

        $outside = array_column(array_filter($folded, static fn (array $dot): bool => abs($dot[0]) > $window * 0.7), 1);
        $usual = $outside === [] ? 0.0 : array_sum($outside) / count($outside);

        return array_map(static fn (array $dot): array => [$dot[0], $dot[1] - $usual], $folded);
    }

    /** The moment of the lowest reading from day $from until day $until. */
    public function lowestMoment(float $from, float $until): float
    {
        $within = array_filter($this->moments, static fn (float $moment): bool => $moment >= $from && $moment < $until);
        $percents = array_intersect_key($this->percents, $within);

        return $within === [] ? $from : $this->moments[array_search(min($percents), $percents, true)];
    }

    /** The first day of the $span days with the most light in them: TESS stops looking now and then. */
    public function fullest(float $span): float
    {
        [$most, $best, $last, $count] = [0, 0.0, 0, count($this->moments)];
        foreach ($this->moments as $first => $day) {
            while ($last < $count && $this->moments[$last] <= $day + $span) {
                $last++;
            }
            if ($last - $first > $most) {
                [$most, $best] = [$last - $first, $day];
            }
        }

        return min($best, max(0.0, $this->days() - $span));
    }

    /** Days from the nearest crossing: below zero before it. */
    public static function since(float $day, float $period, float $start): float
    {
        $laps = ($day - $start) / $period;

        return ($laps - round($laps)) * $period;
    }
}
