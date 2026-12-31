@template
{{-- The star being measured, over the page it was opened from --}}
<Overlay fill :visible="$benches->all() !== []">
    @foreach ($benches->all() as $entry)
        <WorldBench :key="'bench-'.$entry['key']" fill :star="$entry['star']" :kept="$entry['kept']" :visible="$entry['open']"
                    :appear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::inSeconds()]"
                    :disappear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::outSeconds()]"
                    @close="close" @measured="measured" />
    @endforeach
</Overlay>
@endtemplate

@script
use Closure;
use App\Drawers\DrawerStack;
use App\Models\WorldMeasurement;

public DrawerStack $benches;

/** Run when the bench's back or Done is clicked. */
public ?Closure $onClose = null;

/** Run with the measurement when the user keeps one or says what they think. */
public ?Closure $onMeasured = null;

public function close(): void
{
    if (! is_null($this->onClose)) {
        ($this->onClose)();
    }
}

public function measured(WorldMeasurement $measurement): void
{
    if (! is_null($this->onMeasured)) {
        ($this->onMeasured)($measurement);
    }
}
@endscript
