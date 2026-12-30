<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Title
    |--------------------------------------------------------------------------
    |
    | The title the main application presents: its window's title, which it
    | goes back to when a story or a library item closes. APP_TITLE when it
    | is set, else the app's name.
    |
    */

    'title' => env('APP_TITLE', env('APP_NAME', 'Stargazer')),

    /*
    |--------------------------------------------------------------------------
    | Version
    |--------------------------------------------------------------------------
    |
    | The application's own version, for the application to show.
    |
    */

    'version' => env('APP_VERSION', '0.1.0'),

    /*
    |--------------------------------------------------------------------------
    | Database
    |--------------------------------------------------------------------------
    |
    | When true, the main application creates its sqlite file if missing and
    | runs pending migrations from database/migrations before startup().
    |
    */

    'use_database' => true,

    /*
    |--------------------------------------------------------------------------
    | Memory Limit
    |--------------------------------------------------------------------------
    |
    | PHP's memory_limit, set by App\Providers\AppServiceProvider when the
    | application registers its providers.
    |
    */

    'runtime_memory_limit' => env('RUNTIME_MEMORY_LIMIT', '512M'),

    'presentation' => [
        'mode' => 'none'
    ]
];
