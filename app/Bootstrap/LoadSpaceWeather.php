<?php

namespace App\Bootstrap;

use App\Drawing\Sheet;
use App\Network\Connection;
use App\SpaceWeather\Following;
use App\SpaceWeather\SpaceWeather;
use Voyager\Contracts\Core\FrameworkCore;

class LoadSpaceWeather
{
    /**
     * The space weather report is in memory before the window opens, and the painters of its
     * two drawings have drawn once, so the Discover page's card is ready a frame after it first
     * renders. With no connection nothing is asked; the card then says it is waiting. A timer
     * keeps asking while the app is open.
     */
    public function bootstrap(FrameworkCore $app): void
    {
        Sheet::warm('space-weather.card');
        Sheet::warm('space-weather.map');

        if ($app->make(Connection::class)->available()) {
            $app->make(SpaceWeather::class)->prepare();
        }

        // While the app is open DONKI is asked again as often as a report stands for, so what is
        // followed is counted against what has come in since, without a page having to be opened.
        $app->make('event-loop')->every((int) config('space-weather.recheck_minutes') * 60, static function () use ($app): void {
            $app->make(Connection::class)->ask(static function (bool $online) use ($app): void {
                if ($online) {
                    $app->make(SpaceWeather::class)->report(static fn () => $app->make(Following::class)->touch());
                }
            });
        }, 'space-weather.recheck');
    }
}
