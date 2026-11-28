<?php

/*
|--------------------------------------------------------------------------
| Icons
|--------------------------------------------------------------------------
|
| Each toolkit knows its icons by its own names: AppKit by SF Symbol name,
| Qt by theme name (on macOS Qt also takes SF Symbol names), GTK by its
| icon theme (here the symbolic icons GTK ships itself, which have no star
| or globe), Raven by the icons it ships. An icon is named once here, with
| its name on each toolkit;
| sg_icon('back') gives the name for the toolkit in use (TOOLKIT_DRIVER).
|
| ['file' => 'assets/...']: an icon file under the app's base path, for a
| toolkit that ships no fitting icon (sg_icon_file() gives its path).
|
| null: the toolkit has no fitting icon, and the button shows none there.
|
*/

return [
    'discover' => [
        'appkit' => 'star',
        'qt' => device_os_family() == 'linux' ? ['file' => 'assets/sidebar/star.png'] : 'star',
        'gtk' => ['file' => 'assets/sidebar/star.png'],
        'raven' => 'star',
    ],

    'apod' => [
        'appkit' => 'photo.on.rectangle',
        'qt' => device_os_family() == 'linux' ? ['file' => 'assets/media/image.png'] : 'photo.on.rectangle',
        'gtk' => 'insert-image-symbolic',
        'raven' => 'image',
    ],

    'dscovr' => [
        'appkit' => 'globe.americas',
        'qt' => device_os_family() == 'linux' ? ['file' => 'assets/sidebar/earth.png'] : 'globe.americas',
        'gtk' => ['file' => 'assets/sidebar/earth.png'],
        'raven' => ['file' => 'assets/sidebar/earth.png'],
    ],

    'neo' => [
        'appkit' => 'scope',
        'qt' => device_os_family() == 'linux' ? ['file' => 'assets/sidebar/crosshair.png'] : 'scope',
        'gtk' => ['file' => 'assets/sidebar/crosshair.png'],
        'raven' => ['file' => 'assets/sidebar/crosshair.png'],
    ],

    'library' => [
        'appkit' => 'books.vertical',
        'qt' => device_os_family() == 'linux' ? ['file' => 'assets/sidebar/library.png'] : 'books.vertical',
        'gtk' => ['file' => 'assets/sidebar/library.png'],
        'raven' => ['file' => 'assets/sidebar/library.png'],
    ],

    'search' => [
        'appkit' => 'magnifyingglass',
        'qt' => device_os_family() == 'linux' ? 'edit-find' : 'magnifyingglass',
        'gtk' => 'system-search-symbolic',
        'raven' => 'search',
    ],

    // What the search looks among, after 'search' (all of them): the media badges' icons where a
    // toolkit ships none (GTK and Raven have no video or audio icon).
    'images' => [
        'appkit' => 'photo',
        'qt' => device_os_family() == 'linux' ? 'image-x-generic' : 'photo',
        'gtk' => 'insert-image-symbolic',
        'raven' => 'image',
    ],

    'videos' => [
        'appkit' => 'video',
        'qt' => device_os_family() == 'linux' ? 'video-x-generic' : 'video',
        'gtk' => ['file' => 'assets/media/video.png'],
        'raven' => ['file' => 'assets/media/video.png'],
    ],

    'audio' => [
        'appkit' => 'headphones',
        'qt' => device_os_family() == 'linux' ? 'audio-x-generic' : 'headphones',
        'gtk' => ['file' => 'assets/media/audio.png'],
        'raven' => ['file' => 'assets/media/audio.png'],
    ],

    'back' => [
        'appkit' => 'chevron.left',
        'qt' => 'chevron.left',
        'gtk' => 'go-previous-symbolic',
        'raven' => 'chevron-left',
    ],

    'forward' => [
        'appkit' => 'arrow.right',
        'qt' => 'arrow.right',
        'gtk' => 'go-next-symbolic',
        'raven' => 'arrow-right',
    ],

    // A favorite: Stargazer 11's hearts, filled red once marked, on every toolkit.
    'heart' => [
        'appkit' => ['file' => 'assets/drawer/heart.png'],
        'qt' => ['file' => 'assets/drawer/heart.png'],
        'gtk' => ['file' => 'assets/drawer/heart.png'],
        'raven' => ['file' => 'assets/drawer/heart.png'],
    ],

    'heart-filled' => [
        'appkit' => ['file' => 'assets/drawer/heart-filled.png'],
        'qt' => ['file' => 'assets/drawer/heart-filled.png'],
        'gtk' => ['file' => 'assets/drawer/heart-filled.png'],
        'raven' => ['file' => 'assets/drawer/heart-filled.png'],
    ],

    'bookmark' => [
        'appkit' => 'bookmark',
        'qt' => 'bookmark',
        'gtk' => ['file' => 'assets/drawer/bookmark.png'],
        'raven' => ['file' => 'assets/drawer/bookmark.png'],
    ],

    'bookmark-filled' => [
        'appkit' => 'bookmark.fill',
        'qt' => 'bookmark.fill',
        'gtk' => ['file' => 'assets/drawer/bookmark-filled.png'],
        'raven' => ['file' => 'assets/drawer/bookmark-filled.png'],
    ],

    'download' => [
        'appkit' => 'arrow.down.circle',
        'qt' => 'arrow.down.circle',
        'gtk' => ['file' => 'assets/drawer/download.png'],
        'raven' => 'download',
    ],

    'zoom-in' => [
        'appkit' => 'plus.magnifyingglass',
        'qt' => 'plus.magnifyingglass',
        'gtk' => ['file' => 'assets/drawer/zoom-in.png'],
        'raven' => 'zoom-in',
    ],

    'zoom-out' => [
        'appkit' => 'minus.magnifyingglass',
        'qt' => 'minus.magnifyingglass',
        'gtk' => ['file' => 'assets/drawer/zoom-out.png'],
        'raven' => 'zoom-out',
    ],

    // A section that opens: pointing right while closed, down while open.
    'disclosure' => [
        'appkit' => 'chevron.right',
        'qt' => 'chevron.right',
        'gtk' => 'pan-end-symbolic',
        'raven' => 'chevron-right',
    ],

    'disclosure-open' => [
        'appkit' => 'chevron.down',
        'qt' => 'chevron.down',
        'gtk' => 'pan-down-symbolic',
        'raven' => 'chevron-down',
    ],
];
