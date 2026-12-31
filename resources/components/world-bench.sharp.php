@template
{{-- A star being measured, in three steps: find how often it dims, shape the planet that would dim it so, and
     compare. Nothing here waits: the beat and the sizes are worked out by a worker, and only the part that
     needs an answer is covered until it has it. It slides in from beyond the window's edge, and is laid out
     part by part as it does, so no frame has the whole of it to lay out. --}}
<Drawer fill :spacing="$this->begin()" @close="close">
    @if ($parts > 0)
    <Row key="head" spacing="10" align="start center">
        <Column minSize="10 10" maxSize="10 10" cornerRadius="5" :background="\Surface\NutsAndBolts\Color::hex($star->color)" />
        <Label font="11 semibold" :color="sg_color('text-secondary')">{{ strtoupper($star->name) }}</Label>
        <Label font="11" :color="sg_color('text-tertiary')">{{ $star->away() }}</Label>
        <Spacer />
        @foreach (['1 Find the beat', '2 Shape the planet', '3 Compare'] as $i => $name)
            <Label :key="'step-'.$i" :font="$step === $i + 1 ? '12 semibold' : '12'" :color="sg_color($step === $i + 1 ? 'text' : ($step > $i + 1 ? 'calm' : 'text-tertiary'))">{{ $name }}</Label>
        @endforeach
    </Row>
    <Column key="title" spacing="6">
        <Label wrap font="24 semibold" :color="sg_color('text')">{{ $this->headline() }}</Label>
        <Label wrap font="14" :color="sg_color('text-secondary')">{{ $this->detail() }}</Label>
    </Column>
    @endif

    @if ($parts < 2)
        <Spacer key="coming-in" />
    @elseif ($step === 1)
        {{-- The light, to be marked: all but it is here from the start --}}
        @if (is_null($this->light()))
            @if ($this->state() === \App\Worlds\LightState::COMING)
                <Suspense key="coming" :ready="false" label="Collecting the star's light…" :background="sg_color('media')">
                    <Column fill="horizontal" minSize="0 280" />
                </Suspense>
            @else
                <Row key="no-light" fill="horizontal" spacing="12" padding="20 24" cornerRadius="14" align="start center" :background="sg_color('card')">
                    <Label wrap font="15" :color="sg_color('text')">{{ $this->state() === \App\Worlds\LightState::NONE ? 'TESS has no light of this star that Stargazer can read.' : 'The star\'s light did not come.' }}</Label>
                    <Spacer />
                    <Button :visible="$this->state() !== \App\Worlds\LightState::NONE" @click="collect">Try Again</Button>
                </Row>
            @endif
        @else
        <Suspense key="strip" :ready="$strip->shown() || $strip->refused()" label="Reading the star's light…" :background="sg_color('media')">
            <Canvas name="strip" :surface="$strip->surface" fill="horizontal" minSize="0 280" maxSize="0 280" cursor="pointer"
                    @attached="stripAttached" @resized="stripSized" @press="mark" />
        </Suspense>
        <Row key="pan" spacing="12" align="start center" :visible="$parts > 2">
            <Label font="13" :color="sg_color('text')" minSize="104 0">{{ $this->daysShown() }}</Label>
            <Slider fill="horizontal" :min="0" :max="$this->lastDay()" :value="$from" @change="pan" />
            <Button @click="showMe">Show Me</Button>
            <Button :enabled="$marks !== []" @click="clearMarks">Clear</Button>
        </Row>
        @if (count($marks) === 2 && (is_null($beat) || $beat->holds))
            <Label key="fold-title" font="20 semibold" :color="sg_color('text')">Every crossing, laid on top of each other</Label>
            <Suspense key="fold-early" :ready="! is_null($beat) && ($fold->shown() || $fold->refused())" label="Checking every dip…" :background="sg_color('media')">
                @if (is_null($beat))
                    <Column key="waiting" fill="horizontal" minSize="0 180" :background="sg_color('media')" />
                @else
                    <Canvas key="fold" name="fold" :surface="$fold->surface" fill="horizontal" minSize="0 180" maxSize="0 180" @attached="foldAttached" />
                @endif
            </Suspense>
            <Row key="on">
                <Spacer />
                <Button role="default" :enabled="! is_null($beat)" @click="shape">Shape the Planet</Button>
            </Row>
        @endif
        @endif
    @elseif ($step === 2)
        {{-- The planet, to be shaped, beside it crossing its star --}}
        <Row key="bench" fill="horizontal" spacing="28" align="start start">
            <Column spacing="7" fill="horizontal">
                <Row spacing="8" align="start center">
                    <Label font="12 semibold" :color="sg_color('text-secondary')">Planet's size</Label>
                    <Spacer />
                    <Label font="12" :color="sg_color('text')">{{ $this->sizeWords() }}</Label>
                </Row>
                <Slider key="size" fill="horizontal" :min="$star->sizes[0]" :max="$star->sizes[1]" :value="$size" @change="fn (float $to) => $this->set($to, $this->path)" />
                <Row spacing="8" align="start center">
                    <Label font="12 semibold" :color="sg_color('text-secondary')">Where it crosses</Label>
                    <Spacer />
                    <Label font="12" :color="sg_color('text')">{{ ucfirst(\App\Worlds\Words::place($path)) }}</Label>
                </Row>
                <Slider key="path" fill="horizontal" :min="0" :max="1.3" :value="$path" @change="fn (float $to) => $this->set($this->size, $to)" />
                <Label wrap font="12" :color="sg_color('text-secondary')">{{ $this->speedWords() }}</Label>
                <Row spacing="10" align="start start" margin="8 0 0">
                    <Column minSize="10 10" maxSize="10 10" cornerRadius="5" margin="4 0 0" :background="sg_color($this->verdict()->color())" />
                    <Column spacing="1" fill="horizontal">
                        <Label font="13 semibold" :color="sg_color('text')">{{ $this->verdict()->headline() }}</Label>
                        <Label wrap font="12" :color="sg_color('text-secondary')">{{ $this->verdict()->advice($star->known()) }}</Label>
                    </Column>
                </Row>
                <Spacer />
            </Column>
            <Column minSize="400 0" maxSize="400 0" spacing="8">
                <Canvas name="scene" :surface="$scene->surface" fill="horizontal" minSize="0 200" maxSize="0 200" cursor="pointer"
                        @attached="sceneAttached" @press="grab" @move="drag" @release="drop" />
                <Row spacing="12" align="start center">
                    <Button label="" style="borderless" :color="sg_color('text')" @click="toggle"
                            :symbol="sg_icon($playing ? 'pause' : 'play')" :icon="sg_icon_file($playing ? 'pause' : 'play')" />
                    <Label font="13 semibold" :color="sg_color('text')" minSize="96 0">{{ $this->clock() }}</Label>
                    <Slider fill="horizontal" :min="-$star->windowHours" :max="$star->windowHours" :value="$at" @change="scrub" />
                </Row>
            </Column>
        </Row>
        @if ($parts > 2)
        <Row key="light-title" spacing="8" align="start center">
            <Label font="20 semibold" :color="sg_color('text')">The star's light</Label>
            <Spacer />
            <Column minSize="10 10" maxSize="10 10" cornerRadius="5" :background="sg_color('on-picture')" />
            <Label font="12" :color="sg_color('text-secondary')">Measured by TESS</Label>
            <Column minSize="10 10" maxSize="10 10" cornerRadius="5" :background="sg_color('caution')" />
            <Label font="12" :color="sg_color('text-secondary')">Your planet</Label>
        </Row>
        <Canvas key="fold" name="fold" :surface="$fold->surface" fill="horizontal" minSize="0 180" maxSize="0 180" @attached="foldAttached" />
        <Row key="on" spacing="12" align="start center">
            <Button @click="again">Find the Beat Again</Button>
            <Spacer />
            @if (is_null($sizes))
                <Label key="weighing" font="12" :color="sg_color('text-tertiary')">{{ $unanswered ? 'This light could not be worked on.' : 'Working out every size this light allows…' }}</Label>
            @endif
            <Button role="default" :enabled="$this->fits()" @click="keep">Keep My Measurement</Button>
        </Row>
        @endif
    @else
        <Canvas key="fold" name="fold" :surface="$fold->surface" fill="horizontal" minSize="0 180" maxSize="0 180" @attached="foldAttached" />
        @if ($parts > 2)
        <Label key="sizes-title" font="20 semibold" :color="sg_color('text')">Every size this light allows</Label>
        <Canvas key="sizes" name="sizes" :surface="$scale->surface" fill="horizontal" minSize="0 100" maxSize="0 100" @attached="scaleAttached" />
        @endif
        @if ($parts > 3)
        <Column key="table" spacing="0">
            @foreach ($this->compared() as $i => $line)
                <Row :key="'line-'.$i" spacing="12" padding="8 0" align="start center">
                    <Label font="13" :color="sg_color($i === 0 ? 'text-tertiary' : 'text')" fill="horizontal">{{ $line[0] }}</Label>
                    <Label font="13 semibold" :color="sg_color($i === 0 ? 'text-tertiary' : 'text')" minSize="200 0" textAlign="right">{{ $line[1] }}</Label>
                    <Label font="13" :color="sg_color($i === 0 ? 'text-tertiary' : 'text-secondary')" minSize="200 0" textAlign="right">{{ $line[2] }}</Label>
                </Row>
                <Divider :key="'rule-'.$i" />
            @endforeach
        </Column>
        @if (! $star->known() && is_null($kept?->opinion))
            <Row key="opinion" spacing="10" align="start center">
                <Label font="13 semibold" :color="sg_color('text')">What do you think it is?</Label>
                @foreach (\App\Worlds\Opinion::cases() as $opinion)
                    <Button :key="$opinion->value" @click="fn () => $this->think($opinion)">{{ $opinion->label() }}</Button>
                @endforeach
                <Spacer />
            </Row>
        @endif
        <Row key="on" spacing="12" align="start center">
            <Button @click="reshape">Change My Planet</Button>
            <Spacer />
            <Button role="default" @click="close">Done</Button>
        </Row>
        @endif
    @endif
