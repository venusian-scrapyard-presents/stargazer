<?php

/*
|--------------------------------------------------------------------------
| Stargazer on Raven
|--------------------------------------------------------------------------
|
| What the app needs to know about this toolkit, and nothing the toolkit
| needs to know about the app. The file for the toolkit in use is read as
| the app starts (App\Bootstrap\LoadToolkit) and is then config('toolkit').
| Every toolkit's file answers the same things.
|
| 'icons': each of the app's icons (config/icons.php lists them) by this
| toolkit's own name for it: the icons Raven ships.
| ['file' => '...'] is an icon file under assets/, for an icon the toolkit
| does not ship; null takes the icon's own file from config/icons.php.
|
| 'theme': the class that reads this toolkit's system colours
| (App\Theme\SystemTheme), or null when it has none to read.
|
| 'colors': each of the app's colours (config/colors.php lists them) that
| is one of this toolkit's system colours, by the theme's name for it. A hex
| written here is this toolkit's own colour for it. ['of' => a name or a
| hex, 'opacity' => 0 to 1] is that colour made see-through. One left out is the
| app's colour from config/colors.php.
|
| 'features': what this toolkit can do that the app has a use for.
|
*/

return [
    'icons' => [
        'discover' => 'star',
        'apod' => 'image',
        'earth' => ['file' => 'sidebar/earth.png'],
        'worlds' => ['file' => 'sidebar/worlds.png'],
        'neo' => ['file' => 'sidebar/crosshair.png'],
        'library' => ['file' => 'sidebar/library.png'],
        'space-weather' => 'sun',
        'search' => 'search',
        // The hero video's own controls.
        'play' => 'play',
        'pause' => 'pause',
        'sound-on' => 'volume',
        'sound-off' => 'volume-off',
        // Empties the search field; shown only while it holds text.
        'clear' => 'close',
        // What the search looks among, after 'search' (all of them): the media badges' icons where a
        // toolkit ships none (GTK and Raven have no video or audio icon).
        'images' => 'image',
        'videos' => ['file' => 'media/video.png'],
        'audio' => ['file' => 'media/audio.png'],
        'back' => 'chevron-left',
        'forward' => 'arrow-right',
        // A favorite: Stargazer 11's hearts, filled red once marked, on every toolkit.
        'heart' => ['file' => 'drawer/heart.png'],
        'heart-filled' => ['file' => 'drawer/heart-filled.png'],
        'bookmark' => ['file' => 'drawer/bookmark.png'],
        'bookmark-filled' => ['file' => 'drawer/bookmark-filled.png'],
        'download' => 'download',
        'zoom-in' => 'zoom-in',
        'zoom-out' => 'zoom-out',
        // A section that opens: pointing right while closed, down while open.
        'disclosure' => 'chevron-right',
        'disclosure-open' => 'chevron-down',
    ],

    'theme' => \App\Theme\RavenTheme::class,

    // By Raven's colour roles. Raven has one text colour that reads, so the fainter texts stay the app's;
    // its separator is a tenth of white, too faint for the lines the app draws with it, so that stays the app's too.
    'colors' => [
        'text' => 'text',
        'danger' => 'danger',
        'page' => 'window',
        'fill' => 'input',
        'fill-strong' => 'control',
        // Raven's own focus colour is its accent at half strength, too faint for the text drawn in it.
        'focus' => 'accent',
        // The system's accent, see-through: Raven's glass looks turn that into a pane of tinted glass.
        'sidebar' => ['of' => 'accent', 'opacity' => 0.3],
    ],

    'features' => [
        // A trackpad pinch is reported, so the open picture can be zoomed with one.
        'pinch_zoom' => false,
        // The sidebar's corners and the room kept around it, where it is a pane floating off the
        // window's edges, as glass is; null leaves it square and against the edges.
        'sidebar_corners' => '18',
        'sidebar_margin' => '8',
        // The corners of a card's picture; null leaves them the app's own.
        'thumbnail_corners' => '12',
    ],
];
