<?php

use App\Network\LeavesWhenOffline;
use Tests\Support\BootsStargazer;
use Surface\Toolkits\Views\ViewFinder;

/** What a page does when NASA did not answer it. */
beforeEach(fn () => $this->app = new BootsStargazer());

afterEach(fn () => $this->app->close());

/** A page searching for the moon, that tells $told where the user ends up. */
function searchPage(string $on_screen, Closure $told): object
{
    return new class($on_screen, $told)
    {
        use LeavesWhenOffline;

        public function __construct(private string $on_screen, private Closure $told) {}

        public function navigator(): object
        {
            return $this;
        }

        public function window(): object
        {
            return $this;
        }

        public function setTitle(string $title): void {}

        public function current(): string
        {
            return $this->on_screen;
        }

        public function go(string $route, array $args): void
        {
            ($this->told)([$route, $args]);
        }

        public function answered(bool $answered): void
        {
            $this->unlessOffline($answered, '/search', fn () => ($this->told)('stays'), ['query' => 'moon']);
        }
    };
}

it('opens its route again, as it was opened, only with no connection and while it is on screen', function (bool $answered, string $connection, string $on_screen, mixed $ends) {
    $this->app->answers = ['HEAD' => $connection];

    expect($this->app->given(fn (Closure $told) => searchPage($on_screen, $told)->answered($answered)))->toBe($ends);
})->with([
    'NASA answered' => [true, 'down', '/search', 'stays'],
    'no connection' => [false, 'down', '/search', ['/search', ['query' => 'moon']]],
    'a connection' => [false, '', '/search', 'stays'],
    'the user has moved on' => [false, 'down', '/library', 'stays'],
]);

it('puts Discover\'s words on a plain card when there is no hero to show', function () {
    $this->app->answers = ['HEAD' => '', 'http' => 'down'];
    $page = (new ViewFinder(app()))->component('views.discover.index', ['slides' => []]);
    $page->mounted();
    app('event-loop')->until(static fn (): bool => $page->slides !== []);

    expect($page->slides[0]->title)->toBe('Adventure Awaits')
        ->and($page->slides[0]->image)->toBeNull()
        ->and($page->slides[0]->opens)->toBeNull();
});