</Drawer>
@endtemplate

@script
use Closure;
use App\Worlds\Beat;
use App\Worlds\Star;
use App\Worlds\Light;
use App\Worlds\Sizes;
use App\Worlds\Words;
use App\Worlds\Shadow;
use App\Worlds\Opinion;
use App\Worlds\Outcome;
use App\Worlds\LightState;
use App\Worlds\Verdict;
use App\Drawing\Sheet;
use App\Worlds\Drawings;
use App\Worlds\Observatory;
use App\Models\WorldMeasurement;
use Surface\Contracts\Input\PointerButton;
use Voyager\Contracts\IOPools\LoopResources\Timer;

public Star $star;

/** What the user measured of it before; the bench then opens on the comparison. */
public ?WorldMeasurement $kept = null;

/** Run when the back button is clicked, or Done. */
public ?Closure $onClose = null;

/** Run with the measurement when the user keeps one or says what they think. */
public ?Closure $onMeasured = null;

/** 1 the beat, 2 the planet, 3 the comparison. */
public int $step = 1;

/** How many of its parts are laid out: all of them, a few frames after it opens. */
public int $parts = 0;

/** The first day of light shown. */
public float $from = 0.0;

/** @var list<float> the dips marked, in days of the star's light */
public array $marks = [];

/** What the marks mean; null until a worker has found it. */
public ?Beat $beat = null;

