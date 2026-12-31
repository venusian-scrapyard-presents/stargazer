<?php

use App\Worlds\Beat;
use App\Worlds\Star;
use App\Worlds\Light;
use App\Worlds\Sizes;
use App\Worlds\Shadow;
use App\Worlds\Verdict;

/** The rules of Other Worlds, each handed the star, the light and the planet it is about. */
function worldStar(string $id = 'wasp-18'): Star
{
    return Star::from($id, (require dirname(__DIR__, 2).'/config/worlds.php')['stars'][$id]);
}

/** Twelve days of a star's light with nothing in it but what this planet hides. */
function lightWith(Shadow $shadow, float $start): Light
{
    $moments = array_map(static fn (int $i): float => $i / 144, range(0, 12 * 144));

    return new Light($moments, array_map(static fn (float $day): float => $shadow->light(Light::since($day, $shadow->days, $start) * 24), $moments));
}

/** @return list<array{float, float}> the dots this planet would leave */
function dotsOf(Shadow $shadow): array
{
    return array_map(static fn (int $i): array => [$i / 10, $shadow->light($i / 10)], range(-34, 34));
}

it('puts a planet as far out as its star\'s gravity does', function (string $id, float $days, float $orbit) {
    // The orbits astronomers published, in the star's radii.
    expect((new Shadow(worldStar($id), 1.0, 0.0, $days))->orbit())->toEqualWithDelta($orbit, 0.15);
})->with([['wasp-18', 0.94145, 3.48], ['lhs-3844', 0.46293, 7.12]]);

it('hides as much light as the planet covers, less near the star\'s edge, and none beside it', function () {
    expect(Shadow::lost(0.0, 0.1))->toBeLessThan(-1.0)
        ->and(Shadow::lost(0.8, 0.1))->toBeGreaterThan(Shadow::lost(0.0, 0.1))
        ->and(Shadow::lost(1.0, 0.1))->toBeGreaterThan(Shadow::lost(0.8, 0.1))
        ->and(Shadow::lost(1.1, 0.1))->toBe(0.0);
});

it('crosses sooner on a path nearer the edge, and not at all past it', function () {
    $hours = static fn (float $path): float => (new Shadow(worldStar(), 13.9, $path, 0.94145))->hours();

    expect($hours(0.36))->toEqualWithDelta(2.21, 0.1)
        ->and($hours(0.8))->toBeLessThan($hours(0.36))
        ->and($hours(1.2))->toBe(0.0);
});

it('hides nothing from behind its star', function () {
    $planet = new Shadow(worldStar(), 13.9, 0.0, 1.0);

    expect($planet->light(0.0))->toBeLessThan(-1.0)->and($planet->light(12.0))->toBe(0.0);
});

it('finds the beat and the middle of the crossing from two marks that are a little off', function () {
    $beat = Beat::find(lightWith(new Shadow(worldStar(), 13.9, 0.36, 1.1), 0.5), 0.52, 1.59, 3.4);

    expect($beat->holds)->toBeTrue()
        ->and($beat->days)->toEqualWithDelta(1.1, 0.002)
        ->and($beat->start)->toEqualWithDelta(0.5, 0.01);
});

it('counts the dips that were passed over between two marks', function (int $apart) {
    $beat = Beat::find(lightWith(new Shadow(worldStar(), 13.9, 0.36, 1.1), 0.5), 0.5, 0.5 + 1.1 * $apart, 3.4);

    expect($beat->between)->toBe($apart)->and($beat->holds)->toBe($apart === 1);
})->with([1, 2, 3]);

it('does not hold a beat the other dips do not keep', function () {
    expect(Beat::find(lightWith(new Shadow(worldStar(), 13.9, 0.36, 1.1), 0.5), 0.5, 2.0, 3.4)->holds)->toBeFalse();
});

it('does not hold a beat in light that only flickers', function () {
    $moments = array_map(static fn (int $i): float => $i / 144, range(0, 12 * 144));
    $flicker = new Light($moments, array_map(static fn (int $i): float => 0.1 * sin($i * $i), array_keys($moments)));

    expect(Beat::find($flicker, 1.0, 2.3, 3.4)->holds)->toBeFalse();
});

it('puts the middle of a real star\'s crossing in the middle', function () {
    $light = Light::read(dirname(__DIR__, 2).'/resources/worlds/wasp-18.json');
    $low = array_values(array_filter(Beat::find($light, 2.2, 3.1, 3.4)->dots, static fn (array $dot): bool => $dot[1] < -0.5));

    // The dip begins as long before its middle as it ends after it, to within one dot.
    expect($low[0][0] + $low[count($low) - 1][0])->toEqualWithDelta(0.0, 0.11);
});

it('does not reach past a click for a dip farther off', function () {
    $light = lightWith(new Shadow(worldStar(), 13.9, 0.36, 1.1), 0.5);

    expect(abs($light->dipNear(1.52, 0.02, 0.03) - 1.52))->toBeLessThanOrEqual(0.0201);
});

it('takes a click near a dip for the dip', function () {
    $light = lightWith(new Shadow(worldStar(), 13.9, 0.36, 1.1), 0.5);

    expect($light->dipNear(1.54, 0.1, 0.02))->toEqualWithDelta(1.6, 0.03);
});

it('allows the planet that made the light, and says how far off its size could be', function () {
    $star = worldStar();
    $planet = new Shadow($star, 12.0, 0.4, 0.94145);
    $sizes = Sizes::measure($star, $planet->days, dotsOf($planet));

    expect($sizes->holds(12.0))->toBeTrue()
        ->and($sizes->fits($planet, dotsOf($planet)))->toBeTrue()
        // What is not known of the star's own size is not known of the planet's either.
        ->and(($sizes->most - $sizes->least) / 2)->toBeGreaterThanOrEqual(12.0 * $star->radiusSpread * 0.95)
        ->and($sizes->holds(16.0))->toBeFalse();
});

it('allows many sizes for a planet that only clips the edge of its star', function () {
    $light = Light::read(dirname(__DIR__, 2).'/resources/worlds/toi-4601.json');
    $star = worldStar('toi-4601');
    $days = $star->published->hours / 24;
    $deepest = $light->lowestMoment(0.0, 5.0);
    $beat = Beat::find($light, $deepest, $deepest + $days, $star->windowHours);
    $sizes = Sizes::measure($star, $beat->days, $beat->dots);

    expect($beat->holds)->toBeTrue()
        ->and($sizes->holds($star->published->size))->toBeTrue()
        ->and($sizes->most / $sizes->least)->toBeGreaterThan(1.5);
});

it('says what is wrong with a planet that does not fit', function (float $size, float $path, Verdict $verdict) {
    $made = new Shadow(worldStar(), 13.9, 0.36, 0.94145);

    expect(Verdict::on(new Shadow(worldStar(), $size, $path, 0.94145), dotsOf($made), false))->toBe($verdict);
})->with([
    [8.0, 0.36, Verdict::TOO_SMALL],
    [18.0, 0.36, Verdict::TOO_BIG],
    [13.6, 0.0, Verdict::TOO_LONG],
    [14.4, 0.68, Verdict::TOO_SOON],
    [13.9, 0.36, Verdict::NEARLY],
]);

it('has the light of every star it offers', function () {
    foreach (array_keys((require dirname(__DIR__, 2).'/config/worlds.php')['stars']) as $id) {
        $light = Light::read(dirname(__DIR__, 2)."/resources/worlds/{$id}.json");

        expect($light->days())->toBeGreaterThan(20.0)->and($light->lowest())->toBeLessThan(-0.5);
    }
});
