<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The app needed the network for something it has not stored, and there is none.
 */
class Offline extends RuntimeException
{
    public static function needed(string $for, ?\Throwable $previous = null): self
    {
        return new self("Stargazer is offline and needs the network for {$for}.", previous: $previous);
    }
}