/** Every size the light allows; null until a worker has worked it out. */
public ?Sizes $sizes = null;

/** The worker's answer did not come. */
public bool $unanswered = false;

/** The planet as the user has it: its size in Earths, and its path. */
public float $size = 0.0;

public float $path = 0.6;

/** Hours from the middle of the crossing. */
public float $at = 0.0;

public bool $playing = false;

public Sheet $strip;

public Sheet $fold;

public Sheet $scene;

public Sheet $scale;

/** The strip's width, and the scene's width and height, in points. */
private float $stripWidth = 780.0;

/** @var array{float, float} */
private array $sceneSize = [400.0, 200.0];

/** The asking in hand: an answer to an older one is dropped. */
private int $asked = 0;

private bool $begun = false;

private bool $grabbed = false;

private ?Timer $player = null;

private int $sinceRefresh = 0;

/** @var ?array{string, Verdict} the verdict on the planet as it is, and the planet it is on */
private ?array $judged = null;

public function __construct()
{
    [$this->strip, $this->fold, $this->scene, $this->scale] = array_map(static fn (string $drawing): Sheet => new Sheet("worlds.{$drawing}", aside: true), ['strip', 'fold', 'scene', 'sizes']);
    foreach ([$this->strip, $this->fold] as $sheet) {
        $sheet->onSettled(fn () => $this->refresh());
    }
}

