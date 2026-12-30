@template
{{-- The trail of space weather drawers over a page: the briefing, or a piece of evidence, and over it each piece
     of evidence opened from the one before. Back closes the one on top. --}}
<Overlay fill :visible="$trail->all() !== []">
    @foreach ($trail->all() as $index => $entry)
        @if ($entry['kind'] === 'briefing')
            <SpaceWeatherDrawer :key="'drawer-'.$entry['key']" fill :report="$entry['report']" :visible="$entry['open']"
                                :appear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::inSeconds()]"
                                :disappear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::outSeconds()]"
                                @close="close" @open="open" />
        @else
            <EvidenceDrawer :key="'drawer-'.$entry['key']" fill :evidence="$entry['evidence']" :catalog="$entry['report']->catalog"
                            :now="$entry['report']->at" :depth="$index" :visible="$entry['open']"
                            :appear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::inSeconds()]"
                            :disappear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::outSeconds()]"
                            @close="close" @open="open" />
        @endif
    @endforeach
</Overlay>
@endtemplate

@script
use Closure;
use App\Drawers\DrawerStack;

public DrawerStack $trail;

/** Run when a drawer's back is clicked. */
public ?Closure $onClose = null;

/** Run with a record's id when one of its doors is clicked. */
public ?Closure $onOpen = null;

public function close(): void
{
    if (! is_null($this->onClose)) {
        ($this->onClose)();
    }
}

public function open(string $id): void
{
    if (! is_null($this->onOpen)) {
        ($this->onOpen)($id);
    }
}
@endscript
