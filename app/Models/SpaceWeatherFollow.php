<?php

namespace App\Models;

use Voyager\Database\Instrument\Model;

/** Something the user follows: one record of DONKI's catalog, or every record of a kind. */
class SpaceWeatherFollow extends Model
{
    protected $fillable = ['what', 'target', 'label', 'day', 'seen_at'];

    protected function casts(): array
    {
        return ['seen_at' => 'integer'];
    }
}
