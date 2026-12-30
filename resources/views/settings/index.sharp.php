@template
<SgLayout>
    <Column fill spacing="12">
        <SettingsHeader title="Stargazer Settings" />

        <Image :src="asset_path('settings/settings-cog.png')" scaling="fit" minSize="96 96" maxSize="96 96" align="center start" />

        <SettingsGroup title="General">
            <SettingsOption label="Time Zone" icon="settings/icon-timezone.png" route="/settings/timezone" />
        </SettingsGroup>

        <SettingsGroup title="API">
            <SettingsOption label="NASA API Key" icon="settings/icon-key.png" route="/settings/api-key" />
        </SettingsGroup>

        <SettingsGroup title="Data">
            <SettingsOption label="Stored Space Weather" icon="settings/icon-credits.png" route="/settings/stored-data" />
        </SettingsGroup>

        <SettingsGroup title="Misc">
            <SettingsOption label="Open Source Credits" icon="settings/icon-credits.png" route="/settings/credits" />
        </SettingsGroup>

        {{-- The footer sits at the bottom: the spacer takes the page's spare height --}}
        <Spacer />
        <Row fill="horizontal">
            <Label font="11" :color="sg_color('text-tertiary')" align="start center">{{ (string) config('settings.made_by') }}</Label>
            <Spacer />
            <Button style="help" align="end center" @click="help">?</Button>
        </Row>
    </Column>
</SgLayout>
@endtemplate

@script
/** The help button: Stargazer's page in the default browser. */
public function help(): void
{
    $this->window()->browse($this->website());
}

/** Stargazer's page, with what traffic-watch on projectsaturnstudios.com files the visit under. */
public function website(): string
{
    return (string) config('settings.website').'?'.http_build_query([
        'utm_source' => 'stargazer',
        'utm_medium' => 'desktop-app',
        'utm_campaign' => 'settings',
        'utm_content' => 'help-button',
    ]);
}
@endscript
