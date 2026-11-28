@template
{{-- A drawer over a page: back at the top left, the toast at the right, and under them a column 780 points wide that scrolls --}}
<Column fill background="#1C1C1C">
    <Row padding="12" spacing="12">
        <Button font="17" @click="close">‹</Button>
        <Spacer />
        <Toast />
    </Row>

    <ScrollView fill padding="0 20" @resized="resized">
        <Column fill="horizontal" align="center" maxSize="780 0" :spacing="$spacing" padding="8 0 48">
            <Children />
        </Column>
    </ScrollView>
</Column>
@endtemplate

@script
use Closure;

/** Points between one part of the drawer and the next. */
public int $spacing = 32;

/** Run when the back button is clicked. */
public ?Closure $onClose = null;

/** Run with the scrolling area's width and height in points, as it is laid out at a new size. */
public ?Closure $onResized = null;

public function close(): void
{
    if (! is_null($this->onClose)) {
        ($this->onClose)();
    }
}

public function resized(int $width, int $height): void
{
    if (! is_null($this->onResized)) {
        ($this->onResized)($width, $height);
    }
}
@endscript
