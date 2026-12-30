@template
<Drawer @close="close" @resized="viewed">
    @if ($story)
        {{-- The day before and the day after, either side of the date --}}
        <Row spacing="12" align="center start">
            <Button font="17" :enabled="$this->earlier()" @click="step(-1)">‹</Button>
            <Label font="15 semibold" :color="sg_color('text')" align="center center">{{ $story->dateline }}</Label>
            <Button font="17" :enabled="$this->later()" @click="step(1)">›</Button>
        </Row>

        <Label wrap font="20" :color="sg_color('text-tertiary')"><b><span :color="sg_color('text')">{{ $story->lead() }}</span></b> {{ $story->explanation }}</Label>

        @if ($story->kind === 'image' && $story->image)
            <Column spacing="12" fill="horizontal">
                <ZoomablePicture :src="$story->image" :pixelWidth="$story->pixelWidth" :pixelHeight="$story->pixelHeight"
                                 :width="$this->frame()[0]" :height="$this->frame()[1]" :zoom="$zoom" @zoom="zoomTo">
                    <Button label="" style="borderless" :symbol="sg_icon($story->liked ? 'heart-filled' : 'heart')" :icon="sg_icon_file($story->liked ? 'heart-filled' : 'heart')"
                            :tooltip="$story->liked ? 'Remove from Favorites' : 'Add to Favorites'" align="end center" @click="like" />
                    <Button label="" style="borderless" :symbol="sg_icon('download')" :icon="sg_icon_file('download')"
                            tooltip="Download the Original" align="end center" @click="download" />
                </ZoomablePicture>
                @if ($story->credit)
                    <Label wrap font="14" :color="sg_color('text-tertiary')"><b>{{ $story->creditLabel }}</b> {{ $story->credit }}</Label>
                @endif
            </Column>
        @else
            <Column spacing="12" fill="horizontal">
                <Column fill="horizontal" cornerRadius="3" clip :background="sg_color('placeholder')">
                    @if ($story->player && $story->article && ! $this->unplayable())
                        <WebView fill="horizontal" :minSize="[0, $playerHeight]" :html="$story->playerPage()" :baseUrl="$story->article" @failed="cannotPlay" />
                    @elseif ($story->video && ! $this->unplayable())
                        <Video fill="horizontal" :minSize="[0, $playerHeight]" :source="$story->video" controls @failed="cannotPlay" />
                    @elseif (($story->player || $story->video) && $story->article)
                        <Column fill="horizontal" spacing="8" padding="20 21">
                            <Label wrap font="14" :color="sg_color('text')">This video can't be played here.</Label>
                            <Link :url="$story->article" font="14">Watch it on the APOD page</Link>
                        </Column>
                    @elseif ($story->image)
                        <Image :src="$story->image" scaling="fit" fill="horizontal" />
                    @endif
                    @if ($story->credit)
                        <Column padding="20 21">
                            <Label wrap font="14" :color="sg_color('text-tertiary')"><b>{{ $story->creditLabel }}</b> {{ $story->credit }}</Label>
                        </Column>
                    @endif
                </Column>
                <Row spacing="8" fill="horizontal">
                    <Spacer />
                    <Button label="" style="borderless" :symbol="sg_icon($story->liked ? 'heart-filled' : 'heart')" :icon="sg_icon_file($story->liked ? 'heart-filled' : 'heart')"
                            :tooltip="$story->liked ? 'Remove from Favorites' : 'Add to Favorites'" align="end center" @click="like" />
                </Row>
            </Column>
        @endif

        @if ($related !== [])
            <Divider />
            <Label font="20 semibold" :color="sg_color('text')">More from the archive:</Label>
            <Row spacing="20" fill="horizontal" homogeneous>
                @foreach ($related ?? [null, null] as $i => $day)
                    <ApodCard :key="$day?->date ?? 'loading-'.$i" fill="horizontal" :day="$day" @open="openDay" />
                @endforeach
            </Row>
        @endif

        <Divider />
        <Column spacing="10" fill="horizontal">
            <Label font="15 semibold" :color="sg_color('text')">Notes</Label>
            <TextArea wrap :value="$drafts[$story->date] ?? $story->notes" minSize="0 96" fill="horizontal" @change="draft" />
            <Button align="end center" @click="saveNotes">Save Notes</Button>
        </Column>
        @if ($story->article)
            <Link :url="$story->article" font="13">View on science.nasa.gov</Link>
        @endif

        @if ($onMore)
            <Divider />
            <PillButton label="View more APODs" :symbol="sg_icon('forward')" align="center" @click="more" />
        @endif
    @endif
