<?php

use App\SpaceWeather\Simulator\Engine;
use App\SpaceWeather\Simulator\Launch;
use App\SpaceWeather\Simulator\Target;
use App\SpaceWeather\Simulator\Conditions;

/**
 * The simulator's engine runs in a Box3D world with no network and no window. Each test hands it
 * its own launches, conditions and targets.
 */
function simWind(): Conditions
{
    return new Conditions(450.0, 0.2e-7);
}

function simLaunch(float $speed, float $longitude = 0.0, float $latitude = 0.0, float $halfAngle = 30.0, string $at = '2026-12-21T06:00Z', string $id = '2026-12-21T04:00:00-CME-001'): Launch
{
    return new Launch($id, new DateTimeImmutable($at), $longitude, $latitude, $halfAngle, $speed);
}

/** Earth alone, dead ahead on the line every longitude is counted from. */
function simEarth(): array
{
    return [new Target('Earth', 1.0, 0.0)];
}

/**
 * The drag-based model's own answer for an eruption faster than the wind: hours from 21.5 solar
 * radii to one astronomical unit, and its speed there.
 *
 * @return array{float, float}
 */
function simClosedForm(float $speed, Conditions $conditions): array
{
    $radius = 695_700.0;
    $perHour = 3600.0 / $radius;
    $drag = $conditions->drag * $radius;
    $past = ($speed - $conditions->wind) * $perHour;
    $wind = $conditions->wind * $perHour;
    $far = 149_597_870.7 / $radius;

    for ($hours = 0.0; $hours < 400.0; $hours += 0.001) {
        if (21.5 + $wind * $hours + log(1.0 + $drag * $past * $hours) / $drag >= $far) {
            return [$hours, ($past / (1.0 + $drag * $past * $hours) + $wind) / $perHour];
        }
    }

    return [INF, 0.0];
}

it('reaches Earth when and as fast as the drag-based model says', function (float $speed): void {
    $outcome = (new Engine())->run([simLaunch($speed)], simWind(), simEarth());
    $arrival = $outcome->arrival('2026-12-21T04:00:00-CME-001', 'Earth');
    [$hours, $there] = simClosedForm($speed, simWind());

    expect($arrival)->not->toBeNull()
        ->and(($arrival->at->getTimestamp() - strtotime('2026-12-21T06:00Z')) / 3600.0)->toEqualWithDelta($hours, 0.2)
        ->and($arrival->speed)->toEqualWithDelta($there, 5.0)
        ->and($arrival->headOn)->toBe(1.0);
})->with([600.0, 1200.0, 2500.0]);

it('speeds a slow eruption up and slows a fast one down, toward the wind', function (): void {
    $engine = new Engine();
    $slow = $engine->run([simLaunch(300.0)], simWind(), simEarth())->arrival('2026-12-21T04:00:00-CME-001', 'Earth');
    $fast = $engine->run([simLaunch(2000.0)], simWind(), simEarth())->arrival('2026-12-21T04:00:00-CME-001', 'Earth');

    expect($slow->speed)->toBeGreaterThan(300.0)->toBeLessThan(450.0)
        ->and($fast->speed)->toBeLessThan(2000.0)->toBeGreaterThan(450.0)
        ->and($fast->at < $slow->at)->toBeTrue();
});

it('misses a target outside its spread, and counts north and south as well as east and west', function (): void {
    $engine = new Engine();
    $aside = $engine->run([simLaunch(1200.0, longitude: 90.0)], simWind(), simEarth());
    $above = $engine->run([simLaunch(1200.0, latitude: 40.0)], simWind(), simEarth());
    $edge = $engine->run([simLaunch(1200.0, longitude: 15.0, latitude: 15.0)], simWind(), simEarth())->arrival('2026-12-21T04:00:00-CME-001', 'Earth');

    expect($aside->arrivals)->toBe([])
        ->and($above->arrivals)->toBe([])
        ->and($edge)->not->toBeNull()
        ->and($edge->offAxis)->toEqualWithDelta(21.1, 0.2)
        ->and($edge->headOn)->toEqualWithDelta(1.0 - 21.1 / 30.0, 0.01);
});

