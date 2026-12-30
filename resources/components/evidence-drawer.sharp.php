@template
{{-- One piece of evidence: what it is, its own picture, what was measured, the analyst's words, and the records
     DONKI ties it to. Each of those is a door to the next piece of evidence, opened over this one. --}}
<Drawer @close="close" spacing="28">
    <Column spacing="8">
        <Row spacing="8" align="start center">
            <Column minSize="8 8" maxSize="8 8" cornerRadius="4" :background="sg_color($evidence->kind->colour())" />
            <Label font="11 semibold" :color="sg_color('text-secondary')">{{ strtoupper($evidence->kind->label()) }}</Label>
            <Spacer />
            {{-- Following a record keeps it in the Following tab, with what comes of it --}}
            @if ($this->followable())
                <Button key="follow" @click="toggleFollow">{{ $this->followed() ? 'Following' : 'Follow' }}</Button>
            @endif
        </Row>
        <Label wrap font="24 semibold" :color="sg_color('text')">{{ $evidence->summary }}</Label>
        <Label wrap font="12" :color="sg_color('text-tertiary')">{{ $this->when() }}</Label>
    </Column>

    {{-- Its own picture: an eruption, a model run or a shock on the map with its own clock; a stream's arm, particles
         on the field line, the radiation belts or the magnetic shield, each playing through when it was seen; a
         flare on the Sun's disc with its rise and fall; a storm's Kp readings --}}
    @if ($evidence->plays())
        <Column key="map" spacing="10">
            <SolarMapPlayer :fronts="$evidence->fronts" :from="$this->span()[0]" :hours="$this->span()[1]" :start="$this->span()[2]"
                            :scene="$evidence->scene" :event="is_null($evidence->scene) ? null : $evidence->at" :where="$evidence->where" :sky="$evidence->sky"
                            :now="$now" :painter="'evidence.map.'.$depth" :height="$this->mapHeight()" />
            {{-- What in the picture is measured, and what is drawn from the usual physics --}}
            @if (! is_null($evidence->caption))
                <Label wrap font="12" :color="sg_color('text-tertiary')">{{ $evidence->caption }}</Label>
            @endif
        </Column>
    @elseif ($this->charted() && ! $this->chart()->refused())
        <Suspense key="chart" :ready="$this->chart()->shown()" label="Drawing…" radius="12" :background="sg_color('media')">
            <Canvas name="chart" :surface="$this->chartSurface()" fill="horizontal" cornerRadius="12" clip
                    minSize="0 220" maxSize="0 220" @attached="attached" />
        </Suspense>
    @endif

    @if (! is_null($evidence->text))
        <Label wrap font="14" :color="sg_color('text-secondary')">{{ $evidence->text }}</Label>
    @endif

    <Column spacing="10">
        <Label font="20 semibold" :color="sg_color('text')">{{ $this->factsTitle() }}</Label>
        @foreach ($evidence->facts as $fact)
            <Row :key="$fact[0]" spacing="12" align="start start">
                <Label font="13" :color="sg_color('text-tertiary')" minSize="130 0" maxSize="130 0">{{ $fact[0] }}</Label>
                <Label wrap font="13" :color="sg_color('text')" fill="horizontal">{{ $fact[1] }}</Label>
            </Row>
        @endforeach
    </Column>

    @if (! is_null($evidence->note))
        <Column spacing="8">
            <Label font="20 semibold" :color="sg_color('text')">The analyst's note</Label>
            <Label wrap font="14" :color="sg_color('text-secondary')">{{ $evidence->note }}</Label>
        </Column>
    @endif

    @if ($evidence->movies !== [])
        <Column spacing="8">
            <Label font="20 semibold" :color="sg_color('text')">The model's own animations</Label>
            <Label wrap font="13" :color="sg_color('text-secondary')">What WSA-Enlil computed for this run, as NASA drew it. Each opens in your browser.</Label>
            @foreach ($this->movies() as $movie)
                <Link :key="$movie[1]" :url="$movie[1]" font="13">{{ $movie[0] }}</Link>
            @endforeach
        </Column>
    @endif

    @if ($this->doors() !== [])
        <Divider />
        <Column spacing="10">
            <Label font="20 semibold" :color="sg_color('text')">Linked to</Label>
            @foreach ($this->doors() as $door)
                <EvidenceRow :key="$door->id" :evidence="$door" @open="open" />
            @endforeach
        </Column>
    @endif

    @if (! is_null($evidence->link))
        <Link :url="$evidence->link" font="13">View this record at NASA's CCMC</Link>
    @endif
</Drawer>
@endtemplate

