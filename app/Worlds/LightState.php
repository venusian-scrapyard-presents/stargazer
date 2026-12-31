<?php

namespace App\Worlds;

/** Where a star's light has got to. */
enum LightState
{
    /** On disk, ready to be measured. */
    case HELD;
    /** Being fetched, or waiting its turn. */
    case COMING;
    /** MAST or the network did not answer. */
    case FAILED;
    /** TESS has no light of the star that the app can read. */
    case NONE;
    /** Not asked for. */
    case AWAY;
}
