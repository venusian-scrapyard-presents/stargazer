@template
{{-- A result of NASA's library: its picture fitted to the first screen with zoom, favorite, save and download under it, or its video or recording in that frame; then its title, credits, description, tags, details and the user's notes --}}
<Drawer spacing="24" @close="close" @resized="viewed">
    @if ($item->type->value === 'image')
        <ZoomablePicture :src="$picture ?? $item->image" :pixelWidth="$item->width" :pixelHeight="$item->height"
                         :width="$this->frame()[0]" :height="$this->frame()[1]" :zoom="$zoom" @zoom="zoomTo">
            <Button label="" style="borderless" :symbol="sg_icon($liked ? 'heart-filled' : 'heart')" :icon="sg_icon_file($liked ? 'heart-filled' : 'heart')"
                    :tooltip="$liked ? 'Remove from Favorites' : 'Add to Favorites'" align="end center" @click="like" />
            <Button label="" style="borderless" :symbol="sg_icon($saved ? 'bookmark-filled' : 'bookmark')" :icon="sg_icon_file($saved ? 'bookmark-filled' : 'bookmark')"
                    :tooltip="$saved ? 'Remove from Saved' : 'Save'" align="end center" @click="save" />
            <Button label="" style="borderless" :symbol="sg_icon('download')" :icon="sg_icon_file('download')"
                    tooltip="Download the Original" align="end center" @click="download" />
        </ZoomablePicture>
    @else
        <Column spacing="12" fill="horizontal">
            @if ($playback === 'ready' && $media && ! $unplayable && $item->type->value === 'audio')
                {{-- A recording has nothing to look at: the player's controls alone, in a frame as wide as a picture's --}}
                <Column :minSize="$this->audioFrame()" :maxSize="$this->audioFrame()" cornerRadius="4" :background="sg_color('card')" padding="0 16" justify="center">
                    <Audio fill="horizontal" :source="$media" controls @failed="cannotPlay" />
                </Column>
            @elseif ($playback === 'ready' && $media && ! $unplayable)
                <Video :minSize="$this->frame()" :maxSize="$this->frame()" cornerRadius="4" clip :background="sg_color('media')" :source="$media" controls @failed="cannotPlay" />
            @elseif ($playback === 'loading')
                <Column :minSize="$this->frame()" :maxSize="$this->frame()" cornerRadius="4" :background="sg_color('card')">
                    <Spinner align="center center" />
                </Column>
            @else
                <Column :minSize="$this->frame()" :maxSize="$this->frame()" cornerRadius="4" :background="sg_color('card')" spacing="8">
                    <Label wrap font="15" :color="sg_color('text-secondary')" align="center center">{{ $this->unplayableText() }}</Label>
                    <Link :url="$item->page()" font="14" align="center center">{{ $this->linkOutText() }}</Link>
                </Column>
            @endif
            <Row spacing="8" fill="horizontal">
                <Spacer />
                <Button label="" style="borderless" :symbol="sg_icon($liked ? 'heart-filled' : 'heart')" :icon="sg_icon_file($liked ? 'heart-filled' : 'heart')"
                        :tooltip="$liked ? 'Remove from Favorites' : 'Add to Favorites'" align="end center" @click="like" />
                <Button label="" style="borderless" :symbol="sg_icon($saved ? 'bookmark-filled' : 'bookmark')" :icon="sg_icon_file($saved ? 'bookmark-filled' : 'bookmark')"
                        :tooltip="$saved ? 'Remove from Saved' : 'Save'" align="end center" @click="save" />
            </Row>
        </Column>
    @endif

    <Column spacing="6" fill="horizontal">
        <Label wrap font="28 bold" :color="sg_color('text')">{{ $item->title }}</Label>
        @if ($item->credits() !== '')
            <Label wrap font="13" :color="sg_color('text-tertiary')">{{ $item->credits() }}</Label>
        @endif
    </Column>

    @if ($this->caption() !== '')
        <Label wrap font="15" :color="sg_color('text-secondary')">{{ $this->caption() }}</Label>
    @endif

    @if ($item->keywords !== [])
        <Flow spacing="8" fill="horizontal">
            @foreach ($item->keywords as $tag)
                <Button :key="$tag" style="borderless" :background="sg_color('raised')" cornerRadius="11" padding="3 10" font="12" @click="tag($tag)">{{ $tag }}</Button>
            @endforeach
        </Flow>
    @endif

    <Divider />
    <Column spacing="12" fill="horizontal">
        <Button style="link" textAlign="left" font="15 semibold" :color="sg_color('text')" iconPosition="leading"
                :symbol="sg_icon($details === 'closed' ? 'disclosure' : 'disclosure-open')"
                :icon="sg_icon_file($details === 'closed' ? 'disclosure' : 'disclosure-open')"
                align="start center" @click="toggleDetails">Details</Button>
        @if ($details === 'loading')
            <Spinner align="start center" />
        @elseif ($details === 'failed')
            <Label wrap font="13" :color="sg_color('text-secondary')">NASA’s library did not send this item’s details.</Label>
        @endif
        @if ($details === 'open' || $details === 'failed')
            <Grid columns="2" spacing="8" fill="horizontal">
                @foreach ($this->rows() as $name => $value)
                    <Label :key="'name-'.$name" font="13" :color="sg_color('text-tertiary')" minSize="96 0">{{ $name }}</Label>
                    <Label :key="'value-'.$name" wrap font="13" :color="sg_color('text')" fill="horizontal">{{ $value }}</Label>
                @endforeach
            </Grid>
            <Link :url="$item->page()" font="13">View on images.nasa.gov</Link>
        @endif
    </Column>

    <Divider />
    <Column spacing="10" fill="horizontal">
        <Label font="15 semibold" :color="sg_color('text')">Notes</Label>
        <TextArea wrap :value="$draft ?? $notes" minSize="0 96" fill="horizontal" @change="fn ($v) => $this->draft = $v" />
        <Button align="end center" @click="writeNotes">Save Notes</Button>
    </Column>
