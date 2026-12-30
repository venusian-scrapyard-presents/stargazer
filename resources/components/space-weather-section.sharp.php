@template
{{-- What is worth following in space weather right now, in two columns: each with its mark, what it is, when,
     and a pill that follows it. A row opens its record; See All opens the Space Weather page. With nothing
     worth following, there is no section. --}}
<Column fill="horizontal" spacing="12" :visible="$this->items() !== []">
    <Divider />
    <Row fill="horizontal" align="start center">
        <Label font="20 semibold" :color="sg_color('text')">Space Weather to Follow</Label>
        <Spacer />
        <Button style="link" font="13" @click="more">See All</Button>
    </Row>

    <Row fill="horizontal" spacing="24" align="start start" homogeneous>
        @foreach ($this->columns() as $side => $column)
            <Column :key="'column-'.$side" fill="horizontal" spacing="0">
                @foreach ($column as $index => $item)
                    @if ($index > 0)
                        <Column :key="'line-'.$item['evidence']->id" fill="horizontal" minSize="0 1" maxSize="0 1" margin="0 0 0 52" :background="sg_color('separator')" />
                    @endif
                    <Row :key="$item['evidence']->id" fill="horizontal" spacing="12" padding="10 0" align="start center">
                        <Row fill="horizontal" spacing="12" align="start center" cursor="pointer" @click="fn () => $this->open($item['evidence']->id)">
                            <Overlay minSize="40 40" maxSize="40 40" cornerRadius="9" :background="sg_color('fill-strong')">
                                <Column minSize="12 12" maxSize="12 12" cornerRadius="6" align="center center" :background="sg_color($item['evidence']->kind->colour())" />
                            </Overlay>
                            <Column spacing="2" fill="horizontal">
                                <Label font="14 semibold" :color="sg_color('text')" truncate>{{ $item['title'] }}</Label>
                                <Label font="12" :color="sg_color('text-secondary')" truncate>{{ $item['when'] }}</Label>
                            </Column>
                        </Row>
                        @if ($this->canFollow())
                            <Button style="borderless" font="12 semibold" padding="0 14" minSize="72 26" maxSize="0 26" align="end center" cornerRadius="13"
                                    :background="sg_color('fill-strong')" :color="sg_color($this->follows($item['evidence']) ? 'text-secondary' : 'focus')"
                                    @click="fn () => $this->toggle($item['evidence']->id)">{{ $this->follows($item['evidence']) ? 'Following' : 'Follow' }}</Button>
                        @endif
                    </Row>
                @endforeach
            </Column>
        @endforeach
    </Row>
</Column>
@endtemplate

@script
use Closure;
use App\SpaceWeather\Report;
use App\SpaceWeather\Evidence;
use App\SpaceWeather\Following;

/** The report the section reads; null while DONKI is being asked. */
public ?Report $report = null;

/** Run with a record's id when its row is clicked. */
public ?Closure $onOpen = null;

/** Run when See All is clicked. */
public ?Closure $onMore = null;

/** @var ?array{Report, list<array{evidence: Evidence, title: string, when: string}>} what is worth following, and the report it was read from */
private ?array $read = null;

/** @return list<array{evidence: Evidence, title: string, when: string}> */
public function items(): array
{
    if (is_null($this->report)) {
        return [];
    }
    if (is_null($this->read) || $this->read[0] !== $this->report) {
        $this->read = [$this->report, $this->report->worthFollowing((int) config('interface.space_weather.section_most'), (int) config('interface.space_weather.section_hours'))];
    }

    return $this->read[1];
}

/**
 * The items in two columns, filled down the first and then the second.
 *
 * @return list<list<array{evidence: Evidence, title: string, when: string}>>
 */
public function columns(): array
{
    $items = $this->items();
    $half = (int) ceil(count($items) / 2);

    return count($items) < 2 ? [$items] : [array_slice($items, 0, $half), array_slice($items, $half)];
}

/** Following is for a key of the user's own; without one the rows still open. */
public function canFollow(): bool
{
    return app(Following::class)->enabled();
}

public function follows(Evidence $evidence): bool
{
    return app(Following::class)->follows($evidence);
}

public function toggle(string $id): void
{
    foreach ($this->items() as $item) {
        if ($item['evidence']->id === $id) {
            $following = app(Following::class);
            $following->follows($item['evidence']) ? $following->unfollow($item['evidence']) : $following->follow($item['evidence']);
        }
    }
}

public function open(string $id): void
{
    if (! is_null($this->onOpen)) {
        ($this->onOpen)($id);
    }
}

public function more(): void
{
    if (! is_null($this->onMore)) {
        ($this->onMore)();
    }
}
@endscript
