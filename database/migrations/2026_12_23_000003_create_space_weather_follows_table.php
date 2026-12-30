<?php

use Voyager\Database\Migrations\Migration;
use Voyager\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * What the user follows: one record of DONKI's catalog ('record', its id as the target), or
     * every record of a kind ('kind', the kind as the target). 'day' is the day a followed record
     * happened, which says where in the archive its outcome is looked for; 'seen_at' is when the
     * user last looked, in seconds, and anything stored since is new to them.
     */
    public function up(): void
    {
        app('db.schema')->create('space_weather_follows', function (Blueprint $table) {
            $table->id();
            $table->string('what');
            $table->string('target');
            $table->text('label');
            $table->string('day')->nullable();
            $table->unsignedBigInteger('seen_at')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        app('db.schema')->dropIfExists('space_weather_follows');
    }
};
