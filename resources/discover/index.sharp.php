@template
<Overlay fill>
    <SgLayout>
        <Column spacing="24">
            <HeroCard :slide="$slides[0] ?? null" @open="openStory" />
        </Column>
    </SgLayout>

    {{-- Each open story is a drawer over the one before; back closes the top one --}}
    @foreach ($drawers->all() as $entry)
        <StoryDrawer :key="$entry['key']" fill
                     :story="$entry['story']" :related="$entry['related']" :zoom="$entry['zoom']" :visible="$entry['open']"
                     :appear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::IN_SECONDS]"
                     :disappear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::OUT_SECONDS]"
                     @close="closeStory" @open="openStory" @step="stepStory" @zoom="zoomTo" @like="like" @download="download"
                     @notes="writeNotes" @more="viewMore" />
    @endforeach
</Overlay>
@endtemplate

@script
use App\Apod\TellsStories;
use App\Drawers\DrawerStack;

/** @var list<\App\Discover\HeroSlide> the hero's slides, prepared before the window opened */
public array $slides = [];

use TellsStories;

public function __construct()
{
    $this->drawers = new DrawerStack();
}

public function viewMore(): void
{
    $this->window()->setTitle((string) config('main.title'));
    $this->navigator()->go('/apod');
}
@endscript
