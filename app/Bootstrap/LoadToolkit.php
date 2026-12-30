<?php

namespace App\Bootstrap;

use App\Theme\SystemTheme;
use Voyager\Contracts\Core\FrameworkCore;

class LoadToolkit
{
    /**
     * The file for the toolkit the app is built with, config/toolkits/<toolkit>.php, becomes
     * config('toolkit'): the one place the app learns what is particular to that toolkit. Each
     * colour the toolkit names one of its system colours for is read from the toolkit now and
     * stands in config('colors') in place of the app's own; a hex the toolkit's file gives is
     * taken as it is, and either can be made see-through. A toolkit with no file leaves the app with its own icons and colours.
     */
    public function bootstrap(FrameworkCore $app): void
    {
        $toolkit = (array) config('toolkits.'.sg_toolkit(), []);
        $toolkit += ['icons' => [], 'theme' => null, 'colors' => [], 'features' => []];
        $app['config']->set('toolkit', $toolkit);

        $theme = is_string($toolkit['theme']) ? new $toolkit['theme']() : null;

        foreach ((array) $toolkit['colors'] as $name => $named) {
            // ['of' => a name or a hex, 'opacity' => 0 to 1] is that colour made see-through.
            $opacity = is_array($named) ? ($named['opacity'] ?? null) : null;
            $named = is_array($named) ? ($named['of'] ?? null) : $named;

            $hex = match (true) {
                ! is_string($named) => null,
                str_starts_with($named, '#') => $named,
                $theme instanceof SystemTheme => $theme->hex($named),
                default => null,
            };

            if (! is_null($hex) && is_numeric($opacity)) {
                $hex = substr($hex, 0, 7).sprintf('%02X', (int) round(max(0.0, min(1.0, (float) $opacity)) * 255));
            }

            if (! is_null($hex)) {
                $app['config']->set("colors.{$name}", $hex);
            }
        }
    }
}
