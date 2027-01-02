<?php

use App\Settings\NasaKey;
use App\Models\ApodDay;
use Tests\Support\BootsStargazer;
use Voyager\Database\Schema\Blueprint;

/** A database an older Stargazer left behind: a packaged app opens the one the version before it used. */
beforeEach(function () {
    $this->app = new BootsStargazer();
    $this->migrations = dirname(__DIR__, 2).'/database/migrations';
});

afterEach(fn () => $this->app->close());

it('takes over a database Stargazer 0.10 made, and keeps the NASA key saved in it', function () {
    $schema = app('db.schema');
    $schema->dropAllTables();
    app('migrator')->getRepository()->createRepository();

    // 0.10's tables that 0.12 has too, under the names its migrations had.
    $schema->create('persistent_variables', function (Blueprint $table) {
        $table->id();
        $table->string('key')->unique();
        $table->json('value');
        $table->timestamps();
    });
    $schema->create('apod_days', function (Blueprint $table) {
        $table->id();
        $table->string('date')->unique();
        $table->string('title')->nullable();
        $table->timestamps();
    });
    foreach (['2026_10_07_202645_create_persistent_variables_table', '2026_10_08_120000_create_apod_days_table'] as $ran) {
        app('migrator')->getRepository()->log($ran, 1);
    }
    app('db')->table('persistent_variables')->insert(['key' => 'nasa.api_key', 'value' => '"a-key-of-their-own"']);
    app('db')->table('apod_days')->insert(['date' => '2026-10-10', 'title' => 'An old day']);

    app('migrator')->run([$this->migrations]);

    expect(NasaKey::stored())->toBe('a-key-of-their-own')
        ->and(ApodDay::query()->count())->toBe(0)
        ->and($schema->hasColumns('apod_days', ['width', 'image_path', 'liked', 'notes']))->toBeTrue()
        ->and($schema->hasTable('world_measurements'))->toBeTrue();
});