@script
use Closure;
use DateTimeZone;
use DateTimeImmutable;
use App\Drawing\Sheet;
use App\Settings\Timezone;
use App\SpaceWeather\Charts;
use App\SpaceWeather\Catalog;
use App\SpaceWeather\Following;
use App\SpaceWeather\EvidenceKind;
use App\SpaceWeather\Evidence;
use Surface\Contracts\Drawing\DrawingSurface;

public Evidence $evidence;

/** The web the evidence is part of: where its doors lead. */
public Catalog $catalog;

/** The moment "now" is, as the report it came from had it. */
public DateTimeImmutable $now;

/** How far down the trail it is, the first being 0: each drawer's drawing has a painter of its own. */
public int $depth = 0;

/** Run when back is clicked. */
public ?Closure $onClose = null;

/** Run with a door's id when it is clicked. */
public ?Closure $onOpen = null;

private ?Sheet $chart = null;

private bool $charting = false;

private ?array $span = null;

/** @var ?list<Evidence> */
private ?array $doors = null;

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

/** What the list of facts is: measurements, a model's answers, or a count of what a stretch of days holds. */
public function factsTitle(): string
{
    return match ($this->evidence->kind) {
        EvidenceKind::RUN => 'What the model says',
        EvidenceKind::PERIOD => 'What these days hold',
        default => 'What was measured',
    };
}

/** Whether the record can be followed: one of DONKI's own, with a key of the user's own. */
public function followable(): bool
{
    return $this->evidence->kind !== EvidenceKind::PERIOD && app(Following::class)->enabled();
}

public function followed(): bool
{
    return app(Following::class)->follows($this->evidence);
}

public function toggleFollow(): void
{
    $following = app(Following::class);
    $this->followed() ? $following->unfollow($this->evidence) : $following->follow($this->evidence);
}

public function when(): string
{
    return $this->evidence->at->setTimezone(new DateTimeZone(Timezone::current()))->format('l j F Y, H:i');
}

/** @return list<Evidence> */
public function doors(): array
{
    return $this->doors ??= $this->catalog->doors($this->evidence);
}

/** @return array{DateTimeImmutable, int, float} the map's first moment, its hours, and where its clock starts */
public function span(): array
{
    return $this->span ??= $this->evidence->span((float) config('space-weather.reach_au'), $this->now);
}

public function mapHeight(): int
{
    return (int) config('interface.space_weather.map_height');
}

/** Whether the evidence has a chart of its own: a flare, or a storm with readings. */
public function charted(): bool
{
    return ! is_null($this->evidence->flare) || $this->evidence->kp !== [];
}

public function chart(): Sheet
{
    if (is_null($this->chart)) {
        $this->chart = new Sheet('evidence.chart.'.$this->depth);
        $this->chart->onSettled(fn () => $this->refresh());
    }

    return $this->chart;
}

public function chartSurface(): DrawingSurface
{
    if (! $this->charting) {
        $this->charting = true;
        $evidence = $this->evidence;
        $storm = (float) config('space-weather.storm_kp');
        $this->chart()->show(static fn (float $width, float $height) => is_null($evidence->flare)
            ? Charts::kp($evidence->kp, $storm, $width, $height, sg_color('media'))
            : Charts::flare($evidence->flare, $width, $height, sg_color('media')));
    }

    return $this->chart()->surface;
}

public function attached(int $width, int $height, float $scale): void
{
    $this->chart()->attached();
}

/**
 * The model's animations, each with a name read from its file: "Density, at Earth's orbit".
 *
 * @return list<array{string, string}>
 */
public function movies(): array
{
    $movies = [];
    foreach ($this->evidence->movies as $index => $url) {
        $file = (string) parse_url($url, PHP_URL_QUERY);
        $what = match (true) {
            str_contains($file, 'tim-den') => 'Density of the solar wind',
            str_contains($file, 'tim-vel') => 'Speed of the solar wind',
            str_contains($file, 'timeline') => 'Timeline at each target',
            default => 'Animation '.($index + 1),
        };
        $where = preg_match('/\.([A-Za-z_]+)\.gif$/', $file, $found) && ! in_array($found[1], ['tim-den', 'tim-vel'], true) ? ', '.str_replace('_', ' ', $found[1]) : '';
        $movies[] = [$what.$where, $url];
    }

    // The same name twice would be two rows nobody can tell apart.
    $seen = [];
    foreach ($movies as $index => [$name]) {
        $seen[$name] = ($seen[$name] ?? 0) + 1;
        if ($seen[$name] > 1) {
            $movies[$index][0] = $name.' ('.$seen[$name].')';
        }
    }

    return $movies;
}
@endscript
