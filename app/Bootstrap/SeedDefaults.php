<?php

namespace App\Bootstrap;

use Database\Seeders\PersistentVariableSeeder;
use Voyager\Contracts\Core\FrameworkCore;

/**
 * The settings every database starts with, before anything reads them. The framework
 * migrates at startup but does not seed, so a fresh database gets them here.
 */
class SeedDefaults
{
    public function bootstrap(FrameworkCore $app): void
    {
        $app->make(PersistentVariableSeeder::class)->setContainer($app)->__invoke();
    }
}
