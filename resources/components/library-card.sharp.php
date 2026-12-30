@template
{{-- A result, one height on every toolkit: its picture with its kind, and whether it is a favorite, saved or has notes, in the corner, then its title and byline under it on a line each, cut to fit --}}
<Column spacing="12" fill="horizontal" cursor="pointer" @click="open">
    @if ($item->preview)
        <Picture :src="$item->image" :height="$pictureHeight" :radius="config('toolkit.features.thumbnail_corners') ?? '4'">
            <Row spacing="6" align="end start" margin="12">
                @if ($liked)
                    <MediaBadge key="liked" :src="asset_path('drawer/heart-filled.png')" />
                @endif
                @if ($saved)
                    <MediaBadge key="saved" :src="asset_path('drawer/bookmark-filled.png')" />
                @endif
                @if ($noted)
                    <MediaBadge key="noted" :src="asset_path('drawer/note.png')" />
                @endif
                <MediaBadge key="kind" :kind="$item->type->value" />
            </Row>
        </Picture>
    @else
        {{-- Nothing to picture (audio): what it says about itself --}}
        <Picture :height="$pictureHeight" :radius="config('toolkit.features.thumbnail_corners') ?? '4'" :background="sg_color('card')">
            <Column fill padding="16 56 16 16">
                <Label wrap font="14" :color="sg_color('text-secondary')">{{ $item->description }}</Label>
            </Column>
            <Row spacing="6" align="end start" margin="12">
                @if ($liked)
                    <MediaBadge key="liked" :src="asset_path('drawer/heart-filled.png')" />
                @endif
                @if ($saved)
                    <MediaBadge key="saved" :src="asset_path('drawer/bookmark-filled.png')" />
                @endif
                @if ($noted)
                    <MediaBadge key="noted" :src="asset_path('drawer/note.png')" />
                @endif
                <MediaBadge key="kind" :kind="$item->type->value" />
            </Row>
        </Picture>
    @endif
    <Column spacing="2" fill="horizontal" minSize="0 64" maxSize="0 64">
        <Label truncate font="17 semibold" :color="sg_color('text')">{{ $item->title }}</Label>
        <Label truncate font="13" :color="sg_color('text-secondary')">{{ $item->byline() }}</Label>
    </Column>
</Column>
@endtemplate

@script
use Closure;
use App\Library\LibraryItem;

public LibraryItem $item;

/** The picture's height in points: the page fits it to the card's width. */
public int $pictureHeight = 220;

/** A favorite, saved, and with notes: a heart, a bookmark and a notebook beside its kind. */
public bool $liked = false;

public bool $saved = false;

public bool $noted = false;

/** Run with the item's NASA id when the card is clicked. */
public ?Closure $onOpen = null;

public function open(): void
{
    if (! is_null($this->onOpen)) {
        ($this->onOpen)($this->item->id);
    }
}
@endscript
