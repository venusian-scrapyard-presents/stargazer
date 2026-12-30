<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Connection Check
    |--------------------------------------------------------------------------
    |
    | Stargazer is online when this address answers a HEAD request within
    | the timeout, in seconds. A yes stands for "remember" seconds, so moving
    | between pages does not ask each time.
    |
    */

    'check' => [
        'url' => 'https://science.nasa.gov/',
        'timeout' => 3,
        'remember' => 30,
    ],
];
