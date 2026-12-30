<?php

use Voyager\Database\Migrations\Migration;
use Voyager\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Settings the app keeps between launches, by key, as JSON.
     */
    public function up(): void
    {
        app('db.schema')->create('persistent_variables', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        app('db.schema')->dropIfExists('persistent_variables');
    }
};
