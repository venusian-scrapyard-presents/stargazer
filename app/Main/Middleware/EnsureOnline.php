<?php

namespace App\Main\Middleware;

use Closure;
use ReflectionException;
use Surface\Toolkits\View;
use App\Network\Connection;
use Surface\Toolkits\Navigation\Visit;

/**
 * A route that needs the network: with no connection, by the last answer, the offline page shows
 * in its place, and opens the route again once there is one.
 */
final class EnsureOnline
{
    public function __construct(private readonly Connection $connection) {}

    /**
     * @throws ReflectionException
     */
    public function handle(Visit $visit, Closure $next): mixed
    {
        if (! $this->connection->available()) {
            return $this->offline($visit);
        }

        return $next($visit);
    }

    /**
     * @throws ReflectionException
     */
    private function offline(Visit $visit): null
    {
        View::render('views.offline.index', ['route' => $visit->name, 'args' => $visit->args]);

        return null;
    }
}
