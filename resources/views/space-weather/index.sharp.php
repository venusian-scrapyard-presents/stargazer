@template
<Overlay fill>
    <SgLayout>
        <Column fill spacing="18" padding="20 0 0">
            {{-- Today is what the Sun is doing now. History is any time since DONKI's catalog began. --}}
            <Overlay key="tabs" fill="horizontal" minSize="0 32" maxSize="0 32">
                <SegmentedControl align="center center" :options="$this->tabs()" :selected="$tab" @change="fn (int $tab) => $this->turnTo($tab)" />
                <Toast align="end center" />
            </Overlay>

            @if ($tab === 0)
                @if (is_null($weather) && $weatherFailed)
                    <Row key="failed" fill="horizontal" spacing="12" padding="20 24" cornerRadius="14" align="start center" :background="sg_color('card')">
                        <Label wrap font="15" :color="sg_color('text')">NASA's space weather catalog did not answer.</Label>
                        <Spacer />
                        <Button @click="askWeather">Try Again</Button>
                    </Row>
                    <Spacer key="failed-room" />
                @elseif (is_null($weather))
                    <Row key="waiting" spacing="12" align="start center">
                        <Spinner />
                        <Label font="15" :color="sg_color('text-secondary')">Checking the Sun…</Label>
                        <Spacer />
                    </Row>
                    <Spacer key="waiting-room" />
                @else
                    {{-- Now: the verdict and the three things space weather affects, with the map beside them --}}
                    <Row key="now" fill="horizontal" spacing="28" align="start start">
                        <Column spacing="10" fill="horizontal">
                            <Row spacing="10" align="start center">
                                <Label font="11 semibold" :color="sg_color('text-secondary')">SPACE WEATHER</Label>
                                <Column padding="2 8" cornerRadius="8" :background="$this->tint()">
                                    <Label font="10 semibold" :color="sg_color('on-picture')">{{ $weather->outlook->label() }}</Label>
                                </Column>
                                <Spacer />
                            </Row>
                            <Label wrap font="24 semibold" :color="sg_color('text')">{{ $weather->headline }}</Label>
                            <Label wrap font="14" :color="sg_color('text-secondary')">{{ $weather->detail }}</Label>
                            <Column spacing="10" margin="8 0 0">
                                @foreach ($weather->systems as $system)
                                    <Row :key="$system->name" spacing="10" align="start start">
                                        <Column minSize="10 10" maxSize="10 10" cornerRadius="5" margin="4 0 0" :background="sg_color($system->flagged ? 'caution' : 'calm')" />
                                        <Column spacing="1" fill="horizontal">
                                            <Label font="13 semibold" :color="sg_color('text')">{{ $system->name }}</Label>
                                            <Label wrap font="12" :color="sg_color('text-secondary')">{{ $system->reason }}</Label>
                                        </Column>
                                    </Row>
                                @endforeach
                            </Column>
                        </Column>
                        <Column :minSize="[$this->mapWidth(), 0]" :maxSize="[$this->mapWidth(), 0]">
                            <SolarMapPlayer :fronts="$weather->fronts" :from="$this->span()[0]" :hours="$this->span()[1]" :start="$this->start()"
                                            :now="$weather->at" painter="space-weather.page" :height="$this->mapHeight()" />
                        </Column>
                    </Row>

                    {{-- Everything DONKI recorded lately, newest first; each row opens that record --}}
                    <Row key="activity" spacing="12" align="start center">
                        <Label font="20 semibold" :color="sg_color('text')">Activity</Label>
                        <Spacer />
                        <SegmentedControl :options="$this->places()" :selected="$place" @change="show" />
                    </Row>
                    <ScrollView key="records" fill>
                        <Column fill="horizontal" spacing="6" padding="0 0 24">
                            @foreach ($this->records() as $record)
                                <EvidenceRow :key="$record->id" :evidence="$record" @open="openEvidence" />
                            @endforeach
                            @if ($this->hidden() > 0)
                                <Button key="more" @click="showAll">Show {{ $this->hidden() }} more</Button>
                            @endif
                            @if ($this->records() === [])
                                <Label key="none" font="14" :color="sg_color('text-tertiary')">Nothing of this kind in the last {{ $this->days() }} days.</Label>
                            @endif
                        </Column>
                    </ScrollView>
                @endif
            @elseif ($this->locked() && $tab !== 3)
                {{-- History and Following are for a key of the user's own: said plainly, with the way to get there --}}
                <Column key="locked" fill="horizontal" spacing="10" padding="24" cornerRadius="14" :background="sg_color('card')">
                    <Label font="20 semibold" :color="sg_color('text')">{{ $tab === 1 ? 'History' : 'Following' }} needs your own NASA key</Label>
                    <Label wrap font="14" :color="sg_color('text-secondary')">With a key of your own, Stargazer can go back through every flare, eruption and storm since April 2010, search them, keep what it finds, and follow an eruption to see how it ends. In demo mode it shows today only. A key is free and takes a minute.</Label>
                    <Row margin="6 0 0">
                        <Button @click="toKey">Add Your Key</Button>
                        <Spacer />
                    </Row>
                </Column>
                <Spacer key="locked-room" />
            @elseif ($tab === 2)
                {{-- Every kind that can be followed whole, then each thing followed with what has come of it --}}
                <Row key="kinds" fill="horizontal" spacing="8" align="start center">
                    <Label font="13" :color="sg_color('text-secondary')">Follow every</Label>
                    @foreach ($this->kinds() as $kind)
                        <Button :key="'kind-'.$kind->value" @click="fn () => $this->toggleKind($kind->value)">{{ ($this->followsKind($kind) ? '✓ ' : '').$kind->label() }}</Button>
                    @endforeach
                    <Spacer />
                </Row>

                @if ($this->followed() === [])
                    <Label key="nothing-followed" wrap font="14" :color="sg_color('text-tertiary')">Nothing is followed yet. Open an eruption from Today or History and press Follow to see how it ends: whether it arrives, when, and how close the model was. Or follow a whole kind above to see each new one.</Label>
                    <Spacer key="nothing-followed-room" />
                @else
                    <ScrollView key="followed" fill>
                        <Column fill="horizontal" spacing="14" padding="0 0 24">
                            @foreach ($this->followed() as $entry)
                                <Column :key="'follow-'.$entry['follow']->id" fill="horizontal" spacing="8" padding="14 16" cornerRadius="12" :background="sg_color('card')">
                                    <Row spacing="10" align="start center">
                                        <Label wrap font="14 semibold" :color="sg_color('text')" fill="horizontal">{{ $entry['follow']->label }}</Label>
                                        @if ($entry['unseen'] !== [])
                                            <Column padding="1 7" cornerRadius="9" minSize="18 18" :background="sg_color('danger')">
                                                <Label font="11 semibold" :color="sg_color('on-picture')">{{ count($entry['unseen']) }} new</Label>
                                            </Column>
                                            <Button @click="fn () => $this->markSeen($entry['follow']->id)">Mark Seen</Button>
                                        @endif
                                        <Button style="link" :color="sg_color('text-tertiary')" font="12" @click="fn () => $this->stopFollowing($entry['follow']->id)">Unfollow</Button>
                                    </Row>
                                    <Label wrap font="13" :color="sg_color('text-secondary')">{{ $entry['status'] }}</Label>
                                    @if (! is_null($entry['evidence']))
                                        <EvidenceRow :key="'self-'.$entry['evidence']->id" :evidence="$entry['evidence']" @open="fn ($id) => $this->openFollowed($id, $entry['follow']->id)" />
                                    @endif
                                    @if ($entry['related'] !== [])
                                        <Label font="12 semibold" :color="sg_color('text-tertiary')">{{ $entry['follow']->what === 'kind' ? 'THE LATEST' : 'WHAT IS TIED TO IT' }}</Label>
                                        @foreach ($entry['related'] as $record)
                                            <EvidenceRow :key="$record->id" :evidence="$record" @open="fn ($id) => $this->openFollowed($id, $entry['follow']->id)" />
                                        @endforeach
                                    @endif
                                </Column>
                            @endforeach
                        </Column>
                    </ScrollView>
                @endif
            @elseif ($tab === 3)
                {{-- The simulator works from the stretch of History on show, or from today's catalog with none --}}
                <SpaceWeatherSimulator key="simulator" fill :catalog="$this->simulated()" :named="$this->simulatedNamed()" @open="openSimulated" @export="exportRun" />
            @else
                {{-- A stretch of days, what to look for in it, and the times worth going back to --}}
                <Row key="looking" fill="horizontal" spacing="8" align="start center">
                    <Label font="13" :color="sg_color('text-secondary')">From</Label>
                    <Datepicker :date="$fromDate" @change="fn ($day) => $this->fromDate = $day" />
                    <Label font="13" :color="sg_color('text-secondary')">To</Label>
                    <Datepicker :date="$toDate" @change="fn ($day) => $this->toDate = $day" />
                    <TextInput placeholder="Search notes, classes and places: X9, halo, STEREO" fill="horizontal"
                               :value="$words" @change="fn ($typed) => $this->words = $typed" @submit="look" />
                    <Button @click="look">Look</Button>
                </Row>

                <Row key="notable" fill="horizontal" spacing="12" homogeneous>
                    @foreach ($this->notable() as $index => $time)
                        <Column :key="$time['name']" spacing="4" padding="12 14" cornerRadius="10" fill="horizontal" :background="sg_color('fill')"
                                cursor="pointer" @click="fn () => $this->revisit($index)">
                            <Label font="13 semibold" :color="sg_color('text')">{{ $time['name'] }}</Label>
                            <Label wrap font="12" :color="sg_color('text-secondary')">{{ $time['what'] }}</Label>
                        </Column>
                    @endforeach
                </Row>

                {{-- The recordings opened from the Space Weather menu: each plays again from its kept copy --}}
                @if ($this->recordings() !== [])
                    <Row key="recordings" fill="horizontal" spacing="12" align="start center">
                        <Label font="13 semibold" :color="sg_color('text-secondary')">Recordings</Label>
                        @foreach ($this->recordings() as $kept)
                            <Row :key="'recording-'.$kept->id" spacing="8" padding="6 10" cornerRadius="8" align="start center" :background="sg_color('fill')">
                                <Button style="link" :color="sg_color('text')" font="13" @click="fn () => $this->replay($kept->id)">{{ $kept->name }}</Button>
                                <Label font="12" :color="sg_color('text-tertiary')">{{ number_format($kept->records) }} records</Label>
                                <Button style="link" :color="sg_color('text-tertiary')" font="12" @click="fn () => $this->forget($kept->id)">Remove</Button>
                            </Row>
                        @endforeach
                        <Spacer />
                    </Row>
                @endif

                @if ($fetching)
                    <Row key="fetching" fill="horizontal" spacing="12" align="start center">
                        <Spinner />
                        <Label font="14" :color="sg_color('text-secondary')">{{ $this->fetchingWords() }}</Label>
                        <ProgressBar :fraction="$this->fetched()" fill="horizontal" />
                    </Row>
                    <Spacer key="fetching-room" />
                @elseif (is_null($period))
                    <Label key="hint" wrap font="14" :color="sg_color('text-tertiary')">Pick a stretch of days, or one of the times above. DONKI's catalog starts in April 2010; what you look at is kept, so it opens at once the next time.</Label>
                    <Spacer key="hint-room" />
                @else
                    <Row key="found" spacing="12" align="start center">
                        <Label font="20 semibold" :color="sg_color('text')">{{ $this->foundWords() }}</Label>
                        <Button @click="play">Play These Days</Button>
                        <Spacer />
                        <SegmentedControl :options="$this->places()" :selected="$pastPlace" @change="showPast" />
                    </Row>
                    @if ($incomplete)
                        <Label key="incomplete" wrap font="12" :color="sg_color('caution')">Some of DONKI's catalog did not answer for these days, so this may be incomplete. Look again to ask once more.</Label>
                    @endif
                    <ScrollView key="past" fill>
                        <Column fill="horizontal" spacing="6" padding="0 0 24">
                            @foreach ($this->past() as $record)
                                <EvidenceRow :key="$record->id" :evidence="$record" @open="openEvidence" />
                            @endforeach
                            @if ($this->past() === [])
                                <Label key="nothing" font="14" :color="sg_color('text-tertiary')">Nothing found in these days.</Label>
                            @endif
                        </Column>
                    </ScrollView>
                @endif
            @endif
        </Column>
    </SgLayout>

    {{-- A record opened from the page, and each record opened from it, over the page --}}
    <SpaceWeatherTrail fill :trail="$trail" @close="closeEvidence" @open="openEvidence" />
</Overlay>
@endtemplate

@script
use DateTimeImmutable;
use App\Settings\NasaKey;
use App\Drawers\DrawerStack;
use App\SpaceWeather\Period;
use App\SpaceWeather\Archive;
use App\SpaceWeather\Catalog;
use App\SpaceWeather\Outlook;
use App\SpaceWeather\Evidence;
use Surface\NutsAndBolts\Color;
use App\SpaceWeather\FollowsEvidence;
use App\Menus\PageMenu;
use App\SpaceWeather\Following;
use App\SpaceWeather\EvidenceKind;
use App\Toast\Toaster;
use App\SpaceWeather\Recording;
use App\SpaceWeather\Recordings;
use Surface\Toolkits\Menus\Item;
use Surface\Toolkits\Menus\Menu;
use Surface\Toolkits\Menus\MenuBar;
use Surface\Toolkits\Menus\Separator as MenuSeparator;
use Surface\Contracts\Toolkits\Dialogs\OpenRequest;
use Surface\Contracts\Toolkits\Dialogs\SaveRequest;
use Surface\Contracts\Toolkits\Mail\Windows\OpenAnswered;
use Surface\Contracts\Toolkits\Mail\Windows\SaveAnswered;

/** 0 for Today, 1 for History. */
public int $tab = 0;

/** Which records the activity list shows: 0 for all, then at the Sun, at Earth, forecasts. */
public int $place = 0;

/** The whole list is shown, not only its first records. */
public bool $all = false;

use FollowsEvidence;

/** History: the days looked at, what is looked for in them, and which records of them are shown. */
public DateTimeImmutable $fromDate;

public DateTimeImmutable $toDate;

public string $words = '';

public int $pastPlace = 0;

/** The stretch on show, as the archive holds it; null before one is looked at. */
public ?Period $period = null;

/** DONKI is being asked for days the archive does not hold; how many of its windows are done, of how many. */
public bool $fetching = false;

public array $progress = [0, 0];

/** Some feed did not answer for the stretch on show. */
public bool $incomplete = false;

/** @var ?list<Evidence> what the search found in the stretch on show; null until it is asked again */
private ?array $found = null;

/** @var ?array<string, list<array<string, mixed>>> the rows of the recording on show, as NASA sent them; null for a stretch of the archive */
private ?array $recorded = null;

/** @var ?list<\App\Models\SpaceWeatherRecording> the recordings kept, read once until one is opened or removed */
private ?array $kept = null;

/** @var ?array{int, list<array<string, mixed>>} what has come of everything followed, and the following's version it was worked out at */
private ?array $news = null;

/** The stretch of the archive the followed record last opened was read from: what its doors lead into. */
private ?Period $followedIn = null;

public function __construct()
{
    $this->trail = new DrawerStack();

    // Days as the user's own clock has them, which is what the date pickers show.
    $today = new DateTimeImmutable('today');
    [$this->fromDate, $this->toDate] = [$today->modify('-30 days'), $today];
}

public function mounted(): void
{
    parent::mounted();

    // The Space Weather menu's items are this page's while it is the page on show.
    app(PageMenu::class)->claim(fn (string $id) => match ($id) {
        'space-weather.open' => $this->openRecording(),
        'space-weather.export' => $this->export(false),
        'space-weather.export-csv' => $this->export(true),
        default => null,
    });

    $this->loadWeather();
}

/**
 * The page's own menu, beside the app's: a recording opened, and the days on show exported as a
 * recording or as a table. With no key of the user's own they are there and cannot be chosen.
 */
public function menu(MenuBar $bar): MenuBar
{
    $open = ! $this->locked();

    return $bar->with(Menu::make(
        'Space Weather',
        Item::make('Open Recording…', 'space-weather.open')->shortcut('Primary+O')->enabled($open),
        MenuSeparator::make(),
        Item::make('Export These Days…', 'space-weather.export')->shortcut('Primary+E')->enabled($open),
        Item::make('Export These Days as a Table…', 'space-weather.export-csv')->enabled($open),
    ));
}

/** @return list<string> */
public function places(): array
{
    return ['All', 'At the Sun', 'At Earth', 'Forecasts'];
}

public function show(int $place): void
{
    [$this->place, $this->all] = [$place, false];
}

public function showAll(): void
{
    $this->all = true;
}

/**
 * Today's records of the place chosen, newest first: the first of them, or all once asked.
 *
 * @return list<Evidence>
 */
public function records(): array
{
    $records = $this->recent();

    return $this->all ? $records : array_slice($records, 0, $this->first());
}

/** How many of today's records the list is not showing yet. */
public function hidden(): int
{
    return $this->all ? 0 : max(0, count($this->recent()) - $this->first());
}

public function days(): int
{
    return (int) config('space-weather.days_back');
}

/** @return array{DateTimeImmutable, int} the map's first moment and the hours its clock spans */
public function span(): array
{
    return $this->weather->span((array) config('space-weather'));
}

public function start(): float
{
    return (float) config('space-weather.hours_before');
}

public function mapWidth(): int
{
    return (int) config('interface.space_weather.page_map_width');
}

public function mapHeight(): int
{
    return (int) config('interface.space_weather.page_map_height');
}

public function tint(): Color
{
    return match ($this->weather?->outlook) {
        Outlook::STORM => sg_color('danger'),
        Outlook::WATCH => sg_color('caution'),
        default => sg_color('calm'),
    };
}

/** History is for a key of the user's own; in demo mode it is locked. */
public function locked(): bool
{
    return NasaKey::isDemo();
}

public function toKey(): void
{
    $this->navigator()->go('/settings/api-key');
}

/** @return list<array{name: string, what: string, from: string, to: string}> the times worth going back to */
public function notable(): array
{
    return (array) config('space-weather.notable');
}

/** One of the notable times: its days, with nothing looked for in them. */
public function revisit(int $index): void
{
    $time = $this->notable()[$index] ?? null;
    if (is_null($time)) {
        return;
    }

    [$this->fromDate, $this->toDate, $this->words] = [new DateTimeImmutable($time['from']), new DateTimeImmutable($time['to']), ''];
    $this->look();
}

/**
 * The stretch of days chosen is looked at: what the archive does not hold of it is asked of DONKI
 * on the event loop, the page saying how far along it is, and then the stretch is shown.
 */
public function look(): void
{
    if ($this->fetching || $this->locked()) {
        return;
    }

    // The days in order, and no earlier than DONKI's catalog begins or later than today.
    [$from, $to] = [min($this->fromDate, $this->toDate)->format('Y-m-d'), max($this->fromDate, $this->toDate)->format('Y-m-d')];
    $from = max($from, Archive::firstDay());
    $to = max($from, min($to, gmdate('Y-m-d')));

    $archive = app(Archive::class);
    [$this->fetching, $this->progress, $this->period, $this->found, $this->recorded] = [true, [0, count($archive->missing($from, $to))], null, null, null];

    $archive->fetch(
        $from,
        $to,
        function (int $done, int $of): void {
            $this->progress = [$done, $of];
            $this->refresh();
        },
        function (bool $whole) use ($archive, $from, $to): void {
            [$this->fetching, $this->incomplete, $this->found] = [false, ! $whole, null];
            $this->period = $archive->period($from, $to);
            $this->refresh();
        },
    );
}

/** A record opened from History belongs to the stretch on show; from Following, to the stretch its follow was read from; from Today, to today's report. */
protected function evidenceSource(): ?object
{
    return match ($this->tab) {
        1 => $this->period,
        2 => $this->followedIn,
        default => $this->weather,
    };
}

/** @return list<string> "Following (3)" when three records are new to the user */
public function tabs(): array
{
    $unseen = $this->locked() ? 0 : app(Following::class)->unseenCount(app(Archive::class));

    return ['Today', 'History', $unseen > 0 ? "Following ({$unseen})" : 'Following', 'Simulator'];
}

/** The catalog the simulator's eruptions are picked from: the stretch of History on show, or today's with none. */
public function simulated(): ?Catalog
{
    return $this->period?->catalog ?? $this->weather?->catalog;
}

/** A record a run of the simulator made, over the page: its doors lead into the rest of that run. */
public function openSimulated(string $id, Period $run): void
{
    $evidence = $run->catalog->evidence($id);
    if (is_null($evidence)) {
        return;
    }

    $this->trail->open(['kind' => 'evidence', 'report' => $run, 'evidence' => $evidence]);
    $this->window()->setTitle($evidence->kind->label());
}

/**
 * A run of the simulator saved where the user chooses, as a recording Stargazer opens again.
 *
 * @param array<string, list<array<string, mixed>>> $rows
 */
public function exportRun(array $rows, string $from, string $to): void
{
    $this->saveFile(new SaveRequest("simulated-space-weather-{$from}-to-{$to}.".Recording::extension(), title: 'Export This Run'), function (SaveAnswered $answer) use ($rows, $from, $to): void {
        if (is_null($answer->path)) {
            return;
        }

        $toasts = app(Toaster::class);
        file_put_contents($answer->path, Recording::pack($rows, $from, $to)) === false
            ? $toasts->show('The file could not be saved there.', 'error')
            : $toasts->show('Run saved.', 'success');
    });
}

/** That catalog in words. */
public function simulatedNamed(): string
{
    return is_null($this->period) ? 'the last '.$this->days().' days' : ($this->period->name ?? $this->period->days());
}

/**
 * A tab is turned to. Following first asks DONKI, on the event loop, for whatever the archive does
 * not hold of the days its follows need, then shows what has come of them.
 */
public function turnTo(int $tab): void
{
    $this->tab = $tab;
    if ($tab !== 2 || $this->locked()) {
        return;
    }

    $days = app(Following::class)->days();
    if (is_null($days) || app(Archive::class)->missing(...$days) === []) {
        return;
    }

    app(Archive::class)->fetch($days[0], $days[1], static fn () => null, function (): void {
        app(Following::class)->touch();
        $this->news = null;
        $this->refresh();
    });
}

/** @return list<EvidenceKind> the kinds that can be followed whole */
public function kinds(): array
{
    return Following::kinds();
}

public function followsKind(EvidenceKind $kind): bool
{
    return app(Following::class)->followsKind($kind);
}

public function toggleKind(string $kind): void
{
    $kind = EvidenceKind::from($kind);
    $following = app(Following::class);
    $following->followsKind($kind) ? $following->unfollowKind($kind) : $following->followKind($kind);
}

/**
 * Everything followed, each with what has come of it: worked out once, and again after the
 * following changes.
 *
 * @return list<array{follow: \App\Models\SpaceWeatherFollow, evidence: ?Evidence, status: string, related: list<Evidence>, unseen: list<Evidence>, period: Period}>
 */
public function followed(): array
{
    $following = app(Following::class);
    if (is_null($this->news) || $this->news[0] !== $following->version()) {
        $entries = [];
        foreach ($following->all() as $follow) {
            $entries[] = ['follow' => $follow, ...$following->news($follow, app(Archive::class))];
        }
        $this->news = [$following->version(), $entries];
    }

    return $this->news[1];
}

/** A record of something followed is opened: its doors lead into the stretch its follow was read from. */
public function openFollowed(string $id, int $follow): void
{
    foreach ($this->followed() as $entry) {
        if ($entry['follow']->id === $follow) {
            $this->followedIn = $entry['period'];
            $this->openEvidence($id);

            return;
        }
    }
}

public function markSeen(int $follow): void
{
    foreach ($this->followed() as $entry) {
        if ($entry['follow']->id === $follow) {
            app(Following::class)->seen($entry['follow']);
        }
    }
}

public function stopFollowing(int $follow): void
{
    foreach ($this->followed() as $entry) {
        if ($entry['follow']->id === $follow) {
            app(Following::class)->drop($entry['follow']);
        }
    }
}

public function showPast(int $place): void
{
    [$this->pastPlace, $this->found] = [$place, null];
}

/**
 * What the search finds in the stretch on show, each as evidence.
 *
 * @return list<Evidence>
 */
public function past(): array
{
    if (is_null($this->period)) {
        return [];
    }
    $place = [null, 'sun', 'earth', 'forecast'][$this->pastPlace] ?? null;
    if (is_null($this->found) && ! is_null($this->recorded)) {
        // A recording is not in the archive: it is searched as it stands, in what each record says.
        $words = preg_split('/\s+/', mb_strtolower(trim($this->words)), -1, PREG_SPLIT_NO_EMPTY);
        $this->found = array_slice(array_values(array_filter($this->period->catalog->all($place), static function (Evidence $record) use ($words): bool {
            $said = mb_strtolower(implode(' ', [$record->kind->label(), $record->summary, (string) $record->note, (string) $record->text, $record->id, ...array_column($record->facts, 1)]));
            foreach ($words as $word) {
                if (! str_contains($said, $word)) {
                    return false;
                }
            }

            return true;
        })), 0, $this->most());
    }
    if (is_null($this->found)) {
        $this->found = [];
        foreach (app(Archive::class)->search($this->period->from, $this->period->to, $this->words, $place, limit: $this->most()) as $id) {
            if (! is_null($evidence = $this->period->catalog->evidence($id))) {
                $this->found[] = $evidence;
            }
        }
    }

    return $this->found;
}

/** "42 records, 7 to 13 May 2024"; "The first 200 records, …" when there are more than are listed. */
public function foundWords(): string
{
    $count = count($this->past());
    $some = $count >= $this->most() ? 'The first ' : '';

    return $some.($count === 1 ? '1 record' : "{$count} records").', '.($this->period->name ?? $this->period->days());
}

/** The stretch on show, all of it at once: every eruption that can be placed on the map, played in a drawer. */
public function play(): void
{
    if (! is_null($this->period)) {
        $this->openLaidOut($this->period->evidence((int) config('space-weather.period_most_fronts')), $this->period);
    }
}

/** @return list<\App\Models\SpaceWeatherRecording> the recordings kept, the newest opened first */
public function recordings(): array
{
    return $this->kept ??= app(Recordings::class)->all();
}

/** "Open Recording…": the user picks a file; a recording is kept, shown in History and played. */
public function openRecording(): void
{
    if ($this->locked()) {
        return;
    }

    $this->openFile(new OpenRequest('Open a Stargazer space weather recording', null, [Recording::extension()]), function (OpenAnswered $answer): void {
        if (is_null($answer->path)) {
            return;
        }

        $kept = app(Recordings::class)->open($answer->path);
        if (is_null($kept)) {
            app(Toaster::class)->show('That file is not a Stargazer space weather recording.', 'error');

            return;
        }

        $this->kept = null;
        $this->replay($kept->id);
    });
}

/** A kept recording is the stretch on show, and plays. */
public function replay(int $id): void
{
    $store = app(Recordings::class);
    $kept = $store->find($id);
    $held = is_null($kept) ? null : $store->rows($kept);
    if (is_null($held)) {
        app(Toaster::class)->show('That recording\'s copy has gone.', 'error');
        $this->refresh();

        return;
    }

    [$this->tab, $this->fetching, $this->incomplete, $this->found, $this->words, $this->pastPlace] = [1, false, false, null, '', 0];
    $this->recorded = $held['rows'];
    $this->period = Recording::period($held['rows'], $held['from'], $held['to'], (string) $kept->name);
    $this->play();
    $this->refresh();
}

/** A kept recording is removed; if it is the one on show, nothing is. */
public function forget(int $id): void
{
    $store = app(Recordings::class);
    $kept = $store->find($id);
    if (is_null($kept)) {
        return;
    }
    if (! is_null($this->recorded) && $this->period?->name === $kept->name) {
        [$this->period, $this->recorded, $this->found] = [null, null, null];
    }

    $store->remove($kept);
    $this->kept = null;
}

/**
 * "Export These Days…": the days on show saved where the user chooses, as a recording Stargazer
 * opens again, or as a table for a spreadsheet. History's stretch when it is on show, else the
 * last two weeks that Today is made from.
 */
public function export(bool $table): void
{
    if ($this->locked()) {
        return;
    }

    if ($this->tab === 1 && ! is_null($this->period)) {
        [$from, $to, $rows] = [$this->period->from, $this->period->to, $this->recorded ?? app(Archive::class)->rows($this->period->from, $this->period->to)];
    } else {
        [$from, $to] = [gmdate('Y-m-d', time() - $this->days() * 86_400), gmdate('Y-m-d')];
        $rows = app(Archive::class)->rows($from, $to);
    }
    if (array_sum(array_map('count', $rows)) === 0) {
        app(Toaster::class)->show('There is nothing in these days to export.', 'error');
        $this->refresh();

        return;
    }

    $name = "space-weather-{$from}-to-{$to}.".($table ? 'csv' : Recording::extension());
    $this->saveFile(new SaveRequest($name, title: $table ? 'Export Space Weather as a Table' : 'Export Space Weather'), function (SaveAnswered $answer) use ($table, $rows, $from, $to): void {
        if (is_null($answer->path)) {
            return;
        }

        $text = $table ? Recording::csv(Recording::period($rows, $from, $to)->catalog) : Recording::pack($rows, $from, $to);
        $toasts = app(Toaster::class);
        file_put_contents($answer->path, $text) === false
            ? $toasts->show('The file could not be saved there.', 'error')
            : $toasts->show($table ? 'Table saved.' : 'Recording saved.', 'success');
    });
}

public function fetchingWords(): string
{
    [$done, $of] = $this->progress;

    return $of <= 1 ? 'Asking NASA for these days…' : "Asking NASA for these days: {$done} of {$of} parts…";
}

public function fetched(): float
{
    [$done, $of] = $this->progress;

    return $of > 0 ? $done / $of : 0.0;
}

/** @return list<Evidence> */
private function recent(): array
{
    return $this->weather?->catalog->all([null, 'sun', 'earth', 'forecast'][$this->place] ?? null) ?? [];
}

/** The most records a look at the past lists; a search narrows it to what is wanted. */
private function most(): int
{
    return (int) config('interface.space_weather.history_most');
}

private function first(): int
{
    return (int) config('interface.space_weather.activity_first');
}
@endscript
