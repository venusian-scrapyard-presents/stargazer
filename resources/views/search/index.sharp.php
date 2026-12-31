@template
<Overlay fill>
    <SgLayout :search="$query" :searchKind="$kind">
        <Column fill>
            <Label wrap font="28 bold" :color="sg_color('text')" margin="24 0 12">{{ 'Results for “'.$query.'”' }}</Label>

            {{-- What to look among, and how many NASA has --}}
            <Row spacing="12" fill="horizontal">
                <SegmentedControl :options="\App\Library\MediaKind::labels()" :selected="$kind" @change="pick" />
                <Spacer />
                @if ($total > 0)
                    <Label font="13" :color="sg_color('text-secondary')" align="end center">{{ number_format($total).($total === 1 ? ' result' : ' results') }}</Label>
                @endif
            </Row>
            <Divider margin="12 0 0" />

            {{-- Only the rows near the view are built: as many cards a row as the list's width holds, every row the same height --}}
            @if ($items !== [])
                <LazyColumn fill :count="$this->rows()" :rowHeight="$this->rowHeight()" spacing="28" padding="20 0 24"
                            :first="$first" :last="$last" @window="shown" @resized="fitted" @nearEnd="more">
                    @foreach ($this->shownRows() as $r => $pair)
                        <Row :key="'row-'.$r" :spacing="(int) config('interface.lists.gap', 24)" fill="horizontal" homogeneous
                             :minSize="[0, $this->rowHeight()]" :maxSize="[0, $this->rowHeight()]">
                            @foreach ($pair as $item)
                                <LibraryCard :key="$item->id" fill="horizontal" :item="$item" :pictureHeight="$this->pictureHeight()" @open="open"
                                             :liked="$marks[$item->id]['liked'] ?? false" :saved="$marks[$item->id]['saved'] ?? false" :noted="$marks[$item->id]['noted'] ?? false" />
                            @endforeach
                            @foreach ($this->blanks(count($pair)) as $blank)
                                <Column :key="'blank-'.$blank" fill="horizontal" />
                            @endforeach
                        </Row>
                    @endforeach
                </LazyColumn>
            @endif

            @if ($problem)
                <Label wrap font="14" :color="sg_color('text-secondary')" align="center start" margin="20 0 0">{{ $problem }}</Label>
            @elseif ($loading)
                <Spinner align="center start" margin="20 0 0" />
            @elseif ($items === [])
                <Label wrap font="14" :color="sg_color('text-secondary')" align="center start" margin="20 0 0">{{ $this->nothing() }}</Label>
            @endif
        </Column>
    </SgLayout>

    {{-- Each open result is a drawer over the one before; back closes the top one --}}
    @foreach ($drawers->all() as $entry)
        <LibraryDrawer :key="$entry['key']" fill
                       :item="$entry['item']" :picture="$entry['picture']" :media="$entry['media']" :playback="$entry['playback']" :zoom="$entry['zoom']"
                       :liked="$entry['liked']" :saved="$entry['saved']" :notes="$entry['notes']"
                       :details="$entry['details']" :metadata="$entry['metadata']" :visible="$entry['open']"
                       :appear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::inSeconds()]"
                       :disappear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::outSeconds()]"
                       @close="close" @zoom="zoomTo" @like="like" @save="save" @download="download"
                       @details="details" @notes="writeNotes" @tag="searchFor" />
    @endforeach
</Overlay>
@endtemplate

@script
use Closure;
use Throwable;
use App\Library\Marks;
use App\Library\MediaKind;
use App\Library\LibraryItem;
use App\Library\MediaLibrary;
use App\Library\ShowsLibraryItems;
use App\Lists\LaysOutCards;
use App\Drawers\DrawerStack;
use App\Network\LeavesWhenOffline;
use ProjectSaturnStudios\Stargazer\ImageLibrary\Enums\ImageMediaType;

/** What was searched for. */
public string $query = '';

/** What to look among: a MediaKind's value. */
public int $kind = 0;

/** How many NASA has in all. */
public int $total = 0;

/** The rows on screen, first to last; the list asks for others as it scrolls. */
public int $first = 0;

public int $last = 0;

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

/** With no connection, the offline page takes the results' place. */
use LeavesWhenOffline;

/** The cards three, two or one to a row by the list's width. */
use LaysOutCards;

public function __construct()
{
    $this->library = MediaLibrary::make();
    $this->kept = new Marks();
    $this->drawers = new DrawerStack();
    $this->last = $this->firstRows() - 1;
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

protected function cardCount(): int
{
    return count($this->items);
}

/**
 * The rows on screen, by row number: the items of each, as many a row as fit.
 *
 * @return array<int, list<LibraryItem>>
 */
public function shownRows(): array
{
    $rows = [];
    for ($r = $this->first, $end = min($this->last, $this->rows() - 1); $r <= $end; $r++) {
        $rows[$r] = array_slice($this->items, $r * $this->columns, $this->columns);
    }

    return $rows;
}

public function nothing(): string
{
    $among = $this->kind === 0 ? 'image, video or audio' : $this->types()[0]->value;

    return "No {$among} matches “{$this->query}”.";
}

/**
 * When NASA did not answer and there is no connection, the results open again, which is the
 * offline page.
 */
protected function whenAnswered(bool $answered, Closure $then): void
{
    $this->unlessOffline($answered, '/search', $then, ['query' => $this->query, 'kind' => $this->kind]);
}

/** @return list<ImageMediaType> */
private function types(): array
{
    return MediaKind::at($this->kind)->types();
}

/** From the top: nothing loaded, the first page asked for. */
private function search(): void
{
    $this->run++;
    [$this->items, $this->total, $this->page, $this->ended, $this->problem, $this->loading] = [[], 0, 0, false, null, false];
    [$this->first, $this->last] = [0, $this->firstRows() - 1];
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
            $this->ended = count($items) < MediaLibrary::pageSize() || count($this->items) >= $total;
            $this->refresh();

            $this->library->previews($fresh, fn (LibraryItem $pictured) => $this->pictured($run, $pictured));
        },
        function (Throwable $error) use ($run): void {
            if ($run !== $this->run) {
                return;
            }

            // No connection: the results open again, which is the offline page.
            $this->whenAnswered(false, function () use ($run, $error): void {
                if ($run !== $this->run) {
                    return;
                }
                $this->loading = false;
                $this->problem = 'NASA’s library could not be searched: '.$error->getMessage();
                $this->refresh();
            });
        },
    );
}
@endscript
