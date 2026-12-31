<?php

namespace App\Network;

use Closure;

/**
 * What a page does when NASA did not answer it: with no connection its route opens again, which
 * is the offline page. For a page's script.
 */
trait LeavesWhenOffline
{
    /**
     * $then runs at once when NASA $answered. When it did not, the connection is asked for on the
     * event loop: with none, while $route is still on screen, $route opens again and $then does
     * not run; otherwise $then runs.
     *
     * @param Closure(): void $then
     * @param array<array-key, mixed> $args what $route was opened with
     */
    private function unlessOffline(bool $answered, string $route, Closure $then, array $args = []): void
    {
        if ($answered) {
            $then();

            return;
        }

        app(Connection::class)->ask(function (bool $online) use ($route, $then, $args): void {
            if ($online || $this->navigator()->current() !== $route) {
                $then();

                return;
            }

            $this->window()->setTitle((string) config('main.title'));
            $this->navigator()->go($route, $args);
        });
    }
}
