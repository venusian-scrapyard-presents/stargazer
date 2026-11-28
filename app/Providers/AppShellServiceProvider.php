<?php

namespace App\Providers;

use Exception;
use ReflectionException;
use Surface\Toolkits\ToolkitShell;
use Voyager\Contracts\NutsAndBolts\ApplicationShell;
use Voyager\NutsAndBolts\ServiceProvider;

class AppShellServiceProvider extends ServiceProvider
{
    /**
     * @throws ReflectionException
     */
    public function register(): void
    {
        $this->app->registerSingleton(ApplicationShell::class, fn () => match ($this->mode()) {
            'toolkit' => new ToolkitShell(),
            // @todo - add ApplicationShell(s) here

            default => throw new Exception("[{$this->mode()}] is not a supported mode")
        });
    }

    /**
     * @throws ReflectionException
     */
    private function mode(): string
    {
        return (string) config('main.presentation.mode', '');
    }
}
