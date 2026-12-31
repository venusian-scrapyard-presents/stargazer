<?php

use Voyager\Database\Migrations\Migration;
use Voyager\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * What the user measured of a star in Other Worlds, one for each star: the planet they shaped
     * (its size in Earths and its path), the beat they found (the days between crossings and the
     * moment of one, in days of the star's light), every size the light allows, and what they
     * think crosses a star nobody has settled.
     */
    public function up(): void
    {
        app('db.schema')->create('world_measurements', function (Blueprint $table) {
            $table->id();
            $table->string('star')->unique();
            $table->double('size');
            $table->double('path');
            $table->double('days');
            $table->double('start');
            $table->json('sizes');
            $table->string('opinion')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        app('db.schema')->dropIfExists('world_measurements');
    }
};
