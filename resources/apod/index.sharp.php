@template
<Overlay fill>
    <SgLayout>
        <Column fill>
            <Label wrap font="28 bold" color="#FFFFFF" margin="24 0 12">{{ $this->heading() }}</Label>

            {{-- What to show, and how; on every day, a day to open or a range to keep to --}}
            <Row spacing="12" fill="horizontal">
                <SegmentedControl :options="self::FILTERS" :selected="$filter" @change="pick" />
                @if ($filter === self::FAVORITES)
                    <Dropdown :options="array_values(\App\Apod\ApodMarks::ORDERS)" :selected="$order" align="start center" @change="sortBy" />
                @endif
                <Spacer />
                @if ($filter === self::DISCOVERED)
                    <Label font="13" color="#BBBBBB" align="end center">{{ $this->discoveredText() }}</Label>
                @endif
                @if ($filter === self::ALL)
                    <Button align="end center" @click="togglePanel('go')">Go to Date</Button>
                    <Button align="end center" @click="togglePanel('dates')">Dates</Button>
                @endif
            </Row>

            {{-- Each slides out from under the row, and back under it --}}
            <Column fill="horizontal" :visible="$panel === 'go'" appear="slide-down" disappear="slide-down">
                <Row spacing="8" padding="12 0 0" fill="horizontal">
                    <Spacer />
                    <Label font="13" align="end center">Date</Label>
                    <Datepicker :date="$goDate" align="end center" @change="fn ($day) => $this->goDate = $day" />
                    <Button align="end center" @click="goTo">Go</Button>
                </Row>
            </Column>
            <Column fill="horizontal" :visible="$panel === 'dates'" appear="slide-down" disappear="slide-down">
                <Row spacing="8" padding="12 0 0" fill="horizontal">
                    <Spacer />
                    <Label font="13" align="end center">From</Label>
                    <Datepicker :date="$fromDate" align="end center" @change="fn ($day) => $this->fromDate = $day" />
                    <Label font="13" align="end center">To</Label>
                    <Datepicker :date="$toDate" align="end center" @change="fn ($day) => $this->toDate = $day" />
                    <Button align="end center" @click="showRange">Show</Button>
                    @if ($range)
                        <Button align="end center" @click="clearRange">Show All Dates</Button>
                    @endif
                </Row>
            </Column>
            @if ($panelProblem)
                <Label wrap font="13" color="#FF453A" align="end start" margin="8 0 0">{{ $panelProblem }}</Label>
            @endif
            <Divider margin="12 0 0" />

            {{-- Only the rows near the view are built: two cards a row, every row ROW_HEIGHT high --}}
            @if ($days !== [])
                <LazyColumn :key="'list-'.$run" fill :count="$this->rows()" :rowHeight="self::ROW_HEIGHT" spacing="28" padding="20 0 24"
                            :overscan="self::OVERSCAN" :first="$first" :last="$last" @window="shown" @nearEnd="more">
                    @foreach ($this->shownRows() as $r => $pair)
                        <Row :key="'row-'.$r" spacing="24" fill="horizontal" homogeneous
                             :minSize="[0, self::ROW_HEIGHT]" :maxSize="[0, self::ROW_HEIGHT]">
                            @foreach ($pair as $day)
                                <ArchiveCard :key="$day->date" fill="horizontal" :day="$day" @open="openStory" />
                            @endforeach
                            @if (count($pair) === 1)
                                <Column key="gap" fill="horizontal" />
                            @endif
                        </Row>
                    @endforeach
                </LazyColumn>
            @elseif ($loading)
                <Spinner align="center start" margin="20 0 0" />
            @endif
        </Column>
    </SgLayout>

    {{-- Each open story is a drawer over the one before; back closes the top one --}}
    @foreach ($drawers->all() as $entry)
        <StoryDrawer :key="$entry['key']" fill
                     :story="$entry['story']" :related="$entry['related']" :zoom="$entry['zoom']" :visible="$entry['open']"
                     :appear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::IN_SECONDS]"
                     :disappear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::OUT_SECONDS]"
                     @close="closeStory" @open="openStory" @step="stepStory" @zoom="zoomTo" @like="like" @download="download"
                     @notes="writeNotes" />
    @endforeach
</Overlay>
@endtemplate

@script
use DateTimeImmutable;
use App\Apod\CardDay;
use App\Apod\ApodMarks;
use App\Apod\ApodCatalog;
use App\Apod\TellsStories;
use App\Models\ApodDay;
use App\Drawers\DrawerStack;

