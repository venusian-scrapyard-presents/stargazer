<?php

namespace App\Bootstrap;

use App\Settings\Timezone;
use Voyager\Contracts\Core\FrameworkCore;

class LoadTimezone
{
    /** The zone saved in Settings, else US Eastern: PHP's default zone and app('timezone'). */
    public function bootstrap(FrameworkCore $app): void
    {
        Timezone::apply();
    }
}
