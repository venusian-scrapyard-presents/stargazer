<?php

/*
|--------------------------------------------------------------------------
| Stargazer on GTK
|--------------------------------------------------------------------------
|
| What the app needs to know about this toolkit, and nothing the toolkit
| needs to know about the app. The file for the toolkit in use is read as
| the app starts (App\Bootstrap\LoadToolkit) and is then config('toolkit').
| Every toolkit's file answers the same things.
|
| 'icons': each of the app's icons (config/icons.php lists them) by this
| toolkit's own name for it: the symbolic icons GTK ships itself, which have no star or globe.
| ['file' => '...'] is an icon file under assets/, for an icon the toolkit
| does not ship; null takes the icon's own file from config/icons.php.
|
| 'theme': the class that reads this toolkit's system colours
| (App\Theme\SystemTheme), or null when it has none to read.
|
| 'colors': each of the app's colours (config/colors.php lists them) that
| is one of this toolkit's system colours, by the theme's name for it. A hex
| written here is this toolkit's own colour for it. One left out is the
| app's colour from config/colors.php.
|
| 'features': what this toolkit can do that the app has a use for.
|
*/

return [
    'icons' => [
        'discover' => ['file' => 'sidebar/star.png'],
        'apod' => 'insert-image-symbolic',
        'earth' => ['file' => 'sidebar/earth.png'],
        'worlds' => ['file' => 'sidebar/worlds.png'],
        'neo' => ['file' => 'sidebar/crosshair.png'],
        'library' => ['file' => 'sidebar/library.png'],
        'space-weather' => 'weather-clear-symbolic',
        'search' => 'system-search-symbolic',
        // The hero video's own controls.
        'play' => 'media-playback-start-symbolic',
        'pause' => 'media-playback-pause-symbolic',
        'sound-on' => 'audio-volume-high-symbolic',
        'sound-off' => 'audio-volume-muted-symbolic',
        // Empties the search field; shown only while it holds text.
        'clear' => 'edit-clear-symbolic',
        // What the search looks among, after 'search' (all of them): the media badges' icons where a
        // toolkit ships none (GTK and Raven have no video or audio icon).
        'images' => 'insert-image-symbolic',
        'videos' => ['file' => 'media/video.png'],
        'audio' => ['file' => 'media/audio.png'],
        'back' => 'go-previous-symbolic',
        'forward' => 'go-next-symbolic',
        // A favorite: Stargazer 11's hearts, filled red once marked, on every toolkit.
        'heart' => ['file' => 'drawer/heart.png'],
        'heart-filled' => ['file' => 'drawer/heart-filled.png'],
        'bookmark' => ['file' => 'drawer/bookmark.png'],
        'bookmark-filled' => ['file' => 'drawer/bookmark-filled.png'],
        'download' => ['file' => 'drawer/download.png'],
        'zoom-in' => ['file' => 'drawer/zoom-in.png'],
        'zoom-out' => ['file' => 'drawer/zoom-out.png'],
        // A section that opens: pointing right while closed, down while open.
        'disclosure' => 'pan-end-symbolic',
        'disclosure-open' => 'pan-down-symbolic',
    ],

    'theme' => null,

    'colors' => [
    ],

    'features' => [
        // A trackpad pinch is reported, so the open picture can be zoomed with one.
        'pinch_zoom' => false,
        // The sidebar's corners and the room kept around it, where it is a pane floating off the
        // window's edges, as glass is; null leaves it square and against the edges.
        'sidebar_corners' => null,
        'sidebar_margin' => null,
        // The corners of a card's picture; null leaves them the app's own.
        'thumbnail_corners' => null,
    ],
];
