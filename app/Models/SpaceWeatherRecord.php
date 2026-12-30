<?php

namespace App\Models;

use Voyager\Database\Instrument\Model;

/** One record of DONKI's catalog as NASA sent it: its feed, when it happened, and its JSON. */
class SpaceWeatherRecord extends Model
{
    protected $fillable = ['record_id', 'feed', 'at', 'strength', 'words', 'payload'];

    protected function casts(): array
    {
        return ['strength' => 'float'];
    }
}