it('reaches each planet inside its spread in the order of their distance', function (): void {
    $targets = [new Target('Mercury', 0.39, 5.0), new Target('Venus', 0.72, -10.0), new Target('Earth', 1.0, 0.0), new Target('Mars', 1.52, 120.0)];
    $outcome = (new Engine())->run([simLaunch(1500.0)], simWind(), $targets);

    expect(array_map(fn ($arrival) => $arrival->target, $outcome->arrivals))->toBe(['Mercury', 'Venus', 'Earth']);
});

it('gives the same outcome for the same launches, and an earlier arrival for a faster one', function (): void {
    $engine = new Engine();
    $first = $engine->run([simLaunch(900.0)], simWind(), simEarth());
    $again = $engine->run([simLaunch(900.0)], simWind(), simEarth());
    $faster = $engine->run([simLaunch(900.0)->with(speed: 1800.0)], simWind(), simEarth());

    expect($again->arrivals)->toEqual($first->arrivals)
        ->and($again->tracks)->toBe($first->tracks)
        ->and($faster->arrivals[0]->at < $first->arrivals[0]->at)->toBeTrue();
});

it('runs two eruptions on one path without either stopping the other', function (): void {
    $slow = simLaunch(500.0, id: 'slow');
    $fast = simLaunch(2200.0, at: '2026-12-21T18:00Z', id: 'fast');
    $outcome = (new Engine())->run([$slow, $fast], simWind(), simEarth());
    $alone = (new Engine())->run([$fast], simWind(), simEarth());

    expect($outcome->arrival('fast', 'Earth')->at < $outcome->arrival('slow', 'Earth')->at)->toBeTrue()
        ->and($outcome->arrival('fast', 'Earth')->at)->toEqual($alone->arrival('fast', 'Earth')->at);
});

it('hands back between slices and keeps the leading edge hour by hour', function (): void {
    $run = (new Engine(slice: 100))->steps([simLaunch(1200.0)], simWind(), simEarth());
    $progress = [];
    foreach ($run as $done) {
        $progress[] = $done;
    }
    $outcome = $run->getReturn();
    $track = $outcome->tracks['2026-12-21T04:00:00-CME-001'];

    expect(count($progress))->toBeGreaterThan(3)
        ->and($progress)->toBe(array_values(array_unique($progress)))
        ->and($track[0][1])->toEqualWithDelta(0.1, 0.001)
        ->and($track[0][2])->toEqualWithDelta(1200.0, 1.0)
        ->and($outcome->distance('2026-12-21T04:00:00-CME-001', new DateTimeImmutable('2026-12-21T06:30Z')))->toBeGreaterThan($track[0][1])->toBeLessThan($track[1][1])
        ->and($outcome->distance('2026-12-21T04:00:00-CME-001', new DateTimeImmutable('2026-12-21T05:00Z')))->toBeNull();
});

it('writes a run down as rows of DONKI\'s eruption and shock feeds, tied to each other', function (): void {
    $launch = simLaunch(1200.0);
    $outcome = (new Engine())->run([$launch], simWind(), simEarth());
    $rows = App\SpaceWeather\Simulator\Record::rows([$launch], $outcome);
    $at = $outcome->arrivals[0]->at->format('Y-m-d\TH:i');
    $period = App\SpaceWeather\Recording::period($rows, ...App\SpaceWeather\Simulator\Record::days([$launch], $outcome));

    expect(array_keys(array_filter($rows)))->toBe(['cmes', 'shocks'])
        ->and($rows['shocks'][0]['activityID'])->toBe($at.':00-IPS-001')
        ->and($rows['shocks'][0]['location'])->toBe('Earth')
        ->and($rows['shocks'][0]['linkedEvents'])->toBe([['activityID' => $launch->id]])
        ->and($rows['cmes'][0]['linkedEvents'])->toBe([['activityID' => $at.':00-IPS-001']])
        ->and($rows['cmes'][0]['cmeAnalyses'][0]['speed'])->toBe(1200.0)
        ->and($rows['cmes'][0]['cmeAnalyses'][0]['type'])->toBe('O')
        ->and(count($period->catalog->all()))->toBe(2)
        ->and($period->catalog->evidence($launch->id)->fronts)->toHaveCount(1)
        ->and($period->catalog->evidence($at.':00-IPS-001')->where)->toBe('Earth')
        ->and(App\SpaceWeather\Recording::unpack(App\SpaceWeather\Recording::pack($rows, '2026-12-21', '2026-12-23')))->not->toBeNull();
});

