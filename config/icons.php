<?php

/*
|--------------------------------------------------------------------------
| Icons
|--------------------------------------------------------------------------
|
| Every icon the app shows, by the app's own name for it. Each toolkit knows
| its icons by names of its own, so what a toolkit calls one is in that
| toolkit's file, config/toolkits/<toolkit>.php: sg_icon('back') gives the
| name for the toolkit in use.
|
| Here each icon has a file of its own under assets/ (asset_path()), which a
| toolkit with no name for the icon shows, or null where the app has none:
| the button then shows no icon on such a toolkit. sg_icon_file() gives the
| file's path.
|
*/

return [
    'discover' => 'sidebar/star.png',
    'apod' => null,
    'earth' => 'sidebar/earth.png',
    'worlds' => 'sidebar/worlds.png',
    'neo' => 'sidebar/crosshair.png',
    'library' => 'sidebar/library.png',
    'space-weather' => null,
    'search' => null,
    // The hero video's own controls.
    'play' => null,
    'pause' => null,
    'sound-on' => null,
    'sound-off' => null,
    // Empties the search field; shown only while it holds text.
    'clear' => null,
    // What the search looks among, after 'search' (all of them): the media badges' icons where a
    // toolkit ships none (GTK and Raven have no video or audio icon).
    'images' => null,
    'videos' => 'media/video.png',
    'audio' => 'media/audio.png',
    'back' => null,
    'forward' => null,
    // A favorite: Stargazer 11's hearts, filled red once marked, on every toolkit.
    'heart' => 'drawer/heart.png',
    'heart-filled' => 'drawer/heart-filled.png',
    'bookmark' => 'drawer/bookmark.png',
    'bookmark-filled' => 'drawer/bookmark-filled.png',
    'download' => 'drawer/download.png',
    'zoom-in' => 'drawer/zoom-in.png',
    'zoom-out' => 'drawer/zoom-out.png',
    // A section that opens: pointing right while closed, down while open.
    'disclosure' => null,
    'disclosure-open' => null,
];
