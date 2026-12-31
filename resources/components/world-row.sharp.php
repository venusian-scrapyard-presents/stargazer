@template
{{-- A star as a door: its name, what is said of it or what the user measured, and a few days of its light --}}
<Row fill="horizontal" spacing="14" padding="10 14" cornerRadius="8" align="start center" :background="sg_color('fill')"
     cursor="pointer" @click="open">
    <Column minSize="10 10" maxSize="10 10" cornerRadius="5" :background="sg_color($this->dot())" />
    <Column spacing="2" fill="horizontal">
        <Row spacing="8" align="start center">
            <Label font="13 semibold" :color="sg_color('text')">{{ $mine && $star->known() ? $star->name.' b' : $star->name }}</Label>
            <Label font="12" :color="sg_color('text-tertiary')">{{ $this->aside() }}</Label>
            <Spacer />
        </Row>
        <Label wrap font="13" :color="sg_color('text-secondary')">{{ $this->words() }}</Label>
    </Column>
    @if ($light && $this->state() !== \App\Worlds\LightState::HELD)
        <Label key="no-light" font="12" :color="sg_color('text-tertiary')">{{ $this->lightWords() }}</Label>
    @elseif ($light && ! $this->sheet()->refused())
        <Canvas key="light" name="light" :surface="$this->sheet()->surface" minSize="220 36" maxSize="220 36" @attached="attached" />
    @endif
    <Label font="17" :color="sg_color('text-tertiary')">›</Label>
</Row>
@endtemplate

@script
use Closure;
use App\Worlds\Star;
use App\Worlds\Words;
use App\Worlds\Outcome;
use App\Drawing\Sheet;
use App\Worlds\Drawings;
use App\Worlds\LightState;
use App\Worlds\Observatory;
use App\Models\WorldMeasurement;

public Star $star;

/** What the user measured of it; null before they have. */
public ?WorldMeasurement $measured = null;

/** A few days of its light are drawn in the row. */
public bool $light = false;

/** The row is in the user's own planets. */
public bool $mine = false;

/** Run with the star's id when the row is clicked. */
public ?Closure $onOpen = null;

private ?Sheet $sheet = null;

/** The drawing, made when it is first asked for: rows on screen at once each have a painter of their own. */
public function sheet(): Sheet
{
    if (is_null($this->sheet)) {
        $this->sheet = new Sheet("worlds.row.{$this->star->id}", aside: true);
        $this->sheet->show(fn (float $width, float $height) => Drawings::glimpse(app(Observatory::class)->light($this->star), $this->star->daysShown / 2, $width, $height));
    }

    return $this->sheet;
}

public function attached(int $width, int $height, float $scale): void
{
    $this->sheet()->attached();
}

public function state(): LightState
{
    return app(Observatory::class)->state($this->star);
}

/** Why the row has no light in it. */
public function lightWords(): string
{
    return match ($this->state()) {
        LightState::FAILED => 'Its light did not come. Open it to try again',
        LightState::NONE => 'No light that can be read',
        default => 'Fetching its light…',
    };
}

public function dot(): string
{
    return match (true) {
        ! is_null($this->measured) && ($this->star->settled() || ! is_null($this->measured->opinion)) => 'calm',
        $this->star->settled() => 'separator',
        default => 'caution',
    };
}

public function aside(): string
{
    return match (true) {
        ! $this->mine => $this->star->away(),
        ! $this->star->settled() => 'Not settled',
        // What it was settled as is a secret until the user has said what they think.
        ! $this->star->known() && is_null($this->measured->opinion) => 'Say what you think it is',
        $this->star->published->outcome === Outcome::PLANET => 'Published: '.Words::earths($this->star->published->size).' Earths',
        default => 'A false alarm',
    };
}

public function words(): string
{
    if (is_null($this->measured)) {
        return $this->star->settled() || $this->light ? $this->star->note : 'First estimate: '.Words::earths($this->star->published->size).' Earths across, every '.Words::every($this->star->published->hours);
    }

    $opinion = $this->measured->opinion;
    $agrees = is_null($opinion) || ! $this->star->settled() ? null : $opinion->agrees($this->star->published->outcome);

    return implode(' ', array_filter([
        'You measured '.Words::range($this->measured->allowed()).' across, every '.Words::every($this->measured->days * 24).'.',
        $opinion?->said(),
        is_null($agrees) ? null : ($agrees ? 'Astronomers agree.' : 'Astronomers found otherwise.'),
    ]));
}

public function open(): void
{
    if (! is_null($this->onOpen)) {
        ($this->onOpen)($this->star->id);
    }
}
@endscript
