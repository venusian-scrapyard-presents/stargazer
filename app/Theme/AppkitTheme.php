<?php

namespace App\Theme;

use NSColor;
use NSColorSpace;

/**
 * AppKit's catalog colours, which follow the appearance, the accent and the contrast setting in
 * System Settings. A name is NSColor's own without its ending: label is labelColor,
 * keyboardFocusIndicator is keyboardFocusIndicatorColor; accent is controlAccentColor.
 */
class AppkitTheme implements SystemTheme
{
    public function hex(string $name): ?string
    {
        $method = $name === 'accent' ? 'controlAccentColor' : $name.'Color';
        if ($name === '' || ! method_exists(NSColor::class, $method)) {
            return null;
        }

        // A catalog colour has no components until it is converted to a colour space.
        $rgb = NSColor::{$method}()->colorUsingColorSpace(NSColorSpace::sRGBColorSpace());
        if (is_null($rgb)) {
            return null;
        }

        $hex = sprintf(
            '#%02X%02X%02X',
            (int) round($rgb->redComponent() * 255),
            (int) round($rgb->greenComponent() * 255),
            (int) round($rgb->blueComponent() * 255),
        );
        $alpha = (int) round($rgb->alphaComponent() * 255);

        return $alpha < 255 ? $hex.sprintf('%02X', $alpha) : $hex;
    }
}
