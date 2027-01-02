<?php

use Voyager\Database\Migrations\Migration;
use Voyager\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Settings the app keeps between launches, by key, as JSON. Stargazer 0.10 made the same table in a
     * migration of another name: what it kept, the user's NASA key among it, is kept.
     */
    public function up(): void
    {
        if (app('db.schema')->hasTable('persistent_variables')) {
            return;
        }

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
