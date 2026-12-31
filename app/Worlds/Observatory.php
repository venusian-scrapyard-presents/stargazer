<?php

namespace App\Worlds;

use Closure;
use App\Network\Connection;
use App\Worlds\Gigs\FindBeat;
use App\Models\WorldCandidate;
use App\Models\WorldMeasurement;
use App\Worlds\Gigs\MeasureSizes;
use App\Worlds\Catalog\Candidates;

/**
 * The stars Other Worlds measures: the few that come with the app and every one on NASA's list,
 * their light, and the work done on it. What takes longer than a slice of a frame is a gig for a
 * worker, so the window never waits: its answer is handed over on the event loop when it is in.
 */
final class Observatory
{
    /** @var array<string, Light> each star's light, read once */
    private array $lights = [];

    /** @var ?list<string> the stars to start with, drawn once for each run of the app */
    private ?array $picks = null;

    /** The star the page opens on, chosen once for each run of the app. */
    private ?string $newest = null;

    public function __construct(private readonly Lights $keeper, private readonly Candidates $candidates) {}

    public function star(string $id): ?Star
    {
        $known = config("worlds.stars.{$id}");
        if (is_array($known)) {
            return $this->own($id, $known);
        }

        // One of the app's own stars is on NASA's list too, under its number there.
        foreach ((array) config('worlds.stars') as $own => $known) {
            if ("toi-{$known['toi']}" === $id) {
                return $this->own($own, $known);
            }
        }
        $candidate = WorldCandidate::named($id);

        return is_null($candidate) ? null : Star::of($candidate);
    }

    /** @param array<string, mixed> $known one of the app's own stars; one that came unsettled is settled once the list says so */
    private function own(string $id, array $known): Star
    {
        if (is_null($known['published']['outcome'] ?? null)) {
            $listed = WorldCandidate::query()->firstWhere('toi', $known['toi']);
            $known['published'] = [...$known['published'], 'outcome' => $listed?->outcome, 'updated' => is_null($listed?->outcome) ? null : $listed->updated];
        }

        return Star::from($id, $known);
    }

    /** The star of a row of NASA's list, which may be one of the app's own; null when the list lacks what measuring it needs. */
    public function listed(WorldCandidate $candidate): ?Star
    {
        return in_array($candidate->toi, array_column((array) config('worlds.stars'), 'toi'), true) ? $this->star($candidate->key()) : Star::of($candidate);
    }

    /** Whether the star's dips can be told by eye, as far as is known. */
    public function measurable(Star $star): bool
    {
        return is_null($star->tic) || (WorldCandidate::named($star->id)?->measurable ?? false);
    }

    /**
     * The stars to start with: the first of the app's own, to learn on, then others drawn from the
     * list, solved and unsolved, the same ones until the app is started again. Without a list or a
     * connection to fetch light with, the rest of the app's own.
     *
     * @return list<Star>
     */
    public function picks(): array
    {
        $own = array_keys((array) config('worlds.stars'));
        if (is_null($this->picks) && ! $this->candidates->filling() && app(Connection::class)->available() && WorldCandidate::query()->exists()) {
            $draw = static fn (bool $solved, int $most): array => WorldCandidate::query()
                ->where('measurable', true)
                ->whereNotIn('toi', array_column((array) config('worlds.stars'), 'toi'))
                ->when($solved, static fn ($query) => $query->whereNotNull('outcome'), static fn ($query) => $query->whereNull('outcome'))
                ->inRandomOrder()->take($most)->get()
                ->map(static fn (WorldCandidate $candidate): string => $candidate->key())->all();
            $this->picks = [$own[0], ...$draw(true, (int) config('worlds.start.solved')), ...$draw(false, (int) config('worlds.start.unsolved'))];
        }

        return array_values(array_filter(array_map($this->star(...), $this->picks ?? $own)));
    }

    /**
     * The star the page opens on: the one astronomers last updated of those nobody has settled, once
     * its light is here; until then the app's own first.
     */
    public function newest(): Star
    {
        if (is_null($this->newest) && ! $this->candidates->filling()) {
            $this->newest = $this->latest();
        }
        $star = is_null($this->newest) ? null : $this->star($this->newest);

        return is_null($star) || $this->keeper->state($star) !== LightState::HELD ? $this->star((string) array_key_first((array) config('worlds.stars'))) : $star;
    }

    /**
     * A dip nobody has settled and the user has not measured, the one astronomers updated last. With no
     * connection, the last of those whose light is here. Null when there is none, or no list yet.
     */
    public function unexplained(): ?Star
    {
        if ($this->candidates->filling()) {
            return null;
        }
        $online = app(Connection::class)->available();
        $left = WorldCandidate::query()->where('measurable', true)->whereNull('outcome')
            ->whereNotIn('toi', array_map(static fn (string $star): string => (string) (config('worlds.stars')[$star]['toi'] ?? substr($star, 4)), WorldMeasurement::query()->pluck('star')->all()))
            ->orderByDesc('updated')->orderByDesc('toi')->take($online ? 1 : 60)->get();
        foreach ($left as $candidate) {
            $star = $this->listed($candidate);
            if (! is_null($star) && ($online || $this->keeper->state($star) === LightState::HELD)) {
                return $star;
            }
        }

        return null;
    }

    private function latest(): ?string
    {
        return WorldCandidate::query()->where('measurable', true)->whereNull('outcome')->orderByDesc('updated')->orderByDesc('toi')->first()?->key();
    }

    /** The light of the star the page would open on is fetched; $then runs when it is here. */
    public function wantNewest(Closure $then): void
    {
        $this->newest();
        $star = is_null($this->newest) ? null : $this->star($this->newest);
        is_null($star) || $this->keeper->want($star, then: $then);
    }

    /** The star's light; null until it is here. */
    public function light(Star $star): ?Light
    {
        return $this->lights[$star->id] ??= $this->keeper->state($star) === LightState::HELD ? Light::read($this->keeper->path($star)) : null;
    }

    public function state(Star $star): LightState
    {
        return isset($this->lights[$star->id]) ? LightState::HELD : $this->keeper->state($star);
    }

    /** @param ?Closure(): void $then run once the star's light is here, or will not be */
    public function want(Star $star, bool $first = false, ?Closure $then = null): void
    {
        $this->keeper->want($star, $first, $then);
    }

    public function warm(): void
    {
        Workers::warm();
    }

    /**
     * The beat two marked dips mean.
     *
     * @param Closure(?Beat): void $then given null when the work could not be done
     */
    public function beat(Star $star, float $first, float $second, Closure $then): void
    {
        Workers::hand(new FindBeat($this->keeper->path($star), $first, $second, $star->windowHours), $then);
    }

    /**
     * Every size the star's light allows.
     *
     * @param Closure(?Sizes): void $then given null when the work could not be done
     */
    public function sizes(Star $star, Beat $beat, Closure $then): void
    {
        Workers::hand(new MeasureSizes($star, $beat->days, $beat->dots), $then);
    }
}
