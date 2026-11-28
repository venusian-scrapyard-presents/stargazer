@template
<Overlay fill>
    <SgLayout :search="$query" :searchKind="$kind">
        <Column fill>
            <Label wrap font="28 bold" color="#FFFFFF" margin="24 0 12">{{ 'Results for “'.$query.'”' }}</Label>

            {{-- What to look among, and how many NASA has --}}
            <Row spacing="12" fill="horizontal">
                <SegmentedControl :options="self::KINDS" :selected="$kind" @change="pick" />
                <Spacer />
                @if ($total > 0)
                    <Label font="13" color="#BBBBBB" align="end center">{{ number_format($total).($total === 1 ? ' result' : ' results') }}</Label>
                @endif
            </Row>
            <Divider margin="12 0 0" />

            {{-- Only the rows near the view are built: two cards a row, every row ROW_HEIGHT high --}}
            @if ($items !== [])
                <LazyColumn fill :count="$this->rows()" :rowHeight="self::ROW_HEIGHT" spacing="28" padding="20 0 24"
                            :first="$first" :last="$last" @window="shown" @nearEnd="more">
                    @foreach ($this->shownRows() as $r => $pair)
                        <Row :key="'row-'.$r" spacing="24" fill="horizontal" homogeneous
                             :minSize="[0, self::ROW_HEIGHT]" :maxSize="[0, self::ROW_HEIGHT]">
                            @foreach ($pair as $item)
                                <LibraryCard :key="$item->id" fill="horizontal" :item="$item" @open="open"
                                             :liked="$marks[$item->id]['liked'] ?? false" :saved="$marks[$item->id]['saved'] ?? false" :noted="$marks[$item->id]['noted'] ?? false" />
                            @endforeach
                            @if (count($pair) === 1)
                                <Column key="gap" fill="horizontal" />
                            @endif
                        </Row>
                    @endforeach
                </LazyColumn>
            @endif

            @if ($problem)
                <Label wrap font="14" color="#BBBBBB" align="center start" margin="20 0 0">{{ $problem }}</Label>
            @elseif ($loading)
                <Spinner align="center start" margin="20 0 0" />
            @elseif ($items === [])
                <Label wrap font="14" color="#BBBBBB" align="center start" margin="20 0 0">{{ $this->nothing() }}</Label>
            @endif
        </Column>
    </SgLayout>

    {{-- Each open result is a drawer over the one before; back closes the top one --}}
    @foreach ($drawers->all() as $entry)
        <LibraryDrawer :key="$entry['key']" fill
                       :item="$entry['item']" :picture="$entry['picture']" :media="$entry['media']" :playback="$entry['playback']" :zoom="$entry['zoom']"
                       :liked="$entry['liked']" :saved="$entry['saved']" :notes="$entry['notes']"
                       :details="$entry['details']" :metadata="$entry['metadata']" :visible="$entry['open']"
                       :appear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::IN_SECONDS]"
                       :disappear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::OUT_SECONDS]"
                       @close="close" @zoom="zoomTo" @like="like" @save="save" @download="download"
                       @details="details" @notes="writeNotes" @tag="searchFor" />
    @endforeach
</Overlay>
@endtemplate

@script
use Throwable;
use App\Library\Marks;
use App\Library\LibraryItem;
use App\Library\MediaLibrary;
use App\Library\ShowsLibraryItems;
use App\Drawers\DrawerStack;
use App\Network\Connection;
use ProjectSaturnStudios\Stargazer\ImageLibrary\Enums\ImageMediaType;

/** What to look among: all three kinds, or one. */
public const array KINDS = ['All', 'Images', 'Videos', 'Audio'];

/** A row of two cards: a card's 220-point picture, 12 points, and its 64-point title and byline. */
public const int ROW_HEIGHT = 296;

/** Rows built before the list first reports where it is scrolled. */
public const int FIRST_ROWS = 8;

/** What was searched for. */
public string $query = '';

/** The index in KINDS. */
public int $kind = 0;

/** How many NASA has in all. */
public int $total = 0;

/** The rows on screen, first to last; the list asks for others as it scrolls. */
public int $first = 0;

public int $last = self::FIRST_ROWS - 1;

