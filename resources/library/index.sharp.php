@template
<Overlay fill>
    <SgLayout>
        <Column fill>
            <Label wrap font="28 bold" color="#FFFFFF" margin="24 0 12">My Library</Label>

            {{-- Which mark, which kind, in what order, and how many there are --}}
            <Row spacing="12" fill="horizontal">
                <SegmentedControl :options="array_values(\App\Library\Marks::FILTERS)" :selected="$filter" @change="pick" />
                <Dropdown :options="self::KINDS" :selected="$kind" align="start center" @change="among" />
                <Spacer />
                <Dropdown :options="array_values(\App\Library\Marks::ORDERS)" :selected="$order" align="end center" @change="sortBy" />
                @if ($items !== [])
                    <Label font="13" color="#BBBBBB" align="end center">{{ $this->countText() }}</Label>
                @endif
            </Row>
            <Divider margin="12 0 0" />

            {{-- Only the rows near the view are built: two cards a row, every row ROW_HEIGHT high --}}
            @if ($items !== [])
                <LazyColumn :key="'list-'.$run" fill :count="$this->rows()" :rowHeight="self::ROW_HEIGHT" spacing="28" padding="20 0 24"
                            :first="$first" :last="$last" @window="shown">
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
            @else
                <Label wrap font="14" color="#BBBBBB" align="center start" margin="20 0 0">{{ $this->nothing() }}</Label>
            @endif
        </Column>
    </SgLayout>

    {{-- Each open item is a drawer over the one before; back closes the top one --}}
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
use App\Library\Marks;
use App\Library\LibraryItem;
use App\Library\MediaLibrary;
use App\Library\ShowsLibraryItems;
use App\Drawers\DrawerStack;
use ProjectSaturnStudios\Stargazer\ImageLibrary\Enums\ImageMediaType;

/** What kind of item to show: every kind, or one, as the search names them. */
public const array KINDS = ['All Kinds', 'Images', 'Videos', 'Audio'];

/** A row of two cards: a card's 220-point picture, 12 points, and its 64-point title and byline. */
public const int ROW_HEIGHT = 296;

/** Rows built before the list first reports where it is scrolled. */
public const int FIRST_ROWS = 8;

/** Which mark: the index in Marks::FILTERS. */
public int $filter = 0;

/** The index in KINDS. */
public int $kind = 0;

/** How they are ordered: the index in Marks::ORDERS. */
public int $order = 0;

/** The rows on screen, first to last; the list asks for others as it scrolls. */
public int $first = 0;

public int $last = self::FIRST_ROWS - 1;

/** The list in hand: a new one is built from its top, and a picture for an older one is dropped. */
public int $run = 0;

/**
 * The kept items and their drawers. An item unmarked in its drawer stays in $items, its card's
 * badges changed, until the list is built again: a wrong click is put right with a second one.
 */
use ShowsLibraryItems;

public function __construct()
{
    $this->library = MediaLibrary::make();
    $this->kept = new Marks();
    $this->drawers = new DrawerStack();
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

/** "14 items". */
public function countText(): string
{
    $count = count($this->items);

    return number_format($count).($count === 1 ? ' item' : ' items');
}

/** What the list says when it has nothing. */
public function nothing(): string
{
    return match (array_keys(Marks::FILTERS)[$this->filter]) {
        'liked' => 'No favorites yet.',
        'saved' => 'Nothing saved yet.',
        'notes' => 'No notes yet.',
        default => 'Nothing here yet. Search NASA’s library, open a result, and mark it with the heart or the bookmark.',
    };
}

/** The items kept are on disk: what NASA does not answer, the drawer says. */
protected function noAnswer(): bool
{
    return false;
}

/** The kept items for the mark, kind and order picked, from the top; their pictures not on disk are fetched. */
private function load(): void
{
    $this->run++;
    $type = $this->kind === 0 ? null : ImageMediaType::cases()[$this->kind - 1];
    $items = $this->kept->kept(array_keys(Marks::FILTERS)[$this->filter], $type, array_keys(Marks::ORDERS)[$this->order]);

    $this->items = array_map(fn (LibraryItem $item): LibraryItem => $item->withImage($this->library->previewOnDisk($item)), $items);
    $this->marks = $this->kept->of(array_map(static fn (LibraryItem $item): string => $item->id, $items));
    [$this->first, $this->last] = [0, self::FIRST_ROWS - 1];

    $run = $this->run;
    $this->library->previews($this->items, fn (LibraryItem $pictured) => $this->pictured($run, $pictured));
}
@endscript
