<?php

use App\Earth\Disc;
use App\Earth\Earth;
use App\Earth\Event;
use App\Earth\Frame;
use App\Earth\DiscView;
use App\Earth\Sighting;
use App\Earth\EventKind;
use ProjectSaturnStudios\Stargazer\EPIC\DataObjects\EpicImage;
use ProjectSaturnStudios\Stargazer\EONET\DataObjects\EonetEvent;

/**
 * Earth's events are read from EONET's and EPIC's data objects with no network and no window:
 * each test hands them over as NASA words them.
 */
function earthRules(): array
{
    return require dirname(__DIR__, 2).'/config/earth.php';
}

function earthNow(): DateTimeImmutable
{
    return new DateTimeImmutable('2026-12-23T20:00Z');
}

/** @param list<array{string, float, float, ?float, ?string}> $reports each a date, longitude, latitude, magnitude and unit */
function eonetEvent(string $id, string $title, string $category, array $reports): EonetEvent
{
    return EonetEvent::fromArray([
        'id' => $id,
        'title' => $title,
        'link' => 'https://eonet.gsfc.nasa.gov/api/v3/events/'.$id,
        'closed' => null,
        'categories' => [['id' => $category, 'title' => $category]],
        'sources' => [['id' => 'JTWC', 'url' => 'https://www.metoc.navy.mil/jtwc/']],
        'geometry' => array_map(static fn (array $report): array => [
            'date' => $report[0], 'type' => 'Point', 'coordinates' => [$report[1], $report[2]],
            'magnitudeValue' => $report[3] ?? null, 'magnitudeUnit' => $report[4] ?? null,
        ], $reports),
    ]);
}

function cyclone(): Event
{
    return Event::from(eonetEvent('EONET_27376', 'Tropical Cyclone 08P', 'severeStorms', [
        ['2026-12-23T18:00:00Z', -149.0, -13.6, 65.0, 'kts'],
        ['2026-12-22T06:00:00Z', -152.4, -11.2, 35.0, 'kts'],
        ['2026-12-23T00:00:00Z', -150.6, -12.5, 60.0, 'kts'],
    ]));
}

function epicImage(string $time, float $longitude): EpicImage
{
    $vector = ['x' => 63786.4, 'y' => -1206384.4, 'z' => -670470.2];

    return EpicImage::fromArray([
        'identifier' => preg_replace('/\D/', '', $time),
        'caption' => 'Earth',
        'image' => 'epic_1b_'.preg_replace('/\D/', '', $time),
        'version' => '04',
        'date' => $time,
        'centroid_coordinates' => ['lat' => -29.0, 'lon' => $longitude],
        'dscovr_j2000_position' => $vector,
        'lunar_j2000_position' => $vector,
        'sun_j2000_position' => $vector,
        'attitude_quaternions' => ['q0' => 0.7, 'q1' => 0.6, 'q2' => 0.4, 'q3' => 0.0],
    ]);
}

it('reads an event with its reports in order, whatever order EONET lists them in', function () {
    $event = cyclone();

    expect($event->kind)->toBe(EventKind::STORM)
        ->and($event->title)->toBe('Tropical Cyclone 08P')
        ->and(array_map(static fn (Sighting $sighting): string => $sighting->at->format('d H'), $event->sightings))->toBe(['22 06', '23 00', '23 18'])
        ->and($event->latest()->magnitude)->toBe(65.0)
        ->and($event->moved())->toBeTrue()
        ->and($event->sources)->toBe([['name' => 'JTWC', 'url' => 'https://www.metoc.navy.mil/jtwc/']]);
});

it('says what was last reported in a line', function () {
    expect(cyclone()->summary(earthNow()))->toBe('Winds of 65 knots, last reported 2 hours ago');

    $fire = Event::from(eonetEvent('EONET_1', 'Rx Newton', 'wildfires', [['2026-12-19T11:11:00Z', -93.79, 31.12, 939.0, 'acres']]));
    expect($fire->summary(earthNow()))->toBe('939 acres, reported 4 days ago')
        ->and($fire->moved())->toBeFalse();

    $volcano = Event::from(eonetEvent('EONET_2', 'Karangtang Volcano', 'volcanoes', [['2026-12-08T00:00:00Z', 125.4, 2.78, null, null]]));
    expect($volcano->summary(earthNow()))->toBe('reported 15 days ago');
});

