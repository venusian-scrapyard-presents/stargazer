<?php

namespace App\Discover;

/**
 * How the Discover hero lays a day out.
 */
enum HeroTemplate: string
{
    /** The picture fills the hero, with the copy over it: a picture wide enough to be cropped to the band. */
    case FULL = 'full';

    /** The copy in a column of its own on the left, a playing video beside it. */
    case SPLIT = 'split';
}
