@template
{{-- The inner solar system from above, Earth held to the right of the Sun, with a clock that plays. Play runs
     the clock forward; the slider moves it by hand, and the map follows as it is dragged. Where no drawing
     can be shown, there is nothing here. --}}
<Column fill="horizontal" spacing="10">
    @if (! $this->sheet()->refused())
        <Suspense key="map" :ready="$this->sheet()->shown()" label="Drawing the map…" radius="12" :background="sg_color('media')">
            <Canvas name="map" :surface="$this->surface()" fill="horizontal" cornerRadius="12" clip
                    :minSize="[0, $height]" :maxSize="[0, $height]" @attached="attached" />
        </Suspense>
        <Row key="clock" spacing="12" align="start center">
            <Button label="" style="borderless" :color="sg_color('text')" @click="toggle"
                    :symbol="sg_icon($playing ? 'pause' : 'play')" :icon="sg_icon_file($playing ? 'pause' : 'play')" />
            <Label font="13 semibold" :color="sg_color('text')" minSize="190 0">{{ $this->clock() }}</Label>
            <Slider fill="horizontal" :min="0" :max="$hours" :value="$this->hour()" @change="scrub" />
            <Button @click="rewind">{{ $this->startsAtNow() ? 'Now' : 'Start' }}</Button>
        </Row>
        <Row key="legend" spacing="18" align="start center">
            @foreach ($this->legend() as $entry)
                <Row :key="$entry[1]" spacing="6" align="start center">
                    <Column minSize="10 10" maxSize="10 10" cornerRadius="5" :background="sg_color($entry[0])" />
                    <Label font="12" :color="sg_color('text-secondary')">{{ $entry[1] }}</Label>
                </Row>
            @endforeach
            <Spacer />
        </Row>
    @endif
</Column>
@endtemplate

@script
use DateTimeZone;
use DateTimeImmutable;
use App\Drawing\Sheet;
use App\Settings\Timezone;
use App\SpaceWeather\Report;
use App\SpaceWeather\SolarMap;
use App\SpaceWeather\Geospace;
use App\SpaceWeather\Coronagraph;
use Surface\Contracts\Drawing\DrawingSurface;
use Voyager\Contracts\IOPools\LoopResources\Timer;

/** @var list<\App\SpaceWeather\Front> the eruptions drawn */
public array $fronts = [];

/** The clock's first moment, the hours it spans, and the hour it starts at. */
public ?DateTimeImmutable $from = null;

public int $hours = 1;

public float $start = 0.0;

/** What is drawn besides the eruptions: null for them alone, or 'shock', 'stream', 'particles', 'belts', 'crossing'. */
public ?string $scene = null;

/** When the scene's event was seen, and where. */
public ?DateTimeImmutable $event = null;

public ?string $where = null;

/** An eruption measured only in the plane of the sky, for the 'sky' scene. */
public ?array $sky = null;

/** The moment "now" is: what the clock's words are counted from. */
public ?DateTimeImmutable $now = null;

/** The painter's name: one for each place a map is shown at once. */
public string $painter = 'space-weather.map';

/** The map's height, in points. */
public int $height = 460;

/** The clock is running forward. */
public bool $playing = false;

/** Where the clock stands, in hours from its first moment; null until it is first asked, when it takes its start. */
private ?float $at = null;

private ?Sheet $sheet = null;

/** The eruptions the sheet was given a picture of. */
private ?array $pictured = null;

/** What runs the clock while it plays, and when it last moved it. */
private ?Timer $player = null;

private float $movedAt = 0.0;

/** Ticks since the view was last rendered while playing: the slider and the clock's words follow at a third of the map's pace. */
private int $sinceRefresh = 0;

/** The drawing, made the first time it is asked for, when the painter's name is known. */
public function sheet(): Sheet
{
    if (is_null($this->sheet)) {
        $this->sheet = new Sheet($this->painter);
        // The map reaching the screen uncovers it, and the clock starts running. Where no map can be
        // drawn, the view goes without.
        $this->sheet->onSettled(function (): void {
            $this->sheet->shown() ? $this->play() : $this->refresh();
        });
    }

    return $this->sheet;
}

public function attached(int $width, int $height, float $scale): void
{
    $this->sheet()->attached();
}

