<?php

return [
    /*
    |----------------------------------------------------------------------
    | Mapped Display
    |----------------------------------------------------------------------
    |
    | The display the 'mapped' shell fills, drawn by writing its memory.
    | 'driver' is the ScrapyardIO memory driver that opens it; null uses
    | the one gpio.memory.default names. 'device' is what that driver
    | knows the display by: a connector's name or a framebuffer's number.
    | 'scale' is how many pixels make a point.
    |
    */
    'mapped' => [
        'driver' => env('MAPPED_DISPLAY_DRIVER'),
        'device' => env('MAPPED_DISPLAY_DEVICE'),
        'scale' => (float) env('MAPPED_DISPLAY_SCALE', 1.0),
    ],

    /*
    |----------------------------------------------------------------------
    | Wired Panel
    |----------------------------------------------------------------------
    |
    | The panel the 'panel' shell fills, sent its pixels over a bus.
    | 'circuit' is its name in ScrapyardIO's catalog, and 'config' which
    | of the wirings in config/circuits/<circuit>.php it is made from;
    | null uses that file's default. 'scale' is how many pixels make a
    | point.
    |
    */
    'panel' => [
        'circuit' => env('WIRED_PANEL_CIRCUIT'),
        'config' => env('WIRED_PANEL_CONFIG'),
        'scale' => (float) env('WIRED_PANEL_SCALE', 1.0),
    ],
];
