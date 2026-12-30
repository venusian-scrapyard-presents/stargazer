<?php

return [
    /*
    |----------------------------------------------------------------------
    | Pixel Muxers
    |----------------------------------------------------------------------
    |
    | The drivers that convert a painter's pixels to the format their
    | surface is shown in, by the names their packages register, in the
    | order you prefer them. An installed package does nothing until it is
    | named here. Separate them with commas in the environment.
    |
    */
    'drivers' => array_values(array_filter(array_map('trim', explode(',', (string) env('PIXEL_MUXERS', ''))))),

    /*
    |----------------------------------------------------------------------
    | Routes
    |----------------------------------------------------------------------
    |
    | Names the one driver to use for a pair of formats, whatever the order
    | above: 'ARGB8888:RGB565' => 'name'. It must be one of the drivers
    | named there.
    |
    */
    'routes' => [],
];
