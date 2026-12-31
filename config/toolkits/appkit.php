<?php

/*
|--------------------------------------------------------------------------
| Stargazer on AppKit
|--------------------------------------------------------------------------
|
| What the app needs to know about this toolkit, and nothing the toolkit
| needs to know about the app. The file for the toolkit in use is read as
| the app starts (App\Bootstrap\LoadToolkit) and is then config('toolkit').
| Every toolkit's file answers the same things.
|
| 'icons': each of the app's icons (config/icons.php lists them) by this
| toolkit's own name for it: SF Symbol names. Its colours are NSColor's catalog colours, which follow the
| appearance, the accent and the contrast setting in System Settings.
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
        'discover' => 'star',
        'apod' => 'photo.on.rectangle',
        'earth' => 'globe.americas',
        'worlds' => 'smallcircle.filled.circle',
        'neo' => 'scope',
        'library' => 'books.vertical',
        'space-weather' => 'sun.max',
        'search' => 'magnifyingglass',
        // The hero video's own controls.
        'play' => 'play.fill',
        'pause' => 'pause.fill',
        'sound-on' => 'speaker.wave.2.fill',
        'sound-off' => 'speaker.slash.fill',
        // Empties the search field; shown only while it holds text.
        'clear' => 'xmark.circle.fill',
        // What the search looks among, after 'search' (all of them): the media badges' icons where a
        // toolkit ships none (GTK and Raven have no video or audio icon).
        'images' => 'photo',
        'videos' => 'video',
        'audio' => 'headphones',
        'back' => 'chevron.left',
        'forward' => 'arrow.right',
        // A favorite: Stargazer 11's hearts, filled red once marked, on every toolkit.
        'heart' => ['file' => 'drawer/heart.png'],
        'heart-filled' => ['file' => 'drawer/heart-filled.png'],
        'bookmark' => 'bookmark',
        'bookmark-filled' => 'bookmark.fill',
        'download' => 'arrow.down.circle',
        'zoom-in' => 'plus.magnifyingglass',
        'zoom-out' => 'minus.magnifyingglass',
        // A section that opens: pointing right while closed, down while open.
        'disclosure' => 'chevron.right',
        'disclosure-open' => 'chevron.down',
    ],

    'theme' => \App\Theme\AppkitTheme::class,

    'colors' => [
        'text' => 'label',
        'text-secondary' => 'secondaryLabel',
        'text-tertiary' => 'tertiaryLabel',
        'danger' => 'systemRed',
        'page' => 'underPageBackground',
        'separator' => 'separator',
        'fill' => 'quaternarySystemFill',
        'fill-strong' => 'tertiarySystemFill',
        'highlight' => 'unemphasizedSelectedContentBackground',
        'focus' => 'keyboardFocusIndicator',
    ],

    'features' => [
        // A trackpad pinch is reported, so the open picture can be zoomed with one.
        'pinch_zoom' => true,
        // The sidebar's corners and the room kept around it, where it is a pane floating off the
        // window's edges, as glass is; null leaves it square and against the edges.
        'sidebar_corners' => null,
        'sidebar_margin' => null,
        // The corners of a card's picture; null leaves them the app's own.
        'thumbnail_corners' => null,
    ],
];
