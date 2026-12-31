<?php

use App\Worlds\Beat;
use App\Worlds\News;
use App\Worlds\Star;
use App\Worlds\Sizes;
use App\Worlds\Lights;
use App\Worlds\Opinion;
use App\Worlds\Settlement;
use App\Worlds\Observatory;
use App\Drawers\DrawerStack;
use App\Network\Connection;
use App\Network\ConnectionAnswer;
use App\Worlds\Catalog\Candidates;
use App\Models\WorldCandidate;
use App\Models\WorldMeasurement;
use Tests\Support\Archive;
use Tests\Support\BootsStargazer;
use Surface\Toolkits\Views\ViewFinder;
use Surface\Contracts\Toolkits\UI\TKTransition;

/** What the user is told once astronomers settle a star they measured, from what they said of it and what the list says now. */
beforeEach(function () {
    $this->app = new BootsStargazer();
    app()->registerInstance(Observatory::class, new Observatory(new Lights($this->app->pictures), new Candidates($this->app->pictures)));
    app()->registerInstance(News::class, $this->news = new News(app(Observatory::class)));
    $this->list = fn (array $but): WorldCandidate => WorldCandidate::query()->create(WorldCandidate::row(Archive::row($but), config('worlds.measurable')));
    $this->measured = function (string $star, ?Opinion $opinion, ?string $told = null, float $least = 11.0): WorldMeasurement {
        $kept = WorldMeasurement::keep(app(Observatory::class)->star($star), $least + 1, 0.2, new Beat(2.0, 0.5, 1, true, [[0.0, -1.0]]), new Sizes($least, $least + 2, 0.0, 0.4, 1.0, 1.0));
        $kept->update(['opinion' => $opinion, 'told' => $told]);

        return $kept;
    };
    $this->connected = fn (bool $online) => app()->registerInstance(Connection::class, new Connection(new ConnectionAnswer($online, now()->getTimestamp())));
});

afterEach(fn () => $this->app->close());

it('is news when a star the user judged is settled and they have not been told', function (string $word, ?Opinion $opinion, ?string $told, int $news) {
    ($this->list)(['tfopwg_disp' => $word]);
    ($this->measured)('toi-100.01', $opinion, $told);

    expect($this->news->count())->toBe($news)->and($this->news->all())->toHaveCount($news);
})->with([
    'settled' => ['CP', Opinion::PLANET, null, 1],
    'not settled' => ['PC', Opinion::PLANET, null, 0],
    'told already' => ['CP', Opinion::PLANET, 'planet', 0],
    'settled another way since' => ['FP', Opinion::PLANET, 'planet', 1],
    'the user has not said what they think' => ['CP', null, null, 0],
]);

it('has the latest settled first', function () {
    foreach (['100.01' => '2026-05-01', '200.01' => '2026-05-03', '300.01' => '2026-05-02'] as $toi => $day) {
        ($this->list)(['toi' => $toi, 'tfopwg_disp' => 'CP', 'rowupdate' => "{$day} 00:00:00"]);
        ($this->measured)("toi-{$toi}", Opinion::PLANET);
    }

    expect(array_map(static fn (Settlement $one): string => $one->star->id, $this->news->all()))->toBe(['toi-200.01', 'toi-300.01', 'toi-100.01']);
});

it('is news of a star that came with the app, too', function () {
    ($this->list)(['toi' => (string) config('worlds.stars.toi-4601.toi'), 'tfopwg_disp' => 'CP']);
    ($this->measured)('toi-4601', Opinion::OTHER);

    expect($this->news->all()[0]->headline())->toBe('It is one after all. TOI-4601 is a planet.');
});

it('is told once its star is opened, and not while what it is is still a secret', function (?Opinion $opinion, ?string $told) {
    ($this->list)(['tfopwg_disp' => 'FP']);
    $kept = ($this->measured)('toi-100.01', $opinion);
    $this->news->told($kept);

    expect($kept->fresh()->told)->toBe($told)->and($this->news->count())->toBe(0);
})->with([[Opinion::PLANET, 'false-alarm'], [null, null]]);

