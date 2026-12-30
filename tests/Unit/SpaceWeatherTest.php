<?php

use App\SpaceWeather\Front;
use App\SpaceWeather\Planet;
use App\SpaceWeather\Report;
use App\SpaceWeather\Outlook;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\Cme;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\Flare;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\GeomagneticStorm;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\WsaEnlilSimulation;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\SolarEnergeticParticle;

/**
 * The space weather report is made from DONKI's data objects with no network and no window:
 * each test hands Report::from() the feeds it needs, as DONKI words them.
 */
function weatherRules(): array
{
    return require dirname(__DIR__, 2).'/config/space-weather.php';
}

function weatherNow(): DateTimeImmutable
{
    return new DateTimeImmutable('2026-12-23T20:00Z');
}

/** Every feed answered and empty, with $with laid over them. */
function weatherFeeds(array $with = []): array
{
    $names = ['enlil', 'analyses', 'cmes', 'flares', 'storms', 'shocks', 'particles', 'belts', 'crossings', 'streams', 'notifications'];

    return [...array_fill_keys($names, []), ...$with];
}

function enlilRun(string $completed, ?string $arrival, bool $glancing = false, ?int $kp = null, string $cme = '2026-12-21T16:24:00-CME-001'): WsaEnlilSimulation
{
    return WsaEnlilSimulation::fromArray([
        'simulationID' => 'WSA-ENLIL/'.md5($completed.$cme).'/1',
        'modelCompletionTime' => $completed,
        'au' => 2.0,
        'cmeInputs' => [[
            'cmeStartTime' => '2026-12-21T16:24Z', 'latitude' => 5.0, 'longitude' => 45.0, 'speed' => 385.0, 'halfAngle' => 33.0,
            'time21_5' => '2026-12-22T03:00Z', 'isMostAccurate' => true, 'levelOfData' => 0, 'ipsList' => [], 'CMEID' => $cme,
        ]],
        'estimatedShockArrivalTime' => $arrival,
        'isEarthGB' => $glancing,
        'isEarthMinorImpact' => false,
        'kp_18' => null, 'kp_90' => $kp, 'kp_135' => $kp, 'kp_180' => $kp,
        'impactList' => [['location' => 'STEREO A', 'arrivalTime' => '2026-12-25T02:00Z', 'isGlancingBlow' => false]],
    ]);
}

it('is quiet when nothing reaches Earth and nothing is happening', function () {
    $report = Report::from(weatherFeeds(), weatherNow(), weatherRules());

    expect($report->outlook)->toBe(Outlook::QUIET)
        ->and($report->headline)->toBe('Quiet. Nothing is headed for Earth.')
        ->and($report->arrival)->toBeNull()
        ->and($report->missing)->toBe([])
        ->and(array_map(fn ($system) => $system->flagged, $report->systems))->toBe([false, false, false]);
});

it('watches for a glancing blow the model forecasts below storm level', function () {
    $report = Report::from(weatherFeeds(['enlil' => [enlilRun('2026-12-21T20:09Z', '2026-12-25T12:00Z', true, 4)]]), weatherNow(), weatherRules());

    expect($report->outlook)->toBe(Outlook::WATCH)
        ->and($report->headline)->toBe('A glancing blow from a solar eruption is expected at Earth in 2 days.')
        ->and($report->detail)->toBe('The model forecasts Kp up to 4, below storm level.')
        ->and($report->arrival?->format('Y-m-d H:i'))->toBe('2026-12-25 12:00')
        ->and($report->kp)->toBe(4.0)
        ->and($report->fronts)->toHaveCount(1)
        ->and($report->fronts[0]->glancing)->toBeTrue()
        ->and($report->fronts[0]->targets[0]['location'])->toBe('STEREO A');
});

it('forecasts a storm when the model\'s Kp reaches storm level, and flags power and positioning', function () {
    $report = Report::from(weatherFeeds(['enlil' => [enlilRun('2026-12-21T20:09Z', '2026-12-24T06:00Z', false, 6)]]), weatherNow(), weatherRules());

    expect($report->outlook)->toBe(Outlook::STORM)
        ->and($report->headline)->toBe('A solar eruption is expected at Earth in 10 hours.')
        ->and($report->detail)->toContain('G2 (moderate)')
        ->and($report->systems[1]->flagged)->toBeTrue();
});

