<?php

namespace App\Worlds;

use Closure;
use Voyager\IOPools\WorkerPools\AutoPool;
use Voyager\Contracts\IOPools\WorkerPools\ShouldPool;
use Voyager\Contracts\IOPools\WorkerPools\WorkerPool;

/** The app's workers: its threads where threads run, else its worker processes (config/io-pools.php). */
final class Workers
{
    /** A worker is started now, so the first work handed over does not wait for one. */
    public static function warm(): void
    {
        self::pool()?->warm(1);
    }

    /**
     * $gig is done by a worker, and its answer handed over on the event loop.
     *
     * @param Closure(mixed): void $then given null when the work could not be done
     */
    public static function hand(ShouldPool $gig, Closure $then): void
    {
        $pool = self::pool();
        if (is_null($pool)) {
            $then(null);

            return;
        }

        $pool->submit($gig)->then(static fn (mixed $answer) => $then($answer), static fn () => $then(null));
    }

    private static function pool(): ?WorkerPool
    {
        $binding = AutoPool::binding(app());

        return is_null($binding) ? null : app($binding);
    }
}
