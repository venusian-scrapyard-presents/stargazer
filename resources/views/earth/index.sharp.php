@template
<Overlay fill>
    <SgLayout>
        <Column fill spacing="18" padding="20 0 0">
            @if (is_null($events) && $earthFailed)
                <Row key="failed" fill="horizontal" spacing="12" padding="20 24" cornerRadius="14" align="start center" :background="sg_color('card')">
                    <Label wrap font="15" :color="sg_color('text')">NASA's list of natural events did not answer.</Label>
                    <Spacer />
                    <Button @click="askEarth">Try Again</Button>
                </Row>
                <Spacer key="failed-room" />
            @else
                {{-- Now: how much is under way and of what kinds, with the whole Earth beside it. Each half is
                     covered until it has what it shows: the count until EONET answers, the disc until EPIC's
                     picture is in. The two are asked at once and neither waits on the other. --}}
                <Row key="now" fill="horizontal" spacing="28" align="start start">
                    <Suspense :ready="! is_null($events)" label="Asking what is happening on Earth…" radius="14">
                        <Column spacing="10" fill="horizontal" :minSize="[0, $this->discHeight()]">
                            <Label font="11 semibold" :color="sg_color('text-secondary')">EARTH, LIVE</Label>
                            <Label wrap font="24 semibold" :color="sg_color('text')">{{ $this->headline() }}</Label>
                            <Label wrap font="14" :color="sg_color('text-secondary')">{{ $this->detail() }}</Label>
                            <Column spacing="8" margin="8 0 0">
                                @foreach ($this->counts() as $count)
                                    <Row :key="$count[0]->value" spacing="10" align="start center">
                                        <Column minSize="10 10" maxSize="10 10" cornerRadius="5" :background="sg_color($count[0]->colour())" />
                                        <Label font="13 semibold" :color="sg_color('text')">{{ $count[1] }}</Label>
                                        <Label font="13" :color="sg_color('text-secondary')">{{ $count[1] === 1 ? $count[0]->label() : $count[0]->plural() }}</Label>
                                        <Spacer />
                                    </Row>
                                @endforeach
                            </Column>
                            <Spacer />
                        </Column>
                    </Suspense>
                    <Column :minSize="[$this->discWidth(), 0]" :maxSize="[$this->discWidth(), 0]">
                        <EarthDisc :views="$discViews" :waiting="! $discAnswered" :events="$events ?? []" :chosen="$this->chosen()" :height="$this->discHeight()" />
                    </Column>
                </Row>

                {{-- Every event under way, the ones worth seeing first; each row opens that event --}}
                <Row key="listed" spacing="12" align="start center" :visible="! is_null($events)">
                    <Label font="20 semibold" :color="sg_color('text')">Under way</Label>
                    <Spacer />
                    <SegmentedControl :options="$this->kindNames()" :selected="$kind" @change="show" />
                </Row>
                <ScrollView key="events" fill>
                    <Column fill="horizontal" spacing="6" padding="0 0 24">
                        @foreach ($this->listed() as $event)
                            <EarthEventRow :key="$event->id" :event="$event" :now="$this->earthNow()" :lit="$event->id === $this->chosen()" @open="openEvent" />
                        @endforeach
                        @if (! is_null($events) && $this->listed() === [])
                            <Label key="none" font="14" :color="sg_color('text-tertiary')">EONET lists nothing under way in the last {{ (int) config('earth.days') }} days.</Label>
                        @endif
                    </Column>
                </ScrollView>
            @endif
        </Column>
    </SgLayout>

    {{-- The events opened, over the page --}}
    <EarthDrawers fill :watching="$watching" @close="closeEvent" />
</Overlay>
@endtemplate

@script
use App\Earth\Disc;
use App\Earth\EventKind;
use App\Earth\WatchesEarth;
use App\Drawers\DrawerStack;

/** Which kind the list shows: 0 for all, then each kind present, in counts()'s order. */
public int $kind = 0;

use WatchesEarth;

/** @var list<\App\Earth\DiscView> EPIC's pictures of its most recent day; none until it answers */
public array $discViews = [];

/** EPIC has answered, with pictures or with none. */
public bool $discAnswered = false;

public function __construct()
{
    $this->watching = new DrawerStack();
}

public function mounted(): void
{
    parent::mounted();

    $this->loadEarth();
    app(Disc::class)->views(function (array $views): void {
        [$this->discViews, $this->discAnswered] = [$views, true];
        $this->refresh();
    });
}

/** "35 natural events are under way" */
public function headline(): string
{
    $count = count($this->events ?? []);

    return match ($count) {
        0 => 'Nothing is listed as under way',
        1 => 'One natural event is under way',
        default => $count.' natural events are under way',
    };
}

/** The event worth seeing first, in a sentence. */
public function detail(): string
{
    $first = $this->events[0] ?? null;
    if (is_null($first)) {
        return 'EONET, NASA\'s curated list of natural events, has nothing open that was reported in the last '.(int) config('earth.days').' days.';
    }

    // EONET not answering, its last answer stands in, and the page says when that was.
    $kept = app(\App\Earth\Earth::class)->stale()
        ? ' EONET did not answer just now: this is what it listed '.\App\Earth\Event::ago($this->earthNow(), new \DateTimeImmutable()).'.'
        : '';

    return $first->title.': '.$first->summary($this->earthNow()).'. Each event opens the satellite\'s picture of it.'.$kept;
}

/**
 * How many events there are of each kind present, the kinds worth seeing first.
 *
 * @return list<array{EventKind, int}>
 */
public function counts(): array
{
    $counts = [];
    foreach ($this->events ?? [] as $event) {
        $counts[$event->kind->value] = [$event->kind, ($counts[$event->kind->value][1] ?? 0) + 1];
    }
    $counts = array_values($counts);
    usort($counts, static fn (array $a, array $b): int => $a[0]->rank() <=> $b[0]->rank());

    return $counts;
}

/** @return list<string> "All", then each kind present */
public function kindNames(): array
{
    return ['All', ...array_map(static fn (array $count): string => $count[0]->plural(), $this->counts())];
}

public function show(int $kind): void
{
    $this->kind = $kind;
}

/** @return list<\App\Earth\Event> the events of the kind chosen */
public function listed(): array
{
    $only = $this->counts()[$this->kind - 1][0] ?? null;

    return is_null($only)
        ? ($this->events ?? [])
        : array_values(array_filter($this->events ?? [], static fn ($event): bool => $event->kind === $only));
}

/** The event the disc rings: the one opened last, or the first listed. */
public function chosen(): ?string
{
    return ($this->lastOpened ?? $this->listed()[0] ?? null)?->id;
}

public function discWidth(): int
{
    return (int) config('interface.earth.disc_width');
}

public function discHeight(): int
{
    return (int) config('interface.earth.disc_height');
}
@endscript
