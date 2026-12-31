@template
{{-- Sidebar --}}
    <Column padding="20 0 0 0" fill="vertical" minSize="220 0" maxSize="220 0" :background="sg_color('sidebar')" :cornerRadius="config('toolkit.features.sidebar_corners')" :margin="config('toolkit.features.sidebar_margin')">
      <Column spacing="4" padding="0 12">
        <SearchBar :query="$search" :kind="$searchKind" />

        <SidebarItem route="/" icon="discover" label="Discover" />
        <SidebarItem route="/apod" icon="apod" label="APOD Archive" />
        <SidebarItem route="/space-weather" icon="space-weather" label="Space Weather" :badge="$this->unseenWeather()" />
        <SidebarItem route="/earth" icon="earth" label="Earth" />
        <SidebarItem route="/worlds" icon="worlds" label="Other Worlds" :badge="$this->settledStars()" />

      </Column>

        <Spacer/>

        {{-- What the user kept, apart from the NASA pages: at the foot, over Settings --}}
        <Column padding="0 12 8">
            <SidebarItem route="/library" icon="library" label="My Library" />
        </Column>

        {{-- Settings: edge to edge, lit on every settings page; says whether NASA's demo key is in use --}}
        <Row spacing="10" padding="12" :background="$this->litUnder('/settings')">
            <Column minSize="32 32" padding="8 0" cornerRadius="16" :background="sg_color('avatar')">
                <Label align="center" font="12 semibold">{{ $this->initials($this->account()) }}</Label>
            </Column>
            <Button style="link" :color="sg_color('text')" font="13 semibold" align="start center"
                    @click="navigate('/settings')">{{ $this->account() }}</Button>
        </Row>
    </Column>

@endtemplate

@script
use Surface\NutsAndBolts\Color;

/** What the search field holds as the page opens. */
public string $search = '';

/** What the search looks among as the page opens. */
public int $searchKind = 0;

/** How many space weather records are new to the user across what they follow. */
public function unseenWeather(): int
{
    return app(\App\SpaceWeather\Following::class)->unseenCount(app(\App\SpaceWeather\Archive::class));
}

/** How many stars the user measured have been settled since. */
public function settledStars(): int
{
    return app(\App\Worlds\News::class)->count();
}

public function navigate(string $route): void
{
    $this->navigator()->go($route);
}

/** Lit on $route and every route under it. */
public function litUnder(string $route): ?Color
{
    $current = (string) $this->navigator()->current();

    return $current === $route || str_starts_with($current, $route.'/') ? sg_color('highlight') : null;
}

/** "Demo Mode" while the app runs on NASA's shared demo key, "Unlocked" with a key of its own. */
public function account(): string
{
    return \App\Settings\NasaKey::isDemo() ? 'Demo Mode' : 'Unlocked';
}

/** The first letter of each word: "DM", "U". */
public function initials(string $words): string
{
    return implode('', array_map(static fn (string $word): string => mb_substr($word, 0, 1), explode(' ', $words)));
}

@endscript
