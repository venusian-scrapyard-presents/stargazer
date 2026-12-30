@template
{{-- Space weather in a card: the verdict, what is affected, and the way from the Sun to Earth drawn beside it.
     The whole card opens the briefing. The card is covered until all of it is ready to be seen: the report
     has come, and the drawing is on screen. --}}
<Column fill="horizontal">
    @if (is_null($report) && $failed)
        <Row key="failed" fill="horizontal" spacing="12" padding="20 24" cornerRadius="14" align="start center" :background="sg_color('card')"
             :minSize="[0, $this->height()]">
            <Column spacing="4">
                <Label font="11 semibold" :color="sg_color('text-secondary')">SPACE WEATHER</Label>
                <Label wrap font="15" :color="sg_color('text')">NASA's space weather catalog did not answer.</Label>
            </Column>
            <Spacer />
            <Button @click="retry">Try Again</Button>
        </Row>
    @else
        <Suspense key="card" :ready="$this->ready()" label="Checking the Sun…" radius="14">
            @if (is_null($report))
                {{-- Nothing to lay out yet: the cover has the card's size to stand on --}}
                <Column key="empty" fill="horizontal" cornerRadius="14" :background="sg_color('card')" :minSize="[0, $this->height()]" />
            @else
                <Row key="report" fill="horizontal" cornerRadius="14" clip :background="sg_color('card')" :minSize="[0, $this->height()]"
                     cursor="pointer" @click="open">
                    <Column spacing="8" padding="20 24" fill>
                        <Row spacing="10" align="start center">
                            <Label font="11 semibold" :color="sg_color('text-secondary')">SPACE WEATHER</Label>
                            <Column padding="2 8" cornerRadius="8" :background="$this->tint()">
                                <Label font="10 semibold" :color="sg_color('on-picture')">{{ $report->outlook->label() }}</Label>
                            </Column>
                            <Spacer />
                        </Row>
                        <Label wrap font="20 semibold" :color="sg_color('text')">{{ $report->headline }}</Label>
                        <Label wrap font="13" :color="sg_color('text-secondary')">{{ $report->detail }}</Label>
                        <Row spacing="18" margin="6 0 0" align="start center">
                            @foreach ($report->systems as $system)
                                <Row :key="$system->name" spacing="6" align="start center">
                                    <Column minSize="8 8" maxSize="8 8" cornerRadius="4" :background="sg_color($system->flagged ? 'caution' : 'calm')" />
                                    <Label font="12" :color="sg_color($system->flagged ? 'text' : 'text-secondary')">{{ $system->name }}</Label>
                                </Row>
                            @endforeach
                            <Spacer />
                        </Row>
                    </Column>
                    @if ($this->drawn())
                        <Canvas key="way" name="way" :surface="$this->surface()" :minSize="[$this->mapWidth(), 0]" :maxSize="[$this->mapWidth(), 0]" fill="vertical" @attached="attached" />
                    @endif
                </Row>
            @endif
        </Suspense>
    @endif
</Column>
@endtemplate

@script
use Closure;
use App\Drawing\Sheet;
use App\SpaceWeather\Report;
use App\SpaceWeather\Outlook;
use App\SpaceWeather\SolarMap;
use Surface\NutsAndBolts\Color;

/** The report on show; null while DONKI is being asked, or when it did not answer. */
public ?Report $report = null;

/** DONKI was asked and did not answer. */
public bool $failed = false;

/** Run when the card is clicked. */
public ?Closure $onOpen = null;

/** Run when Try Again is clicked. */
public ?Closure $onRetry = null;

/** The drawing of the way from the Sun to Earth, and the report it was last drawn for. */
public Sheet $sheet;

private ?Report $drawnFor = null;

public function __construct()
{
    $this->sheet = new Sheet('space-weather.card');
    // The drawing reaching the screen is the last thing the cover waits on; where none can be drawn, the card goes without.
    $this->sheet->onSettled(fn () => $this->refresh());
}

/** The way to Earth is drawn when something is on it, where a drawing can be shown. */
public function drawn(): bool
{
    return ! is_null($this->report) && $this->report->outlook !== Outlook::QUIET && $this->report->fronts !== [] && ! $this->sheet->refused();
}

/** The promise the cover waits on: the report has come, and its drawing, when it has one, is on screen. */
public function ready(): bool
{
    return ! is_null($this->report) && (! $this->drawn() || $this->sheet->shown());
}

/** The least the card is high, in points: the same with a report, without one, and when DONKI did not answer. */
public function height(): int
{
    return (int) config('interface.space_weather.card_height');
}

public function mapWidth(): int
{
    return (int) config('interface.space_weather.card_map_width');
}

public function tint(): Color
{
    return match ($this->report?->outlook) {
        Outlook::STORM => sg_color('danger'),
        Outlook::WATCH => sg_color('caution'),
        default => sg_color('calm'),
    };
}

public function attached(int $width, int $height, float $scale): void
{
    $this->sheet->attached();
    $this->picture();
}

/** The surface the canvas hosts, with the report on show as its picture. */
public function surface(): \Surface\Contracts\Drawing\DrawingSurface
{
    $this->picture();

    return $this->sheet->surface;
}

public function open(): void
{
    if (! is_null($this->onOpen) && ! is_null($this->report)) {
        ($this->onOpen)();
    }
}

public function retry(): void
{
    if (! is_null($this->onRetry)) {
        ($this->onRetry)();
    }
}

/** The sheet shows the report's picture, set once for each report. */
private function picture(): void
{
    $report = $this->report;
    if (is_null($report) || $report === $this->drawnFor) {
        return;
    }

    $this->drawnFor = $report;
    $this->sheet->show(static fn (float $width, float $height) => SolarMap::towardEarth($report->fronts, $report->at, $width, $height, sg_color('card')));
}
@endscript
