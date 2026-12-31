<?php

namespace Tests\Support;

use RuntimeException;

/** The view a route gave the user, thrown where a window would mount it. */
final class ViewGiven extends RuntimeException
{
    /** @param array<string, mixed> $props */
    public function __construct(public readonly string $view, public readonly array $props)
    {
        parent::__construct("The view [{$view}] was given.");
    }
}
