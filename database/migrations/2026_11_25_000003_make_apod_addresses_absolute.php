<?php

use Voyager\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Days stored before the APOD client read scheme-relative addresses (//www.youtube.com/...)
     * as https get the same reading, so a stored player opens like a fresh one.
     */
    public function up(): void
    {
        foreach (['url', 'hdurl', 'thumbnail_url', 'permalink'] as $column) {
            app('db')->update("update apod_days set {$column} = 'https:' || {$column} where {$column} like '//%'");
        }
    }

    public function down(): void {}
};
