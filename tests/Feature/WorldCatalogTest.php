<?php

use App\Worlds\Beat;
use App\Worlds\Star;
use App\Worlds\Sizes;
use App\Worlds\Lights;
use App\Worlds\Opinion;
use App\Worlds\LightState;
use App\Worlds\Observatory;
use App\Network\Connection;
use App\Settings\Setting;
use App\Worlds\Catalog\Size;
use App\Worlds\Catalog\Year;
use App\Worlds\Catalog\Order;
use App\Worlds\Catalog\Search;
use App\Worlds\Catalog\Settled;
use App\Worlds\Catalog\Candidates;
use App\Worlds\Gigs\PrepareLight;
use App\Worlds\Gigs\KeepCandidates;
use App\Models\WorldCandidate;
use App\Models\WorldMeasurement;
use App\Models\PersistentVariable;
use App\Network\ConnectionAnswer;
use Tests\Support\Archive;
use Tests\Support\BootsStargazer;
use Surface\Toolkits\Views\ViewFinder;

/** NASA's list and the light of its stars, from what is already held and what the archives answer. */
beforeEach(function () {
    $this->app = new BootsStargazer();
    $this->files = $this->app->pictures;
    $this->hold = fn (array ...$rows) => array_map(static fn (array $but) => WorldCandidate::query()->create(WorldCandidate::row(Archive::row($but), config('worlds.measurable'))), $rows);
    $this->found = fn (Search $search): array => array_map(static fn (WorldCandidate $one): string => $one->toi, $search->some(0, 50));
    $this->connected = fn (bool $online) => app()->registerInstance(Connection::class, new Connection(new ConnectionAnswer($online, now()->getTimestamp())));
    $this->observatory = fn (): Observatory => new Observatory(new Lights($this->files), new Candidates($this->files));
    $this->write = function (string $name, string $what): string {
        file_put_contents($path = "{$this->files}/{$name}", $what);

        return $path;
    };
    // A star's light, a dip of one percent every two days, as MAST would send it.
    $this->light = fn (): string => Archive::light(array_map(
        static fn (int $i): array => [2000.0 + $i / 720, 1000.0 + 2 * sin($i * $i) - (abs(fmod($i / 720, 2.0) - 1.0) < 0.05 ? 10.0 : 0.0), 0],
        range(0, 7200),
    ));
});

afterEach(fn () => $this->app->close());

it('finds the dips somebody is looking for', function (Search $search, array $found) {
    ($this->hold)(
        ['toi' => '100.01', 'tid' => 5000, 'pl_rade' => 12.0, 'rowupdate' => '2026-05-01 00:00:00', 'st_tmag' => 9.0],
        ['toi' => '200.01', 'tid' => 1001, 'pl_rade' => 1.0, 'tfopwg_disp' => 'CP', 'pl_orbper' => 0.5, 'rowupdate' => '2026-05-03 00:00:00', 'st_tmag' => 8.0],
        ['toi' => '300.01', 'tid' => 7000, 'pl_rade' => 30.0, 'tfopwg_disp' => 'FP', 'pl_orbper' => 5.0, 'rowupdate' => '2026-05-02 00:00:00', 'st_tmag' => 10.0],
        ['toi' => '400.01', 'tid' => 8000, 'pl_rade' => null, 'pl_trandep' => 100.0, 'rowupdate' => '2026-05-04 00:00:00', 'st_tmag' => 7.0],
    );

    expect(($this->found)($search))->toBe($found)->and($search->count())->toBe(count($found));
})->with([
    'the clear ones, the latest first' => [new Search(), ['200.01', '300.01', '100.01']],
    'the faint ones too' => [new Search(measurable: false), ['400.01', '200.01', '300.01', '100.01']],
    'by its number or its star\'s' => [new Search('TOI 100', measurable: false), ['200.01', '100.01']],
    'words that name nothing' => [new Search('jupiter', measurable: false), []],
    'solved' => [new Search(settled: Settled::SOLVED), ['200.01', '300.01']],
    'unsolved' => [new Search(settled: Settled::UNSOLVED), ['100.01']],
    'by size' => [new Search(size: Size::GIANT), ['100.01']],
    'by size, with no most' => [new Search(size: Size::LARGER), ['300.01']],
    'by orbit' => [new Search(year: Year::HOURS), ['200.01']],
    'brightest first' => [new Search(order: Order::BRIGHTEST), ['200.01', '100.01', '300.01']],
    'smallest first, unknown last' => [new Search(order: Order::SMALLEST, measurable: false), ['200.01', '100.01', '300.01', '400.01']],
    'two at once' => [new Search(settled: Settled::SOLVED, size: Size::ROCKY), ['200.01']],
]);

