@template
{{-- One piece of evidence as a door: what it is, when, and what happened in a line. Clicking it opens it. --}}
<Row fill="horizontal" spacing="12" padding="10 14" cornerRadius="8" align="start center" :background="sg_color('fill')"
     cursor="pointer" @click="open">
    <Column minSize="8 8" maxSize="8 8" cornerRadius="4" :background="sg_color($evidence->kind->colour())" />
    <Column spacing="2" fill="horizontal">
        <Row spacing="8" align="start center">
            <Label font="12 semibold" :color="sg_color('text')">{{ $evidence->kind->label() }}</Label>
            <Label font="12" :color="sg_color('text-tertiary')">{{ $this->when() }}</Label>
            <Spacer />
        </Row>
        <Label wrap font="13" :color="sg_color('text-secondary')">{{ $evidence->summary }}</Label>
    </Column>
    <Label font="17" :color="sg_color('text-tertiary')">›</Label>
</Row>
@endtemplate

@script
use Closure;
use DateTimeZone;
use App\Settings\Timezone;
use App\SpaceWeather\Evidence;

public Evidence $evidence;

/** Run with the evidence's id when the row is clicked. */
public ?Closure $onOpen = null;

public function when(): string
{
    return $this->evidence->at->setTimezone(new DateTimeZone(Timezone::current()))->format('D j M, H:i');
}

public function open(): void
{
    if (! is_null($this->onOpen)) {
        ($this->onOpen)($this->evidence->id);
    }
}
@endscript
