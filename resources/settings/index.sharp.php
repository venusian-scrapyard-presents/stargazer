@template
<SgLayout>
    <Column fill spacing="12">
        <SettingsHeader title="Stargazer Settings" />

        <Image :src="base_path('assets/settings/settings-cog.png')" scaling="fit" minSize="96 96" maxSize="96 96" align="center start" />

        <SettingsGroup title="General">
            <SettingsOption label="Time Zone" icon="assets/settings/icon-timezone.png" route="/settings/timezone" />
        </SettingsGroup>

        <SettingsGroup title="API">
            <SettingsOption label="NASA API Key" icon="assets/settings/icon-key.png" route="/settings/api-key" />
        </SettingsGroup>

        <SettingsGroup title="Misc">
            <SettingsOption label="Open Source Credits" icon="assets/settings/icon-credits.png" route="/settings/credits" />
        </SettingsGroup>

        {{-- The footer sits at the bottom: the spacer takes the page's spare height --}}
        <Spacer />
        <Row fill="horizontal">
            <Label font="11" color="#969696" align="start center">{{ self::MADE_BY }}</Label>
            <Spacer />
            <Button style="help" align="end center" @click="help">?</Button>
        </Row>
    </Column>
</SgLayout>
@endtemplate

@script
public const string MADE_BY = 'Made with ADHD by ProjectSaturnStudios  © 2026';

public const string WEBSITE = 'https://projectsaturnstudios.com/stargazer';

/** The help button: Stargazer's page in the default browser. */
public function help(): void
{
    $this->window()->browse($this->website());
}

/** Stargazer's page, with what traffic-watch on projectsaturnstudios.com files the visit under. */
public function website(): string
{
    return self::WEBSITE.'?'.http_build_query([
        'utm_source' => 'stargazer',
        'utm_medium' => 'desktop-app',
        'utm_campaign' => 'settings',
        'utm_content' => 'help-button',
    ]);
}
@endscript