it('leaves out an event with no place to show', function () {
    $nowhere = EonetEvent::fromArray(['id' => 'EONET_3', 'title' => 'Nowhere', 'categories' => [['id' => 'floods']], 'sources' => [], 'geometry' => []]);

    expect(Event::from($nowhere))->toBeNull();
});

it('takes the middle of a shape for an event reported as one', function () {
    $shape = EonetEvent::fromArray([
        'id' => 'EONET_4', 'title' => 'Dust', 'categories' => [['id' => 'dustHaze']], 'sources' => [],
        'geometry' => [['date' => '2026-12-20T00:00:00Z', 'type' => 'Polygon', 'coordinates' => [[[10.0, 20.0], [14.0, 20.0], [14.0, 24.0], [10.0, 24.0]]]]],
    ]);

    expect(Event::from($shape)->latest()->longitude)->toBe(12.0)
        ->and(Event::from($shape)->latest()->latitude)->toBe(22.0);
});

it('names a kind EONET has added since as a natural event', function () {
    expect(EventKind::of('auroras'))->toBe(EventKind::OTHER)
        ->and(EventKind::of(null))->toBe(EventKind::OTHER)
        ->and(EventKind::of('seaLakeIce'))->toBe(EventKind::ICE);
});

it('puts a storm before a fire and a fire before an iceberg, and the latest first within a kind', function () {
    $events = Earth::read([
        eonetEvent('ice', 'Iceberg B22A', 'seaLakeIce', [['2026-12-18T00:00:00Z', 162.0, -69.4, 725.0, 'NM^2']]),
        eonetEvent('old-fire', 'Old fire', 'wildfires', [['2026-12-10T00:00:00Z', -93.0, 31.0, 100.0, 'acres']]),
        eonetEvent('storm', 'Cyclone', 'severeStorms', [['2026-12-23T18:00:00Z', -149.0, -13.6, 65.0, 'kts']]),
        eonetEvent('new-fire', 'New fire', 'wildfires', [['2026-12-22T00:00:00Z', -94.0, 32.0, 200.0, 'acres']]),
    ]);

    expect(array_map(static fn (Event $event): string => $event->id, $events))->toBe(['storm', 'new-fire', 'old-fire', 'ice']);
});

it('frames a still event by its kind, around where it is', function () {
    $fire = Event::from(eonetEvent('EONET_1', 'Rx Newton', 'wildfires', [['2026-12-19T11:11:00Z', -93.0, 31.0, 939.0, 'acres']]));
    $frame = $fire->frame(earthRules(), 2.0);

    expect($frame->height())->toBe(3.0)
        ->and($frame->width())->toBe(6.0)
        ->and(($frame->west + $frame->east) / 2)->toBe(-93.0)
        ->and(($frame->south + $frame->north) / 2)->toBe(31.0);
});

it('frames a moving event with its path inside the picture', function () {
    $event = cyclone();
    $frame = $event->frame(earthRules(), 5 / 3);

    foreach ($event->sightings as $sighting) {
        expect($frame->holds($sighting->longitude, $sighting->latitude))->toBeTrue();
    }
    expect($frame->height())->toBeGreaterThanOrEqual(18.0);
});

it('draws only the path of an event\'s last days', function () {
    $iceberg = Event::from(eonetEvent('ice', 'Iceberg B22A', 'seaLakeIce', [
        ['2011-08-30T00:00:00Z', -110.0, -74.0, null, null],
        ['2026-12-11T00:00:00Z', 161.5, -69.2, 725.0, 'NM^2'],
        ['2026-12-18T00:00:00Z', 162.0, -69.4, 725.0, 'NM^2'],
    ]));

    expect(count($iceberg->path(10)))->toBe(2)
        ->and(count($iceberg->measured()))->toBe(2)
        ->and($iceberg->frame(earthRules(), 5 / 3)->height())->toBe(8.0);
});

