<?php

namespace App\Worlds;

use Closure;
use App\Models\WorldCandidate;
use App\Worlds\Gigs\PrepareLight;
use Voyager\NutsAndBolts\Collection;
use ProjectSaturnStudios\Stargazer\MAST\MastAPIService;

/**
 * The light of the stars that do not come with the app: fetched from MAST on the event loop, a
 * couple at a time, made ready by a worker, and kept on disk for good. A star somebody has opened
 * goes ahead of those fetched for later.
 */
final class Lights
{
    /** @var list<Star> waiting their turn, the next first */
    private array $queue = [];

    /** @var array<string, true> being fetched */
    private array $coming = [];

    /** @var array<string, LightState> how the last try ended, where it did not end in light */
    private array $ended = [];

    /** @var array<string, list<Closure(): void>> who is told when a star's light is in, or will not be */
    private array $waiting = [];

    public function __construct(private readonly string $directory) {}

    public static function make(): self
    {
        return new self(storage_path('app/worlds'));
    }

    /** Where a star's light is kept: with the app for the stars it ships, else on disk. */
    public function path(Star $star): string
    {
        return is_null($star->tic) ? base_path("resources/worlds/{$star->id}.json") : "{$this->directory}/{$star->id}.json";
    }

    public function state(Star $star): LightState
    {
        return match (true) {
            is_file($this->path($star)) => LightState::HELD,
            isset($this->coming[$star->id]) || in_array($star->id, array_column($this->queue, 'id'), true) => LightState::COMING,
            default => $this->ended[$star->id] ?? LightState::AWAY,
        };
    }

    /**
     * The star's light is fetched if it is not here; $then runs once it is, or it is known that it
     * will not be.
     *
     * @param bool $first ahead of what is already waiting
     * @param ?Closure(): void $then
     */
    public function want(Star $star, bool $first = false, ?Closure $then = null): void
    {
        $state = $this->state($star);
        if ($state === LightState::HELD) {
            return;
        }
        if (! is_null($then)) {
            $this->waiting[$star->id][] = $then;
        }
        if (isset($this->coming[$star->id])) {
            return;
        }

        unset($this->ended[$star->id]);
        $others = array_values(array_filter($this->queue, static fn (Star $other): bool => $other->id !== $star->id));
        $this->queue = $first ? [$star, ...$others] : ($state === LightState::COMING ? $this->queue : [...$this->queue, $star]);
        $this->next();
    }

    private function next(): void
    {
        while ($this->queue !== [] && count($this->coming) < (int) config('worlds.light.at_once')) {
            $star = array_shift($this->queue);
            $this->coming[$star->id] = true;
            $this->fetch($star);
        }
    }

    private function fetch(Star $star): void
    {
        nasa()->mast()->lightCurves($star->tic)->timeout((float) config('worlds.light.ask_seconds'))->async()->then(
            function (Collection $files) use ($star): void {
                if ($files->isEmpty()) {
                    $this->done($star, LightState::NONE);

                    return;
                }
                $this->download($star, MastAPIService::address($files->last()));
            },
            fn () => $this->done($star, LightState::FAILED),
        );
    }

    private function download(Star $star, string $address): void
    {
        is_dir($this->directory) || mkdir($this->directory, 0755, true);
        $part = "{$this->directory}/{$star->id}.fits";

        app('http')->async()->timeout((int) config('worlds.light.download_seconds'))->sink($part)->get($address)->then(
            function ($response) use ($star, $part): void {
                if (! $response->successful()) {
                    @unlink($part);
                    $this->done($star, LightState::FAILED);

                    return;
                }
                $this->prepare($star, $part);
            },
            function () use ($star, $part): void {
                @unlink($part);
                $this->done($star, LightState::FAILED);
            },
        );
    }

    private function prepare(Star $star, string $part): void
    {
        $gig = new PrepareLight($part, $this->path($star), $star->published->hours / 24, $star->windowHours);
        Workers::hand($gig, function (mixed $measurable) use ($star, $part): void {
            if (is_null($measurable)) {
                @unlink($part);
                $this->done($star, LightState::NONE);

                return;
            }
            // The light itself says what the numbers only guessed: whether its dips can be told by eye.
            WorldCandidate::query()->where('toi', substr($star->id, 4))->update(['measurable' => $measurable]);
            $this->done($star, LightState::HELD);
        });
    }

    private function done(Star $star, LightState $state): void
    {
        unset($this->coming[$star->id]);
        if ($state !== LightState::HELD) {
            $this->ended[$star->id] = $state;
        }

        $waiting = $this->waiting[$star->id] ?? [];
        unset($this->waiting[$star->id]);
        foreach ($waiting as $then) {
            $then();
        }
        $this->next();
    }
}
