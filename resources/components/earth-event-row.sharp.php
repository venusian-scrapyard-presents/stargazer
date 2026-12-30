@template
{{-- One natural event as a door: its kind's mark, its name, and what was last reported of it. Clicking it opens it. --}}
<Row fill="horizontal" spacing="12" padding="10 14" cornerRadius="8" align="start center" :background="sg_color($lit ? 'highlight' : 'fill')"
     cursor="pointer" @click="open">
    <Column minSize="8 8" maxSize="8 8" cornerRadius="4" :background="sg_color($event->kind->colour())" />
    <Column spacing="2" fill="horizontal">
        <Row spacing="8" align="start center">
            <Label font="12 semibold" :color="sg_color('text')">{{ $event->kind->label() }}</Label>
            <Label font="12" :color="sg_color('text-tertiary')">{{ $event->latest()->where() }}</Label>
            <Spacer />
        </Row>
        <Label font="13" :color="sg_color('text')" truncate>{{ $event->title }}</Label>
        <Label font="12" :color="sg_color('text-secondary')" truncate>{{ ucfirst($event->summary($now)) }}</Label>
    </Column>
    <Label font="17" :color="sg_color('text-tertiary')">›</Label>
</Row>
@endtemplate

@script
use Closure;
use DateTimeImmutable;
use App\Earth\Event;

public Event $event;

/** The moment "now" is: what "3 hours ago" is counted from. */
public DateTimeImmutable $now;

/** It is the event the disc has a ring on. */
public bool $lit = false;

/** Run with the event's id when the row is clicked. */
public ?Closure $onOpen = null;

public function open(): void
{
    if (! is_null($this->onOpen)) {
        ($this->onOpen)($this->event->id);
    }
}
@endscript
