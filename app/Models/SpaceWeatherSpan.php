<?php

namespace App\Models;

use Voyager\Database\Instrument\Model;

/** A stretch of days one of DONKI's feeds was asked for and answered, and when. */
class SpaceWeatherSpan extends Model
{
    protected $fillable = ['feed', 'from', 'to', 'fetched_at'];
}