it('keeps a frame on the map at a pole and at the 180th meridian', function () {
    $frame = Frame::around(179.0, -89.0, 10.0, 2.0);

    expect($frame->south)->toBe(-90.0)
        ->and($frame->north)->toBe(-80.0)
        ->and($frame->east)->toBe(180.0)
        ->and($frame->west)->toBe(160.0);
});

it('places a spot in a frame\'s picture from its top left', function () {
    $frame = new Frame(-10.0, -5.0, 10.0, 5.0);

    expect($frame->place(0.0, 0.0, 200.0, 100.0))->toBe([100.0, 50.0])
        ->and($frame->place(-10.0, 5.0, 200.0, 100.0))->toBe([0.0, 0.0]);
});

it('sizes the disc from how far the camera is', function () {
    // Measured on EPIC's picture of 21 December 2026: the disc is 459 of 1080 pixels in radius.
    $radius = DiscView::radiusFrom(1_381_652.0, (float) earthRules()['disc']['field_degrees']);

    expect(abs($radius - 459 / 1080))->toBeLessThan(0.002);
});

it('places a spot on the disc as on a globe seen straight on, and none on the far side', function () {
    $view = new DiscView('epic', earthNow(), -150.0, 0.0, 0.4, 'https://example.test/epic.jpg');

    [$x, $y] = $view->place(-150.0, 0.0, 100.0);
    expect([round($x, 6), round($y, 6)])->toBe([50.0, 50.0]);

    // North is up and east is to the right.
    expect($view->place(-150.0, 30.0, 100.0)[1])->toBeLessThan(50.0)
        ->and($view->place(-120.0, 0.0, 100.0)[0])->toBeGreaterThan(50.0)
        // A place near the disc's edge is 0.4 of the picture from its middle.
        ->and(round($view->place(-61.0, 0.0, 100.0)[0], 1))->toBe(90.0)
        ->and($view->place(30.0, 0.0, 100.0))->toBeNull();
});

it('thins a day of EPIC\'s pictures evenly and keeps them in order', function () {
    $images = [];
    foreach ([22, 0, 2, 4, 6, 8, 10, 12, 14, 16, 18, 20] as $hour) {
        $images[] = epicImage(sprintf('2026-12-21 %02d:00:00', $hour), 180.0 - $hour * 15.0);
    }

    $views = Disc::read($images, 0.6224, 4);

    expect(array_map(static fn (DiscView $view): string => $view->at->format('H'), $views))->toBe(['00', '08', '14', '22'])
        ->and($views[0]->address)->toEndWith('/natural/2026/12/21/jpg/epic_1b_20261221000000.jpg');
});

it('turns the disc to the side that faces a place', function () {
    $views = Disc::read([
        epicImage('2026-12-21 00:00:00', 170.0),
        epicImage('2026-12-21 08:00:00', 50.0),
        epicImage('2026-12-21 16:00:00', -70.0),
        epicImage('2026-12-21 22:00:00', -160.0),
    ], 0.6224, 8);

    expect(Disc::facing($views, -149.0))->toBe(3)
        ->and(Disc::facing($views, 175.0))->toBe(0)
        ->and(Disc::facing($views, -175.0))->toBe(0);
});

it('says a size in words', function () {
    expect((new Sighting(earthNow(), 0.0, 0.0, 725.0, 'NM^2'))->measure())->toBe('725 square nautical miles')
        ->and((new Sighting(earthNow(), 0.0, 0.0, 12.5, 'acres'))->measure())->toBe('12.5 acres')
        ->and((new Sighting(earthNow(), 0.0, 0.0))->measure())->toBeNull()
        ->and((new Sighting(earthNow(), -149.0, -13.6))->where())->toBe('13.6° S, 149.0° W');
});
