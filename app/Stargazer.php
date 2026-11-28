<?php

namespace App;

use Surface\Core\Kernel\ToolkitApplication;

class Stargazer extends ToolkitApplication
{
    protected array $app_bootstrappers = [
        \App\Bootstrap\SeedDefaults::class,
        \App\Bootstrap\LoadTimezone::class,
        \App\Bootstrap\LoadNasaKey::class,
    ];

    protected function startup(): void
    {

        // TODO: Implement startup() method.
    }

    protected function shutdown(): void
    {
        // TODO: Implement shutdown() method.
    }
}
