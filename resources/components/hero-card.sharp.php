@template
<Column fill="horizontal">
    @if ($this->split())
        {{-- Split, for a video: the copy in a column of its own, the video playing beside it. The video is
             shown whole, in a frame of its own shape, and the hero is as high as that frame. --}}
        <Row key="split" fill="horizontal" cornerRadius="0 0 14 14" clip :background="sg_color('raised')"
             :minSize="[0, $this->least()]" :maxSize="[0, $this->most()]">
            {{-- The copy opens the day's story. The video does not: its buttons are its own, and a click
                 meant for one must not open the story instead. --}}
            <Column spacing="8" padding="28 24" fill="vertical" :minSize="[$this->column(), 0]" :maxSize="[$this->column(), 0]"
                    cursor="pointer" @click="open">
                <Label font="11 semibold" :color="sg_color('text-secondary')">{{ $slide?->label }}</Label>
                <Label wrap font="24 semibold" :color="sg_color('text')">{{ $slide?->title }}</Label>
                <Spacer />
                <Label wrap font="13" :color="sg_color('text-secondary')">{{ $slide?->subtitle }}</Label>
            </Column>
            <Overlay fill clip :background="sg_color('media')" :aspectRatio="$this->videoShape()">
                {{-- Looping, and silent until its sound is turned on --}}
                <Video fill :source="$slide?->video" autoplay loop :muted="$muted" :paused="$paused" />
                {{-- No player bar: play or pause at one end, sound on or off at the other --}}
                <Row fill="horizontal" align="start end" padding="12 14">
                    <Button label="" style="borderless" :color="sg_color('on-picture')" @click="fn () => $this->paused = ! $this->paused"
                            :symbol="sg_icon($paused ? 'play' : 'pause')" :icon="sg_icon_file($paused ? 'play' : 'pause')" />
                    <Spacer />
                    <Button label="" style="borderless" :color="sg_color('on-picture')" @click="fn () => $this->muted = ! $this->muted"
                            :symbol="sg_icon($muted ? 'sound-off' : 'sound-on')" :icon="sg_icon_file($muted ? 'sound-off' : 'sound-on')" />
                </Row>
            </Overlay>
        </Row>
    @else
        {{-- Full: the picture fills the hero, with the copy over it --}}
        <Column key="full" fill="horizontal" cursor="pointer" @click="open">
            <Picture :src="$slide?->image" :shape="$this->shape()" :leastHeight="$this->least()" :mostHeight="$this->most()" radius="0 0 14 14" :background="sg_color('raised')">
                {{-- A light shade over the picture keeps white text readable on a bright one --}}
                <Column fill :background="sg_color('scrim-soft')" cornerRadius="0 0 14 14" />
                <Column spacing="6" padding="28 32" align="start start">
                    <Label font="11 semibold" :color="sg_color('on-picture-faint')">{{ $slide?->label }}</Label>
                    <Label font="28 semibold" :color="sg_color('on-picture')">{{ $slide?->title }}</Label>
                    <Label font="15" :color="sg_color('on-picture-soft')">{{ $slide?->subtitle }}</Label>
                </Column>
            </Picture>
        </Column>
    @endif
</Column>
@endtemplate

@script
use Closure;
use App\Discover\HeroSlide;
use App\Discover\HeroTemplate;

public ?HeroSlide $slide = null;

/** The hero's video is held still; it plays as the page opens. */
public bool $paused = false;

/** The hero's video is silent, as it is until its sound is asked for. */
public bool $muted = true;

/** The slide is laid out with its copy beside what it shows, not over it. */
public function split(): bool
{
    return $this->slide?->template === HeroTemplate::SPLIT && ! is_null($this->slide?->video);
}

/** The hero's width over its height, and the least and most it is high, in points. */
public function shape(): float
{
    return (float) config('interface.hero.shape');
}

public function least(): int
{
    return (int) config('interface.hero.least_height');
}

public function most(): int
{
    return (int) config('interface.hero.most_height');
}

/** A video's frame, width over height: 16 to 9, which the Mac App Store's video hero uses. */
public function videoShape(): float
{
    return (float) config('interface.hero.video_shape');
}

/** How wide the split hero's column of copy is, in points. */
public function column(): int
{
    return (int) config('interface.hero.split_column');
}

/** Run with the APOD day the slide opens when the card is clicked. */
public ?Closure $onOpen = null;

public function open(): void
{
    if (! is_null($this->onOpen) && ! is_null($this->slide?->opens)) {
        ($this->onOpen)($this->slide->opens);
    }
}
@endscript
