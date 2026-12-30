<?php

return [
    /*
    |----------------------------------------------------------------------
    | Keyboards
    |----------------------------------------------------------------------
    |
    | The input driver that reads keys and text, by the name its package
    | registers. Null reads a window's keys through the library that made
    | the window. An output with no window reads the machine's keyboard
    | only through a driver named here.
    |
    */
    'keyboard' => [
        'default' => env('INPUT_KEYBOARD'),
    ],

    /*
    |----------------------------------------------------------------------
    | Pointers
    |----------------------------------------------------------------------
    |
    | The input driver that reads the mouse, chosen the same way.
    |
    */
    'pointer' => [
        'default' => env('INPUT_POINTER'),
    ],

    /*
    |----------------------------------------------------------------------
    | Game Controllers
    |----------------------------------------------------------------------
    |
    | The input driver that reads game controllers. Null reads them through
    | the library of the application's output, when that library reads
    | controllers; a toolkit that reads none needs one named here.
    |
    */
    'gamepads' => [
        'default' => env('INPUT_GAMEPADS'),
    ],
];
