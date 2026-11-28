<?php

namespace Database\Seeders;

use Voyager\Database\Seeder;

class DatabaseSeeder extends Seeder
{

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(PersistentVariableSeeder::class);
    }
}
