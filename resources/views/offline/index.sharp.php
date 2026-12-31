@template
<SgLayout>
    {{-- In the middle of the page, both ways --}}
    <Overlay fill>
        <Column spacing="16" align="center center">
            <Label align="center" font="28 bold" :color="sg_color('text')">Stargazer is offline.</Label>
            <PillButton label="Retry" align="center" @click="retry" />
        </Column>
    </Overlay>
</SgLayout>
@endtemplate

@script
use App\Network\Connection;

/** The route that could not open, and its arguments: Retry opens it again. */
public string $route = '/';

/** @var array<array-key, mixed> */
public array $args = [];

/** The answer that led here may be an old one: the connection is asked for again at once. */
public function mounted(): void
{
    parent::mounted();

    $this->retry();
}

/** With a connection, the route opens in this page's place, while this page is still the one on screen. */
public function retry(): void
{
    app(Connection::class)->ask(function (bool $online): void {
        if ($online && $this->navigator()->mountedView()?->component === $this) {
            $this->navigator()->go($this->route, $this->args);
        }
    });
}
@endscript
