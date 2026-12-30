<?php

if (! function_exists('sg_icon')) {
    /**
     * The toolkit in use's name for an icon in config/icons.php, for a button's symbol:
     * <Button :symbol="sg_icon('back')" ...>. Null when that toolkit has no fitting icon, or
     * when it shows a file instead (sg_icon_file()).
     *
     * @throws InvalidArgumentException When config/icons.php has no such icon.
     */
    function sg_icon(string $name): ?string
    {
        $icon = sg_icon_entry($name);

        return is_string($icon) ? $icon : null;
    }
}

if (! function_exists('sg_icon_file')) {
    /**
     * The icon file the toolkit in use shows for an icon in config/icons.php, for a button's
     * icon: <Button :icon="sg_icon_file('dscovr')" ...>. Null when that toolkit has its own
     * icon (sg_icon()) or none.
     *
     * @throws InvalidArgumentException When config/icons.php has no such icon.
     */
    function sg_icon_file(string $name): ?string
    {
        $icon = sg_icon_entry($name);

        return is_array($icon) && isset($icon['file']) ? asset_path($icon['file']) : null;
    }
}

if (! function_exists('sg_icon_entry')) {
    /**
     * What config/icons.php gives the toolkit in use for an icon: a name, a file entry, or null.
     *
     * @throws InvalidArgumentException When config/icons.php has no such icon.
     */
    function sg_icon_entry(string $name): string|array|null
    {
        $entries = config("icons.{$name}");
        if (! is_array($entries)) {
            throw new InvalidArgumentException("No icon '{$name}' in config/icons.php.");
        }

        return $entries[config('toolkits.default')] ?? null;
    }
}
