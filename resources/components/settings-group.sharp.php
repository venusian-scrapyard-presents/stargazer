@template
{{-- A centered column at the macOS Settings content width: a bold title, then the rounded panel --}}
<Column spacing="6" minSize="560 0" align="center start">
    @if (! is_null($title))
        <Row padding="0 0 0 10">
            <Label font="13 bold">{{ $title }}</Label>
        </Row>
    @endif
    <Column fill="horizontal" :background="sg_color('fill-strong')" cornerRadius="10">
        <Children />
    </Column>
</Column>
@endtemplate

@script
public ?string $title = null;
@endscript
