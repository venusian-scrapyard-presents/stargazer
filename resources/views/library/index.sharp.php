@template
<Overlay fill>
    <SgLayout>
        <Column fill>
            <Label wrap font="28 bold" :color="sg_color('text')" margin="24 0 12">My Library</Label>

            {{-- Which mark, which kind, in what order, and how many there are --}}
            <Row spacing="12" fill="horizontal">
                <SegmentedControl :options="\App\Library\KeptFilter::labels()" :selected="$filter" @change="pick" />
                <Dropdown :options="\App\Library\MediaKind::labels('All Kinds')" :selected="$kind" align="start center" @change="among" />
                <Spacer />
                <Dropdown :options="\App\Library\KeptOrder::labels()" :selected="$order" align="end center" @change="sortBy" />
                @if ($items !== [])
                    <Label font="13" :color="sg_color('text-secondary')" align="end center">{{ $this->countText() }}</Label>
                @endif
            </Row>
            <Divider margin="12 0 0" />

            {{-- Only the rows near the view are built: as many cards a row as the list's width holds, every row the same height --}}
            @if ($items !== [])
                <LazyColumn :key="'list-'.$run" fill :count="$this->rows()" :rowHeight="$this->rowHeight()" spacing="28" padding="20 0 24"
                            :first="$first" :last="$last" @window="shown" @resized="fitted">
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
            @else
                <Label wrap font="14" :color="sg_color('text-secondary')" align="center start" margin="20 0 0">{{ $this->nothing() }}</Label>
            @endif
        </Column>
    </SgLayout>

    {{-- Each open item is a drawer over the one before; back closes the top one --}}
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
use App\Library\Marks;
use App\Library\KeptFilter;
use App\Library\KeptOrder;
use App\Library\MediaKind;
use App\Library\LibraryItem;
use App\Library\MediaLibrary;
use App\Library\ShowsLibraryItems;
use App\Lists\LaysOutCards;
use App\Drawers\DrawerStack;

/** Which mark: the index in KeptFilter's cases. */
public int $filter = 0;

/** What kind of item to show: a MediaKind's value. */
public int $kind = 0;

/** How they are ordered: the index in KeptOrder's cases. */
public int $order = 0;

/** The rows on screen, first to last; the list asks for others as it scrolls. */
public int $first = 0;

public int $last = 0;

/** The list in hand: a new one is built from its top, and a picture for an older one is dropped. */
public int $run = 0;

/**
 * The kept items and their drawers. An item unmarked in its drawer stays in $items, its card's
 * badges changed, until the list is built again: a wrong click is put right with a second one.
 */
use ShowsLibraryItems;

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
    $this->load();
}


/** A mark was picked: its items, from the top. */
public function pick(int $filter): void
{
    if ($filter !== $this->filter) {
        $this->filter = $filter;
        $this->load();
    }
}

/** A kind was picked. */
public function among(int $kind): void
{
    if ($kind !== $this->kind) {
        $this->kind = $kind;
        $this->load();
    }
}

/** Another order. */
public function sortBy(int $order): void
{
    if ($order !== $this->order) {
        $this->order = $order;
        $this->load();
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

/** "14 items". */
public function countText(): string
{
    $count = count($this->items);

    return number_format($count).($count === 1 ? ' item' : ' items');
}

/** What the list says when it has nothing. */
public function nothing(): string
{
    return (KeptFilter::cases()[$this->filter] ?? KeptFilter::ALL)->nothing();
}

/** The items kept are on disk: what NASA does not answer, the drawer says. */
protected function whenAnswered(bool $answered, Closure $then): void
{
    $then();
}

/** The kept items for the mark, kind and order picked, from the top; their pictures not on disk are fetched. */
private function load(): void
{
    $this->run++;
    $items = $this->kept->kept(
        KeptFilter::cases()[$this->filter] ?? KeptFilter::ALL,
        MediaKind::at($this->kind)->type(),
        KeptOrder::cases()[$this->order] ?? KeptOrder::ADDED,
    );

    $this->items = array_map(fn (LibraryItem $item): LibraryItem => $item->withImage($this->library->previewOnDisk($item)), $items);
    $this->marks = $this->kept->of(array_map(static fn (LibraryItem $item): string => $item->id, $items));
    [$this->first, $this->last] = [0, $this->firstRows() - 1];

    $run = $this->run;
    $this->library->previews($this->items, fn (LibraryItem $pictured) => $this->pictured($run, $pictured));
}
@endscript
