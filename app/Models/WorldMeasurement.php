<?php

namespace App\Models;

use App\Worlds\Beat;
use App\Worlds\Star;
use App\Worlds\Sizes;
use App\Worlds\Opinion;
use Voyager\Database\Instrument\Model;

/** What the user measured of one star in Other Worlds. */
class WorldMeasurement extends Model
{
    protected $fillable = ['star', 'size', 'path', 'days', 'start', 'sizes', 'opinion', 'told'];

    protected function casts(): array
    {
        return ['size' => 'float', 'path' => 'float', 'days' => 'float', 'start' => 'float', 'sizes' => 'array', 'opinion' => Opinion::class];
    }

    public static function of(Star $star): ?self
    {
        return static::query()->firstWhere('star', $star->id);
    }

    /** The planet the user shaped is kept as their measurement of $star, in place of an earlier one. */
    public static function keep(Star $star, float $size, float $path, Beat $beat, Sizes $sizes): self
    {
        return static::query()->updateOrCreate(['star' => $star->id], [
            'size' => $size, 'path' => $path, 'days' => $beat->days, 'start' => $beat->start, 'sizes' => get_object_vars($sizes),
        ]);
    }

    /** Every size the light allowed when it was measured. */
    public function allowed(): Sizes
    {
        return new Sizes(...array_map(floatval(...), $this->sizes));
    }
}