it('lets the newest run that reaches Earth stand for an eruption, over a newer run that does not', function () {
    $report = Report::from(weatherFeeds(['enlil' => [
        enlilRun('2026-12-21T20:09Z', '2026-12-25T12:00Z', true, 4),
        enlilRun('2026-12-23T14:00Z', null),
    ]]), weatherNow(), weatherRules());

    expect($report->fronts)->toHaveCount(1)
        ->and($report->fronts[0]->reachesEarth())->toBeTrue();
});

it('drops an arrival once it is further past than the forecast is good for', function () {
    $report = Report::from(weatherFeeds(['enlil' => [enlilRun('2026-12-19T20:09Z', '2026-12-22T12:00Z', false, 4)]]), weatherNow(), weatherRules());

    expect($report->arrival)->toBeNull()
        ->and($report->outlook)->toBe(Outlook::QUIET);
});

it('says a storm is under way from the Kp observed in the last day', function () {
    $storm = GeomagneticStorm::fromArray([
        'gstID' => '2026-12-23T09:00:00-GST-001', 'startTime' => '2026-12-23T09:00Z',
        'allKpIndex' => [['observedTime' => '2026-12-23T12:00Z', 'kpIndex' => 6.33, 'source' => 'NOAA']],
        'linkedEvents' => [['activityID' => '2026-12-21T16:24:00-CME-001']],
    ]);
    $cme = Cme::fromArray(['activityID' => '2026-12-21T16:24:00-CME-001', 'startTime' => '2026-12-21T16:24Z', 'instruments' => [], 'note' => 'A halo.', 'cmeAnalyses' => [['isMostAccurate' => true, 'speed' => 385.0]]]);
    $lone = Cme::fromArray(['activityID' => '2026-12-22T01:00:00-CME-001', 'startTime' => '2026-12-22T01:00Z', 'instruments' => []]);

    $report = Report::from(weatherFeeds(['storms' => [$storm], 'cmes' => [$cme, $lone]]), weatherNow(), weatherRules());

    expect($report->outlook)->toBe(Outlook::STORM)
        ->and($report->headline)->toBe('A geomagnetic storm is under way.')
        ->and($report->detail)->toContain('6.33')
        // The eruption and the storm it caused are one string, oldest first; the eruption tied to nothing is left out.
        ->and($report->chains)->toHaveCount(1)
        ->and(array_map(fn ($event) => $event->kind, $report->chains[0]))->toBe(['Coronal mass ejection', 'Geomagnetic storm'])
        ->and($report->chains[0][0]->note)->toBe('A halo.');
});

it('flags radio for a strong flare and satellites for energetic particles, with nothing headed for Earth', function () {
    $flare = fn (string $class, string $peak) => Flare::fromArray(['flrID' => $peak.'-FLR-001', 'instruments' => [], 'beginTime' => $peak, 'peakTime' => $peak, 'classType' => $class, 'sourceLocation' => 'N15W74']);
    $particles = SolarEnergeticParticle::fromArray(['sepID' => '2026-12-23T10:00:00-SEP-001', 'eventTime' => '2026-12-23T10:00Z', 'instruments' => [['displayName' => 'GOES-P: SEISS']]]);

    $report = Report::from(weatherFeeds([
        'flares' => [$flare('C9.7', '2026-12-23T01:00Z'), $flare('X2.2', '2026-12-23T15:00Z'), $flare('X9.0', '2026-12-12T00:00Z')],
        'particles' => [$particles],
    ]), weatherNow(), weatherRules());

    expect($report->outlook)->toBe(Outlook::WATCH)
        ->and($report->systems[0]->flagged)->toBeTrue()
        ->and($report->systems[0]->reason)->toContain('class X2.2 flare peaked 5 hours ago')
        ->and($report->systems[2]->flagged)->toBeTrue();
});

