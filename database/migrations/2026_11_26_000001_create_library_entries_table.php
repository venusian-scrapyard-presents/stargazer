<?php

use Voyager\Database\Migrations\Migration;
use Voyager\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Every NASA library item the user marked as a favorite, saved, or wrote notes on, with
     * the item as the search gave it, so it can be shown again without searching for it.
     */
    public function up(): void
    {
        app('db.schema')->create('library_entries', function (Blueprint $table) {
            $table->id();
            $table->string('nasa_id')->unique();
            $table->string('media_type');
            $table->text('title');
            $table->text('description')->nullable();
            $table->string('date')->nullable();
            $table->string('center')->nullable();
            $table->text('photographer')->nullable();
            $table->text('location')->nullable();
            $table->text('keywords')->nullable();
            $table->text('preview')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->boolean('liked')->default(false);
            $table->timestamp('liked_at')->nullable();
            $table->boolean('saved')->default(false);
            $table->timestamp('saved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        app('db.schema')->dropIfExists('library_entries');
    }
};
