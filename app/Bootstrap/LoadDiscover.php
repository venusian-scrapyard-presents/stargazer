<?php

namespace App\Bootstrap;

use App\Discover\Discover;
use Voyager\Contracts\Core\FrameworkCore;

class LoadDiscover
{
    /**
     * The Discover page's hero is ready before the window opens, when NASA answers in time; one
     * that is not goes on being prepared with the window up.
     */
    public function bootstrap(FrameworkCore $app): void
    {
        $app->make(Discover::class)->prepare();
    }
}
