<?php

use App\Worlds\Light;
use App\Worlds\Opinion;
use App\Worlds\Outcome;
use App\Worlds\Shadow;
use App\Worlds\Star;
use App\Worlds\RawLight;
use Tests\Support\Archive;
use App\Models\WorldCandidate;

/** What NASA's list and a downloaded file of light become, each handed what the archive would have sent. */
function measurableLimits(): array
{
    return ['least_hours' => 10.0, 'most_hours' => 200.0, 'least_depth' => 0.3, 'faintest' => 11.0];
}

it('keeps a row of the archive in the units the app measures in', function () {
    $row = WorldCandidate::row(Archive::row(), measurableLimits());

    expect($row['toi'])->toBe('100.01')
        ->and($row['tic'])->toBe(5000)
        ->and($row['hours'])->toBe(48.0)
        ->and($row['depth'])->toBe(1.0)
        ->and($row['light_years'])->toEqualWithDelta(326.16, 0.01)
        // A star of the Sun's size and gravity has the Sun's mass.
        ->and($row['star_mass'])->toEqualWithDelta(1.0, 0.001)
        ->and($row['measurable'])->toBeTrue();
});

it('settles a dip only by what astronomers call settled', function (?string $word, ?string $outcome) {
    expect(WorldCandidate::row(Archive::row(['tfopwg_disp' => $word]), measurableLimits())['outcome'])->toBe($outcome);
})->with([
    ['CP', 'planet'], ['KP', 'planet'], ['FP', 'false-alarm'], ['FA', 'false-alarm'], ['PC', null], ['APC', null], [null, null],
]);

it('counts a dip as measurable only when all of it is known and all of it is within reach', function (array $but, bool $measurable) {
    expect(WorldCandidate::row(Archive::row($but), measurableLimits())['measurable'])->toBe($measurable);
})->with([
    'as deep as the least' => [['pl_trandep' => 3000.0], true],
    'shallower' => [['pl_trandep' => 2999.0], false],
    'as faint as the faintest' => [['st_tmag' => 11.0], true],
    'fainter' => [['st_tmag' => 11.1], false],
    'round too soon' => [['pl_orbper' => 0.4], false],
    'round too seldom to be seen three times' => [['pl_orbper' => 9.0], false],
    'an orbit nobody knows' => [['pl_orbper' => null], false],
    'an orbit of nothing' => [['pl_orbper' => 0.0], false],
    'a star of unknown size' => [['st_rad' => null], false],
]);

it('takes a star\'s slow drift and its faulty readings out of its light, and leaves its dips', function () {
    $readings = [];
    for ($i = 0; $i < 6 * 720; $i++) {
        $day = $i / 720;
        // Whole averages of ten minutes, so none is half in a dip.
        $dips = abs(intdiv($i, 5) % 288 - 144) < 8;
        // It brightens by a hundredth over six days, and hides one percent every two.
        $readings[] = [2000.0 + $day, 1000.0 * (1 + $day / 600) * ($dips ? 0.99 : 1.0), 0];
    }
    $readings[100] = [2000.0 + 100 / 720, 9000.0, 128];
    $light = RawLight::read(Archive::light($readings))->ready();
    $quiet = array_filter($light->percents, static fn (float $percent): bool => $percent > -0.5);

    expect($light->lowest())->toEqualWithDelta(-1.0, 0.05)
        ->and(max($quiet) - min($quiet))->toBeLessThan(0.1)
        ->and($light->deepestStart(2.0, 3.0))->toEqualWithDelta(1.0, 0.05);
});

it('refuses a file with too little light in it', function () {
    RawLight::read(Archive::light(array_fill(0, 50, [2000.0, 1000.0, 0])))->ready();
})->throws(RuntimeException::class);

it('says how far a dip stands out of the light\'s own flicker', function () {
    $light = static fn (float $depth): Light => new Light(
        $moments = array_map(static fn (int $i): float => $i / 144, range(0, 1440)),
        array_map(static fn (float $day, int $i): float => ($i % 2 ? 0.1 : -0.1) - (abs(Light::since($day, 2.0, 1.0)) < 0.05 ? $depth : 0.0), $moments, array_keys($moments)),
    );

    expect($light(1.0)->stands(2.0, 1.0, 3.0))->toBeGreaterThan(5.0)
        ->and($light(0.0)->stands(2.0, 1.0, 3.0))->toBeLessThan(0.5);
});

it('shows light from where there is the most of it', function () {
    // Two days, a gap of three, then five more.
    $moments = [...array_map(static fn (int $i): float => $i / 100, range(0, 200)), ...array_map(static fn (int $i): float => $i / 100, range(500, 1000))];

    expect((new Light($moments, array_fill(0, count($moments), 0.0)))->fullest(4.0))->toBe(5.0);
});

it('draws a planet across its star for as long as astronomers say it takes', function () {
    $star = Star::from('wasp-18', (require dirname(__DIR__, 2).'/config/worlds.php')['stars']['wasp-18']);

    expect(Shadow::published($star)->hours())->toEqualWithDelta($star->published->crossing, 0.1);
});

it('holds an opinion against what was settled, and nothing against not knowing', function (Opinion $opinion, Outcome $outcome, ?bool $agrees) {
    expect($opinion->agrees($outcome))->toBe($agrees);
})->with([
    [Opinion::PLANET, Outcome::PLANET, true],
    [Opinion::PLANET, Outcome::FALSE_ALARM, false],
    [Opinion::OTHER, Outcome::FALSE_ALARM, true],
    [Opinion::OTHER, Outcome::PLANET, false],
    [Opinion::UNSURE, Outcome::PLANET, null],
]);
