@template
<SgLayout>
    <Column fill>
        <SettingsHeader title="Time Zone" />

        <ScrollView fill spacing="12">
            <Label wrap fill="horizontal" font="13">{{ $this->intro() }}</Label>

            <SettingsGroup title="Time zone">
                <Row spacing="8" padding="10" fill="horizontal">
                    <ComboBox fill="horizontal" :value="$zone" :completions="$this->matches()"
                              @change="fn ($v) => $this->zone = $v" @submit="save" />
                    <Button @click="save">Save</Button>
                </Row>
            </SettingsGroup>

            <Label font="11" :color="sg_color('text-tertiary')">{{ 'Now using '.\App\Settings\Timezone::describe() }}</Label>
        </ScrollView>
    </Column>
</SgLayout>
@endtemplate

@script
use Throwable;
use App\Settings\Timezone;
use App\Toast\Toaster;
use InvalidArgumentException;

/** What the field holds: the zone in use, then what the user types or picks. */
public string $zone = '';

public function __construct(private Toaster $toasts)
{
    $this->zone = Timezone::current();
}

public function intro(): string
{
    return 'Stargazer uses this time zone to decide what "today" is. NASA posts each Astronomy Picture of the Day on US Eastern time.';
}

/**
 * The zones that match what is typed. None for an empty field, or for one that already holds
 * the only match.
 *
 * @return list<string>
 */
public function matches(): array
{
    $query = trim($this->zone);
    $found = $query === '' ? [] : Timezone::search($query);

    return $found === [$query] ? [] : $found;
}

/** "Save", or Return in the field. */
public function save(): void
{
    try {
        Timezone::store($this->zone);
    } catch (InvalidArgumentException $refused) {
        $this->toasts->show($refused->getMessage(), 'error');

        return;
    } catch (Throwable $failed) {
        $this->toasts->show('The time zone was not saved: '.$failed->getMessage(), 'error');

        return;
    }

    $this->toasts->show('Time zone saved: '.Timezone::current().'.', 'success');
}
@endscript
