<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Drawers
    |--------------------------------------------------------------------------
    |
    | How long a drawer takes to slide in over a page, and out, in seconds,
    | and the width of the column a drawer's content is kept to, in points.
    |
    */

    'drawers' => [
        'in_seconds' => 0.75,
        'out_seconds' => 0.65,
        'column_width' => 780,
    ],

    /*
    |--------------------------------------------------------------------------
    | Toasts
    |--------------------------------------------------------------------------
    |
    | A message stays at least 'minimum_seconds', so one that follows at once
    | is still seen; the last one stays 'seconds'.
    |
    */

    'toasts' => [
        'minimum_seconds' => 0.5,
        'seconds' => 3.0,
    ],

    /*
    |--------------------------------------------------------------------------
    | The Discover Hero
    |--------------------------------------------------------------------------
    |
    | The hero keeps a shape as the window is resized: 'shape' is its width
    | over its height, held by the toolkit's own layout, so its height
    | follows its width as the window is dragged. It is never shorter than
    | 'least_height' nor taller than 'most_height', in points.
    |
    */

    'hero' => [
        'shape' => 2.4,
        'least_height' => 220,
        'most_height' => 560,

        // The split hero's column of copy, in points; the video takes the rest.
        'split_column' => 240,

        // A video's frame in the split hero, width over height. The hero is as high as that frame.
        'video_shape' => 16 / 9,
    ],

    /*
    |--------------------------------------------------------------------------
    | Card Lists
    |--------------------------------------------------------------------------
    |
    | A row holds as many cards as fit at 'least_card_width' with 'gap' points
    | between them, up to 'most_columns': three at the app's usual size, then
    | two, then one as the window narrows. 'usual_width' is the list's width
    | before it has been laid out. A card's picture is as high as the card is
    | wide times 'shape', kept between its least and most height; under it
    | are 12 points and the card's 64-point title and byline, 76 in all.
    | 'first_rows' are built before a list first reports where it is scrolled,
    | and 'overscan' rows are kept beyond each edge of the view.
    |
    */

    /*
    |----------------------------------------------------------------------
    | Suspense
    |----------------------------------------------------------------------
    |
    | Content that is not ready is covered until it is. 'notice_seconds'
    | is how long the wait lasts before the cover shows a spinner and says
    | what it is waiting for: content that is ready sooner never shows them.
    |
    */
    'suspense' => [
        'notice_seconds' => 0.3,
    ],

    /*
    |----------------------------------------------------------------------
    | Space Weather
    |----------------------------------------------------------------------
    |
    | How wide the card's drawing of the way from the Sun to Earth is, the
    | least the card is high, and how high the drawer's map of the inner
    | solar system is, in points.
    |
    */
    'earth' => [
        // On the Earth page: the whole disc's width and height beside the count of events.
        'disc_width' => 360,
        'disc_height' => 340,
    ],

    'space_weather' => [
        // Discover's section of what is worth following: how many it lists, and how far back
        // something that reached Earth still counts as happening now.
        'section_most' => 6,
        'section_hours' => 48,

        'card_map_width' => 340,
        'card_height' => 150,
        'map_height' => 460,

        // On the Space Weather page: the map's width and height beside the verdict, and how many
        // records the activity list shows before it is asked for all of them.
        'page_map_width' => 440,
        'page_map_height' => 300,
        'activity_first' => 40,

        // The most records History lists for a stretch of days; a search narrows it.
        'history_most' => 200,
    ],

    'lists' => [
        'most_columns' => 3,
        'least_card_width' => 220,
        'gap' => 24,
        'usual_width' => 756,
        'picture' => [
            'shape' => 0.62,
            'least_height' => 120,
            'most_height' => 320,
        ],
        'caption_height' => 76,
        'first_rows' => 8,
        'overscan' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | A Library Item's Frame
    |--------------------------------------------------------------------------
    |
    | The picture's or the player's frame in a library drawer: its height
    | before the drawer has been laid out, the least it is given, and what
    | the first screen holds under it in points (the column's top padding,
    | the gap, the action row, and a margin).
    |
    */

    'library_frame' => [
        'first_height' => 480,
        'least_height' => 240,
        'under_frame' => 72,
    ],

];