it('names the feeds that did not answer', function () {
    $report = Report::from(weatherFeeds(['flares' => null, 'storms' => null]), weatherNow(), weatherRules());

    expect($report->missing)->toBe(['flares', 'storms']);
});

it('places an eruption that reaches Earth at Earth when the model says, and any other by its speed', function () {
    $left = new DateTimeImmutable('2026-12-22T00:00Z');
    $bound = new Front('a', $left, 0.0, 30.0, 400.0, new DateTimeImmutable('2026-12-25T00:00Z'), false, []);
    $free = new Front('b', $left, 90.0, 30.0, 500.0, null, false, []);

    expect($bound->distance(new DateTimeImmutable('2026-12-21T23:00Z')))->toBeNull()
        ->and($bound->distance($left))->toEqualWithDelta(0.1, 0.001)
        ->and($bound->distance(new DateTimeImmutable('2026-12-25T00:00Z')))->toEqualWithDelta(1.0, 0.0001)
        ->and($free->distance(new DateTimeImmutable('2026-12-23T00:00Z')))->toEqualWithDelta(0.1 + 500 * 86_400 / 149_597_870.7, 0.0001);
});

it('places the planets where they are', function () {
    // Two days after the December solstice Earth is 91 degrees round from the equinox, near its closest to the Sun.
    [$distance, $longitude] = Planet::EARTH->place(new DateTimeImmutable('2026-12-23T12:00Z'));

    expect($distance)->toEqualWithDelta(0.984, 0.002)
        ->and($longitude)->toEqualWithDelta(91.3, 0.5)
        ->and(Planet::EARTH->fromEarthLine(new DateTimeImmutable('2026-12-23T12:00Z'))[1])->toEqualWithDelta(0.0, 0.0001);

    // Mars was at opposition, in line with Earth, on 16 January 2025.
    expect(abs(Planet::MARS->fromEarthLine(new DateTimeImmutable('2025-01-16T00:00Z'))[1]))->toBeLessThan(1.5);
});

it('lays an eruption out as evidence whose doors are the flare behind it, the model run of it and the notice about it', function () {
    $cme = Cme::fromArray([
        'activityID' => '2026-12-21T16:24:00-CME-001', 'startTime' => '2026-12-21T16:24Z', 'instruments' => [['displayName' => 'SOHO: LASCO/C2']],
        'sourceLocation' => 'N25W45', 'activeRegionNum' => 14592, 'note' => 'Seen to the northwest.',
        'cmeAnalyses' => [['isMostAccurate' => true, 'time21_5' => '2026-12-22T03:00Z', 'latitude' => 22.0, 'longitude' => 45.0, 'halfAngle' => 33.0, 'speed' => 385.0]],
        'linkedEvents' => [['activityID' => '2026-12-21T15:50:00-FLR-001']],
    ]);
    $flare = Flare::fromArray([
        'flrID' => '2026-12-21T15:50:00-FLR-001', 'instruments' => [], 'beginTime' => '2026-12-21T15:50Z', 'peakTime' => '2026-12-21T16:05Z', 'endTime' => '2026-12-21T16:30Z',
        'classType' => 'M2.1', 'sourceLocation' => 'N25W45', 'linkedEvents' => [['activityID' => '2026-12-21T16:24:00-CME-001']],
    ]);
    $run = enlilRun('2026-12-21T20:09Z', '2026-12-25T12:00Z', true, 4);
    $notice = \ProjectSaturnStudios\Stargazer\DONKI\DataObjects\Notification::fromArray([
        'messageID' => '20261221-AL-001', 'messageType' => 'CME', 'messageIssueTime' => '2026-12-21T18:00Z',
        'messageBody' => "## Message Type: CME\n##\n## Summary:\n\nAn eruption was seen.\n\n## Notes:\n\nNone.",
        'linkedEvents' => [['activityID' => '2026-12-21T16:24:00-CME-001']],
    ]);

    $catalog = Report::from(weatherFeeds(['cmes' => [$cme], 'flares' => [$flare], 'enlil' => [$run], 'notifications' => [$notice]]), weatherNow(), weatherRules())->catalog;
    $eruption = $catalog->evidence('2026-12-21T16:24:00-CME-001');

    expect($eruption->kind)->toBe(\App\SpaceWeather\EvidenceKind::ERUPTION)
        ->and($eruption->summary)->toContain('The model has it reach Earth')
        ->and($eruption->note)->toBe('Seen to the northwest.')
        ->and($eruption->fronts)->toHaveCount(1)
        ->and($eruption->fronts[0]->reachesEarth())->toBeTrue()
        ->and(array_column($eruption->facts, 1, 0)['Direction'])->toBe('45° west of the Sun–Earth line, 22° north')
        ->and(array_map(fn ($door) => $door->kind->value, $catalog->doors($eruption)))->toEqualCanonicalizing(['flare', 'run', 'notice']);

    // The ties run both ways: each door leads back.
    foreach ($catalog->doors($eruption) as $door) {
        expect(array_map(fn ($back) => $back->id, $catalog->doors($door)))->toContain($eruption->id);
    }

    $flareEvidence = $catalog->evidence('2026-12-21T15:50:00-FLR-001');
    expect($flareEvidence->flare['latitude'])->toBe(25.0)
        ->and($flareEvidence->flare['longitude'])->toBe(45.0)
        ->and($catalog->evidence('20261221-AL-001')->text)->toBe('An eruption was seen.')
        ->and($catalog->evidence('not-in-the-catalog'))->toBeNull()
        ->and(array_map(fn ($e) => $e->kind->place(), $catalog->all('sun')))->toBe(['sun', 'sun']);
});

