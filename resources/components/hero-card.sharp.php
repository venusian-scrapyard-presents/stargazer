@template
<Column fill="horizontal" cursor="pointer" @click="open">
    <Picture :src="$slide?->image" height="320" radius="0 0 14 14" background="#3A3A3C">
        {{-- A light shade over the picture keeps white text readable on a bright one --}}
        <Column fill background="#00000040" cornerRadius="0 0 14 14" />
        <Column spacing="6" padding="28 32" align="start start">
            <Label font="11 semibold" color="#FFFFFFB3">{{ $slide?->label }}</Label>
            <Label font="28 semibold" color="#FFFFFF">{{ $slide?->title }}</Label>
            <Label font="15" color="#FFFFFFD9">{{ $slide?->subtitle }}</Label>
        </Column>
    </Picture>
</Column>
@endtemplate

@script
use Closure;
use App\Discover\HeroSlide;

public ?HeroSlide $slide = null;

/** Run with the APOD day the slide opens when the card is clicked. */
public ?Closure $onOpen = null;

public function open(): void
{
    if (! is_null($this->onOpen) && ! is_null($this->slide?->opens)) {
        ($this->onOpen)($this->slide->opens);
    }
}
@endscript