/**
 * The points between one part of the bench and the next, which is asked for before anything in it is
 * laid out: the first time, the drawings are given their pictures, and a star measured before opens
 * on what was found.
 */
public function begin(): int
{
    if ($this->begun) {
        return 14;
    }
    $this->begun = true;
    [$this->size, $this->at] = [$this->star->sizes[2], -0.12 * $this->star->windowHours];

    $this->strip->show(fn (float $width, float $height) => Drawings::strip($this->light(), $this->from, $this->star->daysShown, $this->marks, $this->bands()[0], $this->bands()[1], $width, $height));
    $this->fold->show(fn (float $width, float $height) => Drawings::fold($this->beat->dots, $this->star->windowHours, $this->step === 1 ? null : $this->shadow(), $this->step === 2 ? $this->at : null, $width, $height));
    $this->scene->show(fn (float $width, float $height) => Drawings::crossing($this->shadow(), $this->at, $width, $height));
    $this->scale->show(fn (float $width, float $height) => Drawings::sizes($this->sizes, $this->revealed() ? $this->star->published : null, $width, $height));

    $this->layOut(0);

    if (is_null($this->light())) {
        $this->collect();

        return 14;
    }
    $this->reopen();

    return 14;
}

/** The first $parts of it are laid out now, and the rest one by one, a frame or two apart. */
private function layOut(int $parts): void
{
    $this->parts = $parts;
    for ($part = $parts + 1; $part <= 4; $part++) {
        app('event-loop')->at(($part - $parts) * 0.04, function () use ($part): void {
            $this->parts = max($this->parts, $part);
            $this->refresh();
        });
    }
}

/** The light is here: it is shown from where there is the most of it, and a star measured before opens on what was found. */
private function reopen(): void
{
    $this->from = $this->light()->fullest($this->star->daysShown);
    if (! is_null($this->kept)) {
        [$this->step, $this->size, $this->path, $this->sizes] = [3, $this->kept->size, $this->kept->path, $this->kept->allowed()];
        $this->beat = new Beat($this->kept->days, $this->kept->start, 1, true, $this->light()->fold($this->kept->days, $this->kept->start, $this->star->windowHours));
    }
}

/** The star's light is fetched, ahead of any fetched for later. */
public function collect(): void
{
    app(Observatory::class)->want($this->star, first: true, then: function (): void {
        if (! is_null($this->light())) {
            $this->reopen();
        }
        $this->refresh();
    });
}

public function state(): LightState
{
    return app(Observatory::class)->state($this->star);
}

public function stripAttached(int $width, int $height, float $scale): void
{
    $this->stripSized($width, $height, $scale);
    $this->strip->attached();
}

public function stripSized(int $width, int $height, float $scale): void
{
    $this->stripWidth = $width / $scale;
}

public function foldAttached(int $width, int $height, float $scale): void
{
    $this->fold->attached();
}

public function sceneAttached(int $width, int $height, float $scale): void
{
    $this->sceneSize = [$width / $scale, $height / $scale];
    $this->scene->attached();
}

public function scaleAttached(int $width, int $height, float $scale): void
{
    $this->scale->attached();
}

public function headline(): string
{
    if ($this->step === 2) {
        return 'What would cast this shadow?';
    }
    if ($this->step === 3) {
        return match (true) {
            ! $this->star->known() && is_null($this->kept?->opinion) => $this->star->settled() ? 'What do you think it is?' : $this->undecided(),
            ! $this->star->settled() => 'Kept. Now it is a matter of waiting.',
            ! $this->star->known() => $this->answer(),
            $this->sizes->holds($this->star->published->size) => 'The astronomers’ answer is inside yours.',
            default => 'The astronomers landed just outside your range.',
        };
    }

    return match (true) {
        $this->marks === [] => 'Something keeps dimming this star. How often?',
        count($this->marks) === 1 => 'Now mark the next dip.',
        is_null($this->beat) => $this->unanswered ? 'The beat could not be worked out.' : 'Something crosses this star about every '.Words::every($this->bands()[0] * 24).'.',
        $this->beat->between > 1 => 'There are dips between your marks.',
        $this->beat->holds => 'Something crosses this star every '.Words::every($this->beat->hours()).'.',
        default => 'The dips do not keep that beat.',
    };
}

