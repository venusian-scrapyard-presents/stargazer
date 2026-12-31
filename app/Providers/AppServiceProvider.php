<?php

namespace App\Providers;

use Surface\Toolkits\Navigation\Navigator;
use Surface\Contracts\Toolkits\Mail\Menus\MenuItemClicked;
use Voyager\NutsAndBolts\AggregateServiceProvider;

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

        // The Discover page's hero, prepared as the app starts and asked for again each time the page opens.
        $this->app->registerSingleton(\App\Discover\Discover::class, fn () => new \App\Discover\Discover(\App\Apod\ApodCatalog::make()));

        // The page on show's own menu items, and the recordings the user opened.
        $this->app->registerSingleton(\App\Menus\PageMenu::class, fn () => new \App\Menus\PageMenu());
        $this->app->registerSingleton(\App\SpaceWeather\Recordings::class, fn () => new \App\SpaceWeather\Recordings());

        // What the user follows, and the count of what is new to them: the page, the drawers and the sidebar read the same one.
        $this->app->registerSingleton(\App\SpaceWeather\Following::class, fn () => new \App\SpaceWeather\Following());

        // What the app keeps of DONKI's catalog: the report, History and the settings read the same store.
        $this->app->registerSingleton(\App\SpaceWeather\Archive::class, fn () => new \App\SpaceWeather\Archive());

        // One standing space weather report for the app: the card and its drawer read the same one.
        $this->app->registerSingleton(\App\SpaceWeather\SpaceWeather::class, fn () => new \App\SpaceWeather\SpaceWeather());

        // Earth's events from EONET, their satellite pictures from GIBS and the whole disc from EPIC.
        $this->app->registerSingleton(\App\Earth\Earth::class, fn () => new \App\Earth\Earth());
        $this->app->registerSingleton(\App\Earth\Imagery::class, fn () => \App\Earth\Imagery::make());
        $this->app->registerSingleton(\App\Earth\Disc::class, fn () => \App\Earth\Disc::make());

        // The stars of Other Worlds with their light, the light being fetched, and NASA's list of candidates.
        $this->app->registerSingleton(\App\Worlds\Lights::class, fn () => \App\Worlds\Lights::make());
        $this->app->registerSingleton(\App\Worlds\Observatory::class, fn () => new \App\Worlds\Observatory($this->app->make(\App\Worlds\Lights::class), $this->app->make(\App\Worlds\Catalog\Candidates::class)));
        $this->app->registerSingleton(\App\Worlds\News::class, fn () => new \App\Worlds\News($this->app->make(\App\Worlds\Observatory::class)));
        $this->app->registerSingleton(\App\Worlds\Catalog\Candidates::class, fn () => new \App\Worlds\Catalog\Candidates(storage_path('app/worlds')));

        // A trackpad pinch zooms the open picture where the toolkit reports one (config/toolkits).
        if (config('toolkits.'.sg_toolkit().'.features.pinch_zoom') === true) {
            $this->app->registerSingleton(\App\Zoom\Pinch::class, fn () => new \App\Zoom\Pinch());
        }
    }

    public function boot(): void
    {
        // The application menu's Settings item (config/ui-toolkits.php) opens the settings page.
        $this->app['signals']->listen(MenuItemClicked::class, function (MenuItemClicked $clicked): void {
            if ($clicked->id === 'app.settings') {
                $this->app->make(Navigator::class)->go('/settings');

                return;
            }

            // Any other item is one the page on show added to the menu bar.
            $this->app->make(\App\Menus\PageMenu::class)->choose($clicked->id);
        });
    }
}
