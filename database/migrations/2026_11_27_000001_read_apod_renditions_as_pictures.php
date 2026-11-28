<?php

use Voyager\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Days stored before the APOD client read a rendition's address (a 48-pixel thumbnail,
     * .../picture.jpg/jcr:content/renditions/...) as the picture itself get the same reading.
     * The 48-pixel file downloaded for such a day is dropped, so the picture comes in again.
     */
    public function up(): void
    {
        $marker = '/jcr:content/renditions/';

        foreach (app('db')->table('apod_days')->where('hdurl', 'like', "%{$marker}%")->whereNotNull('image_path')->pluck('image_path') as $path) {
            is_file($path) && unlink($path);
        }

        app('db')->update("update apod_days set image_path = null where hdurl like '%{$marker}%'");

        foreach (['url', 'hdurl', 'thumbnail_url'] as $column) {
            app('db')->update("update apod_days set {$column} = substr({$column}, 1, instr({$column}, '{$marker}') - 1) where {$column} like '%{$marker}%'");
        }
    }

    public function down(): void {}
};
