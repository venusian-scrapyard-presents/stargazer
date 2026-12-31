<?php

namespace App\Worlds\Catalog;

use Closure;
use App\Worlds\Workers;
use App\Settings\Setting;
use App\Network\Connection;
use App\Models\WorldCandidate;
use App\Models\PersistentVariable;
use App\Worlds\Gigs\KeepCandidates;

/**
 * NASA's list of dips in starlight, kept in the database. It starts from the list that came with the
 * app, and after that the archive is asked only for what has changed since the newest row held. All
 * of it is done by a worker and on the event loop: a page shows what is held, and is told of more.
 */
final class Candidates
{
    private bool $busy = false;

    private bool $filling = false;

    /** @var list<Closure(): void> */
    private array $waiting = [];

    public function __construct(private readonly string $directory) {}

    /**
     * The list is filled if it is empty, and brought up to date if it is time to; $then runs once
     * there is more to show, which is not at all when nothing has changed.
     *
     * @param Closure(): void $then
     */
    public function refresh(Closure $then): void
    {
        $empty = ! WorldCandidate::query()->exists();
        if (! $empty && ! $this->old()) {
            return;
        }

        $this->waiting[] = $then;
        if ($this->busy) {
            return;
        }
        $this->busy = true;
        $empty ? $this->fill() : $this->ask();
    }

    /** The list is being filled for the first time: what is in it so far says nothing of the whole. */
    public function filling(): bool
    {
        return $this->filling;
    }

    /** The archive was last asked longer ago than worlds.recheck_hours. */
    private function old(): bool
    {
        $checked = PersistentVariable::recall(Setting::WORLDS_CHECKED_AT->value);

        return ! is_string($checked) || now()->getTimestamp() - strtotime($checked) >= (int) config('worlds.recheck_hours') * 3600;
    }

    private function fill(): void
    {
        $this->filling = true;
        Workers::hand(new KeepCandidates(base_path('resources/worlds/candidates.json.gz')), function (): void {
            $this->filling = false;
            $this->tell();
            $this->ask();
        });
    }

    private function ask(): void
    {
        app(Connection::class)->ask(fn (bool $online) => $online ? $this->download() : $this->done());
    }

    private function download(): void
    {
        $newest = (string) WorldCandidate::query()->max('updated');
        $request = nasa()->exoplanet()->adql('select '.implode(',', (array) config('worlds.columns'))." from toi where rowupdate >= '{$newest}'");
        is_dir($this->directory) || mkdir($this->directory, 0755, true);
        $file = "{$this->directory}/candidates.json";

        app('http')->async()->timeout((int) config('worlds.light.download_seconds'))->sink($file)->get($request->url(), $request->query())->then(
            function ($response) use ($file): void {
                if (! $response->successful()) {
                    @unlink($file);
                    $this->done();

                    return;
                }
                Workers::hand(new KeepCandidates($file, once: true), function (mixed $kept): void {
                    // An answer that could not be read is asked for again next time.
                    if (! is_null($kept)) {
                        PersistentVariable::remember(Setting::WORLDS_CHECKED_AT->value, now('UTC')->toAtomString());
                    }
                    $kept > 0 && $this->tell();
                    $this->done();
                });
            },
            function () use ($file): void {
                @unlink($file);
                $this->done();
            },
        );
    }

    private function tell(): void
    {
        foreach ($this->waiting as $then) {
            $then();
        }
    }

    private function done(): void
    {
        [$this->busy, $this->waiting] = [false, []];
    }
}