</Drawer>
@endtemplate

@script
use Closure;
use App\Library\LibraryItem;
use ProjectSaturnStudios\Stargazer\ImageLibrary\DataObjects\ImageMetadata;

public LibraryItem $item;

/** The picture to show, on disk; null until it is in, the card's preview meanwhile. */
public ?string $picture = null;

/** A video's or a recording's address to play; null until its asset list is in, and when it has none. */
public ?string $media = null;

/** Its address: loading (the asset list is on its way), ready, none (nothing to play), or unanswered (NASA did not answer). */
public string $playback = 'loading';

/** It could not be played here (no player, or the source failed): link out instead. */
public bool $unplayable = false;

public int $zoom = 100;

public bool $liked = false;

public bool $saved = false;

/** The notes as saved. */
public string $notes = '';

/** The details: closed, loading, open, or failed (NASA did not send them). */
public string $details = 'closed';

public ?ImageMetadata $metadata = null;

public ?Closure $onClose = null;

/** Run with the zoom asked for, in percent. */
public ?Closure $onZoom = null;

public ?Closure $onLike = null;

public ?Closure $onSave = null;

public ?Closure $onDownload = null;

/** Run when Details is clicked. */
public ?Closure $onDetails = null;

/** Run with the notes when Save Notes is clicked. */
public ?Closure $onNotes = null;

/** Run with a tag when it is clicked. */
public ?Closure $onTag = null;

/** The notes as typed; null until the user types. */
public ?string $draft = null;

/** @var array{int, int}|null the scrolling area's size, once laid out */
private ?array $viewport = null;

public function viewed(int $width, int $height): void
{
    $this->viewport = [$width, $height];
}

/**
 * The picture's frame: the column's width, and the height left of the first screen above the
 * action row.
 *
 * @return array{int, int}
 */
public function frame(): array
{
    $column = (int) config('interface.drawers.column_width', 780);
    if (is_null($this->viewport)) {
        return [$column, (int) config('interface.library_frame.first_height', 480)];
    }
    [$width, $height] = $this->viewport;

    return [
        min($column, max(1, $width - 40)),
        max((int) config('interface.library_frame.least_height', 240), $height - (int) config('interface.library_frame.under_frame', 72)),
    ];
}

/**
 * A recording's frame: as wide as a picture's, and as high as the player's control bar with 16 points
 * over and under it.
 *
 * @return array{int, int}
 */
public function audioFrame(): array
{
    return [$this->frame()[0], 63];
}

/** NASA's description with its line breaks; '' when it only repeats the title. */
public function caption(): string
{
    $text = trim(str_replace(["\r\n", "\r"], "\n", $this->item->description));

    return $text === trim($this->item->title) ? '' : $text;
}

/**
 * The details NASA gives, by name: from the metadata file once in, and the search's own.
 *
 * @return array<string, string>
 */
public function rows(): array
{
    $m = $this->metadata;
    [$width, $height] = [$m?->width ?? $this->item->width, $m?->height ?? $this->item->height];
    $exposure = array_filter([
        is_null($m?->exposureTime) ? null : "{$m->exposureTime} s",
        is_null($m?->fNumber) ? null : 'f/'.rtrim(rtrim(number_format($m->fNumber, 1), '0'), '.'),
        is_null($m?->iso) ? null : "ISO {$m->iso}",
        $m?->focalLength,
    ]);

    return array_filter([
        'Dimensions' => is_null($width) || is_null($height) ? null : "{$width} × {$height}",
        'Camera' => $m?->camera(),
        'Lens' => $m?->lens,
        'Exposure' => $exposure === [] ? null : implode(' · ', $exposure),
        'Credit' => $m?->credit,
        'Album' => $this->item->album === [] ? null : implode(', ', $this->item->album),
        'NASA ID' => $this->item->id,
    ], static fn (?string $value): bool => ! is_null($value) && $value !== '');
}

/** What the frame says when the video or recording cannot be played here. */
public function unplayableText(): string
{
    if ($this->playback === 'unanswered') {
        return 'NASA’s library did not answer.';
    }

    return $this->item->type->value === 'video' ? "This video can't be played here." : "This recording can't be played here.";
}

/** The link to the item's page on NASA's site, in its place. */
public function linkOutText(): string
{
    return $this->item->type->value === 'video' ? 'Watch it on images.nasa.gov' : 'Listen on images.nasa.gov';
}

public function cannotPlay(): void
{
    $this->unplayable = true;
}

public function close(): void
{
    $this->run($this->onClose);
}

public function zoomTo(int $zoom): void
{
    $this->run($this->onZoom, $zoom);
}

public function like(): void
{
    $this->run($this->onLike);
}

public function save(): void
{
    $this->run($this->onSave);
}

public function download(): void
{
    $this->run($this->onDownload);
}

public function toggleDetails(): void
{
    $this->run($this->onDetails);
}

public function tag(string $tag): void
{
    $this->run($this->onTag, $tag);
}

public function writeNotes(): void
{
    $this->run($this->onNotes, $this->draft ?? $this->notes);
}

private function run(?Closure $handler, mixed ...$with): void
{
    if (! is_null($handler)) {
        $handler(...$with);
    }
}
@endscript
