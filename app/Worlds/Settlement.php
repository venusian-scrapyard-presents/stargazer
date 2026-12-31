<?php

namespace App\Worlds;

use App\Models\WorldMeasurement;

/** Astronomers have settled a star the user measured: what they found, beside what the user said. */
final readonly class Settlement
{
    public function __construct(public Star $star, public WorldMeasurement $kept) {}

    /** The planet as the user shaped it. */
    public function shadow(): Shadow
    {
        return new Shadow($this->star, $this->kept->size, $this->kept->path, $this->kept->days, $this->kept->allowed()->gravity);
    }

    public function planet(): bool
    {
        return $this->star->published->outcome === Outcome::PLANET;
    }

    /** "You were right. TOI-1373.01 is a planet." */
    public function headline(): string
    {
        $found = $this->star->name.($this->planet() ? ' is a planet.' : ' is not a planet.');

        return match ($this->kept->opinion->agrees($this->star->published->outcome)) {
            true => "You were right. {$found}",
            false => $this->planet() ? "It is one after all. {$found}" : "It fooled you. {$found}",
            null => $found,
        };
    }

    /** The color of how it went: they agree, they do not, or the user could not tell. */
    public function color(): string
    {
        return match ($this->kept->opinion->agrees($this->star->published->outcome)) {
            true => 'calm',
            false => 'caution',
            null => 'text-tertiary',
        };
    }

    /** @return array{array{string, string, string}, array{string, string, string}} what the user said and what astronomers found: a color, the words, and what is behind them */
    public function sides(): array
    {
        $found = match (true) {
            $this->planet() => 'Published at '.Words::earths($this->star->published->size).' Earths.',
            $this->kept->allowed()->least <= (float) config('worlds.largest_planet') => 'Its dip is the size a planet’s would be. It still is not one.',
            default => 'It is often two stars passing, or a neighbor’s light.',
        };

        return [
            [$this->color(), $this->kept->opinion->said(), 'You measured '.Words::range($this->kept->allowed()).' across.'],
            ['calm', $this->planet() ? 'Astronomers: a planet.' : 'Astronomers: not a planet.', $found],
        ];
    }
}
