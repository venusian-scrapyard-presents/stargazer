<?php

namespace App\Worlds;

use App\Toast\Toaster;
use App\Drawers\DrawerStack;
use App\Models\WorldMeasurement;
use Surface\Toolkits\Views\ViewFinder;

/**
 * A page a star can be measured over: the bench slides in over it, and what the user keeps is
 * shown on the page. For a page's script: the page makes $benches in its constructor, and shows
 * them with <WorldBenches>.
 */
trait OpensStars
{
    /** The star being measured, and one sliding out. */
    public DrawerStack $benches;

    /** What a bench is made of is read while the page has nothing to do, so the first star opens as soon as the rest. */
    private function readyBenches(): void
    {
        (new ViewFinder(app()))->component('components.world-bench', []);
    }

    public function openStar(string $id): void
    {
        $star = app(Observatory::class)->star($id);
        if (is_null($star) || ! is_null($this->benches->top())) {
            return;
        }
        if (! app(Observatory::class)->measurable($star)) {
            app(Toaster::class)->show('Its dips are too faint to mark by eye.');

            return;
        }

        $kept = WorldMeasurement::of($star);
        is_null($kept) || app(News::class)->told($kept);
        $this->benches->open(['star' => $star, 'kept' => $kept]);
        $this->window()->setTitle($star->name);
    }

    public function closeStar(): void
    {
        $closed = $this->benches->close();
        if (! is_null($closed)) {
            app('event-loop')->at(DrawerStack::outSeconds(), fn () => $this->benches->remove($closed) ? $this->refresh() : null);
        }
        $this->window()->setTitle((string) config('main.title'));
    }

    /** The user kept a measurement, or said what they think: the bench it came from has it. */
    public function keepStar(WorldMeasurement $measurement): void
    {
        app(News::class)->told($measurement);
        if (! is_null($top = $this->benches->top())) {
            $this->benches->update($top['key'], ['kept' => $measurement]);
        }
    }
}
