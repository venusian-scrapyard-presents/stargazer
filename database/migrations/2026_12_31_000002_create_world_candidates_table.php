<?php

use Voyager\Database\Migrations\Migration;
use Voyager\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Every dip in starlight on NASA's list of candidates (the Exoplanet Archive's TESS Objects of
     * Interest). 'toi' is its number there and 'tic' its star's. 'outcome' is what astronomers have
     * settled it as, null until they have. Times are in hours, the depth in percent of the star's
     * light, sizes in Earths for what crosses and in Suns for the star. 'updated' is when the archive
     * last changed the row, which is how the next check asks for only what is new. 'measurable' says
     * the dips can be told by eye: by the numbers at first, and by its light once that has been read.
     */
    public function up(): void
    {
        app('db.schema')->create('world_candidates', function (Blueprint $table) {
            $table->id();
            $table->string('toi')->unique();
            $table->unsignedBigInteger('tic')->index();
            $table->string('outcome')->nullable()->index();
            $table->double('hours')->nullable()->index();
            $table->double('midpoint')->nullable();
            $table->double('depth')->nullable();
            $table->double('crossing')->nullable();
            $table->double('size')->nullable()->index();
            $table->double('star_radius')->nullable();
            $table->double('radius_spread')->nullable();
            $table->double('star_mass')->nullable();
            $table->double('gravity_spread')->nullable();
            $table->double('star_kelvin')->nullable();
            $table->double('brightness')->nullable()->index();
            $table->double('light_years')->nullable()->index();
            $table->string('updated')->index();
            $table->boolean('measurable')->default(false)->index();
        });
    }

    public function down(): void
    {
        app('db.schema')->dropIfExists('world_candidates');
    }
};
