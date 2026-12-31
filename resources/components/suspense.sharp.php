@template
{{-- What is inside is laid out and working from the start, under a cover. The cover stays until the promise
     is kept ($ready), then fades away. A spinner and a line of words come up on the cover only once the wait
     has lasted long enough to notice, so content that is ready at once never flashes them.
     The content sets the size; the cover takes it, with the spinner in its middle. --}}
<Overlay fill="horizontal">
    <Column key="content" fill>
        <Children />
    </Column>
    <Overlay key="cover" fill :cornerRadius="$radius" :background="$background ?? sg_color('card')"
             :visible="! $ready" disappear="fade 0.25">
        <Row spacing="12" align="center center" :visible="$this->noticed()" appear="fade 0.2">
            <Spinner />
            <Label font="15" :color="sg_color('text-secondary')">{{ $label }}</Label>
        </Row>
    </Overlay>
</Overlay>
@endtemplate

@script
use Surface\NutsAndBolts\Color;

/** The promise is kept: what is inside can be seen. */
public bool $ready = false;

/** What the cover says while it waits. */
public string $label = 'Loading…';

/** The cover's colour; the card colour when none is given. */
public ?Color $background = null;

/** The cover's corner radii, as the content's own: one number, or one to four in CSS order. */
public int|string $radius = 0;

/** The wait has lasted long enough to say so. */
public bool $late = false;

private bool $timing = false;

/** Whether the spinner and the words show. The first time it is asked while waiting, the clock starts. */
public function noticed(): bool
{
    if (! $this->ready && ! $this->timing) {
        $this->timing = true;
        app('event-loop')->at((float) config('interface.suspense.notice_seconds'), function (): void {
            if (! $this->ready) {
                $this->late = true;
                $this->refresh();
            }
        });
    }
    if ($this->ready) {
        [$this->timing, $this->late] = [false, false];
    }

    return $this->late && ! $this->ready;
}
@endscript
