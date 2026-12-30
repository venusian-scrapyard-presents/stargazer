@template
<Overlay fill>
    <SgLayout>
        {{-- The hero, then a card and a section for each thing NASA's data has to say today. The page scrolls
             when there is more than the window holds. --}}
        <ScrollView fill spacing="24">
            <HeroCard :slide="$slides[0] ?? null" @open="openStory" />
            <SpaceWeatherCard :report="$weather" :failed="$weatherFailed" @open="openWeather" @retry="askWeather" />
            <SpaceWeatherSection :report="$weather" @open="openEvidence" @more="viewWeather" />
            <EarthSection :events="$events" :now="$this->earthNow()" @open="openEvent" @more="viewEarth" />
        </ScrollView>
    </SgLayout>

    {{-- Each open story is a drawer over the one before; back closes the top one --}}
    @foreach ($drawers->all() as $entry)
        <StoryDrawer :key="$entry['key']" fill
                     :story="$entry['story']" :related="$entry['related']" :zoom="$entry['zoom']" :visible="$entry['open']"
                     :appear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::inSeconds()]"
                     :disappear="[\Surface\Contracts\Toolkits\UI\TKTransition::MOVE_RIGHT, \App\Drawers\DrawerStack::outSeconds()]"
                     @close="closeStory" @open="openStory" @step="stepStory" @zoom="zoomTo" @like="like" @download="download"
                     @notes="writeNotes" @more="viewMore" />
    @endforeach

    {{-- The space weather briefing and the evidence opened from it, over the page --}}
    <SpaceWeatherTrail fill :trail="$trail" @close="closeEvidence" @open="openEvidence" />

    {{-- The natural events opened from the page, over it --}}
    <EarthDrawers fill :watching="$watching" @close="closeEvent" />
</Overlay>
@endtemplate

@script
use App\Apod\TellsStories;
use App\Drawers\DrawerStack;
use App\Earth\WatchesEarth;
use App\SpaceWeather\FollowsEvidence;

/** @var list<\App\Discover\HeroSlide> the hero's slides, prepared before the window opened */
public array $slides = [];

use TellsStories;
use FollowsEvidence;
use WatchesEarth;

public function __construct()
{
    $this->drawers = new DrawerStack();
    $this->trail = new DrawerStack();
    $this->watching = new DrawerStack();
}

public function mounted(): void
{
    parent::mounted();

    $this->loadWeather();
    $this->loadEarth();
}

public function viewWeather(): void
{
    $this->window()->setTitle((string) config('main.title'));
    $this->navigator()->go('/space-weather');
}

public function viewEarth(): void
{
    $this->window()->setTitle((string) config('main.title'));
    $this->navigator()->go('/earth');
}

public function viewMore(): void
{
    $this->window()->setTitle((string) config('main.title'));
    $this->navigator()->go('/apod');
}
@endscript
