<?php

return [
    /*
    |----------------------------------------------------------------------
    | Player
    |----------------------------------------------------------------------
    |
    | The driver that plays videos and recordings, by the name its package
    | registers. An installed package does nothing until it is named here.
    | A toolkit plays its video and audio widgets itself, and may use this
    | driver where it cannot.
    |
    */
    'player' => env('MEDIA_PLAYER'),

    /*
    |----------------------------------------------------------------------
    | Sounds
    |----------------------------------------------------------------------
    |
    | The driver that loads short sounds and mixes them, named the same way.
    |
    */
    'sounds' => env('MEDIA_SOUNDS'),

    /*
    |----------------------------------------------------------------------
    | Decoder and Output
    |----------------------------------------------------------------------
    |
    | A library that only decodes, and one that only plays the sound it is
    | given, make a player together. They are used when both are named here
    | and no player is named above.
    |
    */
    'decoder' => env('MEDIA_DECODER'),
    'output' => env('MEDIA_OUTPUT'),
];