/** What the archive shows: every day, the liked days, or the days whose story opened. */
public const array FILTERS = ['All', 'Favorites', 'Discovered'];

public const int ALL = 0;

public const int FAVORITES = 1;

public const int DISCOVERED = 2;

/** A row of two cards: a card's 220-point picture, 12 points, and its 64-point title and byline. */
public const int ROW_HEIGHT = 296;

/** Rows built before the list first reports where it is scrolled. */
public const int FIRST_ROWS = 8;

/** Rows the list keeps beyond each edge of the view: LazyColumn's own default. */
public const int OVERSCAN = 2;

/** The index in FILTERS. */
public int $filter = self::ALL;

/** How Favorites are ordered: the index in ApodMarks::ORDERS. */
public int $order = 0;

/** @var array{string, string}|null the days All keeps to, oldest and newest (Y-m-d); null: every day */
public ?array $range = null;

/** @var list<string> the days shown so far, in order (Y-m-d) */
public array $days = [];

/** The rows on screen, first to last; the list asks for others as it scrolls. */
public int $first = 0;

public int $last = self::FIRST_ROWS - 1;

/** The panel slid out under the filter row: 'go', 'dates', or null. */
public ?string $panel = null;

public DateTimeImmutable $goDate;

public DateTimeImmutable $fromDate;

public DateTimeImmutable $toDate;

/** Why the panel's dates cannot be used; null when they can. */
public ?string $panelProblem = null;

/** A month is on its way. */
public bool $loading = false;

/** The list in hand: an answer for one the user has since left is dropped, and a new one is built from its top. */
public int $run = 0;

use TellsStories;

/** The month to load next (Y-m), null once there is none. */
private ?string $nextMonth = null;

private ApodCatalog $catalog;

private ApodMarks $marks;

public function __construct()
{
    $this->drawers = new DrawerStack();
    $this->catalog = ApodCatalog::make();
    $this->marks = new ApodMarks();

    $today = $this->catalog->today();
    $this->goDate = $today;
    [$this->fromDate, $this->toDate] = [$today->modify('first day of this month'), $today];
}

public function mounted(): void
{
    $this->reset();
}

/** Every day's heading names the month of the top row; with a range, the range. */
public function heading(): string
{
    if ($this->filter !== self::ALL) {
        return self::FILTERS[$this->filter];
    }

    if (! is_null($this->range)) {
        [$from, $to] = array_map(static fn (string $date): string => (new DateTimeImmutable($date))->format('F j, Y'), $this->range);

        return $from === $to ? $from : "{$from} – {$to}";
    }

    $top = $this->days[($this->first === 0 ? 0 : $this->first + self::OVERSCAN) * 2] ?? null;

    return $this->catalog->monthTitle(substr($top ?? $this->catalog->today()->format('Y-m-d'), 0, 7));
}

/** "312 of 11,488 discovered". */
public function discoveredText(): string
{
    return number_format($this->marks->discoveredCount()).' of '.number_format($this->marks->dayCount($this->catalog->today())).' discovered';
}

/** A filter was picked: its days, from the top. */
public function pick(int $filter): void
{
    if ($filter !== $this->filter) {
        [$this->filter, $this->panel, $this->panelProblem] = [$filter, null, null];
        $this->reset();
    }
}

/** Favorites in another order. */
public function sortBy(int $order): void
{
    if ($order !== $this->order) {
        $this->order = $order;
        $this->reset();
    }
}

/** Go to Date or Dates: its panel slides out, or back when it is out. */
public function togglePanel(string $panel): void
{
    [$this->panel, $this->panelProblem] = [$this->panel === $panel ? null : $panel, null];
}

/** Go: the story of that day, or of the nearest one before it that NASA has. */
public function goTo(): void
{
    $date = $this->goDate->format('Y-m-d');
    if (! is_null($this->panelProblem = $this->check([$date]))) {
        return;
    }

    $this->panel = null;
    $this->catalog->nearest($date, -1, function (?string $found, bool $answered): void {
        if ((! $answered && $this->offline('/apod')) || is_null($found)) {
            return;
        }
        $this->openStory($found);
        $this->refresh();
    });
}

/** Show: All keeps to From–To, in either order. */
public function showRange(): void
{
    $dates = [$this->fromDate->format('Y-m-d'), $this->toDate->format('Y-m-d')];
    if (! is_null($this->panelProblem = $this->check($dates))) {
        return;
    }

    sort($dates);
    [$this->range, $this->panel] = [$dates, null];
    $this->reset();
}

