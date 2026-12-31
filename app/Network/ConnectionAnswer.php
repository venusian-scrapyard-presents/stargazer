<?php

namespace App\Network;

/** Whether there was a connection, and the second it was found out. */
final readonly class ConnectionAnswer
{
    public function __construct(public bool $online, public int $at) {}

    /** The answer has stood for $seconds or more at $now: it is asked for again. */
    public function isOld(int $now, int $seconds): bool
    {
        return $now - $this->at >= $seconds;
    }
}
