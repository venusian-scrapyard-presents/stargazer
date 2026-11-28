@template
{{-- A page in the sidebar: its icon and name, lit while it is the page open --}}
<Row padding="8 8" cornerRadius="8" :background="$this->lit()">
    <Button style="link" :symbol="sg_icon($icon)" :icon="sg_icon_file($icon)" color="#FFFFFF" textAlign="left" font="15 medium"
            @click="open">{{ $label }}</Button>
</Row>
@endtemplate

@script
use Surface\NutsAndBolts\Color;

/** The route it opens. */
public string $route = '/';

/** Its entry in config/icons.php. */
public string $icon = '';

public string $label = '';

public function open(): void
{
    $this->navigator()->go($this->route);
}

public function lit(): ?Color
{
    return $this->navigator()->current() === $this->route ? Color::hex('#FFFFFF1F') : null;
}
@endscript
