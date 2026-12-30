<?php

return [
    /*
    |----------------------------------------------------------------------
    | Default Stager
    |----------------------------------------------------------------------
    |
    | The stager the 'staged' shell boots on, by the name its package
    | registers. None is chosen for you: an installed package does nothing
    | until it is named here.
    |
    */
    'default' => env('WINDOW_STAGES_DEFAULT_LIBRARY'),

    /*
    |----------------------------------------------------------------------
    | Primary Window
    |----------------------------------------------------------------------
    |
    | The stage the 'staged' shell opens. Its title is main.title and its
    | size is main.presentation.starting_resolution. With 'quit_on_close'
    | on, closing it ends the application.
    |
    */
    'window' => [
        'bordered' => true,
        'resizable' => true,
        'quit_on_close' => true,
    ],

    /*
    |----------------------------------------------------------------------
    | Libraries
    |----------------------------------------------------------------------
    |
    | Each package merges its own settings here, under its name.
    |
    */
    'libraries' => [],
];
