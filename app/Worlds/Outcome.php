<?php

namespace App\Worlds;

/** What astronomers have settled a dip as. */
enum Outcome: string
{
    case PLANET = 'planet';
    case FALSE_ALARM = 'false-alarm';

    /** The archive's word for it: confirmed and known planets, false positives and false alarms; null for a candidate. */
    public static function of(?string $disposition): ?self
    {
        return match ($disposition) {
            'CP', 'KP' => self::PLANET,
            'FP', 'FA' => self::FALSE_ALARM,
            default => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::PLANET => 'A planet',
            self::FALSE_ALARM => 'Not a planet',
        };
    }
}
