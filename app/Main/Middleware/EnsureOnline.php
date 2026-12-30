<?php

namespace App\Main\Middleware;

use Closure;
use ReflectionException;
use Surface\Toolkits\View;
use App\Exceptions\Offline;
use App\Network\Connection;
use Surface\Toolkits\Navigation\Visit;

/**
 * A route that needs the network: with no connection, or when its controller finds there is
 * none, the offline page shows in its place. Its Retry opens the same route again.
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

        try {
            return $next($visit);
        } catch (Offline) {
            $this->connection->forget();

            return $this->offline($visit);
        }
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
