<?php

namespace App\Apod;

use DateTimeImmutable;
use App\Zoom\Pinch;
use App\Toast\Toaster;
use App\Drawers\DrawerStack;
use App\Network\Connection;
use Surface\Contracts\Toolkits\Dialogs\SaveRequest;
use Surface\Contracts\Toolkits\Mail\Windows\SaveAnswered;

/**
 * A page's APOD stories, each a drawer over the one before: opening one, stepping it to the day
 * before or after, liking it, its notes, its picture's zoom, and downloading its original. For
 * a page's script; the page makes $drawers in its constructor.
 */
trait TellsStories
{
    /** The open stories, each holding its day (story), the days shown beside it (related, null while on their way) and its picture's zoom, in percent. */
    public DrawerStack $drawers;

    /** A story on top of the others, for the stored day $date. */
    public function openStory(string $date): void
    {
        $catalog = ApodCatalog::make();
        $day = $catalog->day($date);
        if (is_null($day)) {
            return;
        }

        $key = $this->drawers->open(['story' => StoryDay::from($day, $catalog), 'related' => null, 'zoom' => 100]);
        $this->tell($key, $date);
    }

    /** Back on the story on top: it slides out, and is removed once it has. */
    public function closeStory(): void
    {
        $closed = $this->drawers->close();
        if (! is_null($closed)) {
            app('event-loop')->at(DrawerStack::outSeconds(), fn () => $this->drawers->remove($closed) ? $this->refresh() : null);
        }
        $this->window()->setTitle($this->drawers->top()['story']->title ?? (string) config('main.title'));
        $this->pinchTop();
    }

    /** The story on top shows the day before ($by -1) or after ($by +1), in its place. */
    public function stepStory(int $by): void
    {
        $top = $this->drawers->top();
        if (is_null($top)) {
            return;
        }

        [$key, $from, $route] = [$top['key'], $top['story']->date, (string) $this->navigator()->current()];
        $next = (new DateTimeImmutable($from))->modify(($by < 0 ? '-' : '+').'1 day')->format('Y-m-d');

        ApodCatalog::make()->nearest($next, $by, function (?string $date, bool $answered) use ($key, $from, $route): void {
            $entry = $this->drawers->entry($key);
            if ((! $answered && $this->offline($route)) || is_null($date) || ! ($entry['open'] ?? false) || $entry['story']->date !== $from) {
                return;
            }

            $this->tell($key, $date);
            $this->refresh();
        });
    }

    public function like(): void
    {
        $top = $this->drawers->top();
        if (! is_null($top)) {
            (new ApodMarks())->like($top['story']->date, ! $top['story']->liked);
            $this->restory($top['key']);
        }
    }

    public function writeNotes(string $notes): void
    {
        $top = $this->drawers->top();
        if (! is_null($top)) {
            (new ApodMarks())->writeNotes($top['story']->date, $notes);
            $this->restory($top['key']);
            app(Toaster::class)->show('Notes saved.', 'success');
        }
    }

    /** The story on top's picture zoomed, in percent. */
    public function zoomTo(int $zoom): void
    {
        $top = $this->drawers->top();
        if (! is_null($top)) {
            $this->drawers->update($top['key'], ['zoom' => max(100, min((int) config('library.zoom.max', 300), $zoom))]);
        }
    }

    /** The story on top's original, downloaded where the user chooses in the toolkit's save panel. */
    public function download(): void
    {
        $top = $this->drawers->top();
        $catalog = ApodCatalog::make();
        $day = is_null($top) ? null : $catalog->day($top['story']->date);
        $href = is_null($day) ? null : $catalog->original($day);
        if (is_null($href)) {
            return;
        }

        $this->saveFile(new SaveRequest(ApodCatalog::originalName($day, $href), title: 'Download the Original'), function (SaveAnswered $answer) use ($href, $catalog): void {
            if (is_null($answer->path)) {
                return;
            }
            $toasts = app(Toaster::class);
            $toasts->show('Downloading the original…');
            $catalog->saveOriginal($href, $answer->path, fn (bool $done) => $done
                ? $toasts->show('Original saved.', 'success')
                : $toasts->show('The original could not be saved.', 'error'));
        });
    }

    /**
     * The drawer $key tells the stored day $date: the day as stored, its title on the window,
     * the day discovered, then its related days and any picture not on disk yet on the event
     * loop. When NASA did not answer and there is no connection, the page opens again: the
     * offline page.
     */
    private function tell(int $key, string $date): void
    {
        $catalog = ApodCatalog::make();
        (new ApodMarks())->seen($date);
        $day = $catalog->day($date);

        $this->drawers->update($key, ['story' => StoryDay::from($day, $catalog), 'related' => null, 'zoom' => 100]);
        $this->window()->setTitle($day->title);
        $this->pinchTop();

        $route = (string) $this->navigator()->current();
        $catalog->loadStory($date, function (array $related, bool $answered) use ($key, $date, $catalog, $route): void {
            if (! $answered && $this->offline($route)) {
                return;
            }

            // The drawer may tell another day by now: only its own day's answer counts.
            if (($this->drawers->entry($key)['story']->date ?? null) !== $date) {
                return;
            }

            $this->drawers->update($key, [
                'story' => StoryDay::from($catalog->day($date), $catalog),
                'related' => array_map(static fn ($day) => StoryDay::from($day, $catalog), $related),
            ]);
            $this->refresh();
        });
    }

    /** The drawer $key's day again from the catalog, after the user kept something of it. */
    private function restory(int $key): void
    {
        $catalog = ApodCatalog::make();
        $date = $this->drawers->entry($key)['story']->date ?? null;
        $day = is_null($date) ? null : $catalog->day($date);
        if (! is_null($day)) {
            $this->drawers->update($key, ['story' => StoryDay::from($day, $catalog)]);
        }
    }

    /** A trackpad pinch zooms the picture of the story on top, where there is one. */
    private function pinchTop(): void
    {
        if (! app()->has(Pinch::class)) {
            return;
        }

        $top = $this->drawers->top();
        app(Pinch::class)->listen(is_null($top) || $top['story']->kind !== 'image' || is_null($top['story']->image) ? null : function (float $scale) use ($top): void {
            $now = $this->drawers->top();
            if (! is_null($now) && $now['key'] === $top['key']) {
                $this->zoomTo((int) round($now['zoom'] * $scale));
                $this->refresh();
            }
        });
    }

    /**
     * With no connection while $route is still on screen, $route opens again, which is the
     * offline page; whether it did.
     */
    private function offline(string $route): bool
    {
        if ($this->navigator()->current() !== $route || app(Connection::class)->check()) {
            return false;
        }
        $this->window()->setTitle((string) config('main.title'));
        $this->navigator()->go($route);

        return true;
    }
}
