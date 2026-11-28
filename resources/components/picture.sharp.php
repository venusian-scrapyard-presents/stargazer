@template
{{-- A picture filling a rounded frame, cropped at its edge; gray until there is one. Children lie over it. --}}
<Overlay :minSize="[0, $height]" fill="horizontal" :cornerRadius="$radius" clip background="#606060">
    @if ($src)
        <Image :src="$src" scaling="fill" :cornerRadius="$radius" fill />
    @endif
    <Children />
</Overlay>
@endtemplate

@script
/** The picture's file; null shows the frame alone. */
public ?string $src = null;

/** The frame's height in points. */
public int $height = 0;

/** The frame's corner radii, one to four in CSS order. */
public string $radius = '0';
@endscript
