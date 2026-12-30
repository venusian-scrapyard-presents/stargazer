@template
{{-- A row that opens a page: its icon, its label, a chevron at the right edge --}}
<Row spacing="10" padding="8" fill="horizontal" @click="open">
    <Image :src="asset_path($icon)" scaling="fit" minSize="22 22" maxSize="22 22" align="start center" />
    <Label font="13" align="start center">{{ $label }}</Label>
    <Spacer />
    <Label font="17" :color="sg_color('text-tertiary')" align="end center">›</Label>
</Row>
@endtemplate

@script
public string $label = '';

/** The icon's file, under assets/. */
public string $icon = '';

/** The route the row opens. */
public string $route = '';

public function open(): void
{
    $this->navigator()->go($this->route);
}
@endscript
