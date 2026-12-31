<?php

namespace Tests\Support;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Promise\Create;
use Psr\Http\Message\RequestInterface;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Exception\ConnectException;
use Voyager\NutsAndBolts\DataObjects\Carbon;
use Voyager\Pipeline\Pipeline;
use Surface\Toolkits\View;
use Surface\Toolkits\Views\Component;
use Surface\Toolkits\Views\MountedView;
use Surface\Toolkits\Navigation\Visit;
use Surface\Toolkits\Navigation\Navigator;
use Surface\Toolkits\Navigation\ToolkitPageRoute;
use Voyager\Core\Bootstrap\BootProviders;
use Voyager\Core\Bootstrap\LoadConfiguration;
use Voyager\Core\Bootstrap\RegisterProviders;
use Voyager\Core\Bootstrap\LoadEnvironmentVariables;

/**
 * Stargazer for a feature test, with no window and no network: its routes, middleware, controllers
 * and services over a database in memory, a folder of its own for pictures, and what NASA answers.
 * It is noon on 15 June 2026.
 */
final class BootsStargazer
{
    /** @var list<string> each request made, "METHOD url" */
    public array $asked = [];

    /** @var array<string, string> what answers a request ("METHOD url") holding the key: its body, or 'down' */
    public array $answers = [];

    public readonly string $pictures;

    public function __construct()
    {
        Carbon::setTestNow('2026-06-15 12:00:00');

        foreach (['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:'] as $name => $value) {
            putenv("{$name}={$value}");
            [$_ENV[$name], $_SERVER[$name]] = [$value, $value];
        }

        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->bootstrapWith([LoadEnvironmentVariables::class, LoadConfiguration::class, RegisterProviders::class, BootProviders::class]);
        if (config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('The tests must not open the app\'s own database.');
        }

        $migrator = $app->make('migrator');
        $migrator->getRepository()->createRepository();
        $migrator->run([$app->basePath('database/migrations')]);

        $this->pictures = sys_get_temp_dir().'/stargazer-tests-'.bin2hex(random_bytes(6));
        mkdir($this->pictures, 0755, true);

        app('http')->globalMiddleware(fn (callable $handler): \Closure => function (RequestInterface $request, array $options): PromiseInterface {
            $this->asked[] = $asked = $request->getMethod().' '.$request->getUri();
            foreach ($this->answers as $part => $answer) {
                if (str_contains($asked, $part)) {
                    return $answer === 'down'
                        ? Create::rejectionFor(new ConnectException('There is no connection.', $request))
                        : $this->arrives($answer, $options['sink'] ?? null);
                }
            }

            return Create::rejectionFor(new \RuntimeException("Nothing answers {$asked}."));
        });
    }

    /** What a server answers: a file is written where it was asked to be. */
    private function arrives(string $body, ?string $sink): PromiseInterface
    {
        if (! is_null($sink)) {
            file_put_contents($sink, $body);
        }

        return Create::promiseFor(new Response(200, [], $body));
    }

    /** What $asks hands to its callback: the app gives its answers that way. */
    public function given(\Closure $asks): mixed
    {
        $answer = app('event-loop')->promise();
        $asks(static fn (mixed $given = null) => $answer->resolve($given));

        return $answer->wait();
    }

    /** A route opened as a window opens it, through its middleware and its controller: the view the user is given. */
    public function open(string $route): ViewGiven
    {
        app()->registerInstance(Navigator::class, new class(app()) extends Navigator
        {
            public function render(string|Component $view, array $props = [], ?string $window = null): MountedView
            {
                throw new ViewGiven($view, $props);
            }
        });
        View::serve(app());
        ToolkitPageRoute::clear();
        require app()->basePath('routes/navigation.php');
        [$controller, $action] = ToolkitPageRoute::find($route);

        try {
            (new Pipeline(app()))
                ->send(new Visit($route, [], app(Navigator::class)))
                ->through(ToolkitPageRoute::named($route)->middlewareGiven())
                ->then(static fn () => app($controller)->{$action}());
        } catch (ViewGiven $given) {
            return $given;
        }

        throw new \RuntimeException("The route [{$route}] gave no view.");
    }

    public function close(): void
    {
        Carbon::setTestNow();
        array_map(unlink(...), glob($this->pictures.'/*') ?: []);
        rmdir($this->pictures);
    }
}
