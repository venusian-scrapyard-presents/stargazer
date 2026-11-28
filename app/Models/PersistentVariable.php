<?php

namespace App\Models;

use Voyager\Database\Instrument\Model;

/**
 * A setting the app keeps between launches: a key and a JSON value.
 */
class PersistentVariable extends Model
{
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public static function recall(string $key, mixed $default = null): mixed
    {
        return static::query()->firstWhere('key', $key)?->value ?? $default;
    }

    public static function remember(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
