<?php

namespace App\Network;

use Closure;

/**
 * The one place that answers "is there a connection": the address in config/network.php
 * answers a HEAD request in time. The last answer is kept and given at once; the address is
 * asked on the event loop, so nothing on screen waits for it.
 */
final class Connection
{
    private bool $asking = false;

    /** @var list<Closure(bool): void> who waits on the asking under way */
    private array $waiting = [];

    /** @param ?ConnectionAnswer $last the last answer; until the first one there is taken to be a connection */
    public function __construct(private ?ConnectionAnswer $last = null) {}

    /**
     * There is a connection, by the last answer. One older than network.check.remember seconds
     * is still given, and the address is asked again for the next time.
     */
    public function available(): bool
    {
        if (is_null($this->last) || $this->last->isOld(now()->getTimestamp(), (int) config('network.check.remember'))) {
            $this->ask();
        }

        return $this->last->online ?? true;
    }

    /**
     * Ask the address now, on the event loop, whatever the last answer was; one asking serves
     * everyone who waits on it.
     *
     * @param ?Closure(bool): void $then given whether there is a connection
     */
    public function ask(?Closure $then = null): void
    {
        if (! is_null($then)) {
            $this->waiting[] = $then;
        }
        if ($this->asking) {
            return;
        }
        $this->asking = true;

        app('http')->async()->timeout((int) config('network.check.timeout'))->head((string) config('network.check.url'))->then(
            fn () => $this->answer(true),
            fn () => $this->answer(false),
        );
    }

    /**
     * As the app starts, with no window to hold up: the address is asked and waited for.
     */
    public function confirm(): bool
    {
        $this->ask();
        app('event-loop')->until(fn (): bool => ! $this->asking);

        return $this->last->online ?? true;
    }

    private function answer(bool $online): void
    {
        [$this->last, $this->asking] = [new ConnectionAnswer($online, now()->getTimestamp()), false];

        [$waiting, $this->waiting] = [$this->waiting, []];
        foreach ($waiting as $each) {
            $each($online);
        }
    }
}
