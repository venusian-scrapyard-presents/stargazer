<?php

namespace App\Bootstrap;

use App\Network\Connection;
use Voyager\Contracts\Core\FrameworkCore;

class LoadConnection
{
    /** Whether there is a connection is known before the window opens, and before anything here asks NASA. */
    public function bootstrap(FrameworkCore $app): void
    {
        $app->make(Connection::class)->confirm();
    }
}
