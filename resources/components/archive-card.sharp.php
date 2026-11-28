@template
{{-- An APOD day, one height on every toolkit: its picture with whether it is new or a favorite, and what it is, in the corner, then its title and date under it on a line each, cut to fit --}}
<Column spacing="12" fill="horizontal" cursor="pointer" @click="open">
    @if ($day->pictured)
        <Picture :src="$day->image" height="220" radius="4">
            <Row spacing="6" align="end start" margin="12">
                @if ($day->fresh)
                    <Column key="new" minSize="0 30" padding="0 10" cornerRadius="15" background="#0000008C" border="1 #FFFFFFB3" justify="center">
                        <Label font="11 semibold" color="#FFFFFF" align="center">NEW</Label>
                    </Column>
                @endif
                @if ($day->liked)
                    <MediaBadge key="liked" :src="base_path('assets/drawer/heart-filled.png')" />
                @endif
                <MediaBadge key="kind" :kind="$day->kind" />
            </Row>
        </Picture>
    @else
        {{-- Nothing to picture (a page only NASA's site shows): what the day says about itself --}}
        <Picture height="220" radius="4" background="#2A2A2C">
            <Column fill padding="16 56 16 16">
                <Label wrap font="14" color="#BBBBBB">{{ $day->blurb }}</Label>
            </Column>
            <Row spacing="6" align="end start" margin="12">
                @if ($day->fresh)
                    <Column key="new" minSize="0 30" padding="0 10" cornerRadius="15" background="#0000008C" border="1 #FFFFFFB3" justify="center">
                        <Label font="11 semibold" color="#FFFFFF" align="center">NEW</Label>
                    </Column>
                @endif
                @if ($day->liked)
                    <MediaBadge key="liked" :src="base_path('assets/drawer/heart-filled.png')" />
                @endif
                <MediaBadge key="kind" :kind="$day->kind" />
            </Row>
        </Picture>
    @endif
    <Column spacing="2" fill="horizontal" minSize="0 64" maxSize="0 64">
        <Label truncate font="17 semibold" color="#FFFFFF">{{ $day->title }}</Label>
        <Label truncate font="13" color="#BBBBBB">{{ $day->when }}</Label>
    </Column>
</Column>
@endtemplate

@script
use Closure;
use App\Apod\CardDay;

public CardDay $day;

/** Run with the day's date (Y-m-d) when the card is clicked. */
public ?Closure $onOpen = null;

public function open(): void
{
    if (! is_null($this->onOpen)) {
        ($this->onOpen)($this->day->date);
    }
}
@endscript