public function detail(): string
{
    if ($this->step === 2) {
        return 'Change the planet until the orange line runs through the dots. You can drag it, too.';
    }
    if ($this->step === 3) {
        return match (true) {
            $this->star->known() => "This planet was announced in {$this->star->published->year}. It was found in the same way, by watching its star dim.",
            is_null($this->kept?->opinion) => $this->star->settled() ? 'Astronomers have settled this one. Say what you think, then see what they found.' : $this->hint(),
            $this->star->settled() => $this->kept->opinion->said().($this->star->published->outcome === Outcome::PLANET ? '' : ' False alarms are often two stars passing, or a neighbor\'s light.'),
            default => $this->kept->opinion->said().' It is kept in My Planets.',
        };
    }

    return match (true) {
        is_null($this->light()) => 'About 27 days of it, as the TESS telescope recorded it. It is kept, so this happens once.',
        $this->marks === [] => 'Each dot is ten minutes of its light. Click a dip.',
        count($this->marks) === 1 => 'The gap between two dips is one trip around the star.',
        is_null($this->beat) => $this->unanswered ? 'Clear the marks and try again.' : 'Checking it against every other dip…',
        $this->beat->between > 1 => 'The true beat is shorter. Mark two dips that are next to each other.',
        $this->beat->holds => 'Your two marks predict every other dip in the '.(int) round($this->light()->days()).' days TESS watched. That is an orbit.',
        default => 'Clear the marks and try two clearer dips.',
    };
}

public function daysShown(): string
{
    return 'Days '.((int) floor($this->from) + 1).' to '.(int) ceil($this->from + $this->star->daysShown);
}

public function lastDay(): float
{
    return max(0.1, $this->light()->days() - $this->star->daysShown);
}

public function pan(float $day): void
{
    $this->from = $day;
    $this->strip->redraw();
}

/** A click on the light: the dip nearest it is marked. A third mark starts over. */
public function mark(float $x, float $y, PointerButton $button): void
{
    $day = $this->from + $x / $this->stripWidth * $this->star->daysShown;
    if (count($this->marks) === 2) {
        $this->clearMarks();
    }

    $dip = $this->light()->dipNear($day, $this->star->daysShown * 0.018, $this->narrow());
    if ($this->marks === [] || abs($dip - $this->marks[0]) > 0.1) {
        $this->marked([...$this->marks, $dip]);
    }
}

/** The two marks somebody stuck would make: the deepest dip on show, and the one after it. */
public function showMe(): void
{
    $deepest = $this->light()->lowestMoment($this->from, $this->from + $this->star->daysShown * 0.6);
    $first = $this->light()->dipNear($deepest, 0.05, $this->narrow());

    $this->clearMarks();
    $this->marked([$first, $this->light()->dipNear($first + $this->star->published->hours / 24, 0.1, $this->narrow())]);
}

public function clearMarks(): void
{
    $this->asked++;
    [$this->marks, $this->beat, $this->sizes, $this->unanswered] = [[], null, null, false];
    $this->strip->redraw();
}

/** On to the planet: its star's sizes have been on their way since the beat was found. */
public function shape(): void
{
    if (! is_null($this->beat) && $this->beat->holds) {
        $this->step = 2;
        $this->layOut(2);
        $this->redraw();
    }
}

public function again(): void
{
    $this->pause();
    $this->step = 1;
    $this->layOut(2);
    $this->redraw();
    $this->strip->redraw();
}

public function reshape(): void
{
    $this->step = 2;
    $this->layOut(2);
    $this->redraw();
}

