@template
{{-- One natural event: what it is, the satellite's picture of where it is with its path drawn over it, turned
     back day by day to see it come, then what was reported of it and how its size has changed. --}}
<Drawer @close="close" spacing="28">
    <Column spacing="8">
        <Row spacing="8" align="start center">
            <Column minSize="8 8" maxSize="8 8" cornerRadius="4" :background="sg_color($event->kind->colour())" />
            <Label font="11 semibold" :color="sg_color('text-secondary')">{{ strtoupper($event->kind->label()) }}</Label>
            <Spacer />
        </Row>
        <Label wrap font="24 semibold" :color="sg_color('text')">{{ $event->title }}</Label>
        <Label wrap font="12" :color="sg_color('text-tertiary')">{{ ucfirst($event->summary($now)) }}</Label>
    </Column>

    {{-- The satellite picture of a day, with the event's reports drawn over it --}}
    @if (! $this->sheet()->refused())
        <Column key="picture" spacing="10">
            <Suspense :ready="$this->ready()" label="Fetching the satellite's picture…" radius="12" :background="sg_color('media')">
                <Canvas name="picture" :surface="$this->surface()" fill="horizontal" cornerRadius="12" clip
                        :aspectRatio="$this->shape()" minSize="0 260" @attached="attached" />
            </Suspense>
            <Row spacing="12" align="start center">
                <Label font="13 semibold" :color="sg_color('text')" minSize="150 0">{{ $this->dayWords() }}</Label>
                <Slider fill="horizontal" :min="0" :max="$this->lastDay()" :value="(float) $this->day()" @change="turnTo" />
                {{-- Turning to another day: the picture on show stays, and this says the next is on its way --}}
                <Spinner :visible="$this->fetching() && $this->ready()" />
            </Row>
            <Label wrap font="12" :color="sg_color('text-tertiary')">{{ $this->caption() }}</Label>
        </Column>
    @endif

    <Column spacing="10">
        <Label font="20 semibold" :color="sg_color('text')">What was reported</Label>
        @foreach ($this->facts() as $fact)
            <Row :key="$fact[0]" spacing="12" align="start start">
                <Label font="13" :color="sg_color('text-tertiary')" minSize="130 0" maxSize="130 0">{{ $fact[0] }}</Label>
                <Label wrap font="13" :color="sg_color('text')" fill="horizontal">{{ $fact[1] }}</Label>
            </Row>
        @endforeach
    </Column>

    {{-- How its size has changed, when it was measured more than once --}}
    @if ($this->charted() && ! $this->chart()->refused())
        <Column key="measures" spacing="10">
            <Label font="20 semibold" :color="sg_color('text')">{{ $this->measuresTitle() }}</Label>
            <Suspense :ready="$this->chart()->shown()" label="Drawing…" radius="12" :background="sg_color('media')">
                <Canvas name="measures" :surface="$this->chartSurface()" fill="horizontal" cornerRadius="12" clip
                        minSize="0 200" maxSize="0 200" @attached="chartAttached" />
            </Suspense>
        </Column>
    @endif

    {{-- Who reported it: each opens that agency's own page in the browser --}}
    @if ($this->links() !== [])
        <Column key="sources" spacing="8">
            <Label font="20 semibold" :color="sg_color('text')">Where the reports come from</Label>
            @foreach ($this->links() as $link)
                <Link :key="$link['url']" :url="$link['url']" font="13" align="start center">{{ $link['name'] }}</Link>
            @endforeach
        </Column>
    @endif

    <Label wrap font="12" :color="sg_color('text-tertiary')">EONET is NASA's curated list of natural events, kept for finding imagery of them. It is not a warning service: the agencies named above give the warnings.</Label>
</Drawer>
@endtemplate

@script
use Closure;
use DateTimeZone;
use DateTimeImmutable;
use App\Earth\Event;
use App\Earth\Frame;
use App\Earth\Imagery;
use App\Earth\Pictures;
use App\Drawing\Sheet;
use App\Settings\Timezone;
use Surface\Contracts\Drawing\DrawingSurface;

public Event $event;

/** The moment "now" is: what "3 hours ago" is counted from. */
public DateTimeImmutable $now;

/** How far down a stack of drawers it is, the first being 0: each drawer's drawings have painters of their own. */
public int $depth = 0;

/** Run when back is clicked. */
public ?Closure $onClose = null;

/** Which of the days the picture is turned to, the oldest being 0; null until it is first asked, when it takes the day it opens at. */
private ?int $at = null;

/** @var array<string, string|false> each day asked for: its picture's file, or false when it has none */
private array $pictures = [];

/** @var array<string, bool> the days being fetched */
private array $asked = [];

private ?Sheet $sheet = null;

private bool $pictured = false;

/** The first day's picture has been drawn on screen, or it has none and the path was drawn without it: the cover has lifted and stays lifted. */
private bool $settled = false;

private ?Sheet $chart = null;

private bool $charting = false;

private ?Frame $frame = null;

public function close(): void
{
    if (! is_null($this->onClose)) {
        ($this->onClose)();
    }
}

/** The picture's width over its height, as GIBS is asked for it. */
public function shape(): float
{
    return (int) config('earth.picture.width') / max(1, (int) config('earth.picture.height'));
}

/** The part of Earth every day's picture shows. */
public function frame(): Frame
{
    return $this->frame ??= $this->event->frame((array) config('earth'), $this->shape());
}

/** @return list<string> the days the picture turns through, the oldest first, ending today: "2026-12-22" */
public function days(): array
{
    $today = $this->now->setTimezone(new DateTimeZone('UTC'));
    $days = [];
    for ($back = max(1, (int) config('earth.picture.days')) - 1; $back >= 0; $back--) {
        $days[] = $today->modify("-{$back} days")->format('Y-m-d');
    }

    return $days;
}

public function lastDay(): float
{
    return (float) (count($this->days()) - 1);
}

public function day(): int
{
    return $this->at ??= max(0, count($this->days()) - 1 - (int) config('earth.picture.opens_days_back'));
}

/** The slider was moved: the picture turns to that day, fetched if it is not kept. */
public function turnTo(float $to): void
{
    $this->at = max(0, min(count($this->days()) - 1, (int) round($to)));
    $this->want($this->days()[$this->at]);
    $this->sheet()->redraw();
}

/** "Tuesday 22 December" */
public function dayWords(): string
{
    return (new DateTimeImmutable($this->days()[$this->day()], new DateTimeZone('UTC')))->format('l j F');
}

/** Whether the picture can be seen: the drawing on screen has the first day's picture in it, or it is known to have none. */
public function ready(): bool
{
    return $this->sheet()->shown() && $this->settled;
}

/** Whether the day the picture is turned to is still being fetched. */
public function fetching(): bool
{
    return isset($this->asked[$this->days()[$this->day()]]);
}

/** What in the picture was seen and what was reported. */
public function caption(): string
{
    $day = $this->days()[$this->day()];
    $seen = match (true) {
        isset($this->asked[$day]) => 'Asking NASA for the satellite\'s picture of this day.',
        $this->lacking($day) => 'No satellite picture of this day yet: the passes over this place may not be in.',
        default => 'The picture is what a NOAA weather satellite saw that day, about '.number_format($this->frame()->kilometresWide()).' km across.',
    };

    // A line is drawn only when the reports of its last days are in more than one place.
    $places = array_unique(array_map(static fn ($sighting): string => $sighting->where(), $this->event->path((int) config('earth.track_days'))));

    return $seen.' Where it is black, no pass has come in. '.(count($places) > 1
        ? 'The line joins where the event was reported, the ring its latest report.'
        : 'The ring is where the event was last reported.');
}

/** @return list<array{name: string, url: string}> the sources that have a page of their own, each once */
public function links(): array
{
    $links = [];
    foreach ($this->event->sources as $source) {
        if (is_string($source['url']) && str_starts_with($source['url'], 'http')) {
            $links[$source['url']] = ['name' => $this->sourceNames()[$source['name']] ?? $source['name'], 'url' => $source['url']];
        }
    }

    return array_values($links);
}

/** @return array<string, string> EONET's short names for the agencies it draws on, in full */
public function sourceNames(): array
{
    return (array) config('earth.sources');
}

/** Whether $day was asked for and has no picture. */
public function lacking(string $day): bool
{
    return isset($this->pictures[$day]) && ! is_string($this->pictures[$day]);
}

/** @return list<array{string, string}> */
public function facts(): array
{
    $zone = new DateTimeZone(Timezone::current());
    [$first, $latest] = [$this->event->first(), $this->event->latest()];
    $sources = implode(', ', array_map(fn (array $source): string => $this->sourceNames()[$source['name']] ?? $source['name'], $this->event->sources));

    return array_values(array_filter([
        ['Where', $latest->where()],
        ['First reported', $first->at->setTimezone($zone)->format('j F Y, H:i')],
        count($this->event->sightings) > 1 ? ['Latest report', $latest->at->setTimezone($zone)->format('j F Y, H:i').' · '.count($this->event->sightings).' reports in all'] : null,
        is_null($latest->measure()) ? null : [$latest->unit === 'kts' ? 'Winds' : 'Size', $latest->measure()],
        $sources === '' ? null : ['Reported by', $sources],
    ]));
}

public function sheet(): Sheet
{
    if (is_null($this->sheet)) {
        $this->sheet = new Sheet('earth.event.'.$this->depth);
        $this->sheet->onSettled(fn () => $this->refresh());
    }

    return $this->sheet;
}

public function attached(int $width, int $height, float $scale): void
{
    $this->sheet()->attached();
}

/** The surface the canvas hosts, its picture the day the slider is turned to. */
public function surface(): DrawingSurface
{
    if (! $this->pictured) {
        $this->pictured = true;
        $this->want($this->days()[$this->day()]);

        $path = $this->event->path((int) config('earth.track_days'));
        $this->sheet()->show(function (float $width, float $height) use ($path) {
            $day = $this->days()[$this->day()];
            $picture = $this->pictures[$day] ?? null;

            return Pictures::event($this->event, $path, $this->frame(), is_string($picture) ? $picture : null, $width, $height, sg_color('media'),
                $this->lacking($day) ? 'No satellite picture of this day yet' : null);
        });
    }

    return $this->sheet()->surface;
}

/** Whether its size was measured often enough to draw. */
public function charted(): bool
{
    return count($this->event->measured()) > 1;
}

public function measuresTitle(): string
{
    $latest = $this->event->latest();
    // The measure's words without its number: "knots", "square nautical miles".
    $unit = trim((string) preg_replace('/^[\d,.]+/', '', (string) $latest->measure()));

    return ($latest->unit === 'kts' ? 'Its winds' : 'Its size').($unit === '' ? '' : ', in '.$unit);
}

public function chart(): Sheet
{
    if (is_null($this->chart)) {
        $this->chart = new Sheet('earth.measures.'.$this->depth);
        $this->chart->onSettled(fn () => $this->refresh());
    }

    return $this->chart;
}

public function chartSurface(): DrawingSurface
{
    if (! $this->charting) {
        $this->charting = true;
        [$kind, $measured] = [$this->event->kind, $this->event->measured()];
        $this->chart()->show(static fn (float $width, float $height) => Pictures::measures($kind, $measured, $width, $height, sg_color('media')));
    }

    return $this->chart()->surface;
}

public function chartAttached(int $width, int $height, float $scale): void
{
    $this->chart()->attached();
}

/** The picture of $day is had: from disk at once, or asked of GIBS; the canvas is drawn again when it lands. */
private function want(string $day): void
{
    if (isset($this->pictures[$day]) || isset($this->asked[$day])) {
        return;
    }

    $imagery = app(Imagery::class);
    if (! is_null($kept = $imagery->kept($this->frame(), $day))) {
        [$this->pictures[$day], $this->settled] = [$kept, true];

        return;
    }

    $this->asked[$day] = true;
    $imagery->picture($this->frame(), $day, function (?string $path) use ($day): void {
        unset($this->asked[$day]);
        $this->pictures[$day] = $path ?? false;
        // A drawer that has gone has no canvas left to draw on.
        if ($this->sheet()->gone()) {
            return;
        }
        // The cover lifts when the picture is on screen, not when its file came in.
        $this->sheet()->redrawThen(function (): void {
            $this->settled = true;
            $this->refresh();
        });
        $this->refresh();
    });
}
@endscript
