<?php

namespace Database\Seeders;

use App\Models\PersistentVariable;
use Voyager\Database\Seeder;

/**
 * The settings every database starts with (config/settings.php). A key already there is left
 * as it is.
 */
class PersistentVariableSeeder extends Seeder
{
    public function run(): void
    {
        foreach ((array) config('settings.defaults', []) as $key => $value) {
            PersistentVariable::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
