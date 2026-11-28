<?php

namespace App\Bootstrap;

use App\Settings\NasaKey;
use Voyager\Contracts\Core\FrameworkCore;

class LoadNasaKey
{
    /** The key the user saved in Settings, when there is one, is the key the app runs on. */
    public function bootstrap(FrameworkCore $app): void
    {
        NasaKey::apply();
    }
}
