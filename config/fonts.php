<?php

return [
    /*
    |----------------------------------------------------------------------
    | System Font Finders
    |----------------------------------------------------------------------
    |
    | The driver asked, by name, for a font the application does not ship.
    | Each driver comes from the package of the library it asks. With no
    | default, only the fonts found in the paths below are loaded.
    |
    */
    'finders' => [
        'default' => env('FONT_FINDER'),
        'drivers' => [],
    ],

    /*
    |----------------------------------------------------------------------
    | Starting Resolution
    |----------------------------------------------------------------------
    |
    | List the Paths your fonts will live within the project here.
    | When loadings fonts they will try to load from these paths first.
    | With no path listed, the storage folder's fonts folder is used.
    |
    */
    'paths' => [
        storage_path('fonts'),
        PHP_OS_FAMILY === 'Darwin' ? '/System/Library/Fonts' : '/usr/share/fonts/truetype/dejavu',
    ],

    /*
    |----------------------------------------------------------------------
    | Fonts
    |----------------------------------------------------------------------
    |
    | The fonts the application draws with, by the name it asks for each.
    | These are the only fonts it can use. 'file' and 'face' name a font
    | file in the paths above and the face in it. A font with no file
    | there is asked of the system by 'family', or by its name here when
    | it has none: "Helvetica", "Helvetica:bold".
    |
    */
    'fonts' => [
        // What a drawing's labels are set in: a font every machine of that system has.
        'diagram' => ['file' => PHP_OS_FAMILY === 'Darwin' ? 'Helvetica.ttc' : 'DejaVuSans.ttf'],
    ],
];
