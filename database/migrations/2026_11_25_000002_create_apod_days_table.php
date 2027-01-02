<?php

use Voyager\Database\Migrations\Migration;
use Voyager\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Every APOD day the app has seen, so a day loads without asking NASA again. width and
     * height are the original picture's, read from its HD link; image_path is the hero file
     * once downloaded. The table Stargazer 0.10 left under this name held nothing of the user's, and has
     * other columns: it is made anew.
     */
    public function up(): void
    {
        app('db.schema')->dropIfExists('apod_days');
        app('db.schema')->create('apod_days', function (Blueprint $table) {
            $table->id();
            $table->string('date')->unique();
            $table->string('title')->nullable();
            $table->text('explanation')->nullable();
            $table->text('url')->nullable();
            $table->text('hdurl')->nullable();
            $table->string('media_type')->nullable();
            $table->text('copyright')->nullable();
            $table->text('thumbnail_url')->nullable();
            $table->text('permalink')->nullable();
            $table->text('alt')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->text('image_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        app('db.schema')->dropIfExists('apod_days');
    }
};
