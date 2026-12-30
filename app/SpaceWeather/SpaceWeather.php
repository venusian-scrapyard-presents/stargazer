<?php

namespace App\SpaceWeather;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Asks DONKI for what the Sun has done lately and makes a Report of it. The first report is
 * made as the app starts, before there is a window. After that all eleven feeds are asked at
 * once on the event loop and waited for in a task of the loop's, so no page is held up: the
 * report is handed over when it is ready. A report stands for 'recheck_minutes'
 * (config/space-weather.php) before DONKI is asked again.
 */
final class SpaceWeather
{
    private ?Report $report = null;

    /** @var list<Closure(?Report): void> who is waiting on the asking under way */
    private array $waiting = [];

    private bool $asking = false;

    /** The report that stands; null before the first has come, or once it is too old. */
    public function standing(): ?Report
    {
        $stands = (int) config('space-weather.recheck_minutes') * 60;
        if (is_null($this->report) || time() - $this->report->at->getTimestamp() >= $stands) {
            return null;
        }

        return $this->report;
    }

    /** The standing report is let go: the next one is made from what DONKI answers then. */
    public function forget(): void
    {
        $this->report = null;
    }

    /**
     * Hands $then the report: the standing one on the loop's next turn, or a new one once DONKI
     * has answered. $then gets null when no feed answered at all.
     *
     * @param Closure(?Report): void $then
     */
    public function report(Closure $then): void
    {
        $loop = app('event-loop');

        if (! is_null($standing = $this->standing())) {
            $loop->at(0.0, static fn () => $then($standing));

            return;
        }

        $this->waiting[] = $then;
        if ($this->asking) {
            return;
        }
        $this->asking = true;

        $loop->async(function () use ($loop): void {
            $report = null;
            try {
                $report = $this->ask($loop);
            } finally {
                [$waiting, $this->waiting, $this->asking] = [$this->waiting, [], false];
                $this->report = $report ?? $this->report;
                foreach ($waiting as $each) {
                    $each($report);
                }
            }
        });
    }

    /**
     * The first report, made before the window opens so the Discover page has it as it first
     * renders. Nothing is on screen yet to hold up, so the feeds are waited for here, all at
     * once, each for at most 'startup_seconds'. With no answer the card asks again once the
     * page is up, and says that it is asking.
     */
    public function prepare(): void
    {
        try {
            $this->report = $this->ask(app('event-loop'), (int) config('space-weather.startup_seconds'));
        } catch (Throwable) {
            $this->report = null;
        }
    }

    /**
     * The last two weeks asked of DONKI and kept in the archive, then the report made from what the
     * archive holds: in a task of the loop's, or before the loop runs. A feed that did not answer
     * this time is named as missing, though what the archive held of it before is still used.
     */
    private function ask(object $loop, ?int $seconds = null): ?Report
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $from = $now->modify('-'.(int) config('space-weather.days_back').' days')->format('Y-m-d');
        $to = $now->format('Y-m-d');
        $archive = app(Archive::class);

        $promises = [];
        foreach (Feed::cases() as $feed) {
            $promises[$feed->value] = $feed->request($from, $to)->raw()->timeout($seconds ?? (int) config('space-weather.request_seconds'))->async();
        }

        $answered = [];
        foreach ($promises as $name => $promise) {
            try {
                $rows = $loop->await($promise);
                $archive->keep(Feed::from($name), is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [], $from, $to);
                $answered[$name] = true;
            } catch (Throwable) {
                // A feed that fails is left out; the report names it as missing.
            }
        }
        if ($answered === []) {
            return null;
        }

        $feeds = $archive->feeds($from, $to);

        return Report::from($feeds, $now, (array) config('space-weather'), array_values(array_diff(array_keys($feeds), array_keys($answered))));
    }
}
