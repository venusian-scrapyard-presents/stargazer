@template
{{-- What a picture is (or that it is marked), for its corner: an icon on a dark disc with a bright rim, so it reads over a light picture and a dark one alike --}}
<Column minSize="30 30" padding="7" cornerRadius="15" :background="sg_color('scrim')" :border="'1 '.config('colors.on-picture-faint')">
    <Image :src="$src ?? asset_path('media/'.$kind.'.png')" scaling="fit" minSize="16 16" maxSize="16 16" align="center center" />
</Column>
@endtemplate

@script
/** Its icon in assets/media/: image, video, youtube, iframe, audio or other. */
public string $kind = 'other';

/** Another icon file in place of the kind's. */
public ?string $src = null;
@endscript
