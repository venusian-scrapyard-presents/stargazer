<?php

use Voyager\Database\Migrations\Migration;
use Voyager\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * What the user kept of an APOD day: the like and when it was made, notes, when the day
     * was first opened (discovered), and whether it has been opened only that once (fresh).
     */
    public function up(): void
    {
        app('db.schema')->table('apod_days', function (Blueprint $table) {
            $table->boolean('liked')->default(false);
            $table->timestamp('liked_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('discovered_at')->nullable();
            $table->boolean('fresh')->default(false);
        });
    }

    public function down(): void
    {
        app('db.schema')->table('apod_days', function (Blueprint $table) {
            $table->dropColumn(['liked', 'liked_at', 'notes', 'discovered_at', 'fresh']);
        });
    }
};
