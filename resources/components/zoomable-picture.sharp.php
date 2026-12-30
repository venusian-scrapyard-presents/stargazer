@template
{{-- A picture fitted whole into a frame of a set size, never enlarged; zoomed past 100% the frame scrolls both ways. Under it the zoom controls, and at the row's end what is given --}}
<Column spacing="12" fill="horizontal">
    @if ($src && $zoom > 100)
        <ScrollView horizontal :minSize="[$width, $height]" :maxSize="[$width, $height]">
            <Column :minSize="$this->canvas()">
                <Image :src="$src" scaling="fit" :minSize="$this->shown()" :maxSize="$this->shown()" align="center center" />
            </Column>
        </ScrollView>
    @else
        <Column :minSize="[$width, $height]" :maxSize="[$width, $height]">
            @if ($src)
                <Image :src="$src" scaling="fit" :minSize="$this->shown()" :maxSize="$this->shown()" align="center center" />
            @endif
        </Column>
    @endif

    <Row spacing="8" fill="horizontal">
        <Button label="" style="borderless" :symbol="sg_icon('zoom-out')" :icon="sg_icon_file('zoom-out')" tooltip="Zoom Out"
                :enabled="$zoom > 100" align="start center" @click="zoomOut" />
        <Label font="13" :color="sg_color('text-secondary')" minSize="44 0" align="start center">{{ $zoom.'%' }}</Label>
        <Button label="" style="borderless" :symbol="sg_icon('zoom-in')" :icon="sg_icon_file('zoom-in')" tooltip="Zoom In"
                :enabled="$zoom < $this->max()" align="start center" @click="zoomIn" />
        <Slider :value="(float) $zoom" :min="100.0" :max="(float) $this->max()" minSize="160 0" align="start center" @change="slid" />
        <Spacer />
        <Children />
    </Row>
</Column>
@endtemplate

@script
use Closure;

/** The picture's file; null shows the empty frame. */
public ?string $src = null;

/** The original's size in pixels, when known; else the file's own. */
public ?int $pixelWidth = null;

public ?int $pixelHeight = null;

/** The frame's size in points. */
public int $width = 780;

public int $height = 480;

/** In percent of the fitted picture: 100 to config('library.zoom.max'). */
public int $zoom = 100;

/** Run with the zoom asked for, in percent, within 100 and the largest. */
public ?Closure $onZoom = null;

public function max(): int
{
    return (int) config('library.zoom.max', 300);
}

public function zoomIn(): void
{
    $this->ask($this->zoom + (int) config('library.zoom.step', 50));
}

public function zoomOut(): void
{
    $this->ask($this->zoom - (int) config('library.zoom.step', 50));
}

public function slid(float $value): void
{
    $this->ask((int) round($value));
}

/**
 * The picture's size on screen: fitted whole into the frame, never past its own size, then
 * zoomed.
 *
 * @return array{int, int}
 */
public function shown(): array
{
    [$w, $h] = $this->pixels();
    $fit = min(1.0, $this->width / $w, $this->height / $h);

    return [(int) round($w * $fit * $this->zoom / 100), (int) round($h * $fit * $this->zoom / 100)];
}

/**
 * What the frame scrolls over: the zoomed picture, or the frame where the picture is smaller
 * that way, so the picture stays centered.
 *
 * @return array{int, int}
 */
public function canvas(): array
{
    [$w, $h] = $this->shown();

    return [max($w, $this->width), max($h, $this->height)];
}

/** @return array{int, int} */
private function pixels(): array
{
    if (! is_null($this->pixelWidth) && ! is_null($this->pixelHeight) && $this->pixelWidth > 0 && $this->pixelHeight > 0) {
        return [$this->pixelWidth, $this->pixelHeight];
    }
    $size = is_null($this->src) ? false : @getimagesize($this->src);

    return $size === false ? [$this->width, $this->height] : [max(1, $size[0]), max(1, $size[1])];
}

private function ask(int $zoom): void
{
    $zoom = max(100, min($this->max(), $zoom));
    if ($zoom !== $this->zoom && ! is_null($this->onZoom)) {
        ($this->onZoom)($zoom);
    }
}
@endscript
