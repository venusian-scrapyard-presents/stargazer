<?php

use Voyager\Database\Migrations\Migration;
use Voyager\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * The recordings the user opened: a name, the days each covers, how many records it holds,
     * and its file, kept under storage so it opens again without the file it came from.
     */
    public function up(): void
    {
        app('db.schema')->create('space_weather_recordings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('from');
            $table->string('to');
            $table->unsignedInteger('records')->default(0);
            $table->text('file');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        app('db.schema')->dropIfExists('space_weather_recordings');
    }
};
