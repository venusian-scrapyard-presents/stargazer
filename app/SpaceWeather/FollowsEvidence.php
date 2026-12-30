<?php

namespace App\SpaceWeather;

use App\Drawers\DrawerStack;

/**
 * A page's space weather: the report it shows, asked for without holding the page up, and the
 * trail of drawers opened from it. The briefing or a piece of evidence opens over the page, and
 * each record that one is tied to opens over it in turn; back closes the one on top. For a
 * page's script: the page makes $trail in its constructor and calls loadWeather() as it mounts.
 */
trait FollowsEvidence
{
    /** The report on show; null while DONKI is being asked, or when it did not answer. */
    public ?Report $weather = null;

    public bool $weatherFailed = false;

    /** The open drawers, the briefing or first piece of evidence at the bottom. */
    public DrawerStack $trail;

    /** A report that still stands is shown at once; otherwise DONKI is asked. */
    public function loadWeather(): void
    {
        $this->weather = app(SpaceWeather::class)->standing();
        if (is_null($this->weather)) {
            $this->askWeather();
        }
    }

    /** DONKI is asked on the event loop; the page is never held up, and fills in when it answers. */
    public function askWeather(): void
    {
        [$this->weather, $this->weatherFailed] = [null, false];

        app(SpaceWeather::class)->report(function (?Report $report): void {
            [$this->weather, $this->weatherFailed] = [$report, is_null($report)];
            $this->refresh();
        });
    }

    /** The briefing, over the page. */
    public function openWeather(): void
    {
        if (! is_null($this->weather) && is_null($this->trail->top())) {
            $this->trail->open(['kind' => 'briefing', 'report' => $this->weather]);
            $this->window()->setTitle('Space Weather');
        }
    }

    /** The record with $id, over whatever is open. One the catalog does not hold opens nothing. */
    public function openEvidence(string $id): void
    {
        // The trail follows what it was opened from, even if a newer report has come since.
        $report = $this->trail->top()['report'] ?? $this->evidenceSource();
        $evidence = $report?->catalog->evidence($id);
        if (is_null($evidence) || ($this->trail->top()['evidence'] ?? null) === $evidence) {
            return;
        }

        $this->trail->open(['kind' => 'evidence', 'report' => $report, 'evidence' => $evidence]);
        $this->window()->setTitle($evidence->kind->label());
    }

    /**
     * Evidence that is not one of the catalog's records, over whatever is open: a stretch of days
     * laid out to be played. $source is what its doors lead into.
     */
    public function openLaidOut(Evidence $evidence, object $source): void
    {
        $this->trail->open(['kind' => 'evidence', 'report' => $source, 'evidence' => $evidence]);
        $this->window()->setTitle($evidence->kind->label());
    }

    /**
     * What a record opened straight from the page belongs to: something with a catalog and the
     * moment "now" is counted from. The report on show; a page that shows another time answers
     * with that time's period.
     */
    protected function evidenceSource(): ?object
    {
        return $this->weather;
    }

    /** Back on the drawer on top: it slides out, and is removed once it has. */
    public function closeEvidence(): void
    {
        $closed = $this->trail->close();
        if (! is_null($closed)) {
            app('event-loop')->at(DrawerStack::outSeconds(), fn () => $this->trail->remove($closed) ? $this->refresh() : null);
        }

        $top = $this->trail->top();
        $this->window()->setTitle(match (true) {
            is_null($top) => (string) config('main.title'),
            $top['kind'] === 'briefing' => 'Space Weather',
            default => $top['evidence']->kind->label(),
        });
    }
}
