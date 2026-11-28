<?php

namespace Database\Seeders;

use App\Models\PersistentVariable;
use Voyager\Database\Seeder;

/**
 * The settings every database starts with. A key already there is left as it is.
 */
class PersistentVariableSeeder extends Seeder
{
    public const array DEFAULTS = [
        'app.timezone' => 'America/New_York',
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            PersistentVariable::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
