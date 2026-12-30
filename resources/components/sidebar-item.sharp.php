@template
{{-- A page in the sidebar: its icon and name, lit while it is the page open --}}
<Row padding="8 8" cornerRadius="8" :background="$this->lit()">
    <Button style="link" :symbol="sg_icon($icon)" :icon="sg_icon_file($icon)" :color="sg_color('text')" textAlign="left" font="15 medium"
            @click="open">{{ $label }}</Button>
    <Spacer />
    {{-- How many things on the page are new to the user; nothing shown for none --}}
    <Column padding="1 7" cornerRadius="9" minSize="18 18" align="end center" :background="sg_color('danger')" :visible="$badge > 0">
        <Label font="11 semibold" :color="sg_color('on-picture')" align="center center">{{ $badge > 99 ? '99+' : (string) $badge }}</Label>
    </Column>
</Row>
@endtemplate

@script
use Surface\NutsAndBolts\Color;

/** The route it opens. */
public string $route = '/';

/** Its entry in config/icons.php. */
public string $icon = '';

public string $label = '';

/** A count shown at the row's right edge. */
public int $badge = 0;

public function open(): void
{
    $this->navigator()->go($this->route);
}

public function lit(): ?Color
{
    return $this->navigator()->current() === $this->route ? sg_color('highlight') : null;
}
@endscript
