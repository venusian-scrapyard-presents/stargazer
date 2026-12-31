<?php

/*
|--------------------------------------------------------------------------
| Stargazer on Qt
|--------------------------------------------------------------------------
|
| What the app needs to know about this toolkit, and nothing the toolkit
| needs to know about the app. The file for the toolkit in use is read as
| the app starts (App\Bootstrap\LoadToolkit) and is then config('toolkit').
| Every toolkit's file answers the same things.
|
| 'icons': each of the app's icons (config/icons.php lists them) by this
| toolkit's own name for it: its icon theme's names on Linux, SF Symbol names on macOS.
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
        'discover' => device_os_family() == 'linux' ? ['file' => 'sidebar/star.png'] : 'star',
        'apod' => device_os_family() == 'linux' ? ['file' => 'media/image.png'] : 'photo.on.rectangle',
        'earth' => device_os_family() == 'linux' ? ['file' => 'sidebar/earth.png'] : 'globe.americas',
        'worlds' => device_os_family() == 'linux' ? ['file' => 'sidebar/worlds.png'] : 'smallcircle.filled.circle',
        'neo' => device_os_family() == 'linux' ? ['file' => 'sidebar/crosshair.png'] : 'scope',
        'library' => device_os_family() == 'linux' ? ['file' => 'sidebar/library.png'] : 'books.vertical',
        'space-weather' => device_os_family() == 'linux' ? 'weather-clear-symbolic' : 'sun.max',
        'search' => device_os_family() == 'linux' ? 'system-search-symbolic' : 'magnifyingglass',
        // The hero video's own controls.
        'play' => device_os_family() == 'linux' ? 'media-playback-start-symbolic' : 'play.fill',
        'pause' => device_os_family() == 'linux' ? 'media-playback-pause-symbolic' : 'pause.fill',
        'sound-on' => device_os_family() == 'linux' ? 'audio-volume-high-symbolic' : 'speaker.wave.2.fill',
        'sound-off' => device_os_family() == 'linux' ? 'audio-volume-muted-symbolic' : 'speaker.slash.fill',
        // Empties the search field; shown only while it holds text.
        'clear' => device_os_family() == 'linux' ? 'edit-clear-symbolic' : 'xmark.circle.fill',
        // What the search looks among, after 'search' (all of them): the media badges' icons where a
        // toolkit ships none (GTK and Raven have no video or audio icon).
        'images' => device_os_family() == 'linux' ? 'insert-image-symbolic' : 'photo',
        'videos' => device_os_family() == 'linux' ? ['file' => 'media/video.png'] : 'video',
        'audio' => device_os_family() == 'linux' ? ['file' => 'media/audio.png'] : 'headphones',
        'back' => device_os_family() == 'linux' ? 'go-previous-symbolic' : 'chevron.left',
        'forward' => device_os_family() == 'linux' ? 'go-next-symbolic' : 'arrow.right',
        // A favorite: Stargazer 11's hearts, filled red once marked, on every toolkit.
        'heart' => ['file' => 'drawer/heart.png'],
        'heart-filled' => ['file' => 'drawer/heart-filled.png'],
        'bookmark' => device_os_family() == 'linux' ? ['file' => 'drawer/bookmark.png'] : 'bookmark',
        'bookmark-filled' => device_os_family() == 'linux' ? ['file' => 'drawer/bookmark-filled.png'] : 'bookmark.fill',
        'download' => device_os_family() == 'linux' ? ['file' => 'drawer/download.png'] : 'arrow.down.circle',
        'zoom-in' => device_os_family() == 'linux' ? ['file' => 'drawer/zoom-in.png'] : 'plus.magnifyingglass',
        'zoom-out' => device_os_family() == 'linux' ? ['file' => 'drawer/zoom-out.png'] : 'minus.magnifyingglass',
        // A section that opens: pointing right while closed, down while open.
        'disclosure' => device_os_family() == 'linux' ? 'pan-end-symbolic' : 'chevron.right',
        'disclosure-open' => device_os_family() == 'linux' ? 'pan-down-symbolic' : 'chevron.down',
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
