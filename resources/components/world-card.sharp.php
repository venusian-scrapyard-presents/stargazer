@template
{{-- A dip nobody has explained, in a card like the Sun's over it, the other way
     round: its light first, then the words. The whole card opens its star. --}}
<Row fill="horizontal" cornerRadius="14" clip :background="sg_color('card')" :minSize="[0, $this->height()]" cursor="pointer" @click="open">
    @if (! $sheet->refused() && ! $this->without())
        <Column :minSize="[$this->lightWidth(), 0]" :maxSize="[$this->lightWidth(), 0]" fill="vertical">
            <Suspense key="light" :ready="$this->held() && $sheet->shown()" label="Fetching its light…">
                @if ($this->held())
                    <Canvas :key="'light-'.$star->id" name="light" :surface="$this->surface()" fill="horizontal" :minSize="[0, $this->height()]" :maxSize="[0, $this->height()]" @attached="attached" />
                @else
                    <Column key="room" fill="horizontal" :minSize="[0, $this->height()]" />
                @endif
            </Suspense>
        </Column>
    @endif
    <Column spacing="8" padding="20 24" fill>
        <Row spacing="10" align="start center">
            <Label font="11 semibold" :color="sg_color('text-secondary')">OTHER WORLDS</Label>
            <Column padding="2 8" cornerRadius="8" :background="sg_color('caution')">
                <Label font="10 semibold" :color="sg_color('on-picture')">UNSOLVED</Label>
            </Column>
            <Spacer />
        </Row>
        <Label wrap font="20 semibold" :color="sg_color('text')">{{ $this->headline() }}</Label>
        <Label wrap font="13" :color="sg_color('text-secondary')">TESS recorded its light. What do you make of it?</Label>
        <Row spacing="18" margin="6 0 0" align="start center">
            <Label font="12" :color="sg_color('text-secondary')">{{ $star->away() }}</Label>
            <Label font="12" :color="sg_color('text-secondary')" :visible="$this->updated() !== ''">{{ $this->updated() }}</Label>
            <Spacer />
        </Row>
    </Column>
</Row>
@endtemplate

@script
use Closure;
use DateTimeImmutable;
use App\Worlds\Star;
use App\Drawing\Sheet;
use App\Worlds\Drawings;
use App\Worlds\LightState;
use App\Worlds\Observatory;
use Surface\Contracts\Drawing\DrawingSurface;

public Star $star;

/** Run with the star's id when the card is clicked. */
public ?Closure $onOpen = null;

public Sheet $sheet;

/** The star whose light is drawn. */
private ?string $drawnFor = null;

public function __construct()
{
    $this->sheet = new Sheet('worlds.card');
    $this->sheet->onSettled(fn () => $this->refresh());
}

public function headline(): string
{
    return "Something keeps dimming {$this->star->name}. Nobody has settled what.";
}

/** "Updated December 11", where the archive says when. */
public function updated(): string
{
    $updated = $this->star->published->updated;

    return is_null($updated) ? '' : 'Updated '.(new DateTimeImmutable($updated))->format('F j');
}

/** As high as the Sun's card, with its drawing as wide. */
public function height(): int
{
    return (int) config('interface.space_weather.card_height');
}

public function lightWidth(): int
{
    return (int) config('interface.space_weather.card_map_width');
}

public function held(): bool
{
    return app(Observatory::class)->state($this->star) === LightState::HELD;
}

/** Its light did not come: the card goes without, and the star tries again when it is opened. */
public function without(): bool
{
    return in_array(app(Observatory::class)->state($this->star), [LightState::FAILED, LightState::NONE], true);
}

public function attached(int $width, int $height, float $scale): void
{
    $this->sheet->attached();
}

public function surface(): DrawingSurface
{
    if ($this->drawnFor !== $this->star->id) {
        $this->drawnFor = $this->star->id;
        $light = app(Observatory::class)->light($this->star);
        $this->sheet->show(fn (float $width, float $height) => Drawings::glimpse($light, $this->star->daysShown, $width, $height, 30.0, 90.0));
    }

    return $this->sheet->surface;
}

public function open(): void
{
    if (! is_null($this->onOpen)) {
        ($this->onOpen)($this->star->id);
    }
}
@endscript