/** Show All Dates: every day again. */
public function clearRange(): void
{
    [$this->range, $this->panel] = [null, null];
    $this->reset();
}

/** The list scrolled to other rows: those are built now. */
public function shown(int $first, int $last): void
{
    [$this->first, $this->last] = [$first, $last];
}

/** The scroll nears the end: the month before. */
public function more(): void
{
    $this->loadNext();
}

/** Rows of two cards there are. */
public function rows(): int
{
    return intdiv(count($this->days) + 1, 2);
}

/**
 * The rows on screen, by row number: the cards of each, two a row, as the catalog has the days
 * now (a like or a first open shows at once).
 *
 * @return array<int, list<CardDay>>
 */
public function shownRows(): array
{
    $end = min($this->last, $this->rows() - 1);
    $dates = array_slice($this->days, $this->first * 2, max(0, $end - $this->first + 1) * 2);
    $found = ApodDay::query()->whereIn('date', $dates)->get()->keyBy('date');

    $rows = [];
    for ($r = $this->first; $r <= $end; $r++) {
        $pair = array_slice($this->days, $r * 2, 2);
        $rows[$r] = array_values(array_map(fn (string $date): CardDay => CardDay::from($found[$date], $this->catalog), array_filter($pair, static fn (string $date): bool => isset($found[$date]))));
    }

    return $rows;
}

/** The days of the filter in hand, from the top of a new list. */
private function reset(): void
{
    $this->run++;
    [$this->days, $this->first, $this->last, $this->loading] = [[], 0, self::FIRST_ROWS - 1, false];
    $this->nextMonth = substr($this->range[1] ?? $this->catalog->today()->format('Y-m-d'), 0, 7);

    if ($this->filter === self::ALL) {
        $this->loadNext();

        return;
    }

    $this->days = $this->filter === self::FAVORITES
        ? $this->marks->favorites(array_keys(ApodMarks::ORDERS)[$this->order])
        : $this->marks->discovered();
    $this->pictures(ApodDay::query()->whereIn('date', $this->days)->get()->all());
}

/**
 * All: the next month's days, kept to the range. A month that is not in yet waits for the next
 * scroll; one with no days yet (a new month's first hours) moves on. While the list does not
 * fill the view, the month before follows at once.
 */
private function loadNext(): void
{
    if ($this->filter !== self::ALL || $this->loading || is_null($this->nextMonth)) {
        return;
    }

    $month = $this->nextMonth;
    $start = new DateTimeImmutable("{$month}-01");
    $from = max(ApodCatalog::FIRST_DAY, $start->format('Y-m-d'), $this->range[0] ?? '');
    $to = min($this->catalog->today()->format('Y-m-d'), $start->format('Y-m-t'), $this->range[1] ?? '9999-12-31');
    if ($from > $to) {
        $this->nextMonth = null;

        return;
    }

    $this->loading = true;
    $run = $this->run;
    $this->catalog->between($from, $to, function (array $found, bool $answered) use ($run, $month): void {
        if ($run !== $this->run) {
            return;
        }
        $this->loading = false;
        if (! $answered) {
            $this->offline('/apod') || $this->refresh();

            return;
        }

        $this->days = [...$this->days, ...array_map(static fn (ApodDay $day): string => $day->date, $found)];
        $before = ApodCatalog::previousMonth($month);
        $this->nextMonth = ! is_null($before) && (is_null($this->range) || $before >= substr($this->range[0], 0, 7)) ? $before : null;
        $this->refresh();
        $this->pictures($found);

        if ($this->last >= $this->rows() - 1) {
            $this->loadNext();
        }
    });
}

/**
 * The cards' pictures not on disk, fetched; a card on screen shows its picture as it lands.
 *
 * @param list<ApodDay> $days
 */
private function pictures(array $days): void
{
    $run = $this->run;
    $this->catalog->cards($days, function (string $date) use ($run): void {
        $at = array_search($date, $this->days, true);
        if ($run === $this->run && $at !== false && intdiv($at, 2) >= $this->first && intdiv($at, 2) <= $this->last) {
            $this->refresh();
        }
    });
}

/**
 * Why $dates cannot be used, or null: each must be an APOD day.
 *
 * @param list<string> $dates
 */
private function check(array $dates): ?string
{
    $today = $this->catalog->today()->format('Y-m-d');
    foreach ($dates as $date) {
        if ($date < ApodCatalog::FIRST_DAY || $date > $today) {
            return 'Pick a date from June 16, 1995 to today.';
        }
    }

    return null;
}
@endscript
