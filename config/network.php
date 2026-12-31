<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Connection Check
    |--------------------------------------------------------------------------
    |
    | Stargazer is online when this address answers a HEAD request within
    | the timeout, in seconds. It is asked before the window opens, and after
    | that on the event loop: a page opens by the last answer, and an answer
    | older than "remember" seconds is asked for again for the next one.
    |
    */

    'check' => [
        'url' => 'https://science.nasa.gov/',
        'timeout' => 3,
        'remember' => 30,
    ],
];
