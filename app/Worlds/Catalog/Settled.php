<?php

namespace App\Worlds\Catalog;

/** Which cases the catalog lists. */
enum Settled: int
{
    case ALL = 0;
    case SOLVED = 1;
    case UNSOLVED = 2;

    /** @return list<string> as the control lists them */
    public static function labels(): array
    {
        return ['All', 'Solved', 'Unsolved'];
    }
}
