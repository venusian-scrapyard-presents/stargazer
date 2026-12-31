<?php

namespace App;

use Surface\Core\Kernels\WindowedMVCApplication;

class Stargazer extends WindowedMVCApplication
{
    /** What is particular to the toolkit in use first, its icons and its system colours; after the database is migrated, its defaults, then the zone and the key the app runs on; last, with no window yet to hold up, whether there is a connection, and what the Discover page opens with: its hero and the space weather report. */
    protected array $app_bootstrappers = [
        \App\Bootstrap\LoadToolkit::class,
        \App\Bootstrap\SeedDefaults::class,
        \App\Bootstrap\LoadTimezone::class,
        \App\Bootstrap\LoadNasaKey::class,
        \App\Bootstrap\LoadConnection::class,
        \App\Bootstrap\LoadDiscover::class,
        \App\Bootstrap\LoadSpaceWeather::class,
    ];
}
