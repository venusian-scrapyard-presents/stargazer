<?php

return [
    'mode' => env('MAIN_PRESENTATION_MODE','toolkit'),
    /*
    |----------------------------------------------------------------------
    | Starting Resolution
    |----------------------------------------------------------------------
    |
    | The width and height the primary output opens at.
    |
    */
    'starting_resolution' => [
        env('PRIMARY_TARGET_STARTING_WIDTH', 1024),
        env('PRIMARY_TARGET_STARTING_HEIGHT', 768),
    ],
];