/** A catalog of three eruptions, a model run of the second, and a shock at Earth tied to it. */
function simCatalog(): App\SpaceWeather\Catalog
{
    $eruption = fn (string $id, string $left, float $longitude, float $latitude, float $speed): ProjectSaturnStudios\Stargazer\DONKI\DataObjects\Cme => ProjectSaturnStudios\Stargazer\DONKI\DataObjects\Cme::fromArray([
        'activityID' => $id,
        'startTime' => substr($id, 0, 16).'Z',
        'cmeAnalyses' => [['isMostAccurate' => true, 'time21_5' => $left, 'latitude' => $latitude, 'longitude' => $longitude, 'halfAngle' => 35.0, 'speed' => $speed, 'type' => 'C']],
    ]);

    return new App\SpaceWeather\Catalog([
        'cmes' => [
            $eruption('2024-05-08T05:36:00-CME-001', '2024-05-08T09:00Z', 9.0, -7.0, 870.0),
            $eruption('2024-05-09T09:24:00-CME-001', '2024-05-09T11:30Z', 19.0, -6.0, 1330.0),
            $eruption('2024-05-11T01:36:00-CME-001', '2024-05-11T03:00Z', 51.0, 0.0, 1263.0),
        ],
        'enlil' => [ProjectSaturnStudios\Stargazer\DONKI\DataObjects\WsaEnlilSimulation::fromArray([
            'simulationID' => 'WSA-ENLIL/1/1',
            'modelCompletionTime' => '2024-05-09T15:00Z',
            'estimatedShockArrivalTime' => '2024-05-11T05:02Z',
            'cmeInputs' => [['CMEID' => '2024-05-09T09:24:00-CME-001', 'cmeStartTime' => '2024-05-09T09:24Z', 'time21_5' => '2024-05-09T11:30Z', 'latitude' => -6.0, 'longitude' => 19.0, 'halfAngle' => 35.0, 'speed' => 1330.0]],
            'impactList' => [['location' => 'STEREO A', 'arrivalTime' => '2024-05-11T03:00Z', 'isGlancingBlow' => false]],
        ])],
        'shocks' => [ProjectSaturnStudios\Stargazer\DONKI\DataObjects\InterplanetaryShock::fromArray([
            'activityID' => '2024-05-11T09:30:00-IPS-001',
            'location' => 'Earth',
            'eventTime' => '2024-05-11T09:30Z',
            'instruments' => [],
            'linkedEvents' => [['activityID' => '2024-05-09T09:24:00-CME-001']],
        ])],
    ]);
}

it('works a run from a real eruption and its past, and holds back what left after it', function (): void {
    $run = App\SpaceWeather\Simulator\Run::from(simCatalog(), '2024-05-09T09:24:00-CME-001', simWind());

    expect($run)->not->toBeNull()
        ->and(array_map(fn (Launch $launch) => $launch->id, $run->launches))->toBe(['2024-05-08T05:36:00-CME-001', '2024-05-09T09:24:00-CME-001'])
        ->and($run->pivot)->toEqual(new DateTimeImmutable('2024-05-09T11:30Z'))
        ->and($run->subject()->latitude)->toBe(-6.0)
        ->and($run->subject()->speed)->toBe(1330.0)
        ->and(App\SpaceWeather\Simulator\Run::from(simCatalog(), '2024-05-11T09:30:00-IPS-001', simWind()))->toBeNull();
});

it('changes the outcome when the eruption it is worked from is changed', function (): void {
    $run = App\SpaceWeather\Simulator\Run::from(simCatalog(), '2024-05-09T09:24:00-CME-001', simWind());
    $turned = $run->withSubject($run->subject()->with(longitude: 120.0));
    $faster = $run->withSubject($run->subject()->with(speed: 2600.0));
    $engine = new Engine();
    $at = fn ($run) => $engine->run($run->launches, $run->conditions)->arrival('2024-05-09T09:24:00-CME-001', 'Earth')?->at;

    expect($at($turned))->toBeNull()
        ->and($at($faster) < $at($run))->toBeTrue();
});

