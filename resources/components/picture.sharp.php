@template
{{-- A picture filling a rounded frame, cropped at its edge; gray until there is one. Children lie over it. --}}
<Overlay :aspectRatio="$shape" :minSize="[0, $this->least()]" :maxSize="[0, $this->most()]" fill="horizontal" :cornerRadius="$radius" clip :background="sg_color('placeholder')">
    @if ($src)
        <Image :src="$src" scaling="fill" :cornerRadius="$radius" fill />
    @endif
    <Children />
</Overlay>
@endtemplate

@script
/** The picture's file; null shows the frame alone. */
public ?string $src = null;

/** The frame's height in points, when it has no shape. */
public int $height = 0;

/** The frame's width over its height: its height then follows its width, between $leastHeight and $mostHeight. */
public ?float $shape = null;

public int $leastHeight = 0;

public int $mostHeight = 0;

/** The frame's corner radii, one to four in CSS order. */
public string $radius = '0';

/** A frame with a shape is no shorter than its least height; one without is its height exactly. */
public function least(): int
{
    return is_null($this->shape) ? $this->height : $this->leastHeight;
}

public function most(): int
{
    return is_null($this->shape) ? $this->height : $this->mostHeight;
}
@endscript
