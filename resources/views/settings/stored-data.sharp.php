@template
<SgLayout>
    <Column fill spacing="12">
        <SettingsHeader title="Stored Space Weather" />

        <Label wrap fill="horizontal" font="13">Stargazer keeps every space weather record NASA has given it, so a time you have looked at opens at once and can be searched. Nothing here is yours alone: all of it can be fetched again.</Label>

        <SettingsGroup title="What is kept">
            <SettingsDetail label="Records" :value="$this->records()" />
            <Separator />
            <SettingsDetail label="From" :value="$this->first()" />
            <Separator />
            <SettingsDetail label="To" :value="$this->last()" />
        </SettingsGroup>

        <Row fill="horizontal">
            <Button :enabled="$this->holds()" @click="confirm">Delete All Stored Space Weather…</Button>
            <Spacer />
        </Row>

        <Spacer />
    </Column>
</SgLayout>
@endtemplate

@script
use DateTimeZone;
use DateTimeImmutable;
use App\Toast\Toaster;
use App\Settings\Timezone;
use App\SpaceWeather\Archive;
use App\SpaceWeather\SpaceWeather;
use Surface\Contracts\Toolkits\Dialogs\Alert;
use Surface\Contracts\Toolkits\Dialogs\AlertStyle;
use Surface\Contracts\Toolkits\Mail\Windows\AlertAnswered;

/** @var ?array{records: int, first: ?string, last: ?string} what the archive holds, read once for each render it changes on */
private ?array $held = null;

public function holds(): bool
{
    return $this->held()['records'] > 0;
}

public function records(): string
{
    return number_format($this->held()['records']);
}

public function first(): string
{
    return $this->day($this->held()['first']);
}

public function last(): string
{
    return $this->day($this->held()['last']);
}

/** "Delete All…": asked once. Return and Esc both answer Cancel. */
public function confirm(): void
{
    $this->alert(new Alert(
        'Delete all stored space weather?',
        number_format($this->held()['records']).' records will be deleted. Stargazer will ask NASA again for whatever you look at next.',
        ['Delete…', 'Cancel'],
        default: 1,
        cancel: 1,
        style: AlertStyle::WARNING,
    ), function (AlertAnswered $answer): void {
        if ($answer->button === 0) {
            $this->confirmAgain();
        }
    });
}

/** Asked a second time, in plainer words, before anything is deleted. */
private function confirmAgain(): void
{
    $this->alert(new Alert(
        'Are you sure?',
        'This deletes everything Stargazer has kept of NASA\'s space weather catalog. It cannot be undone, only fetched again.',
        ['Delete Everything', 'Keep It'],
        default: 1,
        cancel: 1,
        style: AlertStyle::CRITICAL,
    ), function (AlertAnswered $answer): void {
        if ($answer->button === 0) {
            app(Archive::class)->wipe();
            // The report that stands was made from what is gone: the next page asks NASA afresh.
            app(SpaceWeather::class)->forget();
            $this->held = null;
            app(Toaster::class)->show('Stored space weather deleted.', 'success');
            $this->refresh();
        }
    });
}

/** @return array{records: int, first: ?string, last: ?string} */
private function held(): array
{
    return $this->held ??= app(Archive::class)->held();
}

private function day(?string $moment): string
{
    return is_null($moment) ? 'Nothing kept' : (new DateTimeImmutable($moment, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(Timezone::current()))->format('j F Y');
}
@endscript
