<?php

namespace App\Providers;

use Voyager\NutsAndBolts\AggregateServiceProvider;
use Voyager\NutsAndBolts\ServiceProvider;

class AppServiceProvider extends AggregateServiceProvider
{
    protected array $providers = [
        AppShellServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        // One queue of toasts for the app: every page's <Toast> shows the same one.
        $this->app->registerSingleton(\App\Toast\Toaster::class, fn () => new \App\Toast\Toaster());

        // One answer to "is there a connection", for the middleware and every page.
        $this->app->registerSingleton(\App\Network\Connection::class, fn () => new \App\Network\Connection());

        // Prepared the first time the Discover page opens; offline, the next time it opens.
        $this->app->registerSingleton(\App\Discover\DiscoverContent::class, fn () => \App\Discover\DiscoverContent::prepare());

        // A trackpad pinch zooms the open picture where the toolkit reports it: AppKit.
        if (config('toolkits.default') === 'appkit') {
            $this->app->registerSingleton(\App\Zoom\Pinch::class, fn () => new \App\Zoom\Pinch());
        }
    }

    public function boot(): void
    {
        // The application menu's Settings item (config/toolkits.php) opens the settings page.
        $this->app['signals']->listen('menu.clicked.app.settings', static function (): void {
            \Surface\Toolkits\Presentation::driver()->navigator()->go('/settings');
        });
    }
}
