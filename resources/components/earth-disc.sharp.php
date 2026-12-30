@template
{{-- The whole sunlit Earth from a million miles out, with the events on the side it shows marked on it. The
     slider turns through the day's pictures, so Earth turns. It is covered until EPIC's picture is on screen:
     while EPIC is asked for the day's pictures, and then while the first one is fetched and drawn. Where no
     drawing can be shown, or EPIC has no pictures, there is nothing here. --}}
<Column fill="horizontal" spacing="10" :visible="$this->present()">
    @if ($views === [] && $waiting)
        <Suspense key="asking" :ready="false" label="Asking EPIC for today's Earth…" radius="12" :background="sg_color('media')">
            <Column fill="horizontal" :minSize="[0, $height]" :maxSize="[0, $height]" />
        </Suspense>
    @elseif ($views !== [] && ! $this->sheet()->refused())
        <Suspense key="disc" :ready="$this->ready()" label="Fetching Earth…" radius="12" :background="sg_color('media')">
            <Canvas name="disc" :surface="$this->surface()" fill="horizontal" cornerRadius="12" clip
                    :minSize="[0, $height]" :maxSize="[0, $height]" @attached="attached" />
        </Suspense>
        <Row key="turn" spacing="12" align="start center" :visible="$this->ready()">
            <Slider fill="horizontal" :min="0" :max="(float) max(1, count($views) - 1)" :value="(float) $this->at()" @change="turnTo" />
            <Spinner :visible="$this->fetching()" />
        </Row>
        <Label key="caption" wrap font="12" :color="sg_color('text-tertiary')" :visible="$this->ready()">{{ $this->caption() }}</Label>
    @endif
</Column>
@endtemplate

@script
use DateTimeZone;
use App\Earth\Disc;
use App\Earth\Pictures;
use App\Drawing\Sheet;
use App\Settings\Timezone;
use Surface\Contracts\Drawing\DrawingSurface;

/** @var list<\App\Earth\DiscView> the day's pictures, the earliest first */
public array $views = [];

/** @var list<\App\Earth\Event> the events marked */
public array $events = [];

/** EPIC is still being asked for the day's pictures: the disc's place is held, covered. */
public bool $waiting = false;

/** The event with a ring, by its id; the disc opens on the side that faces it. */
public ?string $chosen = null;

/** The disc's height, in points. */
public int $height = 340;

/** Which of the views is shown; null until it is first asked, when it takes the one facing the chosen event. */
private ?int $at = null;

/** @var array<string, string|false> each view asked for, by name: its picture's file, or false when it could not be had */
private array $pictures = [];

/** @var array<string, bool> the views whose pictures are being fetched, by name */
private array $asked = [];

/** The first picture has been drawn on screen, or could not be had and the disc drawn without it: the cover has lifted and stays lifted. */
private bool $settled = false;

private ?Sheet $sheet = null;

private bool $pictured = false;

public function sheet(): Sheet
{
    if (is_null($this->sheet)) {
        $this->sheet = new Sheet('earth.disc');
        $this->sheet->onSettled(fn () => $this->refresh());
    }

    return $this->sheet;
}

public function attached(int $width, int $height, float $scale): void
{
    $this->sheet()->attached();
}

/** Whether there is anything to show or to wait for. */
public function present(): bool
{
    return $this->views === [] ? $this->waiting : ! $this->sheet()->refused();
}

/** Whether the disc can be seen: the drawing on screen has its first picture in it, or it is known to have none. */
public function ready(): bool
{
    return $this->sheet()->shown() && $this->settled;
}

/** Whether the picture of the view on show is still being fetched. */
public function fetching(): bool
{
    return isset($this->asked[$this->views[$this->at()]->name]);
}

public function at(): int
{
    if (is_null($this->at)) {
        $this->at = 0;
        foreach ($this->events as $event) {
            if ($event->id === $this->chosen || is_null($this->chosen)) {
                $this->at = Disc::facing($this->views, $event->latest()->longitude);
                break;
            }
        }
    }

    return min($this->at, count($this->views) - 1);
}

public function turnTo(float $to): void
{
    $this->at = max(0, min(count($this->views) - 1, (int) round($to)));
    $this->want();
    $this->sheet()->redraw();
}

/** "As EPIC saw Earth on Mon 21 Dec at 22:30. 7 of the 35 events are on this side." */
public function caption(): string
{
    $view = $this->views[$this->at()];
    $near = count(array_filter($this->events, static fn ($event): bool => ! is_null($view->place($event->latest()->longitude, $event->latest()->latitude, 1.0))));

    return 'As the EPIC camera saw Earth on '.$view->at->setTimezone(new DateTimeZone(Timezone::current()))->format('D j M \a\t H:i')
        .', from a million miles toward the Sun. '.$near.' of the '.count($this->events).' events are on this side; the marks are where each was last reported.';
}

public function surface(): DrawingSurface
{
    if (! $this->pictured) {
        $this->pictured = true;
        $this->want();
        $this->sheet()->show(function (float $width, float $height) {
            $view = $this->views[$this->at()];
            $picture = $this->pictures[$view->name] ?? null;

            return Pictures::disc($view, is_string($picture) ? $picture : null, $this->events, $this->chosen, $width, $height, sg_color('media'));
        });
    }

    // The marks follow the events and the chosen one, which the page may have changed since the last picture.
    $this->sheet()->redraw();

    return $this->sheet()->surface;
}

/** The picture of the view on show is had: from disk at once, or fetched; the canvas is drawn again when it lands. */
private function want(): void
{
    $view = $this->views[$this->at()];
    if (isset($this->pictures[$view->name]) || isset($this->asked[$view->name])) {
        return;
    }

    $disc = app(Disc::class);
    if (! is_null($kept = $disc->kept($view))) {
        [$this->pictures[$view->name], $this->settled] = [$kept, true];

        return;
    }

    $this->asked[$view->name] = true;
    $disc->picture($view, function (?string $path) use ($view): void {
        unset($this->asked[$view->name]);
        $this->pictures[$view->name] = $path ?? false;
        if ($this->sheet()->gone()) {
            return;
        }
        // The cover lifts when the disc with its picture is on screen, not when the file came in.
        $this->sheet()->redrawThen(function (): void {
            $this->settled = true;
            $this->refresh();
        });
        $this->refresh();
    });
}
@endscript
