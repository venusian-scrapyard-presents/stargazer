<?php

/*
|--------------------------------------------------------------------------
| Colors
|--------------------------------------------------------------------------
|
| Every colour the app paints with, by the app's own name for it, as the
| app has it. sg_color('page') gives one as a Color.
|
| A toolkit's file, config/toolkits/<toolkit>.php, may name one of its own
| system colours for any of these: that colour, read from the toolkit as the
| app starts, then stands in place of the one here, and follows the system's
| appearance, accent and contrast. What is written here is what a toolkit
| with no such colour shows.
|
*/

return [
    // Text, by how much it stands out.
    'text' => '#FFFFFF',
    'text-secondary' => '#BBBBBB',
    'text-tertiary' => '#969696',
    'danger' => '#FF453A',

    // The page behind everything, the lines that divide it, and the fills of fields and groups.
    'page' => '#282828',
    'separator' => '#606060',
    'fill' => '#FFFFFF0D',
    'fill-strong' => '#80808024',

    // The sidebar row of the page that is open, and the ring around a field with the keyboard focus.
    'highlight' => '#FFFFFF1F',
    'focus' => '#0A84FF',

    // The app's own surfaces: the system has no colour for these, so they are the same everywhere.
    'sidebar' => '#2A2A2C',
    'card' => '#2A2A2C',
    'raised' => '#3A3A3C',
    'drawer' => '#1C1C1C',
    'placeholder' => '#606060',
    'avatar' => '#5A5A5E',
    'media' => '#000000',

    // Over a picture, whatever the theme: the shade laid on it, and the text and lines on that shade.
    'scrim' => '#0000008C',
    'scrim-soft' => '#00000040',
    'on-picture' => '#FFFFFF',
    'on-picture-soft' => '#FFFFFFD9',
    'on-picture-faint' => '#FFFFFFB3',

    // Space weather: the outlook's three tints, and what the map of the inner solar system is drawn in.
    'calm' => '#30D158',
    'caution' => '#FF9F0A',
    'sun' => '#FFD60A',
    'earth' => '#4DA3FF',
    // Ice and snow among Earth's events.
    'ice' => '#9BE1F5',

    // A toast's tint, by what it tells.
    'toast-success' => '#28A05A',
    'toast-error' => '#D73C32',
    'toast-info' => '#6E6E76',
];
