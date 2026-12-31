<?php

namespace App\Worlds;

/** What the user thinks crosses a star nobody has settled. */
enum Opinion: string
{
    case PLANET = 'planet';
    case OTHER = 'other';
    case UNSURE = 'unsure';

    public function label(): string
    {
        return match ($this) {
            self::PLANET => 'A Planet',
            self::OTHER => 'Not a Planet',
            self::UNSURE => 'I Can’t Tell',
        };
    }

    /** Whether astronomers came to the same; null for somebody who could not tell. */
    public function agrees(Outcome $outcome): ?bool
    {
        return match ($this) {
            self::PLANET => $outcome === Outcome::PLANET,
            self::OTHER => $outcome === Outcome::FALSE_ALARM,
            self::UNSURE => null,
        };
    }

    /** "You said: not a planet." */
    public function said(): string
    {
        return match ($this) {
            self::PLANET => 'You said: a planet.',
            self::OTHER => 'You said: not a planet.',
            self::UNSURE => 'You said: I can’t tell.',
        };
    }
}
