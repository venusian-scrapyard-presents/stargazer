@template
{{-- An APOD day, one height on every toolkit: its picture with whether it is new or a favorite, and what it is, in the corner, then its title and date under it on a line each, cut to fit --}}
<Column spacing="12" fill="horizontal" cursor="pointer" @click="open">
    @if ($day->pictured)
        <Picture :src="$day->image" :height="$pictureHeight" :radius="config('toolkit.features.thumbnail_corners') ?? '4'">
            <Row spacing="6" align="end start" margin="12">
                @if ($day->fresh)
                    <Column key="new" minSize="0 30" padding="0 10" cornerRadius="15" :background="sg_color('scrim')" :border="'1 '.config('colors.on-picture-faint')" justify="center">
                        <Label font="11 semibold" :color="sg_color('on-picture')" align="center">NEW</Label>
                    </Column>
                @endif
                @if ($day->liked)
                    <MediaBadge key="liked" :src="asset_path('drawer/heart-filled.png')" />
                @endif
                <MediaBadge key="kind" :kind="$day->kind" />
            </Row>
        </Picture>
    @else
        {{-- Nothing to picture (a page only NASA's site shows): what the day says about itself --}}
        <Picture :height="$pictureHeight" :radius="config('toolkit.features.thumbnail_corners') ?? '4'" :background="sg_color('card')">
            <Column fill padding="16 56 16 16">
                <Label wrap font="14" :color="sg_color('text-secondary')">{{ $day->blurb }}</Label>
            </Column>
            <Row spacing="6" align="end start" margin="12">
                @if ($day->fresh)
                    <Column key="new" minSize="0 30" padding="0 10" cornerRadius="15" :background="sg_color('scrim')" :border="'1 '.config('colors.on-picture-faint')" justify="center">
                        <Label font="11 semibold" :color="sg_color('on-picture')" align="center">NEW</Label>
                    </Column>
                @endif
                @if ($day->liked)
                    <MediaBadge key="liked" :src="asset_path('drawer/heart-filled.png')" />
                @endif
                <MediaBadge key="kind" :kind="$day->kind" />
            </Row>
        </Picture>
    @endif
    <Column spacing="2" fill="horizontal" minSize="0 64" maxSize="0 64">
        <Label truncate font="17 semibold" :color="sg_color('text')">{{ $day->title }}</Label>
        <Label truncate font="13" :color="sg_color('text-secondary')">{{ $day->when }}</Label>
    </Column>
</Column>
@endtemplate

@script
use Closure;
use App\Apod\CardDay;

public CardDay $day;

/** The picture's height in points: the page fits it to the card's width. */
public int $pictureHeight = 220;

/** Run with the day's date (Y-m-d) when the card is clicked. */
public ?Closure $onOpen = null;

public function open(): void
{
    if (! is_null($this->onOpen)) {
        ($this->onOpen)($this->day->date);
    }
}
@endscript