public function set(float $size, float $path): void
{
    [$this->size, $this->path] = [$size, max(0.0, min(1.3, $path))];
    $this->redraw();
}

public function sizeWords(): string
{
    return number_format($this->size, $this->star->sizes[1] < 5.0 ? 2 : 1).' Earths across';
}

public function speedWords(): string
{
    $hours = $this->shadow()->hours();

    return $hours <= 0.0 ? 'It misses the star.' : 'Crosses in '.Words::crossing($hours).'. The star’s gravity sets the speed.';
}

public function verdict(): Verdict
{
    $planet = "{$this->size}:{$this->path}:".(is_null($this->sizes) ? 'waiting' : 'known');
    if (($this->judged[0] ?? null) !== $planet) {
        $this->judged = [$planet, Verdict::on($this->shadow(), $this->beat->dots, $this->sizes?->fits($this->shadow(), $this->beat->dots) ?? false)];
    }

    return $this->judged[1];
}

public function fits(): bool
{
    return $this->verdict() === Verdict::FITS;
}

/** The planet is taken hold of, and goes where the pointer does. */
public function grab(float $x, float $y, PointerButton $button): void
{
    $this->pause();
    $this->grabbed = true;
    $this->place($x, $y);
}

/** @param list<PointerButton> $buttons */
public function drag(float $x, float $y, array $buttons): void
{
    if ($this->grabbed && $buttons !== []) {
        $this->place($x, $y);
    }
}

public function drop(float $x, float $y, PointerButton $button): void
{
    $this->grabbed = false;
}

public function clock(): string
{
    $minutes = (int) round(abs($this->at) * 60);

    return $minutes < 2 ? 'Mid-crossing' : $minutes.' min '.($this->at < 0 ? 'before' : 'after');
}

public function scrub(float $hours): void
{
    $this->pause();
    $this->at = $hours;
    $this->redraw();
}

public function toggle(): void
{
    if ($this->playing) {
        $this->pause();

        return;
    }

    $this->playing = true;
    $this->player ??= app('event-loop')->every(1 / 30, fn () => $this->advance(), 'worlds.bench.'.spl_object_id($this));
}

/** The planet is the user's measurement of this star: kept, and compared. */
public function keep(): void
{
    if (! $this->fits()) {
        return;
    }

    $this->pause();
    $this->kept = WorldMeasurement::keep($this->star, $this->size, $this->path, $this->beat, $this->sizes);
    $this->step = 3;
    $this->layOut(2);
    $this->redraw();
    $this->told();
}

public function think(Opinion $opinion): void
{
    $this->kept->update(['opinion' => $opinion]);
    $this->scale->redraw();
    $this->told();
}

/** @return list<array{string, string, string}> what is compared, the user's and the astronomers' */
public function compared(): array
{
    $published = $this->star->published;

    return [
        ['', 'You', $this->star->settled() ? 'Published' : 'First estimate, unconfirmed'],
        ['Its size', Words::range($this->sizes), $this->revealed() ? Words::earths($published->size).' Earths' : 'Yours first'],
        ['Its year', Words::every($this->beat->hours()), Words::every($published->hours)],
        ['Where it crosses', Words::places($this->sizes), is_null($published->path) ? 'Not known' : ucfirst(Words::place($published->path))],
        ...($this->star->settled() && ! $this->star->known() ? [['What it is', $this->kept?->opinion?->label() ?? 'Not said yet', $this->revealed() ? $published->outcome->label() : 'Yours first']] : []),
    ];
}

public function close(): void
{
    $this->pause();
    if (! is_null($this->onClose)) {
        ($this->onClose)();
    }
}

public function light(): ?Light
{
    return app(Observatory::class)->light($this->star);
}

/** How many days either side of a moment belong to one dip: less for a planet that is quick across. */
private function narrow(): float
{
    return Light::narrow($this->star->windowHours);
}

/** @return array{?float, float} the beat to draw bands by: the one found, or the marks' own until it is; none when it does not hold */
private function bands(): array
{
    return match (true) {
        count($this->marks) < 2 => [null, 0.0],
        is_null($this->beat) => [abs($this->marks[1] - $this->marks[0]), $this->marks[0]],
        $this->beat->holds => [$this->beat->days, $this->beat->start],
        default => [null, 0.0],
    };
}

