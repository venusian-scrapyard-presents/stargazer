@template
<Overlay fill>
    <SgLayout>
        {{-- The hero, then a card and a section for each thing NASA's data has to say today. The page scrolls
             when there is more than the window holds. --}}
        <ScrollView fill spacing="24">
            @if ($slides === [])
                {{-- The first run, with no hero on disk: covered until the first one comes --}}
                <Suspense key="hero-wait" :ready="false" label="Finding today's picture…" radius="0 0 14 14">
                    <HeroCard />
                </Suspense>
            @else
                <HeroCard key="hero" :slide="$slides[0]" @open="openStory" />
            @endif
            <SpaceWeatherCard :report="$weather" :failed="$weatherFailed" @open="openWeather" @retry="askWeather" />
            @if (! is_null($unexplained))
                <WorldCard key="world" :star="$unexplained" @open="openStar" />
            @endif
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

    <WorldBenches fill :benches="$benches" @close="closeStar" @measured="keep" />
</Overlay>
@endtemplate

@script
use App\Apod\ApodCatalog;
use App\Apod\TellsStories;
use App\Discover\Discover;
use App\Discover\DiscoverContent;
use App\Drawers\DrawerStack;
use App\Earth\WatchesEarth;
use App\Models\WorldMeasurement;
use App\Worlds\Star;
use App\Worlds\OpensStars;
use App\Worlds\Observatory;
use App\Worlds\Catalog\Candidates;
use App\SpaceWeather\FollowsEvidence;

/** @var list<\App\Discover\HeroSlide> the hero's slides: the newest there are as the page opens; empty when there are none yet */
public array $slides = [];

use TellsStories;
use FollowsEvidence;
use WatchesEarth;
use OpensStars;

/** A dip nobody has explained; null when there is none to show. */
public ?Star $unexplained = null;

public function __construct()
{
    $this->drawers = new DrawerStack();
    $this->trail = new DrawerStack();
    $this->watching = new DrawerStack();
    $this->benches = new DrawerStack();
}

public function mounted(): void
{
    parent::mounted();

    $this->loadHero();
    $this->loadWeather();
    $this->loadEarth();
    $this->unexplained = app(Observatory::class)->unexplained();
    // Once the page is on screen: NASA's list is brought up to date, and the star's light fetched.
    app('event-loop')->at(0.5, fn () => $this->loadWorlds());
}

private function loadWorlds(): void
{
    app(Candidates::class)->refresh(function (): void {
        $this->unexplain();
        $this->refresh();
    });
    app(Observatory::class)->warm();
    $this->readyBenches();
    $this->unexplain();
}

/** The card's star, and its light if it is not here. */
private function unexplain(): void
{
    $this->unexplained = app(Observatory::class)->unexplained();
    if (! is_null($this->unexplained)) {
        app(Observatory::class)->want($this->unexplained, then: fn () => $this->refresh());
    }
}

/** The user kept a measurement, or said what they think: the card has another star once the bench is closed. */
public function keep(WorldMeasurement $measurement): void
{
    $this->keepStar($measurement);
    $this->unexplain();
}

/**
 * Today's hero, in place of an older one once it is ready. When it does not come the older one
 * stays; with none, the hero's words stand on a plain card, or with no connection the offline
 * page takes over.
 */
private function loadHero(): void
{
    app(Discover::class)->load(function (?DiscoverContent $content): void {
        $this->unlessOffline(! is_null($content) || $this->slides !== [], '/', function () use ($content): void {
            $slides = $content?->slides ?? ($this->slides === [] ? DiscoverContent::of(ApodCatalog::make())->slides : $this->slides);
            if ($slides != $this->slides) {
                $this->slides = $slides;
                $this->refresh();
            }
        });
    });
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
