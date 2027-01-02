<?php

namespace App\Drawing;

use Closure;
use Surface\Painting\Painting;
use Surface\Drawing\PixelSurface;
use Surface\Drawing\CommandBuffer;
use Surface\Painting\Routing\RoutedPainter;
use Surface\Contracts\Drawing\SurfaceGeometry;
use Surface\Contracts\Painting\PaintingRoute;
use Surface\Contracts\Painting\PaintingFrameResult;
use Voyager\Contracts\IOPools\LoopResources\Timer;

/**
 * A drawing a view shows in a <Canvas>: the surface the canvas hosts, and a painter that draws
 * a picture on it whenever the picture or the canvas's size changes. The view keeps one sheet,
 * hands its surface to the canvas on every render, calls attached() from the canvas's
 * @attached, and show() whenever what is drawn changes. shown() says whether a picture is on
 * screen yet and refused() whether none can be: no painting library, or one whose pixels the
 * toolkit cannot show. onSettled() is told the moment either becomes true: what a view waits
 * on before it uncovers the drawing, or lays itself out without one.
 *
 * A small drawing is painted on the event loop, in the app's own process: making its painter takes
 * no time. One that moves with the pointer, or is large, is painted by a thread of its own ($aside):
 * even an empty picture as wide as a page takes half a frame to paint, and the window must not wait
 * for it. That thread takes a moment to start, which a view covers (onSettled()); nothing waits on
 * it. The painting library has to be one that may leave the main thread.
 * The painter of a name is made once and kept for the app's life; a sheet whose canvas has
 * gone stops by itself and leaves the painter for the next sheet of that name.
 */
final class Sheet
{
    public readonly PixelSurface $surface;

    /** @var ?Closure(float, float): CommandBuffer the picture, for a width and height in points */
    private ?Closure $picture = null;

    private bool $stale = false;

    /** The surface generation and size the painter last drew for. */
    private ?int $preparedFor = null;

    private string $drawnAt = '';

    private ?Timer $timer = null;

    /** Ticks in a row with no surface to draw on. */
    private int $idle = 0;

    /** A picture is on screen. */
    private bool $shown = false;

    /** A canvas has attached at least once. */
    private bool $wasAttached = false;

    /** No picture can be drawn here. */
    private bool $refused = false;

    /** @var ?Closure(): void run once, when the first picture is on screen or none can be */
    private ?Closure $whenSettled = null;

    /** @var list<Closure(): void> run once the next frame to be drawn is on screen */
    private array $whenDrawn = [];

    /** @var list<Closure(): void> those of them whose frame has been handed to the painter */
    private array $beingDrawn = [];

    /** The painter is being made ready for the canvas's size, where it paints. */
    private bool $preparing = false;

    /**
     * @param string $name the painter's name, one for each place a drawing is shown: "space-weather.map"
     * @param bool $aside painted by a thread, so a frame costs the window next to nothing
     */
    public function __construct(private readonly string $name, private readonly bool $aside = false)
    {
        $this->surface = new PixelSurface();
    }

    /**
     * The painter of $name, made and put through one small frame, so a sheet's first picture
     * does not wait on the painting library starting up. For a bootstrapper, before any window.
     */
    public static function warm(string $name): void
    {
        $painter = self::painter($name, false);
        if (! is_null($painter) && $painter->prepare(new SurfaceGeometry(8, 8, 1.0))) {
            $buffer = new CommandBuffer();
            $buffer->paint(0xFF000000);
            $painter->submit($buffer->finish());
        }
    }

    /** The canvas has its surface: drawing starts. */
    public function attached(): void
    {
        if (! is_null($this->timer)) {
            return;
        }

        $painter = self::painter($this->name, $this->aside);
        $painter?->onPainted(function (PaintingFrameResult $frame) use ($painter): void {
            // A frame that failed, was for another size, or was not taken is drawn again.
            if (! $frame->ok || $this->surface->generation() !== $this->preparedFor || ! $this->surface->present($painter)) {
                $this->stale = true;
                [$this->whenDrawn, $this->beingDrawn] = [[...$this->beingDrawn, ...$this->whenDrawn], []];

                return;
            }

            if (! $this->shown) {
                $this->shown = true;
                $this->settle();
            }

            // The frame that was asked to be told of is on screen.
            [$drawn, $this->beingDrawn] = [$this->beingDrawn, []];
            foreach ($drawn as $then) {
                $then();
            }
        });

        $this->wasAttached = true;

        // Every sheet of a name shares its painter, so the timer is the sheet's own.
        $this->timer = app('event-loop')->every(1 / 30, fn () => $this->tick(), "sheet.{$this->name}.".spl_object_id($this));
    }

    /**
     * What the sheet shows from now on.
     *
     * @param Closure(float, float): CommandBuffer $picture
     */
    public function show(Closure $picture): void
    {
        $this->picture = $picture;
        $this->stale = true;
    }

