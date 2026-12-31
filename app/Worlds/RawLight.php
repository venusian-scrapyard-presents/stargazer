<?php

namespace App\Worlds;

use RuntimeException;
use ProjectSaturnStudios\Stargazer\MAST\FitsTable;

/** A star's light as TESS recorded it: the moment of each good reading in days, and how many electrons it counted a second. */
final readonly class RawLight
{
    /**
     * @param list<float> $moments in order
     * @param list<float> $counts one for each moment
     */
    public function __construct(public array $moments, public array $counts) {}

    /** The readings of a file from MAST that TESS found no fault with. */
    public static function read(string $fits): self
    {
        $table = FitsTable::read($fits);
        [$times, $fluxes, $faults] = [$table->column('TIME'), $table->column('PDCSAP_FLUX'), $table->column('QUALITY')];

        [$moments, $counts] = [[], []];
        foreach ($times as $i => $time) {
            if ($faults[$i] === 0 && ! is_nan($time) && ! is_nan($fluxes[$i])) {
                [$moments[], $counts[]] = [$time, $fluxes[$i]];
            }
        }

        return new self($moments, $counts);
    }

    /**
     * Averaged to $minutes, and each reading put as a percentage off the star's usual brightness
     * over the day around it, so a star that slowly brightens or dims is flat but for its dips.
     */
    public function ready(int $minutes = 10): Light
    {
        if (count($this->moments) < 100) {
            throw new RuntimeException('There is not enough light here to measure.');
        }

        $binned = [];
        foreach ($this->moments as $i => $moment) {
            $binned[(int) (($moment - $this->moments[0]) * 1440 / $minutes)][] = $this->counts[$i];
        }
        $means = array_map(static fn (array $some): float => array_sum($some) / count($some), $binned);
        $bins = array_keys($means);

        [$half, $first, $last, $moments, $percents] = [intdiv(720, $minutes), 0, 0, [], []];
        $levels = array_values($means);
        foreach ($bins as $i => $bin) {
            while ($bins[$first] < $bin - $half) {
                $first++;
            }
            while ($last < count($bins) && $bins[$last] <= $bin + $half) {
                $last++;
            }
            // Above the middle of the day's readings: the dips in it do not pull the usual level down.
            $around = array_slice($levels, $first, $last - $first);
            sort($around);
            $usual = $around[(int) (count($around) * 0.6)];
            [$moments[], $percents[]] = [$bin * $minutes / 1440, round(($levels[$i] / $usual - 1) * 100, 3)];
        }

        return new Light($moments, $percents);
    }
}
