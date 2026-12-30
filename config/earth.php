<?php

return [
    /*
    |----------------------------------------------------------------------
    | What Is Asked Of EONET
    |----------------------------------------------------------------------
    |
    | EONET is NASA's curated list of natural events under way. 'days' is
    | how far back an open event must have been seen to be listed.
    | 'request_seconds' is how long EONET may take: it has been seen to
    | take over twenty. 'recheck_minutes' is how long its answer stands
    | before it is asked again. Its last answer is kept on disk and stands
    | in when it does not answer.
    |
    */
    'days' => 30,
    'request_seconds' => 45,
    'recheck_minutes' => 30,

    /*
    |----------------------------------------------------------------------
    | The Satellite Picture
    |----------------------------------------------------------------------
    |
    | An event's picture is a map from GIBS, NASA's daily satellite
    | imagery. 'layers' are true-colour layers that are still being added
    | to, tried in turn: GIBS answers a day a layer does not hold with a
    | blank picture, which is one of fewer than 'blank_bytes'. 'width' and
    | 'height' are the picture asked for, in pixels. 'days' is how many
    | days back the picture can be turned, ending today; it opens
    | 'opens_days_back' before today, since today's passes are still
    | coming in. 'request_seconds' is how long one picture may take.
    |
    */
    'picture' => [
        'layers' => [
            'VIIRS_NOAA20_CorrectedReflectance_TrueColor',
            'VIIRS_NOAA21_CorrectedReflectance_TrueColor',
        ],
        'blank_bytes' => 6000,
        'width' => 1000,
        'height' => 600,
        'days' => 8,
        'opens_days_back' => 1,
        'request_seconds' => 40,
    ],

    /*
    |----------------------------------------------------------------------
    | How Much Of Earth An Event's Picture Shows
    |----------------------------------------------------------------------
    |
    | Degrees of latitude from the picture's top to its bottom, by EONET's
    | category: a fire is small and a cyclone is not. An event that has
    | moved is shown with the path of its last 'track_days' days, in a
    | picture of at most 'most_span' degrees.
    |
    */
    'span' => [
        'wildfires' => 3.0,
        'volcanoes' => 4.0,
        'severeStorms' => 18.0,
        'seaLakeIce' => 8.0,
        'dustHaze' => 16.0,
        'floods' => 6.0,
        'default' => 8.0,
    ],
    'track_days' => 10,
    'most_span' => 50.0,

    /*
    |----------------------------------------------------------------------
    | The Disc
    |----------------------------------------------------------------------
    |
    | The whole sunlit Earth is from EPIC, the camera on the DSCOVR
    | spacecraft a million miles toward the Sun. Its field of view is
    | 'field_degrees' across the picture, which places a latitude and
    | longitude on the disc. At most 'most' of a day's pictures are kept
    | to turn through.
    |
    */
    'disc' => [
        'field_degrees' => 0.6224,
        'most' => 8,
        'request_seconds' => 40,
    ],

    /*
    |----------------------------------------------------------------------
    | Who Reports
    |----------------------------------------------------------------------
    |
    | EONET names the agencies it draws on by short ids. These are their
    | names in full, as EONET's own list of sources gives them; one not
    | listed here is shown by its id.
    |
    */
    'sources' => [
        'AVO' => 'Alaska Volcano Observatory',
        'ABFIRE' => 'Alberta Wildfire',
        'AU_BOM' => 'Australia Bureau of Meteorology',
        'BYU_ICE' => 'Brigham Young University Antarctic Iceberg Tracking Database',
        'BCWILDFIRE' => 'British Columbia Wildfire Service',
        'CALFIRE' => 'California Department of Forestry and Fire Protection',
        'CEMS' => 'Copernicus Emergency Management Service',
        'EO' => 'NASA Earth Observatory',
        'FEMA' => 'Federal Emergency Management Agency',
        'GDACS' => 'Global Disaster Alert and Coordination System',
        'IRWIN' => 'Integrated Reporting of Wildfire Information',
        'IDC' => 'International Charter on Space and Major Disasters',
        'JTWC' => 'Joint Typhoon Warning Center',
        'MBFIRE' => 'Manitoba Wildfire Program',
        'NOAA_NHC' => 'National Hurricane Center',
        'PDC' => 'Pacific Disaster Center',
        'SIVolcano' => 'Smithsonian Institution Global Volcanism Program',
        'NATICE' => 'U.S. National Ice Center',
        'USGS_EHP' => 'USGS Earthquake Hazards Program',
        'DFES_WA' => 'Western Australia Department of Fire and Emergency Services',
    ],

    // How many events Discover lists.
    'section_most' => 4,
];
