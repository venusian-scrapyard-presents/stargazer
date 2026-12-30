<?php

namespace App\Earth;

use Closure;
use Throwable;
use DateTimeZone;
use DateTimeImmutable;
use ProjectSaturnStudios\Stargazer\EONET\Enums\EonetEventStatus;
use ProjectSaturnStudios\Stargazer\EONET\DataObjects\EonetEvent;

/**
 * Asks EONET what is happening on Earth and keeps the answer for 'recheck_minutes'
 * (config/earth.php). EONET is asked on the event loop and waited for in a task of the loop's,
 * so no page is held up: the events are handed over when they are in.
 */
final class Earth
{
    /** @var ?list<Event> the events that stand, the ones worth seeing first */
    private ?array $events = null;

    private ?DateTimeImmutable $at = null;

    /** @var list<Closure(?list<Event>): void> who is waiting on the asking under way */
    private array $waiting = [];

    private bool $asking = false;

    private bool $stale = false;

    /**
     * The events that stand; null before the first answer, or once it is too old.
     *
     * @return ?list<Event>
     */
    public function standing(): ?array
    {
        $stands = (int) config('earth.recheck_minutes') * 60;
        if (is_null($this->events) || is_null($this->at) || time() - $this->at->getTimestamp() >= $stands) {
            return null;
        }

        return $this->events;
    }

    /** When the events that stand were answered. */
    public function at(): ?DateTimeImmutable
    {
        return $this->at;
    }

    /**
     * Hands $then the events: the standing ones on the loop's next turn, or new ones once EONET
     * has answered. $then gets null when EONET did not answer.
     *
     * @param Closure(?list<Event>): void $then
     */
    public function events(Closure $then): void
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
            [$events, $at] = [null, null];
            try {
                $answer = $loop->await(nasa()->eonet()->events()
                    ->with('status', EonetEventStatus::OPEN)
                    ->with('days', (int) config('earth.days'))
                    ->raw()
                    ->timeout((float) config('earth.request_seconds'))
                    ->async());
                $rows = self::rows($answer);
                $events = self::read(array_map(EonetEvent::fromArray(...), $rows));
                $at = new DateTimeImmutable('now', new DateTimeZone('UTC'));
                $this->keep($rows);
            } catch (Throwable) {
                // EONET did not answer, or not in words that read: the last answer kept on disk
                // stands in, with the moment it was given. With none kept there is nothing.
                [$events, $at] = $this->kept();
            } finally {
                [$waiting, $this->waiting, $this->asking] = [$this->waiting, [], false];
                if (! is_null($events)) {
                    [$this->events, $this->at] = [$events, $at];
                }
                foreach ($waiting as $each) {
                    $each($events);
                }
            }
        });
    }

    /** Whether the events that stand are an earlier answer kept on disk, EONET not having answered since. */
    public function stale(): bool
    {
        return $this->stale;
    }

    /**
     * The events in EONET's answer, each as EONET worded it.
     *
     * @return list<array<string, mixed>>
     */
    public static function rows(mixed $answer): array
    {
        $rows = is_array($answer) ? ($answer['events'] ?? []) : [];

        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }

    /** @param list<array<string, mixed>> $rows EONET's answer, kept for when it does not answer */
    private function keep(array $rows): void
    {
        $this->stale = false;
        $folder = dirname($this->file());
        if (is_dir($folder) || mkdir($folder, 0755, true) || is_dir($folder)) {
            file_put_contents($this->file(), json_encode($rows));
        }
    }

    /**
     * The last answer kept on disk and when it was given; nulls when none is kept.
     *
     * @return array{?list<Event>, ?DateTimeImmutable}
     */
    private function kept(): array
    {
        $rows = is_file($this->file()) ? json_decode((string) file_get_contents($this->file()), true) : null;
        if (! is_array($rows)) {
            return [null, null];
        }

        try {
            $events = self::read(array_map(EonetEvent::fromArray(...), array_values(array_filter($rows, 'is_array'))));
        } catch (Throwable) {
            return [null, null];
        }
        $this->stale = true;

        return [$events, new DateTimeImmutable('@'.(int) filemtime($this->file()))];
    }

    private function file(): string
    {
        return storage_path('app/earth/events.json');
    }

    /**
     * EONET's events as the app's, the ones worth seeing first.
     *
     * @param iterable<\ProjectSaturnStudios\Stargazer\EONET\DataObjects\EonetEvent> $listed
     * @return list<Event>
     */
    public static function read(iterable $listed): array
    {
        $events = [];
        foreach ($listed as $each) {
            if (! is_null($event = Event::from($each))) {
                $events[] = $event;
            }
        }

        return Event::ordered($events);
    }
}
