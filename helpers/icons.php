<?php

if (! function_exists('sg_toolkit')) {
    /**
     * The toolkit the app's window is built with: the UI toolkit library named in
     * config/ui-toolkits.php, else the windowing engine, which is the same library when no
     * toolkit is named apart from it.
     */
    function sg_toolkit(): ?string
    {
        $toolkit = config('ui-toolkits.default') ?? config('windowing.default');

        return is_string($toolkit) && $toolkit !== '' ? $toolkit : null;
    }
}

if (! function_exists('sg_icon')) {
    /**
     * The name the toolkit in use has for one of the app's icons (config/toolkits), for a
     * button's symbol; null when the toolkit shows a file for it, or nothing.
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
     * The icon file the toolkit in use shows for one of the app's icons, for a button's icon:
     * the file its own entry names, or, when it has no name for the icon, the icon's own file
     * from config/icons.php. Null when the toolkit has a name for it, or the app has no file.
     *
     * @throws InvalidArgumentException When config/icons.php has no such icon.
     */
    function sg_icon_file(string $name): ?string
    {
        $icon = sg_icon_entry($name);

        if (is_string($icon)) {
            return null;
        }

        $file = is_array($icon) ? ($icon['file'] ?? null) : config("icons.{$name}");

        return is_string($file) ? asset_path($file) : null;
    }
}

if (! function_exists('sg_icon_entry')) {
    /**
     * What the toolkit in use gives for one of the app's icons: a name, a file entry, or null.
     *
     * @throws InvalidArgumentException When config/icons.php has no such icon.
     */
    function sg_icon_entry(string $name): string|array|null
    {
        if (! array_key_exists($name, (array) config('icons', []))) {
            throw new InvalidArgumentException("No icon '{$name}' in config/icons.php.");
        }

        return config("toolkit.icons.{$name}");
    }
}
