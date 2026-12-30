<?php

return [
    /*
    |----------------------------------------------------------------------
    | What Is Asked Of DONKI
    |----------------------------------------------------------------------
    |
    | 'days_back' is how far back events are asked for: a slow eruption
    | takes about a week to cross to Mars' orbit. 'request_seconds' is how
    | long one feed may take once the app is up, and 'startup_seconds' how
    | long as it starts, when the window waits on the first report.
    | 'recheck_minutes' is how long a report stands before DONKI is asked
    | again.
    |
    */
    'days_back' => 14,

    // DONKI answers for at most this many days in one request, and has nothing before this day.
    'window_days' => 60,
    'first_day' => '2010-04-01',

    // The most a recording's file may be to be opened, and the most eruptions a stretch of days
    // draws on its map before it keeps to those that reach Earth.
    'recording_most_megabytes' => 96,
    'period_most_fronts' => 30,
    'request_seconds' => 10,
    'startup_seconds' => 4,
    'recheck_minutes' => 30,

    /*
    |----------------------------------------------------------------------
    | What Counts
    |----------------------------------------------------------------------
    |
    | A Kp of 'storm_kp' or more is a geomagnetic storm (NOAA's G1). Flares
    | of the classes in 'radio_flares' black out HF radio. Each system on
    | the card looks back the hours given for it. An arrival stays in the
    | verdict for 'arrival_stands_hours' after its expected time, since
    | the forecast is good to about half a day.
    |
    */
    'storm_kp' => 5,
    'radio_flares' => ['M', 'X'],
    'radio_hours' => 48,
    'storm_hours' => 24,
    'particle_hours' => 72,
    'arrival_stands_hours' => 12,

    /*
    |----------------------------------------------------------------------
    | The Map
    |----------------------------------------------------------------------
    |
    | 'reach_au' is how far from the Sun the drawer's map shows; Mars is at
    | about 1.5. The scrubber runs from 'hours_before' now to
    | 'hours_after' the last arrival at Earth, and never less than
    | 'least_hours' in all. 'chains' is how many strings of linked events
    | the drawer lists. Played, the map's clock runs 'play_hours_a_second'
    | hours for each second, and an arrival rings at Earth for
    | 'arrival_rings_hours' after it.
    |
    */
    'reach_au' => 1.7,
    'hours_before' => 24,
    'hours_after' => 24,
    'least_hours' => 96,
    'chains' => 10,
    'play_hours_a_second' => 8,

    /*
    |----------------------------------------------------------------------
    | Notable Times
    |----------------------------------------------------------------------
    |
    | Times worth going back to, for the History tab: a name, what
    | happened, and the days to open. Each is in DONKI's catalog.
    |
    */
    'notable' => [
        ['name' => 'The May 2024 storm', 'what' => 'The strongest geomagnetic storm in two decades. Kp reached 9, the top of the scale.', 'from' => '2024-05-07', 'to' => '2024-05-13'],
        ['name' => 'September 2017', 'what' => 'Thirty-three flares in a week from one region, the strongest an X9.3.', 'from' => '2017-09-04', 'to' => '2017-09-11'],
        ['name' => 'St Patrick\'s Day 2015', 'what' => 'A severe storm, Kp 8, from an eruption that arrived stronger than forecast.', 'from' => '2015-03-14', 'to' => '2015-03-19'],
        ['name' => 'The July 2012 eruption', 'what' => 'One of the fastest eruptions on record. It was aimed away from Earth.', 'from' => '2012-07-21', 'to' => '2012-07-25'],
    ],
    'arrival_rings_hours' => 9,

    /*
    |--------------------------------------------------------------------------
    | The simulator
    |--------------------------------------------------------------------------
    |
    | The simulator carries eruptions out from the Sun by the drag-based
    | model (Vršnak et al. 2013): the solar wind speeds a slow eruption up
    | and slows a fast one down. 'wind' is the solar wind's speed in
    | kilometres a second and 'drag' the model's drag parameter, per
    | kilometre. Both are a run's starting values, not measurements. It is
    | a simplified estimate, never a forecast.
    |
    */
    'simulator' => [
        'wind' => 450.0,
        'drag' => 0.2e-7,

        // What an eruption brings to Earth until a run says otherwise. None of it can be known from
        // the Sun: the magnetic field's strength in nanotesla, its clock angle in degrees (0 north,
        // 180 south) and the protons in a cubic centimetre. These are ordinary solar wind values.
        'field' => 6.0,
        'tilt' => 90.0,
        'density' => 6.0,
    ],
];
