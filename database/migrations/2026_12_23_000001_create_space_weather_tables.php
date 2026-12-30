<?php

use Voyager\Database\Migrations\Migration;
use Voyager\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Every record of DONKI's catalog the app has been given, kept as NASA sent it, so a time
     * already looked at loads without asking again, and can be searched and exported. 'at' is
     * when it happened, in UTC; 'strength' orders flares by class and storms by Kp; 'words' is
     * what a search reads. A span is a stretch of days one feed was asked for and answered.
     */
    public function up(): void
    {
        app('db.schema')->create('space_weather_records', function (Blueprint $table) {
            $table->id();
            $table->string('record_id')->unique();
            $table->string('feed')->index();
            $table->string('at')->index();
            $table->float('strength')->nullable();
            $table->text('words')->nullable();
            $table->text('payload');
            $table->timestamps();
        });

        app('db.schema')->create('space_weather_spans', function (Blueprint $table) {
            $table->id();
            $table->string('feed')->index();
            $table->string('from');
            $table->string('to');
            $table->string('fetched_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        app('db.schema')->dropIfExists('space_weather_spans');
        app('db.schema')->dropIfExists('space_weather_records');
    }
};
