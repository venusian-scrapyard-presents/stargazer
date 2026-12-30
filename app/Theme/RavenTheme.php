<?php

namespace App\Theme;

/**
 * The colours of the look Raven wears, which on the platform's own looks follow the system's
 * appearance and accent. A name is one of Raven's colour roles in lower case, without its R_COLOR_:
 * text is R_COLOR_TEXT, window is R_COLOR_WINDOW, text_placeholder is R_COLOR_TEXT_PLACEHOLDER.
 */
class RavenTheme implements SystemTheme
{
    public function hex(string $name): ?string
    {
        $role = 'R_COLOR_'.strtoupper($name);

        // Raven answers for a look only once it is started; its roles are constants of the extension.
        if ($name === '' || ! defined($role) || ! function_exists('Ris_initialized') || ! Ris_initialized()) {
            return null;
        }

        $red = $green = $blue = $alpha = 0.0;
        Rtheme_get_color(constant($role), $red, $green, $blue, $alpha);

        $hex = sprintf('#%02X%02X%02X', (int) round($red * 255), (int) round($green * 255), (int) round($blue * 255));
        $opacity = (int) round($alpha * 255);

        return $opacity < 255 ? $hex.sprintf('%02X', $opacity) : $hex;
    }
}
