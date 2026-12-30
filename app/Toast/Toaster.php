<?php

namespace App\Toast;

use Surface\Toolkits\Views\Component;
use WeakReference;

/**
 * Short messages about what the user just did ("Saving your API key…", then "API key saved."),
 * one at a time. Each stays at least interface.toasts.minimum_seconds, so one that follows at
 * once is still seen; the last one stays interface.toasts.seconds. The <Toast> on screen shows
 * current() and is refreshed as the messages change.
 */
final class Toaster
{
    /** @var list<array{0: string, 1: string}> messages waiting: text, kind */
    private array $waiting = [];

    /** @var array{0: string, 1: string}|null the message on show */
    private ?array $showing = null;

    /** The message on show; a timer of an earlier one does nothing. */
    private int $turn = 0;

    /** When the message on show has had its minimum time. */
    private float $free_at = 0.0;

    /** @var WeakReference<Component>|null the toast on screen */
    private ?WeakReference $shown_by = null;

    /**
     * @param string $kind 'info', 'success' or 'error'
     */
    public function show(string $text, string $kind = 'info'): void
    {
        $this->waiting[] = [$text, $kind];

        if (microtime(true) >= $this->free_at) {
            $this->next();
        }
    }

    /** @return array{0: string, 1: string}|null the message on show: text, kind */
    public function current(): ?array
    {
        return $this->showing;
    }

    /** The toast on screen, refreshed when the message changes. */
    public function shownBy(Component $toast): void
    {
        $this->shown_by = WeakReference::create($toast);
    }

    private function next(): void
    {
        $turn = ++$this->turn;
        $this->showing = array_shift($this->waiting);

        if (! is_null($this->showing)) {
            $minimum = (float) config('interface.toasts.minimum_seconds', 0.5);
            $this->free_at = microtime(true) + $minimum;
            $loop = app('event-loop');
            // After the minimum, a waiting message takes over; with none waiting, this one stays to the end.
            $loop->at($minimum, fn () => $turn === $this->turn && $this->waiting !== [] ? $this->next() : null);
            $loop->at((float) config('interface.toasts.seconds', 3.0), fn () => $turn === $this->turn ? $this->next() : null);
        }

        $this->shown_by?->get()?->refresh();
    }
}
