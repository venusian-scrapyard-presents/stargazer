<?php

use Surface\NutsAndBolts\Color;

if (! function_exists('sg_color')) {
    /**
     * A colour in config/colors.php, for a view's background: <Column :background="sg_color('page')">.
     *
     * @throws InvalidArgumentException When config/colors.php has no such colour.
     */
    function sg_color(string $name): Color
    {
        $hex = config("colors.{$name}");
        if (! is_string($hex)) {
            throw new InvalidArgumentException("No colour '{$name}' in config/colors.php.");
        }

        return Color::hex($hex);
    }
}