it('adds what is new to the list and brings the rest up to date', function () {
    ($this->hold)(['toi' => '100.01'], ['toi' => '200.01']);
    $file = ($this->write)('rows.json', json_encode([Archive::row(['toi' => '200.01', 'tfopwg_disp' => 'CP']), Archive::row(['toi' => '300.01'])]));

    expect((new KeepCandidates($file, once: true))->handle())->toBe(2)
        ->and(WorldCandidate::query()->count())->toBe(3)
        ->and(WorldCandidate::named('toi-200.01')->outcome->value)->toBe('planet')
        ->and(is_file($file))->toBeFalse();
});

it('keeps nothing of an answer that is not a list', function () {
    $file = ($this->write)('rows.json', '{"error":"busy"}');

    expect(fn () => (new KeepCandidates($file, once: true))->handle())->toThrow(RuntimeException::class)
        ->and(WorldCandidate::query()->count())->toBe(0);
});

it('comes with a list that can be read', function () {
    $rows = json_decode(gzdecode(file_get_contents(base_path('resources/worlds/candidates.json.gz'))), true);

    expect(array_diff(array_keys(Archive::row()), array_keys($rows[0])))->toBe([])->and(count($rows))->toBeGreaterThan(8000);
});

it('asks NASA again only when the list was last checked long enough ago', function (int $hours, bool $asks) {
    ($this->hold)([]);
    PersistentVariable::remember(Setting::WORLDS_CHECKED_AT->value, now('UTC')->subHours($hours)->toAtomString());
    $list = new Candidates($this->files);
    $list->refresh(static fn () => null);

    expect((new ReflectionProperty($list, 'busy'))->getValue($list))->toBe($asks);
})->with(fn () => [[(require dirname(__DIR__, 2).'/config/worlds.php')['recheck_hours'] - 1, false], [(require dirname(__DIR__, 2).'/config/worlds.php')['recheck_hours'], true]]);

it('makes a download into light the app can measure, and says whether its dips can be told', function () {
    $from = ($this->write)('star.fits', ($this->light)());
    $told = unserialize(serialize(new PrepareLight($from, "{$this->files}/star.json", 2.0, 3.0)))->handle();
    $light = App\Worlds\Light::read("{$this->files}/star.json");

    expect($told)->toBeTrue()
        ->and($light->start)->toEqualWithDelta(1.0, 0.05)
        ->and($light->lowest())->toEqualWithDelta(-1.0, 0.2)
        ->and(is_file($from))->toBeFalse();
});

it('says how fetching a star\'s light ended', function (string $answer, LightState $state) {
    [$row] = ($this->hold)([]);
    $this->app->answers = ['mast.stsci.edu' => $answer];
    $lights = new Lights($this->files);
    $this->app->given(fn (Closure $then) => $lights->want(Star::of($row), then: $then));

    expect($lights->state(Star::of($row)))->toBe($state);
})->with([
    'TESS has none' => ['{"status":"COMPLETE","data":[]}', LightState::NONE],
    'there was no answer' => ['down', LightState::FAILED],
]);

it('asks for nothing when the light is here', function () {
    [$row] = ($this->hold)([]);
    ($this->write)('toi-100.01.json', '{}');
    $lights = new Lights($this->files);
    $lights->want(Star::of($row));

    expect($lights->state(Star::of($row)))->toBe(LightState::HELD)->and($this->app->asked)->toBe([]);
});

it('starts from the one to learn on and others drawn once for the run', function () {
    ($this->connected)(true);
    ($this->hold)(...array_map(static fn (int $i): array => ['toi' => "{$i}.01", 'tid' => $i, 'tfopwg_disp' => $i % 2 ? 'PC' : 'CP'], range(500, 540)));
    $stars = ($this->observatory)();
    $picks = array_column($stars->picks(), 'id');

    expect($picks[0])->toBe('wasp-18')
        ->and(array_map(static fn (Star $star): bool => $star->settled(), $stars->picks()))->toBe([true, true, true, false])
        ->and(array_column($stars->picks(), 'id'))->toBe($picks);
});

