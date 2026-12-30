@template
<SgLayout>
    <Column fill>
        <SettingsHeader title="NASA API Key" />

        <ScrollView fill spacing="12">
            <Label wrap fill="horizontal" font="13">{{ $this->intro() }}</Label>

            <SettingsGroup :title="is_null($hint) ? 'Your key' : 'Replace your key'">
                <Row spacing="8" padding="10" fill="horizontal">
                    <TextInput secret placeholder="Paste your NASA API key" fill="horizontal"
                               :value="$draft" @change="fn ($v) => $this->draft = $v" @submit="save" />
                    <Button @click="save">Save</Button>
                </Row>
            </SettingsGroup>

            {{-- Slides out from under the form when a key is saved, and back under it when cleared --}}
            <Column fill="horizontal" :visible="! is_null($hint)"
                    appear="slide-down" disappear="slide-down">
                <SettingsGroup title="Saved key">
                    <Row spacing="8" padding="10" fill="horizontal">
                        <Label font="13" align="start center">Key</Label>
                        <Spacer />
                        <Label font="11" :color="sg_color('text-tertiary')" align="end center">{{ $hint ?? '' }}</Label>
                        <Button :color="sg_color('danger')" @click="confirmClear">Clear Key…</Button>
                    </Row>
                </SettingsGroup>
            </Column>
        </ScrollView>
    </Column>
</SgLayout>
@endtemplate

@script
use Throwable;
use App\Settings\NasaKey;
use App\Toast\Toaster;
use InvalidArgumentException;
use Surface\Contracts\Toolkits\Dialogs\Alert;
use Surface\Contracts\Toolkits\Dialogs\AlertStyle;
use Surface\Contracts\Toolkits\Mail\Windows\AlertAnswered;

/** What the field holds. */
public string $draft = '';

/** The saved key's last four behind dots; null when none is saved. */
public ?string $hint = null;

public function __construct(private Toaster $toasts)
{
    $this->hint = NasaKey::hint();
}

public function intro(): string
{
    return NasaKey::isDemo()
        ? 'Stargazer is in demo mode. It uses NASA\'s shared DEMO_KEY, which allows only a few requests an hour. Save your own key to unlock it.'
        : 'Stargazer is unlocked. It sends your key to api.nasa.gov with each request, and nowhere else.';
}

/** "Save", or Return in the field. */
public function save(): void
{
    $this->toasts->show('Saving your API key…');

    try {
        NasaKey::store($this->draft);
    } catch (InvalidArgumentException $refused) {
        $this->toasts->show($refused->getMessage(), 'error');

        return;
    } catch (Throwable $failed) {
        $this->toasts->show('Your key was not saved: '.$failed->getMessage(), 'error');

        return;
    }

    $this->toasts->show('API key saved. Stargazer is unlocked.', 'success');
    $this->draft = '';
    $this->hint = NasaKey::hint();
}

/** "Clear Key…": ask first. Return and Esc both answer Cancel: the key is gone once cleared. */
public function confirmClear(): void
{
    $this->alert(new Alert(
        'Clear your NASA API key?',
        'Stargazer goes back to demo mode, with NASA\'s shared DEMO_KEY. You can save a key again at any time.',
        ['Clear Key', 'Cancel'],
        default: 1,
        cancel: 1,
        style: AlertStyle::WARNING,
    ), function (AlertAnswered $answer): void {
        if ($answer->button === 0) {
            $this->clear();
        }
    });
}

private function clear(): void
{
    $this->toasts->show('Clearing your API key…');

    try {
        NasaKey::clear();
    } catch (Throwable $failed) {
        $this->toasts->show('Your key was not cleared: '.$failed->getMessage(), 'error');

        return;
    }

    $this->toasts->show(NasaKey::isDemo()
        ? 'API key cleared. Stargazer is in demo mode.'
        : 'API key cleared. Stargazer now uses the key from its environment.', 'success');
    $this->hint = NasaKey::hint();
}
@endscript
