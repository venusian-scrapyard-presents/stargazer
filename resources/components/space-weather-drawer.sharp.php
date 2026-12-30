@template
{{-- The space weather briefing: the verdict, the map with its clock, and under it the evidence the map is drawn
     from. Each piece of evidence is a door: it opens over the briefing with its own picture and its own evidence. --}}
<Drawer @close="close" spacing="28">
    <Column spacing="8">
        <Row spacing="10" align="start center">
            <Label font="11 semibold" :color="sg_color('text-secondary')">SPACE WEATHER</Label>
            <Column padding="2 8" cornerRadius="8" :background="$this->tint()">
                <Label font="10 semibold" :color="sg_color('on-picture')">{{ $report->outlook->label() }}</Label>
            </Column>
            <Spacer />
        </Row>
        <Label wrap font="28 semibold" :color="sg_color('text')">{{ $report->headline }}</Label>
        <Label wrap font="17" :color="sg_color('text-secondary')">{{ $report->detail }}</Label>
        <Label wrap font="12" :color="sg_color('text-tertiary')">{{ $this->source() }}</Label>
    </Column>

    <SolarMapPlayer :fronts="$report->fronts" :from="$this->span()[0]" :hours="$this->span()[1]" :start="$this->start()"
                    :now="$report->at" painter="space-weather.map" :height="$this->mapHeight()" />

    @if ($this->arriving() !== [])
        <Column spacing="10">
            <Label font="20 semibold" :color="sg_color('text')">On its way to Earth</Label>
            @foreach ($this->arriving() as $eruption)
                <EvidenceRow :key="$eruption->id" :evidence="$eruption" @open="open" />
            @endforeach
        </Column>
    @endif

    <Divider />

    <Column spacing="14">
        <Label font="20 semibold" :color="sg_color('text')">What it affects</Label>
        @foreach ($report->systems as $system)
            <Row :key="$system->name" spacing="10" align="start start">
                <Column minSize="10 10" maxSize="10 10" cornerRadius="5" margin="5 0 0" :background="sg_color($system->flagged ? 'caution' : 'calm')" />
                <Column spacing="2" fill="horizontal">
                    <Label font="15 semibold" :color="sg_color('text')">{{ $system->name }}</Label>
                    <Label wrap font="14" :color="sg_color('text-secondary')">{{ $system->reason }}</Label>
                </Column>
            </Row>
        @endforeach
    </Column>

    @if (! is_null($report->notice))
        <Divider />
        <Column spacing="10">
            <Label font="20 semibold" :color="sg_color('text')">From the forecasters</Label>
            <Label wrap font="14" :color="sg_color('text-secondary')">{{ $report->notice['text'] }}</Label>
            @if (! is_null($this->notice()))
                <EvidenceRow :evidence="$this->notice()" @open="open" />
            @endif
        </Column>
    @endif

    @if ($this->chains() !== [])
        <Divider />
        <Column spacing="18">
            <Label font="20 semibold" :color="sg_color('text')">What led to what</Label>
            @foreach ($this->chains() as $index => $chain)
                <Column :key="'chain-'.$index" spacing="6">
                    @foreach ($chain as $event)
                        <EvidenceRow :key="$event->id" :evidence="$event" @open="open" />
                    @endforeach
                </Column>
            @endforeach
        </Column>
    @endif

    @if ($report->missing !== [])
        <Label wrap font="12" :color="sg_color('text-tertiary')">{{ $this->missing() }}</Label>
    @endif
</Drawer>
@endtemplate

@script
use Closure;
use DateTimeZone;
use DateTimeImmutable;
use App\Settings\Timezone;
use App\SpaceWeather\Report;
use App\SpaceWeather\Outlook;
use App\SpaceWeather\Evidence;
use Surface\NutsAndBolts\Color;

public Report $report;

/** Run when back is clicked. */
public ?Closure $onClose = null;

/** Run with a record's id when its row is clicked. */
public ?Closure $onOpen = null;

public function close(): void
{
    if (! is_null($this->onClose)) {
        ($this->onClose)();
    }
}

public function open(string $id): void
{
    if (! is_null($this->onOpen)) {
        ($this->onOpen)($id);
    }
}

/** @return array{DateTimeImmutable, int} the map's first moment and the hours its clock spans */
public function span(): array
{
    return $this->report->span((array) config('space-weather'));
}

/** The map's clock starts at now. */
public function start(): float
{
    return (float) config('space-weather.hours_before');
}

public function mapHeight(): int
{
    return (int) config('interface.space_weather.map_height');
}

public function tint(): Color
{
    return match ($this->report->outlook) {
        Outlook::STORM => sg_color('danger'),
        Outlook::WATCH => sg_color('caution'),
        Outlook::QUIET => sg_color('calm'),
    };
}

/**
 * The eruptions the model has reach Earth, the soonest first, each as evidence.
 *
 * @return list<Evidence>
 */
public function arriving(): array
{
    $fronts = array_filter($this->report->fronts, static fn ($front): bool => $front->reachesEarth());
    usort($fronts, static fn ($a, $b): int => $a->arrival <=> $b->arrival);

    $eruptions = [];
    foreach ($fronts as $front) {
        if (! is_null($evidence = $this->report->catalog->evidence($front->id))) {
            $eruptions[] = $evidence;
        }
    }

    return $eruptions;
}

/** The forecasters' newest notice as evidence: the events it is about are its doors. */
public function notice(): ?Evidence
{
    return $this->report->catalog->evidence($this->report->notice['id']);
}

/**
 * The strings of linked events, each event as evidence.
 *
 * @return list<list<Evidence>>
 */
public function chains(): array
{
    $chains = [];
    foreach ($this->report->chains as $chain) {
        $events = [];
        foreach ($chain as $event) {
            if (! is_null($evidence = $this->report->catalog->evidence($event->id))) {
                $events[] = $evidence;
            }
        }
        if ($events !== []) {
            $chains[] = $events;
        }
    }

    return $chains;
}

public function source(): string
{
    $at = $this->report->at->setTimezone(new DateTimeZone(Timezone::current()))->format('D j M, H:i');

    return "As of {$at}, from NASA's DONKI research catalog and its WSA-Enlil model runs. "
        .'NOAA\'s Space Weather Prediction Center issues the official forecasts and warnings.';
}

public function missing(): string
{
    return 'Some of the catalog did not answer, so this may be incomplete: '.implode(', ', $this->report->missing).'.';
}
@endscript