    /** The same picture is drawn again: what it draws from has changed. */
    public function redraw(): void
    {
        $this->stale = true;
    }

    /**
     * The same picture is drawn again, and $then is run once that drawing is on screen: what a view
     * waits on before it uncovers a drawing whose data has just come in. Where no picture can be
     * drawn, $then is run at once.
     *
     * @param Closure(): void $then
     */
    public function redrawThen(Closure $then): void
    {
        if ($this->refused) {
            $then();

            return;
        }

        $this->whenDrawn[] = $then;
        $this->stale = true;
    }

    /** Whether the sheet was drawing and has stopped: its canvas has gone. */
    public function gone(): bool
    {
        return $this->wasAttached && is_null($this->timer);
    }

    /** Whether a picture is on screen. */
    public function shown(): bool
    {
        return $this->shown;
    }

    /** Whether no picture can be drawn here: the view goes without its drawing. */
    public function refused(): bool
    {
        return $this->refused;
    }

    /**
     * Run $then once, when the first picture is on screen or it is known that none can be.
     *
     * @param Closure(): void $then
     */
    public function onSettled(Closure $then): void
    {
        $this->whenSettled = $then;
    }

    /** The view is gone: nothing more is drawn. The painter stays for the next sheet of its name. */
    public function close(): void
    {
        $this->timer?->cancel();
        $this->timer = null;
        [$this->preparedFor, $this->drawnAt, $this->idle, $this->stale, $this->shown] = [null, '', 0, true, false];
    }

    /** No picture can be drawn: the sheet stops, and whoever waits is told. */
    private function refuse(): void
    {
        $this->timer?->cancel();
        $this->timer = null;
        if (! $this->refused) {
            $this->refused = true;
            $this->settle();
        }
        [$waiting, $this->whenDrawn, $this->beingDrawn] = [[...$this->beingDrawn, ...$this->whenDrawn], [], []];
        foreach ($waiting as $then) {
            $then();
        }
    }

    private function settle(): void
    {
        [$then, $this->whenSettled] = [$this->whenSettled, null];
        if (! is_null($then)) {
            $then();
        }
    }

    /** The painter is made ready where it paints, and the picture drawn on the first tick after it is. */
    private function ready(RoutedPainter $painter, SurfaceGeometry $geometry): void
    {
        [$this->preparing, $generation] = [true, $this->surface->generation()];
        $painter->preparing($geometry)->then(function (bool $ready) use ($generation): void {
            $this->preparing = false;
            if (is_null($this->timer)) {
                return;
            }
            // The painter cannot draw for this canvas: nothing will change that while it is up.
            $ready ? $this->preparedFor = $generation : $this->refuse();
        });
    }

    private static function painter(string $name, bool $aside): ?RoutedPainter
    {
        // Away from the window is a thread: a process of a Mac app is another icon in the Dock.
        return Painting::painter($name, $aside ? PaintingRoute::THREAD : PaintingRoute::INLINE);
    }

    /** Thirty times a second: draws when the picture changed or the canvas has another size. */
    private function tick(): void
    {
        // A canvas lets its surface go when its view is removed. A surface that was drawn on and
        // has been gone for two seconds belongs to a view that is gone: the sheet closes itself.
        if (! $this->surface->drawable()) {
            if ($this->drawnAt !== '' && ++$this->idle > 60) {
                $this->close();
            }

            return;
        }
        $this->idle = 0;

        $painter = self::painter($this->name, $this->aside);
        if (is_null($painter)) {
            $this->refuse();

            return;
        }
        if (is_null($this->picture) || $this->preparing || $painter->inFlight() || $painter->hasPendingFrame()) {
            return;
        }

        $geometry = $this->surface->geometry();
        $at = $this->surface->generation().':'.$geometry->width.':'.$geometry->height;
        if (! $this->stale && $at === $this->drawnAt) {
            return;
        }

        // Another sheet of this name may have prepared the painter for its own surface since.
        if ($this->preparedFor !== $this->surface->generation() || $painter->geometry()?->width !== $geometry->width || $painter->geometry()?->height !== $geometry->height) {
            if ($this->aside) {
                $this->ready($painter, $geometry);

                return;
            }
            if (! $painter->prepare($geometry)) {
                // The painter cannot draw for this canvas: nothing will change that while it is up.
                $this->refuse();

                return;
            }
            $this->preparedFor = $this->surface->generation();
        }

        [$this->stale, $this->drawnAt] = [false, $at];
        // Whoever asked to be told of this drawing is told when the painter has put it on screen.
        [$this->beingDrawn, $this->whenDrawn] = [[...$this->beingDrawn, ...$this->whenDrawn], []];
        $painter->submit(($this->picture)($geometry->width / $geometry->scale, $geometry->height / $geometry->scale));
    }
}