it('draws no star whose dips are too faint to start from', function () {
    ($this->connected)(true);
    ($this->hold)(...array_map(static fn (int $i): array => ['toi' => "{$i}.01", 'pl_trandep' => 10.0, 'tfopwg_disp' => $i % 2 ? 'PC' : 'CP'], range(500, 540)));

    expect(array_column(($this->observatory)()->picks(), 'id'))->toBe(['wasp-18']);
});

it('starts from the stars that came with it when there is no connection or no list', function (bool $online, array $rows) {
    ($this->connected)($online);
    ($this->hold)(...$rows);

    expect(array_column(($this->observatory)()->picks(), 'id'))->toBe(array_keys(config('worlds.stars')));
})->with(['no connection' => [false, [[]]], 'no list' => [true, []]]);

it('opens on the unsettled dip updated last, once its light is here', function () {
    ($this->hold)(
        ['toi' => '100.01', 'rowupdate' => '2026-05-01 00:00:00'],
        ['toi' => '200.01', 'rowupdate' => '2026-05-02 00:00:00'],
        ['toi' => '300.01', 'rowupdate' => '2026-05-03 00:00:00', 'tfopwg_disp' => 'CP'],
    );
    $stars = ($this->observatory)();
    expect($stars->newest()->id)->toBe('wasp-18');
    ($this->write)('toi-200.01.json', '{}');

    expect($stars->newest()->id)->toBe('toi-200.01');
});

it('turns to the dip updated last when the list comes in and its light is already here', function () {
    ($this->connected)(false);
    app()->registerInstance(Observatory::class, ($this->observatory)());
    $page = (new ViewFinder(app()))->component('views.worlds.index', ['opening' => app(Observatory::class)->newest()]);
    ($this->hold)([]);
    ($this->write)('toi-100.01.json', '{}');
    (new ReflectionMethod($page, 'more'))->invoke($page);

    expect($page->opening->id)->toBe('toi-100.01');
});

it('knows one of its own stars by its number on the list', function () {
    expect(app(Observatory::class)->star('toi-'.config('worlds.stars.wasp-18.toi'))->id)->toBe('wasp-18')
        ->and(app(Observatory::class)->star('toi-1.99'))->toBeNull();
});

it('keeps what a solved star is to itself until the user has said', function (string $word, ?Opinion $opinion, bool $revealed, string $told) {
    [$row] = ($this->hold)(['tfopwg_disp' => $word]);
    copy(base_path('resources/worlds/wasp-18.json'), "{$this->files}/toi-100.01.json");
    app()->registerInstance(Observatory::class, ($this->observatory)());
    $star = Star::of($row);
    $kept = WorldMeasurement::keep($star, 12.0, 0.2, new Beat(2.0, 0.5, 1, true, [[0.0, -1.0]]), new Sizes(11.0, 13.0, 0.0, 0.4, 1.0, 1.0));
    $kept->update(['opinion' => $opinion]);
    $views = new ViewFinder(app());
    $bench = $views->component('components.world-bench', ['star' => $star, 'kept' => $kept]);
    $bench->begin();
    $all = json_encode($bench->compared()).$views->component('components.world-row', ['star' => $star, 'measured' => $kept, 'mine' => true])->aside();

    expect($bench->headline())->toBe($told)
        ->and($bench->revealed())->toBe($revealed)
        ->and(str_contains($all, 'Not a planet') || str_contains($all, 'A planet') || str_contains($all, 'false alarm') || str_contains($all, '12 Earths'))->toBe($revealed);
})->with([
    'nothing said yet' => ['FP', null, false, 'What do you think it is?'],
    'right about a false alarm' => ['FP', Opinion::OTHER, true, 'You were right. It is not a planet.'],
    'fooled by one' => ['FP', Opinion::PLANET, true, 'It fooled you. It is not a planet.'],
    'right about a planet' => ['CP', Opinion::PLANET, true, 'You were right. It is a planet.'],
    'could not tell' => ['CP', Opinion::UNSURE, true, 'It is a planet.'],
]);