private function shadow(): Shadow
{
    return new Shadow($this->star, $this->size, $this->path, $this->beat->days, $this->sizes->gravity ?? 1.0);
}

/**
 * The marks are drawn at once. With two of them a worker finds the beat, and once it has, the
 * sizes the light allows, while the user is still looking at what they found.
 *
 * @param list<float> $marks
 */
private function marked(array $marks): void
{
    $this->marks = $marks;
    $this->strip->redraw();
    if (count($marks) < 2) {
        return;
    }

    $asked = ++$this->asked;
    app(Observatory::class)->beat($this->star, $marks[0], $marks[1], function (?Beat $beat) use ($asked): void {
        if ($asked !== $this->asked) {
            return;
        }

        [$this->beat, $this->unanswered] = [$beat, is_null($beat)];
        $this->strip->redraw();
        if ($beat?->holds) {
            $this->fold->redraw();
            $this->measure($asked, $beat);
        }
        $this->refresh();
    });
}

private function measure(int $asked, Beat $beat): void
{
    app(Observatory::class)->sizes($this->star, $beat, function (?Sizes $sizes) use ($asked): void {
        if ($asked !== $this->asked) {
            return;
        }

        [$this->sizes, $this->unanswered] = [$sizes, is_null($sizes)];
        $this->redraw();
        $this->refresh();
    });
}

/** The planet where the pointer is: its path by how high, and the moment by how far along. */
private function place(float $x, float $y): void
{
    [$width, $height] = $this->sceneSize;
    $radius = Drawings::starPoints($height);
    $this->path = max(0.0, min(1.3, abs($height / 2 - $y) / $radius));
    $along = max(-1.0, min(1.0, ($x - $width / 2) / $radius / $this->shadow()->orbit()));
    $this->at = max(-$this->star->windowHours, min($this->star->windowHours, asin($along) / (2 * M_PI) * $this->beat->hours()));
    $this->redraw();
}

/** What astronomers have is told: at once for a star to learn on and for a first estimate, and for the rest once the user has said what they think. */
public function revealed(): bool
{
    return $this->star->known() || ! $this->star->settled() || ! is_null($this->kept?->opinion);
}

/** How what the user said stands against what astronomers settled. */
private function answer(): string
{
    $planet = $this->star->published->outcome === Outcome::PLANET;

    return match ($this->kept->opinion->agrees($this->star->published->outcome)) {
        true => $planet ? 'You were right. It is a planet.' : 'You were right. It is not a planet.',
        false => $planet ? 'It is a planet after all.' : 'It fooled you. It is not a planet.',
        null => $planet ? 'It is a planet.' : 'It is not a planet.',
    };
}

/** Why the light leaves it open. */
private function hint(): string
{
    return match (true) {
        $this->sizes->leastPath >= 0.85 => 'It only clips the edge of its star, where a planet and a small star can leave the same shadow.',
        $this->sizes->least > (float) config('worlds.largest_planet') => 'Every size this light allows is too big for a planet.',
        $this->sizes->most > (float) config('worlds.largest_planet') => 'Some of the sizes it allows are planets, and some are too big to be.',
        default => 'It is the size of a planet. Whether it is one takes more than its star\'s light to say.',
    };
}

private function undecided(): string
{
    return $this->sizes->most > (float) config('worlds.largest_planet') ? 'This light cannot tell you what it is.' : 'Nobody knows if you are right.';
}

private function redraw(): void
{
    $this->fold->redraw();
    $this->scene->redraw();
    $this->scale->redraw();
}

private function pause(): void
{
    $this->playing = false;
    $this->player?->cancel();
    $this->player = null;
}

private function advance(): void
{
    if ($this->scene->gone()) {
        $this->pause();

        return;
    }

    $window = $this->star->windowHours;
    $this->at = $this->at > $window ? -$window : $this->at + $window / 160;
    $this->redraw();
    if (++$this->sinceRefresh >= 3) {
        $this->sinceRefresh = 0;
        $this->refresh();
    }
}

private function told(): void
{
    if (! is_null($this->onMeasured)) {
        ($this->onMeasured)($this->kept);
    }
}
@endscript