it('plays an eruption on its way from now, and one long gone from its start', function () {
    $front = new Front('a', new DateTimeImmutable('2026-12-22T03:00Z'), 45.0, 33.0, 385.0, new DateTimeImmutable('2026-12-25T12:00Z'), true, []);
    $evidence = new \App\SpaceWeather\Evidence('a', \App\SpaceWeather\EvidenceKind::ERUPTION, new DateTimeImmutable('2026-12-21T16:24Z'), 'An eruption.', fronts: [$front]);

    [$from, $hours, $start] = $evidence->span(1.7, weatherNow());
    expect($from->format('Y-m-d H:i'))->toBe('2026-12-22 00:00')
        ->and($start)->toEqualWithDelta(44.0, 0.01)
        ->and($hours)->toBeGreaterThan(81);

    expect($evidence->span(1.7, new DateTimeImmutable('2027-03-01T00:00Z'))[2])->toBe(0.0);
});

it('draws a shock from the eruption it is tied to, and says how far off the model was', function () {
    $cme = Cme::fromArray([
        'activityID' => '2026-12-21T16:24:00-CME-001', 'startTime' => '2026-12-21T16:24Z', 'instruments' => [],
        'cmeAnalyses' => [['isMostAccurate' => true, 'time21_5' => '2026-12-22T03:00Z', 'latitude' => 5.0, 'longitude' => 45.0, 'halfAngle' => 33.0, 'speed' => 385.0]],
        'linkedEvents' => [['activityID' => '2026-12-25T10:30:00-IPS-001']],
    ]);
    $shock = \ProjectSaturnStudios\Stargazer\DONKI\DataObjects\InterplanetaryShock::fromArray([
        'activityID' => '2026-12-25T10:30:00-IPS-001', 'location' => 'Earth', 'eventTime' => '2026-12-25T10:30Z',
        'instruments' => [['displayName' => 'ACE: MAG']], 'linkedEvents' => [['activityID' => '2026-12-21T16:24:00-CME-001']],
    ]);

    $catalog = Report::from(weatherFeeds(['cmes' => [$cme], 'shocks' => [$shock], 'enlil' => [enlilRun('2026-12-21T20:09Z', '2026-12-25T12:00Z')]]), weatherNow(), weatherRules())->catalog;
    $evidence = $catalog->evidence('2026-12-25T10:30:00-IPS-001');

    expect($evidence->scene)->toBe('shock')
        ->and($evidence->where)->toBe('Earth')
        ->and($evidence->plays())->toBeTrue()
        ->and($evidence->fronts)->toHaveCount(1)
        ->and($evidence->fronts[0]->id)->toBe('2026-12-21T16:24:00-CME-001')
        ->and(array_column($evidence->facts, 1, 0)['The model had it'])->toContain('1.5 hours later than it came')
        ->and($evidence->caption)->toContain('a ring where and when the shock was seen');
});

