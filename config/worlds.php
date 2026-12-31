<?php

use App\Worlds\Outcome;

return [
    /*
    |--------------------------------------------------------------------------
    | The Stars
    |--------------------------------------------------------------------------
    |
    | The stars Other Worlds offers, in order. Each star's light is in
    | resources/worlds/<id>.json: what the TESS telescope recorded over about
    | 27 days (public, from MAST), averaged to ten minutes, in percent of the
    | star's usual brightness.
    |
    | 'radius' and 'mass' are in Suns, and the two spreads say how well each
    | is known, as a part of itself: 'gravity_spread' is what is not known of
    | how fast a planet goes round. 'sizes' are the least, the most and the
    | first size the planet's size slider gives, in Earths. 'window_hours' is
    | how much is shown either side of a crossing, and 'days_shown' how many
    | days of light at once.
    |
    | 'toi' is its number on NASA's list of candidates. The first of them is
    | the one offered to learn on.
    |
    | 'published' is what astronomers have: the size in Earths, the orbit in
    | hours, how far from the star's middle the planet crosses (0 the middle,
    | 1 the edge), the year it was announced and what it was settled as. One
    | with no outcome is a first estimate that nobody has confirmed. All from
    | the NASA Exoplanet Archive.
    |
    */

    'stars' => [
        'wasp-18' => [
            'toi' => '185.01', 'name' => 'WASP-18', 'note' => 'A clear one, to learn on', 'light_years' => 403, 'color' => '#FFF1C9',
            'radius' => 1.319, 'radius_spread' => 0.046, 'mass' => 1.294, 'gravity_spread' => 0.05,
            'sizes' => [2.0, 24.0, 6.0], 'window_hours' => 3.4, 'days_shown' => 8.0,
            'published' => ['size' => 13.9, 'hours' => 22.595, 'path' => 0.36, 'year' => 2009, 'outcome' => Outcome::PLANET, 'crossing' => 2.21],
        ],
        'lhs-3844' => [
            'toi' => '136.01', 'name' => 'LHS 3844', 'note' => 'A small red star with a small, quick planet', 'light_years' => 49, 'color' => '#FF9A5C',
            'radius' => 0.189, 'radius_spread' => 0.032, 'mass' => 0.151, 'gravity_spread' => 0.04,
            'sizes' => [0.4, 3.0, 2.4], 'window_hours' => 1.4, 'days_shown' => 4.0,
            'published' => ['size' => 1.29, 'hours' => 11.110, 'path' => 0.14, 'year' => 2019, 'outcome' => Outcome::PLANET, 'crossing' => 0.52],
        ],
        'toi-4601' => [
            'toi' => '4601.01', 'name' => 'TOI-4601', 'note' => 'Nobody has settled this one', 'light_years' => 736, 'color' => '#FFE9A8',
            'radius' => 1.275, 'radius_spread' => 0.061, 'mass' => 1.3, 'gravity_spread' => 0.09,
            'sizes' => [2.0, 30.0, 6.0], 'window_hours' => 3.4, 'days_shown' => 12.0,
            'published' => ['size' => 15.2, 'hours' => 66.901, 'path' => null, 'year' => null, 'crossing' => 1.74],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | NASA's List of Candidates
    |--------------------------------------------------------------------------
    |
    | Every dip TESS has found, from the Exoplanet Archive. It starts from
    | the list in resources/worlds/candidates.json.gz, and is asked for what
    | has changed since every 'recheck_hours'. 'columns' are the archive's
    | names for what is kept.
    |
    | A dip can be told by eye when its orbit is between 'least_hours' and
    | 'most_hours', so that several are on show at once, it is 'least_depth'
    | percent deep or more, and its star is no fainter than 'faintest' (a
    | brighter star has a smaller number). Once its light has been read, the
    | dips must go 'stands_out' times deeper than the light's own scatter.
    |
    */

    'recheck_hours' => 24,

    'columns' => [
        'toi', 'tid', 'tfopwg_disp', 'pl_orbper', 'pl_tranmid', 'pl_trandep', 'pl_trandurh', 'pl_rade', 'st_rad', 'st_raderr1',
        'st_logg', 'st_loggerr1', 'st_teff', 'st_tmag', 'st_dist', 'rowupdate',
    ],

    'measurable' => ['least_hours' => 9.6, 'most_hours' => 216.0, 'least_depth' => 0.3, 'faintest' => 11.5, 'stands_out' => 2.2],

    /*
    |--------------------------------------------------------------------------
    | A Star's Light
    |--------------------------------------------------------------------------
    |
    | Light that does not come with the app is fetched from MAST, 'at_once'
    | stars at a time: asked for more, it answers fewer. A file is some two
    | to four megabytes.
    |
    */

    'light' => ['at_once' => 2, 'ask_seconds' => 20, 'download_seconds' => 90],

    /*
    |--------------------------------------------------------------------------
    | Start Here
    |--------------------------------------------------------------------------
    |
    | Beside the star to learn on, how many are drawn from the list each time
    | the app is started: dips astronomers have settled, and dips they have
    | not.
    |
    */

    'start' => ['solved' => 2, 'unsolved' => 1],

    /*
    |--------------------------------------------------------------------------
    | Sizes
    |--------------------------------------------------------------------------
    |
    | A body larger than 'largest_planet' Earths is not a planet: about twice
    | Jupiter's size. 'landmarks' are drawn on the scale of sizes.
    |
    */

    'largest_planet' => 22.0,
    'landmarks' => ['Mars' => 0.53, 'Earth' => 1.0, 'Neptune' => 3.88, 'Jupiter' => 11.2],
];
