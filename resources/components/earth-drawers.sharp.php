@template
{{-- The drawers of natural events over a page, each opened over the one before. Back closes the one on top. --}}
<Overlay fill :visible="$watching->all() !== []">
    @foreach ($watching->all() as $index => $entry)
        <EarthEventDrawer :key="'event-'.$entry['key']" fill :event="$entry['event']" :now="$entry['now']" :depth="$index" :visible="$entry['open']"
                          :appear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::inSeconds()]"
                          :disappear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::outSeconds()]"
                          @close="close" />
    @endforeach
</Overlay>
@endtemplate

@script
use Closure;
use App\Drawers\DrawerStack;

public DrawerStack $watching;

/** Run when a drawer's back is clicked. */
public ?Closure $onClose = null;

public function close(): void
{
    if (! is_null($this->onClose)) {
        ($this->onClose)();
    }
}
@endscript