it('gives a stream a scene of its own, played through when it reached Earth, with a caption that says what is measured', function () {
    $stream = \ProjectSaturnStudios\Stargazer\DONKI\DataObjects\HighSpeedStream::fromArray([
        'hssID' => '2026-12-23T14:59:00-HSS-001', 'eventTime' => '2026-12-23T14:59Z', 'instruments' => [['displayName' => 'ACE: SWEPAM']],
    ]);

    $evidence = Report::from(weatherFeeds(['streams' => [$stream]]), weatherNow(), weatherRules())->catalog->evidence('2026-12-23T14:59:00-HSS-001');
    [$from, $hours, $start] = $evidence->span(1.7, weatherNow());

    expect($evidence->scene)->toBe('stream')
        ->and($evidence->where)->toBe('Earth')
        ->and($evidence->fronts)->toBe([])
        ->and($evidence->plays())->toBeTrue()
        ->and($from->format('Y-m-d H:i'))->toBe('2026-12-21 14:59')
        ->and([$hours, $start])->toBe([72, 0.0])
        ->and($evidence->caption)->toContain('When it reached Earth is measured');
});

it('gives an eruption measured only in the plane of the sky a coronagraph view, its side read from the analyst\'s note', function (string $note, ?string $side) {
    $cme = Cme::fromArray([
        'activityID' => '2026-12-23T12:36:00-CME-001', 'startTime' => '2026-12-23T12:36Z', 'instruments' => [], 'note' => $note,
        'cmeAnalyses' => [['isMostAccurate' => true, 'time21_5' => '2026-12-23T22:18Z', 'latitude' => 45.0, 'longitude' => null, 'halfAngle' => 13.0, 'speed' => 361.0, 'measurementTechnique' => 'Plane-of-sky']],
    ]);

    $evidence = Report::from(weatherFeeds(['cmes' => [$cme]]), weatherNow(), weatherRules())->catalog->evidence('2026-12-23T12:36:00-CME-001');
    [$from, $hours, $start] = $evidence->span(1.7, weatherNow());

    expect($evidence->fronts)->toBe([])
        ->and($evidence->scene)->toBe('sky')
        ->and($evidence->plays())->toBeTrue()
        ->and($evidence->sky['side'])->toBe($side)
        ->and($evidence->sky['latitude'])->toBe(45.0)
        ->and(array_column($evidence->facts, 1, 0)['Angle in the sky'])->toBe('45° north of the Sun\'s equator')
        ->and($evidence->summary)->toContain('could not be measured')
        ->and($start)->toBe(0.0)
        // It plays from before it clears the disc until it reaches the edge of the field, 30 solar radii out.
        ->and(\App\SpaceWeather\Coronagraph::distance($evidence->sky, $from))->toBeNull()
        ->and(\App\SpaceWeather\Coronagraph::distance($evidence->sky, $from->modify("+{$hours} hours")))->toBeGreaterThanOrEqual(30.0)
        ->and(\App\SpaceWeather\Coronagraph::distance($evidence->sky, new DateTimeImmutable('2026-12-23T22:18Z')))->toEqualWithDelta(21.5, 0.001);
})->with([
    'spelled out' => ['This CME is visible to the northeast in SOHO LASCO C2/C3.', 'east'],
    'abbreviated' => ['Faint CME observed to the NW in SOHO LASCO C2/C3.', 'west'],
    'a plain side' => ['Narrow CME first seen to the W in SOHO LASCO C2.', 'west'],
    'straight up' => ['A very faint CME seen to the N in SOHO LASCO C2/C3.', null],
]);