/** A page is on its way. */
public bool $loading = false;

/** Why the last page did not come; null when it did. */
public ?string $problem = null;

/** The last page loaded; 0 before the first. */
private int $page = 0;

/** NASA has no more: the last page came short. */
private bool $ended = false;

/** The search in hand: an answer to an older one is dropped. */
private int $run = 0;

/** The results and their drawers: $items holds the results loaded so far, in NASA's order. */
use ShowsLibraryItems;

public function __construct()
{
    $this->library = MediaLibrary::make();
    $this->kept = new Marks();
    $this->drawers = new DrawerStack();
}

public function mounted(): void
{
    $this->search();
}

/** A kind was picked: the same query among it. */
public function pick(int $kind): void
{
    if ($kind !== $this->kind) {
        $this->kind = $kind;
        $this->search();
    }
}

/** The list scrolled to other rows: those are built now. */
public function shown(int $first, int $last): void
{
    [$this->first, $this->last] = [$first, $last];
}

/** Rows of two cards there are. */
public function rows(): int
{
    return intdiv(count($this->items) + 1, 2);
}

/**
 * The rows on screen, by row number: the items of each, two a row.
 *
 * @return array<int, list<LibraryItem>>
 */
public function shownRows(): array
{
    $rows = [];
    for ($r = $this->first, $end = min($this->last, $this->rows() - 1); $r <= $end; $r++) {
        $rows[$r] = array_slice($this->items, $r * 2, 2);
    }

    return $rows;
}

public function nothing(): string
{
    $among = $this->kind === 0 ? 'image, video or audio' : $this->types()[0]->value;

    return "No {$among} matches “{$this->query}”.";
}

/**
 * NASA did not answer: with no connection, the results open again, which is the offline
 * page. True when they did.
 */
protected function noAnswer(): bool
{
    if ($this->navigator()->current() !== '/search' || app(Connection::class)->check()) {
        return false;
    }
    $this->window()->setTitle((string) config('main.title'));
    $this->navigator()->go('/search', ['query' => $this->query, 'kind' => $this->kind]);

    return true;
}

/** @return list<ImageMediaType> */
private function types(): array
{
    return $this->kind === 0 ? ImageMediaType::cases() : [ImageMediaType::cases()[$this->kind - 1]];
}

/** From the top: nothing loaded, the first page asked for. */
private function search(): void
{
    $this->run++;
    [$this->items, $this->total, $this->page, $this->ended, $this->problem, $this->loading] = [[], 0, 0, false, null, false];
    [$this->first, $this->last] = [0, self::FIRST_ROWS - 1];
    $this->more();
}

/** The next page, unless one is on its way or there is no more. */
private function more(): void
{
    if ($this->loading || $this->ended || trim($this->query) === '') {
        return;
    }

    $this->loading = true;
    $this->problem = null;
    [$run, $page] = [$this->run, $this->page + 1];

    $this->library->search($this->query, $this->types(), $page,
        function (array $items, int $total) use ($run, $page): void {
            if ($run !== $this->run) {
                return;
            }
            $known = array_flip(array_map(static fn (LibraryItem $item): string => $item->id, $this->items));
            $fresh = array_values(array_filter($items, static fn (LibraryItem $item): bool => ! isset($known[$item->id])));

            [$this->loading, $this->page, $this->total] = [false, $page, $total];
            $this->items = [...$this->items, ...$fresh];
            $this->marks = [...$this->marks, ...$this->kept->of(array_map(static fn (LibraryItem $item): string => $item->id, $fresh))];
            $this->ended = count($items) < MediaLibrary::PAGE_SIZE || count($this->items) >= $total;
            $this->refresh();

            $this->library->previews($fresh, fn (LibraryItem $pictured) => $this->pictured($run, $pictured));
        },
        function (Throwable $error) use ($run): void {
            if ($run !== $this->run) {
                return;
            }

            // No connection: the results open again, which is the offline page.
            if ($this->noAnswer()) {
                return;
            }

            $this->loading = false;
            $this->problem = 'NASA’s library could not be searched: '.$error->getMessage();
            $this->refresh();
        },
    );
}
@endscript
