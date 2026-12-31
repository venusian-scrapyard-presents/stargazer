<?php

return [

    /*
    |--------------------------------------------------------------------------
    | The Archive
    |--------------------------------------------------------------------------
    |
    | The first Astronomy Picture of the Day, and the days a story shows
    | beside its own: these many days away, nearer first.
    |
    */

    'first_day' => '1995-06-16',

    'related_days' => [7, 14],

    /*
    |--------------------------------------------------------------------------
    | The Hero Picture
    |--------------------------------------------------------------------------
    |
    | The Discover hero is a wide band about 800 points across, 1600 pixels on
    | a Retina display, and its picture is cropped to fill it: so the picture
    | is at least that wide, and no taller than it is wide ('min_aspect' 1 is
    | square; a portrait would lose most of itself to the crop). 'max_width'
    | is the widest file asked for: the window full-screen on a 4K-wide
    | display.
    |
    | The newest day the hero has a template for is taken. A picture that
    | passes the sizes above fills the hero. A video NASA serves as a file
    | plays in the split hero, beside the copy. Anything else is skipped: a
    | smaller or taller picture, and an embedded player (YouTube).
    |
    */

    'hero' => [
        'min_width' => 1600,
        'min_aspect' => 1,
        'max_width' => 3840,

        // What the hero may show: 'both', 'video' (only a video NASA serves as a file) or
        // 'image' (only a picture). The newest day of a kind it may show is taken.
        'shows' => env('APOD_HERO_SHOWS', 'both'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Asking NASA
    |--------------------------------------------------------------------------
    |
    | Days asked for at once, and how many further back when none of them
    | will do for the hero. 'recheck_minutes' is how long a check stands
    | while NASA has not published today's day yet. 'startup_seconds' is the
    | longest the window waits for the hero as the app starts; a hero that
    | takes longer comes in with the window up.
    |
    */

    'recent_days' => 7,

    'deeper_days' => 25,

    'recheck_minutes' => 30,

    'request_seconds' => 8,

    'startup_seconds' => 4,

    /*
    |--------------------------------------------------------------------------
    | Measuring a Picture
    |--------------------------------------------------------------------------
    |
    | NASA's links no longer carry a picture's size, so the app reads it from
    | the head of the file: these many bytes are asked for, then the next
    | number when the first did not hold the size.
    |
    */

    'measure_bytes' => [65536, 524288],

    /*
    |--------------------------------------------------------------------------
    | Pictures
    |--------------------------------------------------------------------------
    |
    | 'story_width' is the widest file a story needs: its 780-point column on
    | a Retina display. 'card_width' is what an archive card asks for, and
    | 'cards_at_once' how many are fetched at a time: what a browser opens to
    | one host. 'download_seconds' is how long one download may take.
    |
    */

    'story_width' => 1560,

    'card_width' => 640,

    'cards_at_once' => 6,

    'download_seconds' => 60,

];
