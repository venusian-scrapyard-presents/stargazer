@template
{{-- A rounded gray button with its label in the toolkit's own text color, and an icon after it when given --}}
<Button style="borderless" :symbol="$symbol" iconPosition="trailing" padding="0 16"
        :background="sg_color('placeholder')" cornerRadius="6" minSize="160 36" font="13 semibold"
        @click="click">{{ $label }}</Button>
@endtemplate

@script
use Closure;

public string $label = '';

/** The toolkit's own icon name, shown after the label; null for none. */
public ?string $symbol = null;

/** Run when the button is clicked. */
public ?Closure $onClick = null;

public function click(): void
{
    if (! is_null($this->onClick)) {
        ($this->onClick)();
    }
}
@endscript
