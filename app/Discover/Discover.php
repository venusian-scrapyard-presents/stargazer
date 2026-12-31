<?php

namespace App\Discover;

use Closure;
use Throwable;
use App\Apod\ApodCatalog;

/**
 * Prepares what the Discover page shows, in a task of the event loop's. It is started before the
 * window opens and waited for there, for at most apod.startup_seconds; when that is not enough
 * the same task goes on with the window up, and the page takes the hero as it comes. Nothing is
 * asked of NASA while today's hero is on disk.
 */
final class Discover
{
    private ?DiscoverContent $content = null;

    private bool $preparing = false;

    /** @var list<Closure(?DiscoverContent): void> who waits on the hero being prepared */
    private array $waiting = [];

    public function __construct(private readonly ApodCatalog $catalog) {}

    /** What there is to show now: the hero prepared last, else the newest one on disk; null when there is neither. */
    public function content(): ?DiscoverContent
    {
        if (is_null($this->content) && ! is_null($stored = $this->catalog->storedHero())) {
            $this->content = DiscoverContent::of($this->catalog, $stored, $this->catalog->latestDay());
        }

        return $this->content;
    }

    /**
     * Today's hero. $then is given it once it is ready, on a later turn of the loop, or null when
     * NASA did not answer.
     *
     * @param Closure(?DiscoverContent): void $then
     */
    public function load(Closure $then): void
    {
        $this->waiting[] = $then;
        $this->start();
    }

    /** As the app starts, with no window to hold up: the hero and its story, waited for until the time is up. */
    public function prepare(): void
    {
        $this->start();

        $loop = app('event-loop');
        $late = false;
        $loop->at((float) config('apod.startup_seconds'), static function () use (&$late): void {
            $late = true;
        });
        $loop->until(function () use (&$late): bool {
            return $late || ! $this->preparing;
        });
    }

    private function start(): void
    {
        if ($this->preparing) {
            return;
        }
        $this->preparing = true;

        app('event-loop')->async(function (): void {
            try {
                $picture = $this->catalog->heroPicture();
                $latest = $this->catalog->latestDay();
                $this->content = DiscoverContent::of($this->catalog, $picture, $latest);
                $this->hand($this->content);

                // The hero opens the newest day's story: its related days and pictures are made ready too.
                if (! is_null($latest)) {
                    $this->catalog->prepareStory($latest->date);
                }
            } catch (Throwable) {
                // Without the hero the page is told so; without only the story's days, opening it asks for them again.
                $this->hand(null);
            } finally {
                $this->preparing = false;
            }

            // Whoever asked while the story was being made ready has the hero that stands.
            $this->hand($this->content);
        });
    }

    private function hand(?DiscoverContent $content): void
    {
        [$waiting, $this->waiting] = [$this->waiting, []];
        foreach ($waiting as $each) {
            app('event-loop')->at(0.0, static fn () => $each($content));
        }
    }
}
