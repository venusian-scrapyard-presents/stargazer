<?php

use Voyager\Database\Migrations\Migration;
use Voyager\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * The albums NASA keeps a marked item in, so a kept item's details read as a found one's.
     */
    public function up(): void
    {
        app('db.schema')->table('library_entries', function (Blueprint $table) {
            $table->text('album')->nullable();
        });
    }

    public function down(): void
    {
        app('db.schema')->table('library_entries', function (Blueprint $table) {
            $table->dropColumn('album');
        });
    }
};
