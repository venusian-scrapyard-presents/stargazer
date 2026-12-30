@template
<SgLayout>
    <Column fill spacing="16" justify="center">
        <Label align="center" font="28 bold" :color="sg_color('text')">Stargazer is offline.</Label>
        <PillButton label="Retry" align="center" @click="retry" />
    </Column>
</SgLayout>
@endtemplate

@script
/** The route that could not open, and its arguments: Retry opens it again. */
public string $route = '/';

/** @var array<array-key, mixed> */
public array $args = [];

public function retry(): void
{
    $this->navigator()->go($this->route, $this->args);
}
@endscript
