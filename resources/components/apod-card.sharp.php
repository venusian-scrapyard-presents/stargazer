@template
<Column spacing="6" fill="horizontal" cursor="pointer" @click="open">
    <Picture :src="$day?->image" height="214" radius="2">
        @if ($day)
            <MediaBadge :kind="$day->kind" align="end start" margin="12" />
        @endif
    </Picture>
    @if ($day)
        <Label font="11 semibold" :color="sg_color('text-secondary')">{{ strtoupper($day->dateline) }}</Label>
        <Label wrap font="20" :color="sg_color('text')">{{ $day->title }}</Label>
        <Label wrap font="16" :color="sg_color('text-secondary')">{{ $day->firstSentence() }}</Label>
    @endif
</Column>
@endtemplate

@script
use Closure;
use App\Apod\StoryDay;

/** The day the card shows; null while it is on its way (the card is a placeholder). */
public ?StoryDay $day = null;

/** Run with the day's date (Y-m-d) when the card is clicked. */
public ?Closure $onOpen = null;

public function open(): void
{
    if (! is_null($this->onOpen) && ! is_null($this->day)) {
        ($this->onOpen)($this->day->date);
    }
}
@endscript
