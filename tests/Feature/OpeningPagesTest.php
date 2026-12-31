<?php

use App\Models\ApodDay;
use App\Discover\Discover;
use App\Apod\ApodCatalog;
use App\Network\Connection;
use App\Network\ConnectionAnswer;
use Tests\Support\BootsStargazer;

/** What the user is given when a page is opened, by what is already so: a connection or none, a hero on disk or none. */
beforeEach(function () {
    $this->app = new BootsStargazer();
    $this->connected = fn (bool $online) => app()->registerInstance(Connection::class, new Connection(new ConnectionAnswer($online, now()->getTimestamp())));
    app()->registerInstance(Discover::class, new Discover(new ApodCatalog($this->app->pictures)));
});

afterEach(fn () => $this->app->close());

it('gives the offline page, which knows the way back, for a page that needs NASA', function (string $route) {
    ($this->connected)(false);
    $given = $this->app->open($route);

    expect($given->view)->toBe('views.offline.index')->and($given->props['route'])->toBe($route);
})->with(['/', '/apod', '/neo', '/search', '/space-weather', '/earth']);

it('opens what is on disk with no connection', function (string $route, string $view) {
    ($this->connected)(false);

    expect($this->app->open($route)->view)->toBe($view);
})->with([['/library', 'views.library.index'], ['/worlds', 'views.worlds.index'], ['/settings', 'views.settings.index']]);

it('opens Discover on the newest day on disk that the hero can show', function () {
    ($this->connected)(true);
    $days = ['2026-06-10' => [1600, true], '2026-06-12' => [1600, true], '2026-06-13' => [800, true], '2026-06-14' => [1600, false]];
    foreach ($days as $date => [$width, $on_disk]) {
        $picture = "{$this->app->pictures}/{$date}.png";
        $on_disk && imagepng(imagecreatetruecolor($width, 800), $picture);
        ApodDay::query()->create(['date' => $date, 'title' => "Day {$date}", 'explanation' => 'Stars.', 'media_type' => 'image',
            'url' => "https://apod.nasa.gov/{$date}.png", 'hdurl' => "https://apod.nasa.gov/{$date}.png",
            'width' => $width, 'height' => 800, 'image_path' => $on_disk ? $picture : null]);
    }
    $given = $this->app->open('/');

    expect($given->view)->toBe('views.discover.index')
        ->and($given->props['slides'][0]->image)->toBe("{$this->app->pictures}/2026-06-12.png")
        ->and($given->props['slides'][0]->opens)->toBe('2026-06-14');
});

it('opens Discover with no hero yet on a first run', function () {
    ($this->connected)(true);
    $given = $this->app->open('/');

    expect($given->view)->toBe('views.discover.index')->and($given->props['slides'])->toBe([]);
});
