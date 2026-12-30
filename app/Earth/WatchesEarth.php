<?php

namespace App\Earth;

use DateTimeZone;
use DateTimeImmutable;
use App\Drawers\DrawerStack;

/**
 * A page's view of Earth: the events EONET lists, asked for without holding the page up, and
 * the drawers of the events opened from it. For a page's script: the page makes $watching in
 * its constructor and calls loadEarth() as it mounts.
 */
trait WatchesEarth
{
    /** @var ?list<Event> the events on show; null while EONET is being asked, or when it did not answer */
    public ?array $events = null;

    public bool $earthFailed = false;

    /** The open event drawers, the first opened at the bottom. */
    public DrawerStack $watching;

    /** The event opened last: a page that marks one keeps it marked after its drawer is closed. */
    public ?Event $lastOpened = null;

    /** Events that still stand are shown at once; otherwise EONET is asked. */
    public function loadEarth(): void
    {
        $this->events = app(Earth::class)->standing();
        if (is_null($this->events)) {
            $this->askEarth();
        }
    }

    /** EONET is asked on the event loop; the page fills in when it answers. */
    public function askEarth(): void
    {
        [$this->events, $this->earthFailed] = [null, false];

        app(Earth::class)->events(function (?array $events): void {
            [$this->events, $this->earthFailed] = [$events, is_null($events)];
            $this->refresh();
        });
    }

    /** The moment the events on show were answered: what "3 hours ago" is counted from. */
    public function earthNow(): DateTimeImmutable
    {
        return app(Earth::class)->at() ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    /** The event with $id, over whatever is open. One EONET no longer lists opens nothing. */
    public function openEvent(string $id): void
    {
        foreach ($this->events ?? [] as $event) {
            if ($event->id === $id && ($this->watching->top()['event'] ?? null) !== $event) {
                $this->lastOpened = $event;
                $this->watching->open(['event' => $event, 'now' => $this->earthNow()]);
                $this->window()->setTitle($event->title);
            }
        }
    }

    /** Back on the drawer on top: it slides out, and is removed once it has. */
    public function closeEvent(): void
    {
        $closed = $this->watching->close();
        if (! is_null($closed)) {
            app('event-loop')->at(DrawerStack::outSeconds(), fn () => $this->watching->remove($closed) ? $this->refresh() : null);
        }

        $this->window()->setTitle($this->watching->top()['event']->title ?? (string) config('main.title'));
    }
}