it('reads what the archive keeps of a row: its id, its moment, its strength and the words a search finds it by', function () {
    $flare = ['flrID' => '2017-09-06T11:53:00-FLR-001', 'beginTime' => '2017-09-06T11:53Z', 'peakTime' => '2017-09-06T12:02Z', 'classType' => 'X9.3', 'sourceLocation' => 'S09W34', 'note' => 'A halo followed.', 'instruments' => [['displayName' => 'GOES15: SEM/XRS 1.0-8.0']]];
    $storm = ['gstID' => '2024-05-10T15:00:00-GST-001', 'startTime' => '2024-05-10T15:00Z', 'allKpIndex' => [['kpIndex' => 8.0], ['kpIndex' => 9.0]]];
    $feed = \App\SpaceWeather\Feed::FLARES;

    expect($feed->id($flare))->toBe('2017-09-06T11:53:00-FLR-001')
        ->and($feed->moment($flare))->toBe('2017-09-06T12:02Z')
        ->and($feed->strength($flare))->toBe(409.3)
        ->and($feed->strength(['classType' => 'M9.9']))->toBeLessThan($feed->strength(['classType' => 'X1.0']))
        ->and($feed->words($flare))->toContain('solar flare')->toContain('x9.3')->toContain('s09w34')->toContain('halo')->toContain('goes15')
        ->and($feed->make($flare)->classType)->toBe('X9.3')
        ->and($feed->kind())->toBe(\App\SpaceWeather\EvidenceKind::FLARE)
        ->and(\App\SpaceWeather\Feed::STORMS->strength($storm))->toBe(9.0)
        ->and(\App\SpaceWeather\Feed::STORMS->moment($storm))->toBe('2024-05-10T15:00Z')
        ->and(\App\SpaceWeather\Feed::CMES->id([]))->toBeNull()
        // An analysis is part of its eruption: it is kept, and is no record of its own in the catalog.
        ->and(\App\SpaceWeather\Feed::ANALYSES->kind())->toBeNull()
        ->and(\App\SpaceWeather\Feed::ANALYSES->id(['associatedCMEID' => 'c', 'time21_5' => 't', 'versionId' => 2]))->toBe('c@t#2');
});

it('packs a stretch of days into a recording that holds DONKI\'s rows as sent, and reads it back', function () {
    $flare = ['flrID' => '2024-05-10T06:27:00-FLR-001', 'beginTime' => '2024-05-10T06:27Z', 'peakTime' => '2024-05-10T06:54Z', 'classType' => 'X3.9', 'sourceLocation' => 'S17W34', 'instruments' => [], 'someFieldStargazerDoesNotRead' => ['kept' => true]];
    $storm = ['gstID' => '2024-05-10T15:00:00-GST-001', 'startTime' => '2024-05-10T15:00Z', 'allKpIndex' => [['observedTime' => '2024-05-11T00:00Z', 'kpIndex' => 9.0, 'source' => 'NOAA']]];

    $text = \App\SpaceWeather\Recording::pack(['flares' => [$flare], 'storms' => [$storm]], '2024-05-07', '2024-05-13');
    $file = json_decode($text, true);

    // Under DONKI's own names, every feed present, each row exactly as it was given.
    expect($file['format'])->toBe('stargazer.space-weather')
        ->and($file['version'])->toBe(1)
        ->and(array_keys($file['feeds']))->toBe(['WSAEnlilSimulations', 'CMEAnalysis', 'CME', 'FLR', 'GST', 'IPS', 'SEP', 'RBE', 'MPC', 'HSS', 'notifications'])
        ->and($file['feeds']['FLR'])->toBe([$flare])
        ->and($file['feeds']['GST'])->toBe([$storm])
        ->and($file['feeds']['CME'])->toBe([]);

    $held = \App\SpaceWeather\Recording::unpack($text);
    expect($held['from'])->toBe('2024-05-07')
        ->and($held['to'])->toBe('2024-05-13')
        ->and($held['rows']['flares'])->toBe([$flare])
        ->and($held['rows']['storms'])->toBe([$storm]);

    $period = \App\SpaceWeather\Recording::period($held['rows'], $held['from'], $held['to'], 'May');
    expect($period->days())->toBe('7 to 13 May 2024')
        ->and($period->catalog->evidence('2024-05-10T15:00:00-GST-001')->kp[0][1])->toBe(9.0);

    $whole = $period->evidence(30);
    expect($whole->kind)->toBe(\App\SpaceWeather\EvidenceKind::PERIOD)
        ->and($whole->summary)->toBe('May: 2 records, none that can be drawn on the map.')
        ->and(array_column($whole->facts, 1, 0))->toEqualCanonicalizing(['Solar flare' => '1', 'Geomagnetic storm' => '1'])
        ->and($whole->linked)->toBe(['2024-05-10T15:00:00-GST-001']);

    $csv = explode("\n", trim(\App\SpaceWeather\Recording::csv($period->catalog)));
    expect($csv[0])->toBe('when_utc,kind,summary,id,link')
        ->and($csv[1])->toStartWith('2024-05-10T06:54Z,"Solar flare","A class X3.9 flare at S17W34."')
        ->and($csv)->toHaveCount(3);
});

