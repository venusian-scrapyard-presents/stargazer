@template
<SgLayout>
    <Column fill>
        <SettingsHeader title="Open Source Credits" />

        <ScrollView fill spacing="12">
            <Label wrap fill="horizontal" font="13">Stargazer is built on open-source work. Thank you to everyone behind it.</Label>

            <SettingsGroup title="Icons">
                <SettingsDetail label="Lucide" value="ISC" />
            </SettingsGroup>

            @if ($vendors !== [])
                <SettingsGroup title="PHP packages">
                    @foreach (array_keys($vendors) as $i => $vendor)
                        @if ($i > 0)
                            <Separator :key="'divider-'.$vendor" />
                        @endif
                        <SettingsDetail :key="$vendor" :label="$vendor" :value="\App\Settings\Credits::describe($vendors[$vendor])" />
                    @endforeach
                </SettingsGroup>
            @endif
        </ScrollView>
    </Column>
</SgLayout>
@endtemplate

@script
/** @var array<string, array{count: int, licenses: list<string>}> third-party vendors, most packages first */
public array $vendors = [];
@endscript
