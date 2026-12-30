<?php

namespace App\Models;

use Voyager\Database\Instrument\Model;

/** A recording the user opened: its name, the days it covers, and where its copy is kept. */
class SpaceWeatherRecording extends Model
{
    protected $fillable = ['name', 'from', 'to', 'records', 'file'];

    protected function casts(): array
    {
        return ['records' => 'integer'];
    }
}