</Drawer>
@endtemplate

@script
use Closure;
use App\Apod\StoryDay;
use App\Apod\ApodCatalog;

/** The day this drawer tells. */
public ?StoryDay $story = null;

/** @var ?list<StoryDay> the days shown beside it; null while they are on their way */
public ?array $related = null;

/** The picture's zoom, in percent. */
public int $zoom = 100;

/** Run when the back button is clicked. */
public ?Closure $onClose = null;

/** Run with a related day's date (Y-m-d) when its card is clicked. */
public ?Closure $onOpen = null;

/** Run when "View more APODs" is clicked; with none, the button is not there. */
public ?Closure $onMore = null;

/** Run with -1 for the day before, +1 for the day after. */
public ?Closure $onStep = null;

/** Run with the zoom asked for, in percent. */
public ?Closure $onZoom = null;

public ?Closure $onLike = null;

public ?Closure $onDownload = null;

/** Run with the notes when Save Notes is clicked. */
public ?Closure $onNotes = null;

/** The player's height: 16:9 of the story column's 780 points. */
public int $playerHeight = 439;

/** @var array<string, true> the days whose player or video could not be shown here (no web engine or player, or the source failed): link out instead */
public array $unplayable = [];

/** @var array<string, string> the notes as typed, by day; a day the user has not typed on has none */
public array $drafts = [];

/** @var array{int, int}|null the scrolling area's size, once laid out */
private ?array $viewport = null;

public function viewed(int $width, int $height): void
{
    $this->viewport = [$width, $height];
}

/**
 * The picture's frame: the column's width, and the height the picture has at that width.
 *
 * @return array{int, int}
 */
public function frame(): array
{
    $column = (int) config('interface.drawers.column_width', 780);
    $width = is_null($this->viewport) ? $column : min($column, max(1, $this->viewport[0] - 40));
    [$w, $h] = $this->pixels();

    return [$width, max(1, (int) round($width * $h / $w))];
}

/** There is a day before this one. */
public function earlier(): bool
{
    return ! is_null($this->story) && $this->story->date > ApodCatalog::firstDay();
}

/** There is a day after this one. */
public function later(): bool
{
    $latest = ApodCatalog::make()->latestDay()?->date;

    return ! is_null($this->story) && ! is_null($latest) && $this->story->date < $latest;
}

public function unplayable(): bool
{
    return isset($this->unplayable[$this->story?->date]);
}

public function cannotPlay(): void
{
    if (! is_null($this->story)) {
        $this->unplayable[$this->story->date] = true;
    }
}

public function draft(string $notes): void
{
    if (! is_null($this->story)) {
        $this->drafts[$this->story->date] = $notes;
    }
}

public function saveNotes(): void
{
    if (! is_null($this->story)) {
        $this->run($this->onNotes, $this->drafts[$this->story->date] ?? $this->story->notes);
    }
}

public function close(): void
{
    $this->run($this->onClose);
}

public function step(int $by): void
{
    $this->run($this->onStep, $by);
}

public function zoomTo(int $zoom): void
{
    $this->run($this->onZoom, $zoom);
}

public function like(): void
{
    $this->run($this->onLike);
}

public function download(): void
{
    $this->run($this->onDownload);
}

public function openDay(string $date): void
{
    $this->run($this->onOpen, $date);
}

public function more(): void
{
    $this->run($this->onMore);
}

/** @return array{int, int} the picture's size in pixels: NASA's, else the file's (a story's picture is always one that reads), else 3:2 */
private function pixels(): array
{
    if (! is_null($this->story?->pixelWidth) && ! is_null($this->story->pixelHeight)) {
        return [$this->story->pixelWidth, $this->story->pixelHeight];
    }
    $size = is_null($this->story?->image) ? false : @getimagesize($this->story->image);

    return $size === false ? [3, 2] : [max(1, $size[0]), max(1, $size[1])];
}

private function run(?Closure $handler, mixed ...$with): void
{
    if (! is_null($handler)) {
        $handler(...$with);
    }
}
@endscript
