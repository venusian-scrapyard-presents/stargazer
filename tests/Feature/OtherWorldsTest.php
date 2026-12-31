<?php

use App\Worlds\Beat;
use App\Worlds\Sizes;
use App\Worlds\Opinion;
use App\Worlds\Observatory;
use App\Worlds\Gigs\FindBeat;
use App\Worlds\Gigs\MeasureSizes;
use App\Models\WorldMeasurement;
use Tests\Support\BootsStargazer;
use Surface\Toolkits\Views\ViewFinder;

/** What the user is told and what is kept as they measure a star, by how far they have got. */
beforeEach(function () {
    $this->app = new BootsStargazer();
    $this->stars = app(Observatory::class);
    $this->bench = function (string $star, array $state): object {
        $bench = (new ViewFinder(app()))->component('components.world-bench', ['star' => $this->stars->star($star), ...$state]);
        $bench->begin();

        return $bench;
    };
    $this->beat = fn (string $star, int $between = 1, bool $holds = true): Beat => new Beat(
        $this->stars->star($star)->published->hours / 24, 0.342, $between, $holds,
        $this->stars->light($this->stars->star($star))->fold($this->stars->star($star)->published->hours / 24, 0.342, 3.4),
    );
});

afterEach(fn () => $this->app->close());

it('says what the marks mean', function (array $marks, ?Closure $beat, string $told) {
    $bench = ($this->bench)('wasp-18', ['marks' => $marks, 'beat' => is_null($beat) ? null : $beat->call($this)]);

    expect($bench->headline())->toBe($told);
})->with([
    'none yet' => [[], null, 'Something keeps dimming this star. How often?'],
    'one' => [[1.0], null, 'Now mark the next dip.'],
    'two, with the beat still being found' => [[1.0, 2.0], null, 'Something crosses this star about every 24.0 hours.'],
    'two that are next to each other' => [[1.0, 1.94], fn () => ($this->beat)('wasp-18'), 'Something crosses this star every 22.6 hours.'],
    'two with a dip between them' => [[1.0, 2.9], fn () => ($this->beat)('wasp-18', 2, false), 'There are dips between your marks.'],
    'two that are not dips' => [[1.0, 1.3], fn () => ($this->beat)('wasp-18', 1, false), 'The dips do not keep that beat.'],
]);

it('lets a planet be kept only once it fits, which is not known until the sizes are', function (?Sizes $sizes, float $size, bool $fits) {
    $bench = ($this->bench)('wasp-18', ['step' => 2, 'beat' => ($this->beat)('wasp-18'), 'sizes' => $sizes]);
    $bench->set($size, 0.33);
    $bench->keep();

    expect($bench->fits())->toBe($fits)
        ->and(WorldMeasurement::query()->count())->toBe($fits ? 1 : 0);
})->with([
    'it fits' => [new Sizes(13.4, 14.7, 0.3, 0.36, 1.05, 0.2), 14.0, true],
    'it is too small' => [new Sizes(13.4, 14.7, 0.3, 0.36, 1.05, 0.2), 8.0, false],
    'the sizes have not come' => [null, 14.0, false],
]);

it('compares a kept planet with what astronomers found', function (string $star, Sizes $sizes, ?Opinion $opinion, string $told) {
    $kept = WorldMeasurement::keep($this->stars->star($star), 14.0, 0.4, ($this->beat)($star), $sizes);
    $kept->update(['opinion' => $opinion]);

    expect(($this->bench)($star, ['kept' => $kept])->headline())->toBe($told);
})->with([
    'theirs is inside the range' => ['wasp-18', new Sizes(13.4, 14.7, 0.3, 0.4, 1.0, 1.0), null, 'The astronomers’ answer is inside yours.'],
    'theirs is outside it' => ['wasp-18', new Sizes(15.0, 16.0, 0.3, 0.4, 1.0, 1.0), null, 'The astronomers landed just outside your range.'],
    'unsettled, and could be a star' => ['toi-4601', new Sizes(12.5, 22.9, 0.9, 1.0, 1.0, 1.0), null, 'This light cannot tell you what it is.'],
    'unsettled, and only a planet would fit' => ['toi-4601', new Sizes(12.5, 16.0, 0.9, 1.0, 1.0, 1.0), null, 'Nobody knows if you are right.'],
    'unsettled, and the user has said' => ['toi-4601', new Sizes(12.5, 22.9, 0.9, 1.0, 1.0, 1.0), Opinion::OTHER, 'Kept. Now it is a matter of waiting.'],
]);

it('keeps one measurement of a star, the latest', function () {
    $star = $this->stars->star('wasp-18');
    foreach ([12.0, 14.0] as $size) {
        WorldMeasurement::keep($star, $size, 0.33, ($this->beat)('wasp-18'), new Sizes(13.4, 14.7, 0.3, 0.36, 1.05, 0.2));
    }

    expect(WorldMeasurement::query()->count())->toBe(1)
        ->and(WorldMeasurement::of($star)->size)->toBe(14.0)
        ->and(WorldMeasurement::of($star)->allowed())->toEqual(new Sizes(13.4, 14.7, 0.3, 0.36, 1.05, 0.2));
});

it('hands a kept measurement back to the bench it came from', function () {
    $page = (new ViewFinder(app()))->component('views.worlds.index', []);
    $page->benches->open(['star' => $this->stars->star('wasp-18'), 'kept' => null]);
    $kept = WorldMeasurement::keep($this->stars->star('wasp-18'), 14.0, 0.33, ($this->beat)('wasp-18'), new Sizes(13.4, 14.7, 0.3, 0.36, 1.05, 0.2));
    $page->keep($kept);

    expect($page->benches->top()['kept'])->toBe($kept)->and($page->measured)->toBe(['wasp-18' => $kept]);
});

it('does the work of a gig from what travels to the worker', function () {
    $star = $this->stars->star('wasp-18');
    $beat = unserialize(serialize(new FindBeat(base_path('resources/worlds/wasp-18.json'), 2.22, 3.16, $star->windowHours)))->handle();
    $sizes = unserialize(serialize(new MeasureSizes($star, $beat->days, $beat->dots)))->handle();

    expect($beat->hours())->toEqualWithDelta($star->published->hours, 0.05)
        ->and($sizes->holds($star->published->size))->toBeTrue();
});