/** The surface the canvas hosts, with the map at the clock's moment as its picture. */
public function surface(): DrawingSurface
{
    if ($this->pictured !== $this->fronts) {
        $this->pictured = $this->fronts;
        [$reach, $rings] = [(float) config('space-weather.reach_au'), (float) config('space-weather.arrival_rings_hours')];
        $this->sheet()->show(fn (float $width, float $height) => match (true) {
            ! is_null($this->sky) => Coronagraph::draw($this->sky, $this->moment(), $width, $height, sg_color('media')),
            is_null($this->event) => SolarMap::whole($this->fronts, $this->moment(), $width, $height, $reach, sg_color('media'), $rings),
            $this->scene === 'belts' => Geospace::belts($this->moment(), $this->event, $width, $height, sg_color('media')),
            $this->scene === 'crossing' => Geospace::crossing($this->moment(), $this->event, $width, $height, sg_color('media')),
            default => SolarMap::whole($this->fronts, $this->moment(), $width, $height, $reach, sg_color('media'), $rings, match ($this->scene) {
                'stream' => ['stream' => $this->event],
                'particles' => ['particles' => $this->event],
                'shock' => ['shock' => [$this->event, $this->where]],
                default => [],
            }),
        });
    }

    return $this->sheet()->surface;
}

public function hour(): float
{
    return $this->at ??= $this->start;
}

/** The slider was moved by hand: the clock goes there and stops running. */
public function scrub(float $hour): void
{
    $this->pause();
    $this->at = max(0.0, min((float) $this->hours, $hour));
    $this->sheet()->redraw();
}

/** Back to where the clock started. */
public function rewind(): void
{
    $this->pause();
    $this->at = $this->start;
    $this->sheet()->redraw();
}

public function toggle(): void
{
    $this->playing ? $this->pause() : $this->play();
    $this->refresh();
}

/** The clock runs forward from where it stands; from its end it starts over. */
public function play(): void
{
    if ($this->hour() >= $this->hours) {
        $this->at = $this->start;
    }

    [$this->playing, $this->movedAt] = [true, microtime(true)];
    $this->player ??= app('event-loop')->every(1 / 30, fn () => $this->advance(), 'solar-map.play.'.spl_object_id($this));
    $this->refresh();
}

public function pause(): void
{
    $this->playing = false;
    $this->player?->cancel();
    $this->player = null;
}

/** The moment the map shows. */
public function moment(): DateTimeImmutable
{
    return ($this->from ?? new DateTimeImmutable())->modify('+'.(int) round($this->hour() * 3600).' seconds');
}

/** "Fri 25 Dec, 07:00 · in 2 days": the clock's moment, in the user's timezone, and how far it is from now. */
public function clock(): string
{
    $moment = $this->moment();
    $now = $this->now ?? new DateTimeImmutable();
    $away = abs($moment->getTimestamp() - $now->getTimestamp()) < 1800 ? 'now' : Report::away($moment, $now);

    return $moment->setTimezone(new DateTimeZone(Timezone::current()))->format('D j M, H:i').' · '.$away;
}

/** Whether the clock starts at now: an eruption still on its way. One long past starts at its beginning. */
public function startsAtNow(): bool
{
    return ! is_null($this->from) && ! is_null($this->now)
        && abs($this->from->getTimestamp() + $this->start * 3600 - $this->now->getTimestamp()) < 1800;
}

/** @return list<array{string, string}> a colour's name and what is drawn in it */
public function legend(): array
{
    $eruptions = [['danger', 'Reaches Earth'], ['caution', 'Glances Earth'], ['text-tertiary', 'Misses Earth']];

    return match ($this->scene) {
        'shock' => [...($this->fronts === [] ? [] : $eruptions), ['earth', 'Where the shock was seen']],
        'stream' => [['earth', 'The stream\'s arm']],
        'particles' => [['danger', 'Energetic particles'], ['text-tertiary', 'The field line to Earth']],
        'belts' => [['caution', 'Inner belt'], ['danger', 'Outer belt']],
        'crossing' => [['earth', 'Earth\'s magnetic shield'], ['danger', 'Pressed inside the orbit']],
        'sky' => [['caution', 'The eruption'], ['raised', 'The disc that hides the Sun'], ['sun', 'The Sun\'s own size']],
        default => $eruptions,
    };
}

/** Thirty times a second while playing: the clock moves on by the time that has passed, and the map is drawn again. */
private function advance(): void
{
    // The view has gone: nothing is left to play for.
    if ($this->sheet()->gone()) {
        $this->pause();

        return;
    }

    $now = microtime(true);
    // A short stretch plays slower, so it lasts about six seconds and not a blink.
    $this->at = $this->hour() + ($now - $this->movedAt) * min((float) config('space-weather.play_hours_a_second'), max(0.5, $this->hours / 6));
    $this->movedAt = $now;

    $ended = $this->at >= $this->hours;
    if ($ended) {
        $this->at = (float) $this->hours;
        $this->pause();
    }

    $this->sheet()->redraw();
    if ($ended || ++$this->sinceRefresh >= 3) {
        $this->sinceRefresh = 0;
        $this->refresh();
    }
}
@endscript
