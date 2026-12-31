<?php

use Voyager\Database\Migrations\Migration;
use Voyager\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * What the user has been told a star they measured was settled as; null until they have. Whoever
     * said what they think of a star that was settled already was told at once, so that is no news.
     */
    public function up(): void
    {
        app('db.schema')->table('world_measurements', function (Blueprint $table) {
            $table->string('told')->nullable();
        });

        app('db')->update("update world_measurements set told = (select outcome from world_candidates where 'toi-' || toi = world_measurements.star) where opinion is not null");
    }

    public function down(): void
    {
        app('db.schema')->table('world_measurements', function (Blueprint $table) {
            $table->dropColumn('told');
        });
    }
};
