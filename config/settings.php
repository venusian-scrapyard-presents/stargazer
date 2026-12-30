<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Defaults
    |--------------------------------------------------------------------------
    |
    | The settings every database starts with, by the key each is kept under
    | in persistent_variables. A key already there is left as it is. NASA
    | posts each Astronomy Picture of the Day on US Eastern time, so that is
    | the app's "today" until the user picks another zone.
    |
    */

    'defaults' => [
        'app.timezone' => 'America/New_York',
    ],

    /*
    |--------------------------------------------------------------------------
    | About
    |--------------------------------------------------------------------------
    |
    | The footer of the settings page, and the page its help button opens.
    |
    */

    'made_by' => 'Made with ADHD by ProjectSaturnStudios  © 2026',

    'website' => 'https://projectsaturnstudios.com/stargazer',

    /*
    |--------------------------------------------------------------------------
    | Credits
    |--------------------------------------------------------------------------
    |
    | Vendors of the ecosystem the app is built in: theirs is no credit to
    | give on the open-source credits page.
    |
    */

    'our_vendors' => [
        'venusian', 'venusian-voyager', 'venusian-surface', 'jovian', 'superconductor',
        'projectsaturnstudios', 'gpio', 'scrapyard-io',
    ],

];
