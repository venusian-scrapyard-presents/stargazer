@template
{{-- What is happening on Earth right now, in two columns: each event with its kind's mark, its name and what
     was last reported of it. A row opens the event; See All opens the Earth page. With nothing under way, or
     before EONET has answered, there is no section. --}}
<Column fill="horizontal" spacing="12" :visible="$this->items() !== []">
    <Divider />
    <Row fill="horizontal" align="start center">
        <Label font="20 semibold" :color="sg_color('text')">On Earth Now</Label>
        <Spacer />
        <Button style="link" font="13" @click="more">See All</Button>
    </Row>

    <Row fill="horizontal" spacing="24" align="start start" homogeneous>
        @foreach ($this->columns() as $side => $column)
            <Column :key="'column-'.$side" fill="horizontal" spacing="0">
                @foreach ($column as $index => $event)
                    @if ($index > 0)
                        <Column :key="'line-'.$event->id" fill="horizontal" minSize="0 1" maxSize="0 1" margin="0 0 0 52" :background="sg_color('separator')" />
                    @endif
                    <Row :key="$event->id" fill="horizontal" spacing="12" padding="10 0" align="start center" cursor="pointer" @click="fn () => $this->open($event->id)">
                        <Overlay minSize="40 40" maxSize="40 40" cornerRadius="9" :background="sg_color('fill-strong')">
                            <Column minSize="12 12" maxSize="12 12" cornerRadius="6" align="center center" :background="sg_color($event->kind->colour())" />
                        </Overlay>
                        <Column spacing="2" fill="horizontal">
                            <Label font="14 semibold" :color="sg_color('text')" truncate>{{ $event->title }}</Label>
                            <Label font="12" :color="sg_color('text-secondary')" truncate>{{ $event->kind->label().' · '.$event->summary($now) }}</Label>
                        </Column>
                    </Row>
                @endforeach
            </Column>
        @endforeach
    </Row>
</Column>
@endtemplate

@script
use Closure;
use DateTimeImmutable;

/** @var ?list<\App\Earth\Event> the events, the ones worth seeing first; null while EONET is being asked */
public ?array $events = null;

/** The moment "now" is: what "3 hours ago" is counted from. */
public ?DateTimeImmutable $now = null;

/** Run with an event's id when its row is clicked. */
public ?Closure $onOpen = null;

/** Run when See All is clicked. */
public ?Closure $onMore = null;

/** @return list<\App\Earth\Event> the first few events */
public function items(): array
{
    return array_slice($this->events ?? [], 0, (int) config('earth.section_most'));
}

/**
 * The items in two columns, filled down the first and then the second.
 *
 * @return list<list<\App\Earth\Event>>
 */
public function columns(): array
{
    $items = $this->items();
    $half = (int) ceil(count($items) / 2);

    return count($items) < 2 ? [$items] : [array_slice($items, 0, $half), array_slice($items, $half)];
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
