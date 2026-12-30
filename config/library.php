<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Searching
    |--------------------------------------------------------------------------
    |
    | Results NASA is asked for at a time, the width a card's preview is asked
    | for in pixels, how many previews are fetched at a time (what a browser
    | opens to one host), and how long a search and a download may take, in
    | seconds.
    |
    */

    'page_size' => 60,

    'preview_width' => 640,

    'previews_at_once' => 6,

    'search_seconds' => 20,

    'download_seconds' => 60,

    /*
    |--------------------------------------------------------------------------
    | A Result's Picture
    |--------------------------------------------------------------------------
    |
    | The sizes NASA keeps of a picture, as its asset list names them
    | (~large.jpg, ~medium.jpg ...), in the order the drawer looks for one to
    | show. The original is used only when it is a JPEG or PNG: some are TIFFs
    | of tens of megabytes.
    |
    */

    'renditions' => ['large', 'medium', 'orig', 'small'],

    /*
    |--------------------------------------------------------------------------
    | A Result's Video
    |--------------------------------------------------------------------------
    |
    | The sizes NASA keeps of a video, as its asset list names them
    | (~medium.mp4, ~orig.mp4 ...), in the order the drawer looks for one to
    | play. Every one is H.264 and streams; not every video has every size.
    | Measured on one 46-minute video: orig 1280 x 720 at 11.3 Mb/s, medium
    | 1280 x 594 at 2.2 Mb/s, small 640 wide, preview 480, mobile 320.
    |
    */

    'video_renditions' => ['medium', 'orig', 'small', 'preview', 'mobile'],

    /*
    |--------------------------------------------------------------------------
    | A Result's Audio
    |--------------------------------------------------------------------------
    |
    | The mp3 files NASA keeps of a recording, as its asset list names them
    | (~128k.mp3), in the order the drawer looks for one to play. Every one
    | of 263 audio results sampled has it. NASA serves its m4a files as
    | application/octet-stream with nosniff, which a web view's player will
    | not take as media; its mp3 files come as audio/mpeg.
    |
    */

    'audio_renditions' => ['128k'],

    /*
    |--------------------------------------------------------------------------
    | Zoom
    |--------------------------------------------------------------------------
    |
    | In percent of the picture fitted to its frame: the largest zoom, and how
    | far the zoom buttons move it.
    |
    */

    'zoom' => [
        'max' => 300,
        'step' => 50,
    ],

    /*
    |--------------------------------------------------------------------------
    | NASA Centers
    |--------------------------------------------------------------------------
    |
    | The center codes NASA's library gives, spelled out for a byline; codes
    | are matched whatever their case (Langley comes as LRC, LaRC and LARC).
    | A code not listed is shown as it is.
    |
    */

    'centers' => [
        'AFRC' => 'Armstrong Flight Research Center',
        'ARC' => 'Ames Research Center',
        'GRC' => 'Glenn Research Center',
        'GSFC' => 'Goddard Space Flight Center',
        'HQ' => 'NASA Headquarters',
        'JPL' => 'Jet Propulsion Laboratory',
        'JSC' => 'Johnson Space Center',
        'KSC' => 'Kennedy Space Center',
        'LARC' => 'Langley Research Center',
        'LRC' => 'Langley Research Center',
        'MSFC' => 'Marshall Space Flight Center',
        'SSC' => 'Stennis Space Center',
    ],
];