it('opens nothing that is not a recording it reads', function (string $text) {
    expect(\App\SpaceWeather\Recording::unpack($text))->toBeNull();
})->with([
    'not json' => ['when_utc,kind,summary'],
    'another format' => [json_encode(['format' => 'something.else', 'version' => 1, 'from' => '2024-05-07', 'to' => '2024-05-13', 'feeds' => ['FLR' => []]])],
    'a later version' => [json_encode(['format' => 'stargazer.space-weather', 'version' => 2, 'from' => '2024-05-07', 'to' => '2024-05-13', 'feeds' => ['FLR' => []]])],
    'days out of order' => [json_encode(['format' => 'stargazer.space-weather', 'version' => 1, 'from' => '2024-05-13', 'to' => '2024-05-07', 'feeds' => ['FLR' => []]])],
    'no day' => [json_encode(['format' => 'stargazer.space-weather', 'version' => 1, 'from' => 'yesterday', 'to' => '2024-05-07', 'feeds' => ['FLR' => []]])],
    'no feed it knows' => [json_encode(['format' => 'stargazer.space-weather', 'version' => 1, 'from' => '2024-05-07', 'to' => '2024-05-13', 'feeds' => ['XYZ' => []]])],
    'DONKI\'s bare answer' => [json_encode([['flrID' => 'a']])],
]);

it('says how a followed eruption stands: expected, arrived with the model\'s error, overdue, or missing Earth', function () {
    $now = weatherNow();
    $kind = \App\SpaceWeather\EvidenceKind::ERUPTION;
    $front = fn (?string $arrival) => new Front('a', new DateTimeImmutable('2026-12-22T03:00Z'), 45.0, 33.0, 385.0, is_null($arrival) ? null : new DateTimeImmutable($arrival), false, []);
    $eruption = fn (?string $arrival) => new \App\SpaceWeather\Evidence('a', $kind, new DateTimeImmutable('2026-12-21T16:24Z'), 'An eruption.', fronts: [$front($arrival)]);
    $shock = new \App\SpaceWeather\Evidence('s', \App\SpaceWeather\EvidenceKind::SHOCK, new DateTimeImmutable('2026-12-23T10:00Z'), 'A shock.', facts: [['The model had it', 'Wed 23 Dec, 07:00, 3 hours earlier than it came']], where: 'Earth');
    $elsewhere = new \App\SpaceWeather\Evidence('m', \App\SpaceWeather\EvidenceKind::SHOCK, new DateTimeImmutable('2026-12-23T10:00Z'), 'A shock.', where: 'Mars');
    $storm = new \App\SpaceWeather\Evidence('g', \App\SpaceWeather\EvidenceKind::STORM, new DateTimeImmutable('2026-12-23T12:00Z'), 'A geomagnetic storm in which Kp reached 7.');
    $outcome = \App\SpaceWeather\Following::outcome(...);

    expect($outcome($eruption('2026-12-25T12:00Z'), [], $now))->toBe('Expected at Earth in 2 days. Nothing has been recorded arriving yet.')
        ->and($outcome($eruption('2026-12-23T07:00Z'), [$shock], $now))->toBe('It arrived: a shock passed Earth 10 hours ago. The model had it Wed 23 Dec, 07:00, 3 hours earlier than it came.')
        // A storm says more than the shock that began it; a shock somewhere else is no arrival at Earth.
        ->and($outcome($eruption('2026-12-23T07:00Z'), [$shock, $storm], $now))->toBe('It arrived. A geomagnetic storm in which Kp reached 7.')
        ->and($outcome($eruption('2026-12-22T12:00Z'), [$elsewhere], $now))->toBe('It was expected at Earth 32 hours ago. No shock or storm has been tied to it.')
        ->and($outcome($eruption(null), [], $now))->toBe('The model does not have it reach Earth.')
        // Anything but an eruption stands as what it is.
        ->and($outcome($storm, [], $now))->toBe('A geomagnetic storm in which Kp reached 7.');
});

