@template
<Overlay fill>
    <SgLayout>
        <Column fill spacing="18" padding="20 0 0">
            <Overlay key="tabs" fill="horizontal" minSize="0 32" maxSize="0 32">
                <SegmentedControl align="center center" :options="['Stars', 'Catalog', 'My Planets']" :selected="$tab" @change="turnTo" />
                <Toast align="end center" />
            </Overlay>

            @if ($tab === 0)
                {{-- What was settled since the user measured it; else what there is to find, with something crossing its star beside it --}}
                @if ($this->news() !== [])
                    <WorldNews key="news" fill="horizontal" :news="$this->news()" :still="! is_null($benches->top())" @open="openStar" />
                @else
                <Row key="now" fill="horizontal" spacing="28" align="start start">
                    <Column spacing="10" fill="horizontal">
                        <Label font="11 semibold" :color="sg_color('text-secondary')">OTHER WORLDS</Label>
                        <Label wrap font="24 semibold" :color="sg_color('text')">{{ $this->headline() }}</Label>
                        <Label wrap font="14" :color="sg_color('text-secondary')">Some are planets. Of the ones settled so far, half were not. The light is public, so you can measure it yourself.</Label>
                        <Column spacing="10" margin="8 0 0">
                            @foreach ($this->ways() as $way)
                                <Row :key="$way[1]" spacing="10" align="start start">
                                    <Column minSize="10 10" maxSize="10 10" cornerRadius="5" margin="4 0 0" :background="sg_color($way[0])" />
                                    <Column spacing="1" fill="horizontal">
                                        <Label font="13 semibold" :color="sg_color('text')">{{ $way[1] }}</Label>
                                        <Label wrap font="12" :color="sg_color('text-secondary')">{{ $way[2] }}</Label>
                                    </Column>
                                </Row>
                            @endforeach
                        </Column>
                    </Column>
                    <Column minSize="400 0" maxSize="400 0" spacing="8">
                        <WorldOpening :key="'opening-'.$opening->id" :star="$opening" :still="! is_null($benches->top())" />
                    </Column>
                </Row>
                @endif

                <Label key="start" font="20 semibold" :color="sg_color('text')">Start here</Label>
                <ScrollView key="stars" fill>
                    <Column fill="horizontal" spacing="6" padding="0 0 24">
                        @foreach ($this->picks() as $star)
                            <WorldRow :key="$star->id" :star="$star" :measured="$measured[$star->id] ?? null" light @open="openStar" />
                        @endforeach
                    </Column>
                </ScrollView>
            @elseif ($tab === 1)
                {{-- NASA's whole list, searched and narrowed; only the rows on screen are read --}}
                <Column key="controls" fill="horizontal" spacing="10">
                    <Row fill="horizontal" spacing="10" align="start center">
                        <TextInput search placeholder="TOI or star number" fill="horizontal" :value="$words" @change="fn (string $to) => $this->seek('words', $to)" />
                        <SegmentedControl :options="\App\Worlds\Catalog\Settled::labels()" :selected="$settled" @change="fn (int $to) => $this->seek('settled', $to)" />
                    </Row>
                    <Row fill="horizontal" spacing="10" align="start center">
                        <Dropdown :options="\App\Worlds\Catalog\Size::labels()" :selected="$size" @change="fn (int $to) => $this->seek('size', $to)" />
                        <Dropdown :options="\App\Worlds\Catalog\Year::labels()" :selected="$year" @change="fn (int $to) => $this->seek('year', $to)" />
                        <Dropdown :options="\App\Worlds\Catalog\Order::labels()" :selected="$order" @change="fn (int $to) => $this->seek('order', $to)" />
                        <Checkbox label="Clear enough to measure" :checked="$measurable" @change="fn (bool $to) => $this->seek('measurable', $to)" />
                        <Spacer />
                        <Label font="13" :color="sg_color('text-secondary')">{{ $this->countText() }}</Label>
                    </Row>
                </Column>
                @if ($this->filling())
                    <Row key="filling" spacing="12" align="start center">
                        <Spinner />
                        <Label font="15" :color="sg_color('text-secondary')">Opening the catalog…</Label>
                        <Spacer />
                    </Row>
                    <Spacer key="filling-room" />
                @elseif ($this->count() === 0)
                    <Label key="nothing" wrap font="14" :color="sg_color('text-tertiary')">{{ $measurable ? 'Nothing clear enough to measure matches. Untick “Clear enough to measure” to see the fainter ones.' : 'Nothing matches.' }}</Label>
                    <Spacer key="nothing-room" />
                @else
                    <LazyColumn :key="'list-'.$searches" fill :count="$this->count()" rowHeight="58" spacing="6" padding="0 0 24" :first="$first" :last="$last" @window="scrolled">
                        @foreach ($this->listed() as $row => $star)
                            <Column :key="'row-'.$row" fill="horizontal" minSize="0 58" maxSize="0 58">
                                @if (is_string($star))
                                    <Row fill spacing="14" padding="0 14" cornerRadius="8" align="start center" :background="sg_color('fill')">
                                        <Label font="13 semibold" :color="sg_color('text-tertiary')">{{ $star }}</Label>
                                        <Label font="13" :color="sg_color('text-tertiary')">Too little is known of its star to measure it.</Label>
                                        <Spacer />
                                    </Row>
                                @else
                                    <WorldRow fill :key="$star->id" :star="$star" :measured="$measured[$star->id] ?? null" @open="openStar" />
                                @endif
                            </Column>
                        @endforeach
                    </LazyColumn>
                @endif
            @elseif ($measured === [])
                <Label key="none" wrap font="14" :color="sg_color('text-tertiary')">Nothing measured yet. Pick a star, find its beat, and shape what crosses it.</Label>
                <Spacer key="none-room" />
            @else
                <Label key="yours" font="24 semibold" :color="sg_color('text')">Your planets</Label>
                <ScrollView key="planets" fill>
                    <Column fill="horizontal" spacing="6" padding="0 0 24">
                        @foreach ($this->mine() as $star)
                            <WorldRow :key="'mine-'.$star->id" :star="$star" :measured="$measured[$star->id]" mine @open="openStar" />
                        @endforeach
                    </Column>
                </ScrollView>
            @endif
        </Column>
    </SgLayout>

    <WorldBenches fill :benches="$benches" @close="closeStar" @measured="keep" />
</Overlay>
@endtemplate

@script
use App\Worlds\Star;
use App\Worlds\News;
use App\Worlds\OpensStars;
use App\Worlds\Settlement;
use App\Worlds\Observatory;
use App\Drawers\DrawerStack;
use App\Models\WorldCandidate;
use App\Models\WorldMeasurement;
use App\Worlds\Catalog\Candidates;
use App\Worlds\Catalog\ListsCandidates;

/** Stars, the catalog, or the planets the user has measured. */
public int $tab = 0;

/** The star whose crossing the page opens on. */
public ?Star $opening = null;

/** @var array<string, WorldMeasurement> what the user has measured, by star, the latest first */
public array $measured = [];

/** @var ?list<Star> */
private ?array $picks = null;

private ?int $unsettled = null;

use ListsCandidates;
use OpensStars;

public function __construct()
{
    $this->benches = new DrawerStack();
}

public function mounted(): void
{
    parent::mounted();

    $this->measured = WorldMeasurement::query()->orderByDesc('updated_at')->get()->keyBy('star')->all();
    $this->opening = app(Observatory::class)->newest();
    app(Candidates::class)->refresh(fn () => $this->more());

    // A worker is up before the first beat is marked, and the stars on show have their light fetched:
    // both once the page is on screen.
    app('event-loop')->at(0.5, function (): void {
        app(Observatory::class)->warm();
        $this->readyBenches();
        $this->fetch();
    });
}

/** "4,787 dips in starlight are waiting to be explained." */
public function headline(): string
{
    $unsettled = $this->unsettled ??= WorldCandidate::query()->whereNull('outcome')->count();

    return $unsettled === 0 ? 'Thousands of dips in starlight are waiting to be explained.' : number_format($unsettled).' dips in starlight are waiting to be explained.';
}

/** @return list<Settlement> whose light is here to be drawn */
public function news(): array
{
    return array_values(array_filter(app(News::class)->all(), static fn (Settlement $settled): bool => ! is_null(app(Observatory::class)->light($settled->star))));
}

/** @return list<Star> */
public function picks(): array
{
    return $this->picks ??= app(Observatory::class)->picks();
}

/** @return list<Star> the stars the user has measured */
public function mine(): array
{
    return array_values(array_filter(array_map(app(Observatory::class)->star(...), array_keys($this->measured))));
}

/** @return list<array{string, string, string}> a color, what to do, and why */
public function ways(): array
{
    return [
        ['calm', 'Learn on planets we know', 'Measure first. The published answer comes after.'],
        ['caution', 'Then try one nobody has settled', 'Say what you think it is, and keep it.'],
    ];
}

public function filling(): bool
{
    return app(Candidates::class)->filling();
}

public function turnTo(int $tab): void
{
    $this->tab = $tab;
    // A star's light may have shown since that its dips are too faint: the list is read again.
    $this->stale();
}

/** The user kept a measurement, or said what they think: the lists and the bench it came from show it. */
public function keep(WorldMeasurement $measurement): void
{
    unset($this->measured[$measurement->star]);
    $this->measured = [$measurement->star => $measurement, ...$this->measured];
    $this->keepStar($measurement);
}

/** The list has more in it than when the page opened. */
private function more(): void
{
    [$this->picks, $this->unsettled] = [null, null];
    $this->opening = app(Observatory::class)->newest();
    $this->stale();
    $this->fetch();
    $this->refresh();
}

/** The light of the stars on show: the one the page opens on first, then those to start with. */
private function fetch(): void
{
    app(Observatory::class)->wantNewest(function (): void {
        $this->opening = app(Observatory::class)->newest();
        $this->refresh();
    });
    foreach ([...array_column(app(News::class)->all(), 'star'), ...$this->picks()] as $star) {
        app(Observatory::class)->want($star, then: fn () => $this->refresh());
    }
}
@endscript
