@template
{{-- A name and its value at the right edge --}}
<Row spacing="10" padding="8" fill="horizontal">
    <Label font="13" align="start center">{{ $label }}</Label>
    <Spacer />
    <Label font="13" :color="sg_color('text-tertiary')" align="end center">{{ $value }}</Label>
</Row>
@endtemplate

@script
public string $label = '';

public string $value = '';
@endscript