it('finds the feed a kind of record comes from, and offers the kinds that can be followed whole', function () {
    expect(\App\SpaceWeather\Feed::of(\App\SpaceWeather\EvidenceKind::FLARE))->toBe(\App\SpaceWeather\Feed::FLARES)
        ->and(\App\SpaceWeather\Feed::of(\App\SpaceWeather\EvidenceKind::RUN))->toBe(\App\SpaceWeather\Feed::ENLIL)
        ->and(\App\SpaceWeather\Feed::of(\App\SpaceWeather\EvidenceKind::PERIOD))->toBeNull()
        ->and(\App\SpaceWeather\Following::kinds())->toContain(\App\SpaceWeather\EvidenceKind::ERUPTION)->not->toContain(\App\SpaceWeather\EvidenceKind::PERIOD);
});

it('lists what is worth following: what is on its way soonest first, then what reached Earth lately, then the strongest recent flare', function () {
    $flare = fn (string $class, string $peak) => Flare::fromArray(['flrID' => $peak.'-FLR-001', 'instruments' => [], 'beginTime' => $peak, 'peakTime' => $peak, 'classType' => $class, 'sourceLocation' => 'N15W74']);
    $particles = SolarEnergeticParticle::fromArray(['sepID' => '2026-12-23T10:00:00-SEP-001', 'eventTime' => '2026-12-23T10:00Z', 'instruments' => [['displayName' => 'GOES-P: SEISS']]]);
    $eruption = fn (string $id) => Cme::fromArray(['activityID' => $id, 'startTime' => substr($id, 0, 16).'Z', 'instruments' => [], 'cmeAnalyses' => []]);

    $report = Report::from(weatherFeeds([
        'enlil' => [
            enlilRun('2026-12-22T02:00Z', '2026-12-26T09:00Z', true, 4, '2026-12-21T16:24:00-CME-001'),
            enlilRun('2026-12-22T03:00Z', '2026-12-24T09:00Z', false, 5, '2026-12-22T01:00:00-CME-001'),
        ],
        'cmes' => [$eruption('2026-12-21T16:24:00-CME-001'), $eruption('2026-12-22T01:00:00-CME-001')],
        'flares' => [$flare('M1.0', '2026-12-23T01:00Z'), $flare('X2.2', '2026-12-23T15:00Z'), $flare('X9.0', '2026-12-12T00:00Z')],
        'particles' => [$particles],
    ]), weatherNow(), weatherRules());

    $found = $report->worthFollowing(6, 48);

    expect(array_map(fn (array $item) => $item['evidence']->id, $found))->toBe([
        '2026-12-22T01:00:00-CME-001', '2026-12-21T16:24:00-CME-001', '2026-12-23T10:00:00-SEP-001', '2026-12-23T15:00Z-FLR-001',
    ])
        ->and($found[0]['title'])->toBe('Eruption of 22 Dec')
        ->and($found[3]['title'])->toBe('Class X2.2 flare')
        ->and($found[0]['when'])->toStartWith('Reaches Earth in ')
        ->and($found[1]['when'])->toStartWith('Glances Earth in ')
        ->and($found[3]['when'])->toStartWith('Peaked ')
        ->and($report->worthFollowing(2, 48))->toHaveCount(2);
});
