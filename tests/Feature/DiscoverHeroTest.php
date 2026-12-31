<?php

use App\Models\ApodDay;
use App\Apod\ApodCatalog;
use App\Discover\Discover;
use App\Network\Connection;
use App\Network\ConnectionAnswer;
use Tests\Support\BootsStargazer;

/** The hero Discover makes from what NASA answers and what is on disk. */
beforeEach(function () {
    $this->app = new BootsStargazer();
    app()->registerInstance(Connection::class, new Connection(new ConnectionAnswer(true, now()->getTimestamp())));
    $this->discover = new Discover(new ApodCatalog($this->app->pictures));

    ob_start();
    imagepng(imagecreatetruecolor(1600, 800));
    $this->png = (string) ob_get_clean();
    $this->day = static fn (string $date): array => ['date' => $date, 'title' => "Day {$date}", 'explanation' => 'Stars.', 'media_type' => 'image',
        'url' => "https://apod.nasa.gov/{$date}.png", 'hdurl' => "https://apod.nasa.gov/{$date}.png"];
});

afterEach(fn () => $this->app->close());

it('shows the newest day NASA has, its picture kept on disk', function () {
    $this->app->answers = ['apod-basic' => json_encode(array_map($this->day, ApodCatalog::dates('2026-06-01', '2026-06-15'))), 'apod.nasa.gov' => $this->png];
    $slide = $this->app->given($this->discover->load(...))->slides[0];

    expect($slide->opens)->toBe('2026-06-15')
        ->and($slide->image)->toBe("{$this->app->pictures}/2026-06-15.png")
        ->and(file_get_contents($slide->image))->toBe($this->png);
});

it('has none to show when NASA does not answer', function () {
    $this->app->answers = ['apod-basic' => 'down'];

    expect($this->app->given($this->discover->load(...)))->toBeNull();
});

it('asks NASA for nothing when today\'s hero and its story are on disk', function () {
    foreach (['2026-06-01', '2026-06-08', '2026-06-15'] as $date) {
        file_put_contents("{$this->app->pictures}/{$date}.png", $this->png);
        ApodDay::query()->create([...($this->day)($date), 'width' => 1600, 'height' => 800, 'image_path' => "{$this->app->pictures}/{$date}.png"]);
    }

    expect($this->app->given($this->discover->load(...))->slides[0]->opens)->toBe('2026-06-15')
        ->and($this->app->asked)->toBe([]);
});