it('says how the user did', function (string $word, Opinion $opinion, float $least, string $headline, string $color, string $behind) {
    ($this->list)(['tfopwg_disp' => $word]);
    ($this->measured)('toi-100.01', $opinion, least: $least);
    [$settled] = $this->news->all();

    expect($settled->headline())->toBe($headline)
        ->and($settled->color())->toBe($color)
        ->and($settled->sides()[1][2])->toBe($behind);
})->with([
    'right' => ['CP', Opinion::PLANET, 11.0, 'You were right. TOI-100.01 is a planet.', 'calm', 'Published at 12 Earths.'],
    'fooled' => ['FP', Opinion::PLANET, 11.0, 'It fooled you. TOI-100.01 is not a planet.', 'caution', 'Its dip is the size a planet’s would be. It still is not one.'],
    'right that it was too big' => ['FP', Opinion::OTHER, 40.0, 'You were right. TOI-100.01 is not a planet.', 'calm', 'It is often two stars passing, or a neighbor’s light.'],
    'could not tell' => ['CP', Opinion::UNSURE, 11.0, 'TOI-100.01 is a planet.', 'text-tertiary', 'Published at 12 Earths.'],
]);

it('turns from one to the next and round again, and stays on one that is there', function () {
    foreach (['100.01', '200.01', '300.01'] as $toi) {
        ($this->list)(['toi' => $toi, 'tfopwg_disp' => 'CP']);
        ($this->measured)("toi-{$toi}", Opinion::PLANET);
    }
    $carousel = (new ViewFinder(app()))->component('components.world-news', ['news' => $this->news->all()]);
    $been = [[$carousel->place(), $carousel->arrives()[0]]];
    foreach (['next', 'next', 'next', 'previous'] as $turn) {
        $carousel->{$turn}();
        $been[] = [$carousel->place(), $carousel->arrives()[0]];
    }
    // The last was opened, so it is gone from the list.
    $carousel->news = array_slice($carousel->news, 0, 2);

    expect($been)->toBe([[0, TKTransition::MOVE_RIGHT], [1, TKTransition::MOVE_RIGHT], [2, TKTransition::MOVE_RIGHT], [0, TKTransition::MOVE_RIGHT], [2, TKTransition::FADE]])
        ->and($carousel->place())->toBe(1);
});

it('puts the latest dip the user has not measured on Discover', function (bool $online, array $held, array $measured, ?string $shown) {
    ($this->connected)($online);
    foreach (['100.01' => '2026-05-01', '200.01' => '2026-05-02', '300.01' => '2026-05-03'] as $toi => $day) {
        ($this->list)(['toi' => $toi, 'rowupdate' => "{$day} 00:00:00", 'tfopwg_disp' => $toi === '300.01' ? 'CP' : 'PC']);
    }
    array_map(fn (string $star) => file_put_contents("{$this->app->pictures}/{$star}.json", '{}'), $held);
    array_map(fn (string $star) => ($this->measured)($star, null), $measured);

    expect(app(Observatory::class)->unexplained()?->id)->toBe($shown);
})->with([
    'the latest unsettled' => [true, [], [], 'toi-200.01'],
    'that one is measured' => [true, [], ['toi-200.01'], 'toi-100.01'],
    'every one is measured' => [true, [], ['toi-100.01', 'toi-200.01'], null],
    'no connection, and the light of an older one is here' => [false, ['toi-100.01'], [], 'toi-100.01'],
    'no connection and no light' => [false, [], [], null],
]);

it('takes what was settled before the user judged it as told when the app is brought up to date', function () {
    ($this->list)(['toi' => '100.01', 'tfopwg_disp' => 'CP']);
    ($this->list)(['toi' => '200.01']);
    ($this->measured)('toi-100.01', Opinion::PLANET);
    ($this->measured)('toi-200.01', Opinion::PLANET);
    $change = require base_path('database/migrations/2026_12_31_000003_add_told_to_world_measurements.php');
    $change->down();
    $change->up();

    expect(WorldMeasurement::query()->orderBy('star')->pluck('told', 'star')->all())->toBe(['toi-100.01' => 'planet', 'toi-200.01' => null]);
});
