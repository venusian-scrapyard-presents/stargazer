@template
{{-- A planet crossing its star, over the light it was measured in: played round and round while the page is in front --}}
<Column fill="horizontal" spacing="8">
    @if (! $sheet->refused())
        <Suspense key="crossing" :ready="$sheet->shown()" label="Drawing a crossing…" :background="sg_color('media')">
            <Canvas name="crossing" :surface="$this->surface()" fill="horizontal" minSize="0 250" maxSize="0 250" @attached="attached" />
        </Suspense>
        <Label key="caption" wrap font="12" :color="sg_color('text-tertiary')">{{ $this->caption() }}</Label>
    @endif
</Column>
@endtemplate

@script
use DateTimeImmutable;
use App\Worlds\Star;
use App\Worlds\Words;
use App\Worlds\Shadow;
use App\Drawing\Sheet;
use App\Worlds\Drawings;
use App\Worlds\Settlement;
use App\Worlds\Observatory;
use Surface\Contracts\Drawing\DrawingSurface;
use Voyager\Contracts\IOPools\LoopResources\Timer;

public Star $star;

/** What the star was settled as, beside what the user made of it: the shape they made is drawn over its light. */
public ?Settlement $settled = null;

/** Something is over the page: the planet waits where it is. */
public bool $still = false;

public Sheet $sheet;

/** Hours from the middle of the crossing. */
private float $at = -0.4;

/** The star that is drawn. */
private ?string $pictured = null;

private ?Timer $player = null;

public function __construct()
{
    $this->sheet = new Sheet('worlds.opening', aside: true);
    $this->sheet->onSettled(fn () => $this->refresh());
}

public function attached(int $width, int $height, float $scale): void
{
    $this->sheet->attached();
    $this->player ??= app('event-loop')->every(1 / 30, fn () => $this->advance(), 'worlds.opening.'.spl_object_id($this));
}

public function surface(): DrawingSurface
{
    $light = app(Observatory::class)->light($this->star);
    if ($this->pictured !== $this->star->id && ! is_null($light)) {
        $this->pictured = $this->star->id;
        $this->at = -0.4;
        $shadow = $this->settled?->shadow() ?? Shadow::published($this->star);
        $dots = $light->fold($shadow->days, $this->settled?->kept->start ?? $light->start, $this->star->windowHours);
        $outcome = $this->settled?->star->published->outcome;
        $this->sheet->show(fn (float $width, float $height) => Drawings::opening($shadow, $dots, $this->at, $width, $height, $outcome));
    }

    return $this->sheet->surface;
}

public function caption(): string
{
    if (! is_null($this->settled)) {
        return 'White is the light TESS recorded. Amber is the shape you made.';
    }
    $published = $this->star->published;
    if (is_null($published->updated)) {
        return "A planet passes in front of {$this->star->name}, and the star dims. The white dots are what the TESS telescope recorded.";
    }

    return "The latest unsettled dip astronomers updated: {$this->star->name}, on ".(new DateTimeImmutable($published->updated))->format('j F').'. Drawn from a first estimate of '.Words::earths($published->size).' Earths, over the light TESS recorded.';
}

private function advance(): void
{
    if ($this->sheet->gone()) {
        $this->player?->cancel();
        $this->player = null;

        return;
    }
    if ($this->still) {
        return;
    }

    $window = $this->star->windowHours;
    $this->at = $this->at > $window ? -$window : $this->at + $window / 170;
    $this->sheet->redraw();
}
@endscript