it('gives Kp by Newell et al. and the shield\'s reach by Shue et al.', function (): void {
    $quiet = new App\SpaceWeather\Simulator\Effects(6.0, 90.0, 6.0);
    $south = new App\SpaceWeather\Simulator\Effects(20.0, 180.0, 6.0);
    $north = new App\SpaceWeather\Simulator\Effects(20.0, 0.0, 6.0);
    $dense = new App\SpaceWeather\Simulator\Effects(40.0, 180.0, 30.0);

    // 450 km/s, 6 nT at 90°, 6 per cm³: 0.05 + 2.244e-4 × 4,490 + 2.844e-6 × √6 × 450² = 2.47
    expect($quiet->kp(450.0))->toEqualWithDelta(2.47, 0.02)
        ->and($south->kp(600.0))->toBeGreaterThan($north->kp(600.0))
        ->and($north->kp(600.0))->toEqualWithDelta(0.05 + 2.844e-6 * sqrt(6.0) * 600.0 ** 2, 0.001)
        ->and($dense->kp(1500.0))->toBe(9.0)
        ->and(App\SpaceWeather\Simulator\Effects::storm(4.9))->toBeNull()
        ->and(App\SpaceWeather\Simulator\Effects::storm(5.0))->toBe('G1')
        ->and(App\SpaceWeather\Simulator\Effects::storm(9.0))->toBe('G5')
        ->and($quiet->standoff(450.0))->toEqualWithDelta(10.2, 0.2)
        ->and($dense->standoff(900.0))->toBeLessThan(App\SpaceWeather\Simulator\Effects::geostationary());
});

it('writes a storm, a crossing and the flare into a run\'s record, tied to the eruption', function (): void {
    $launch = simLaunch(2000.0, longitude: 10.0, latitude: -5.0);
    $outcome = (new Engine())->run([$launch], simWind(), simEarth());
    $hard = App\SpaceWeather\Simulator\Record::rows([$launch], $outcome, new App\SpaceWeather\Simulator\Effects(40.0, 180.0, 30.0, 'X5.0'), $launch->id);
    $mild = App\SpaceWeather\Simulator\Record::rows([$launch], $outcome, new App\SpaceWeather\Simulator\Effects(3.0, 0.0, 2.0), $launch->id);
    $period = App\SpaceWeather\Recording::period($hard, ...App\SpaceWeather\Simulator\Record::days([$launch], $outcome));
    $shock = $hard['shocks'][0]['activityID'];

    expect(array_map('count', $hard))->toBe(['flares' => 1, 'cmes' => 1, 'shocks' => 1, 'storms' => 1, 'crossings' => 1])
        ->and($hard['flares'][0]['classType'])->toBe('X5.0')
        ->and($hard['flares'][0]['sourceLocation'])->toBe('S05W10')
        ->and($hard['flares'][0]['peakTime'] < $hard['cmes'][0]['startTime'])->toBeTrue()
        ->and($hard['storms'][0]['allKpIndex'][0]['kpIndex'])->toBe(9.0)
        ->and($hard['storms'][0]['linkedEvents'])->toBe([['activityID' => $launch->id], ['activityID' => $shock]])
        ->and(count($hard['cmes'][0]['linkedEvents']))->toBe(4)
        ->and(count($period->catalog->all()))->toBe(5)
        ->and($period->catalog->evidence($hard['storms'][0]['gstID'])->kp[0][1])->toBe(9.0)
        ->and(array_map('count', $mild))->toBe(['flares' => 0, 'cmes' => 1, 'shocks' => 1, 'storms' => 0, 'crossings' => 0])
        ->and(App\SpaceWeather\Simulator\Record::rows([$launch->with(longitude: 120.0)], $outcome, new App\SpaceWeather\Simulator\Effects(6.0, 90.0, 6.0, 'M1.0'), $launch->id)['flares'])->toBe([]);
});
