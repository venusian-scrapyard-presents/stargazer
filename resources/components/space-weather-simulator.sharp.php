@template
{{-- The simulator: an eruption's values on the left, the run played on the map beside them, and under both the
     events the run made, written as DONKI writes its own. A real eruption loads its measured values; a new Sun
     starts from the simulator's. --}}
<Column fill spacing="16">
    <Row key="modes" fill="horizontal" spacing="12" align="start center">
        <SegmentedControl :options="['From a real eruption', 'A new Sun']" :selected="$mode" @change="turn" />
        <Spacer />
        @if (! is_null($period))
            <Button @click="export">Export This Run…</Button>
        @endif
    </Row>

    @if ($mode === 0 && is_null($measured))
        {{-- A real eruption is still to be picked --}}
        <Label key="pick-hint" wrap font="14" :color="sg_color('text-secondary')">{{ $this->hint() }}</Label>
        @if ($this->eruptions() === [])
            <Label key="none" wrap font="14" :color="sg_color('text-tertiary')">No eruption here has a measured direction, width and speed. Look at another stretch of days in History.</Label>
            <Spacer key="none-room" />
        @else
            <ScrollView key="pick" fill>
                <Column fill="horizontal" spacing="6" padding="0 0 24">
                    @foreach ($this->eruptions() as $eruption)
                        <Row :key="$eruption->id" fill="horizontal" spacing="12" padding="10 14" cornerRadius="8" align="start center" :background="sg_color('fill')">
                            <Column spacing="2" fill="horizontal">
                                <Label font="12 semibold" :color="sg_color('text')">{{ $this->when($eruption->at) }}</Label>
                                <Label wrap font="13" :color="sg_color('text-secondary')">{{ $eruption->summary }}</Label>
                            </Column>
                            <Button @click="fn () => $this->pick($eruption->id)">Load</Button>
                        </Row>
                    @endforeach
                </Column>
            </ScrollView>
        @endif
    @else
        {{-- The settings and map, then what the run made, in one column that scrolls: neither squeezes the other --}}
        <ScrollView key="run" fill>
        <Column fill="horizontal" spacing="16" padding="0 0 24">
        <Row key="bench" fill="horizontal" spacing="28" align="start start">
            <Column spacing="7" fill="horizontal">
                <Row spacing="10" align="start center">
                    <Label wrap font="17 semibold" :color="sg_color('text')" fill="horizontal">{{ $this->title() }}</Label>
                    @if ($mode === 0)
                        <Button style="link" font="12" :color="sg_color('text-tertiary')" @click="unpick">Another</Button>
                    @endif
                </Row>
                @foreach ($this->dials() as $dial)
                    <Column :key="'dial-'.$dial['name']" spacing="2">
                        <Row spacing="8" align="start center">
                            <Label font="12 semibold" :color="sg_color('text-secondary')">{{ $dial['label'] }}</Label>
                            <Spacer />
                            <Label font="12" :color="sg_color($dial['changed'] ? 'caution' : 'text')">{{ $dial['words'] }}</Label>
                        </Row>
                        <Slider fill="horizontal" :min="$dial['min']" :max="$dial['max']" :value="$dial['value']" @change="fn (float $to) => $this->set($dial['name'], $to)" />
                    </Column>
                @endforeach
                <Row spacing="10" align="start center">
                    <Button @click="run">{{ $busy ? 'Running…' : 'Run' }}</Button>
                    @if ($this->changed())
                        <Button @click="reset">{{ $mode === 0 ? 'Back to What Was Measured' : 'Reset' }}</Button>
                    @endif
                    <Spacer />
                </Row>
            </Column>
            <Column :minSize="[$this->mapWidth(), 0]" :maxSize="[$this->mapWidth(), 0]" spacing="8">
                @if (is_null($period))
                    <Column key="no-run" fill="horizontal" :minSize="[0, $this->mapHeight()]" cornerRadius="12" padding="24" :background="sg_color('media')">
                        <Label wrap font="14" :color="sg_color('text-secondary')">Press Run to carry it out from the Sun.</Label>
                    </Column>
                @else
                    <SolarMapPlayer :key="'map-'.$runs" :fronts="$fronts" :from="$this->span()[0]" :hours="$this->span()[1]" :start="$this->span()[2]"
                                    :now="$pivot" painter="space-weather.simulator" :height="$this->mapHeight()" />
                @endif
            </Column>
        </Row>

        <Label key="estimate" wrap font="12" :color="sg_color('text-tertiary')">A simplified estimate, never a forecast: each eruption goes straight out and the solar wind drags on it. For official warnings see NOAA's Space Weather Prediction Center.</Label>

        @if (! is_null($period))
            <Label key="made-head" wrap fill="horizontal" font="15 semibold" :color="sg_color('text')">{{ $this->madeWords() }}</Label>
            <Column key="made" fill="horizontal" spacing="6">
                @foreach ($this->made() as $record)
                    <EvidenceRow :key="$runs.'-'.$record->id" :evidence="$record" @open="open" />
                @endforeach
            </Column>
        @endif
        </Column>
        </ScrollView>
    @endif
</Column>
@endtemplate

@script
use Closure;
use Generator;
use DateTimeZone;
use DateTimeImmutable;
use App\Settings\Timezone;
use App\SpaceWeather\Period;
use App\SpaceWeather\Catalog;
use App\SpaceWeather\Evidence;
use App\SpaceWeather\Recording;
use App\SpaceWeather\EvidenceKind;
use App\SpaceWeather\Simulator\Run;
use App\SpaceWeather\Simulator\Engine;
use App\SpaceWeather\Simulator\Effects;
use App\SpaceWeather\Simulator\Launch;
use App\SpaceWeather\Simulator\Record;
use App\SpaceWeather\Simulator\Outcome;
use App\SpaceWeather\Simulator\Conditions;

/** The catalog real eruptions are picked from: today's, or the stretch of History on show. */
public ?Catalog $catalog = null;

/** What that catalog is of, in words: "the last 14 days", "7 to 13 May 2024". */
public string $named = '';

/** Called with a generated record's id and the period it belongs to, to open it over the page. */
public ?Closure $onOpen = null;

/** Called with a run's rows and the first and last day they cover, to save them as a recording. */
public ?Closure $onExport = null;

/** 0 to work from a real eruption, 1 for a new Sun. */
public int $mode = 0;

/** The real eruption loaded, as it was measured, with the run it belongs to; null with none loaded. */
public ?Launch $measured = null;

private ?Run $real = null;

/** The values the next run is given: the eruption's speed, heading and spread, the solar wind, what it brings to Earth, and its flare. */
public array $values = [];

/** The last run: its events as a period, its eruptions as the map draws them, and where its clock starts. */
public ?Period $period = null;

public array $fronts = [];

public ?DateTimeImmutable $pivot = null;

/** @var ?array{array<string, list<array<string, mixed>>>, string, string} the last run's rows and the days they cover */
private ?array $rows = null;

/** How many runs have been made, so a new run's map and rows are new views. */
public int $runs = 0;

public bool $busy = false;

/** @var ?array{Catalog, list<Evidence>} the eruptions a run can be worked from, and the catalog they were read from */
private ?array $read = null;

public function mounted(): void
{
    $this->values = $this->usual();
}

/** @return list<Evidence> the eruptions with a place on the map, the newest first */
public function eruptions(): array
{
    if (is_null($this->catalog)) {
        return [];
    }
    if (is_null($this->read) || $this->read[0] !== $this->catalog) {
        $this->read = [$this->catalog, array_values(array_filter($this->catalog->all(), static fn (Evidence $record): bool => $record->kind === EvidenceKind::ERUPTION && $record->fronts !== []))];
    }

    return $this->read[1];
}

public function hint(): string
{
    return 'Load an eruption as it was measured. The simulator carries it out with the eruptions that left in the five days before it, and nothing that came after. Change any of its values to see what would have happened. These are the eruptions of '.$this->named.'.';
}

/** A mode is turned to: the run on show belongs to the other, so it goes. */
public function turn(int $mode): void
{
    $this->mode = $mode;
    [$this->measured, $this->real, $this->period, $this->rows, $this->fronts] = [null, null, null, null, []];
    $this->values = $this->usual();
}

/** Loads the real eruption with $id, with its measured values, and carries it out. */
public function pick(string $id): void
{
    $run = is_null($this->catalog) ? null : Run::from($this->catalog, $id, Conditions::usual());
    if (is_null($run)) {
        return;
    }

    [$this->real, $this->measured] = [$run, $run->subject()];
    $this->values = $this->measuredValues();
    $this->run();
}

public function unpick(): void
{
    $this->turn(0);
}

public function set(string $name, float $to): void
{
    $this->values[$name] = round($to);
}

/** The values go back to what was measured, or to a new Sun's own. */
public function reset(): void
{
    $this->values = is_null($this->measured) ? $this->usual() : $this->measuredValues();
}

public function changed(): bool
{
    return $this->values != (is_null($this->measured) ? $this->usual() : $this->measuredValues());
}

/** Carries the eruption out at the values on show, a slice of the engine's steps to each turn of the event loop. */
public function run(): void
{
    if ($this->busy) {
        return;
    }

    $conditions = new Conditions((float) $this->values['wind'], (float) config('space-weather.simulator.drag'));
    if (is_null($this->real)) {
        $leftAt = new DateTimeImmutable(gmdate('Y-m-d\TH:i:00\Z'));
        $launches = [new Launch(Record::eruptionId($leftAt), $leftAt, (float) $this->values['longitude'], (float) $this->values['latitude'], (float) $this->values['spread'], (float) $this->values['speed'])];
        $pivot = $leftAt;
    } else {
        $subject = $this->measured->with((float) $this->values['longitude'], (float) $this->values['latitude'], (float) $this->values['spread'], (float) $this->values['speed']);
        $launches = $this->real->withSubject($subject)->launches;
        $pivot = $this->real->pivot;
    }

    $effects = new Effects((float) $this->values['field'], (float) $this->values['tilt'], (float) $this->values['density'], self::flares()[(int) $this->values['flare']]);
    $subject = is_null($this->real) ? $launches[0]->id : $this->real->subject;

    $this->busy = true;
    $this->drive((new Engine())->steps($launches, $conditions), $launches, $pivot, $effects, $subject);
}

public function title(): string
{
    return is_null($this->measured) ? 'An eruption from a new Sun' : 'The eruption of '.$this->when($this->measured->leftAt);
}

public function when(DateTimeImmutable $at): string
{
    return $at->setTimezone(new DateTimeZone(Timezone::current()))->format('D j M Y, H:i');
}

/**
 * Each value that can be changed: its name, what it is called, its range, where it stands, that in
 * words, and whether it has been moved from what was measured.
 *
 * @return list<array{name: string, label: string, min: float, max: float, value: float, words: string, changed: bool}>
 */
public function dials(): array
{
    $from = is_null($this->measured) ? $this->usual() : $this->measuredValues();
    $across = (float) $this->values['longitude'];
    $up = (float) $this->values['latitude'];

    $dials = [
        ['speed', 'Speed', 200.0, 3500.0, number_format($this->values['speed']).' km/s'],
        ['longitude', 'Heading across', -180.0, 180.0, abs($across) < 0.5 ? 'straight at Earth' : number_format(abs($across)).'° '.($across > 0 ? 'west' : 'east').' of Earth'],
        ['latitude', 'Heading up or down', -90.0, 90.0, abs($up) < 0.5 ? 'level with the planets' : number_format(abs($up)).'° '.($up > 0 ? 'north' : 'south')],
        ['spread', 'Spread', 5.0, 90.0, number_format($this->values['spread']).'° either side'],
        ['wind', 'Solar wind', 250.0, 800.0, number_format($this->values['wind']).' km/s'],
        ['field', 'Magnetic field at Earth', 2.0, 80.0, number_format($this->values['field']).' nT'],
        ['tilt', 'Field points', 0.0, 180.0, match (true) {
            $this->values['tilt'] < 30.0 => 'north',
            $this->values['tilt'] > 150.0 => 'south',
            default => number_format($this->values['tilt']).'° from north',
        }],
        ['density', 'Density at Earth', 1.0, 60.0, number_format($this->values['density']).' per cm³'],
        ['flare', 'Flare', 0.0, (float) (count(self::flares()) - 1), self::flares()[(int) $this->values['flare']] ?? 'none'],
    ];

    return array_map(fn (array $dial): array => [
        'name' => $dial[0], 'label' => $dial[1], 'min' => $dial[2], 'max' => $dial[3],
        'value' => (float) $this->values[$dial[0]], 'words' => $dial[4], 'changed' => $this->values[$dial[0]] != $from[$dial[0]],
    ], $dials);
}

/** @return list<Evidence> what the run made, the oldest first */
public function made(): array
{
    return is_null($this->period) ? [] : array_reverse($this->period->catalog->all());
}

public function madeWords(): string
{
    $counts = [];
    foreach ($this->made() as $record) {
        $counts[$record->kind->label()] = ($counts[$record->kind->label()] ?? 0) + 1;
    }

    return 'What the run made: '.implode(', ', array_map(static fn (string $kind, int $count): string => $count.' × '.lcfirst($kind), array_keys($counts), $counts));
}

public function open(string $id): void
{
    if (! is_null($this->onOpen) && ! is_null($this->period)) {
        ($this->onOpen)($id, $this->period);
    }
}

public function export(): void
{
    if (! is_null($this->onExport) && ! is_null($this->rows)) {
        ($this->onExport)(...$this->rows);
    }
}

/**
 * The stretch the map plays over: from three hours before the first eruption left until a day
 * after the last arrival, and at least four days past the pivot.
 *
 * @return array{DateTimeImmutable, int, float} the first moment, the hours it spans, the hour the clock starts at
 */
public function span(): array
{
    $from = $this->pivot;
    $to = $this->pivot->modify('+4 days');
    foreach ($this->fronts as $front) {
        $from = min($from, $front->leftAt);
        foreach ($front->targets as $target) {
            $to = max($to, $target['arrival']->modify('+1 day'));
        }
    }
    $from = $from->modify('-3 hours');

    return [$from, max(1, (int) ceil(($to->getTimestamp() - $from->getTimestamp()) / 3600)), ($this->pivot->getTimestamp() - $from->getTimestamp()) / 3600.0];
}

public function mapWidth(): int
{
    return (int) config('interface.space_weather.page_map_width');
}

public function mapHeight(): int
{
    return (int) config('interface.space_weather.page_map_height');
}

/** @return array<string, float> a new Sun's values: a fast eruption aimed at Earth, in the usual wind */
private function usual(): array
{
    return ['speed' => 1200.0, 'longitude' => 0.0, 'latitude' => 0.0, 'spread' => 40.0, 'wind' => round((float) config('space-weather.simulator.wind')), ...$this->atEarth()];
}

/** @return array<string, float> what a run brings to Earth until it is told otherwise: config/space-weather.php's settings, and no flare */
private function atEarth(): array
{
    return ['field' => (float) config('space-weather.simulator.field'), 'tilt' => (float) config('space-weather.simulator.tilt'), 'density' => (float) config('space-weather.simulator.density'), 'flare' => 0.0];
}

/** @return list<?string> the flare classes the slider steps through, none first */
private static function flares(): array
{
    return [null, 'C1.0', 'C5.0', 'M1.0', 'M5.0', 'X1.0', 'X5.0', 'X10.0', 'X20.0'];
}

/** @return array<string, float> the loaded eruption's values as they were measured */
private function measuredValues(): array
{
    return [
        'speed' => round($this->measured->speed), 'longitude' => round($this->measured->longitude), 'latitude' => round($this->measured->latitude),
        'spread' => round($this->measured->halfAngle), 'wind' => round((float) config('space-weather.simulator.wind')), ...$this->atEarth(),
    ];
}

/**
 * One slice of the engine's steps, then the next on a later turn of the loop, until the outcome is in.
 *
 * @param list<Launch> $launches
 */
private function drive(Generator $steps, array $launches, DateTimeImmutable $pivot, Effects $effects, string $subject): void
{
    if ($steps->valid()) {
        $steps->next();
        app('event-loop')->at(0.0, fn () => $this->drive($steps, $launches, $pivot, $effects, $subject));

        return;
    }

    $this->show($launches, $steps->getReturn(), $pivot, $effects, $subject);
}

/** @param list<Launch> $launches */
private function show(array $launches, Outcome $outcome, DateTimeImmutable $pivot, Effects $effects, string $subject): void
{
    $rows = Record::rows($launches, $outcome, $effects, $subject);
    [$from, $to] = Record::days($launches, $outcome);

    $this->rows = [$rows, $from, $to];
    $this->period = Recording::period($rows, $from, $to, 'a simulated run');
    $this->fronts = array_map(fn (Launch $launch) => $outcome->front($launch), $launches);
    [$this->pivot, $this->busy] = [$pivot, false];
    $this->runs++;
    $this->refresh();
}
@endscript
