<?php

namespace App\SpaceWeather;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * What DONKI's catalog says about the Sun and Earth at one moment: a verdict in a line, what is
 * on its way, which systems on Earth are affected, and the strings of linked events behind it.
 * DONKI is NASA's research catalog; NOAA's Space Weather Prediction Center gives the official
 * forecasts, and the page says so.
 */
final readonly class Report
{
    /**
     * @param string $headline the verdict, in a line
     * @param string $detail what the verdict rests on, in a sentence or two
     * @param ?DateTimeImmutable $arrival when the next eruption is expected at Earth
     * @param ?float $kp the highest Kp the model forecasts for that arrival
     * @param list<Front> $fronts the eruptions on their way out, oldest first
     * @param list<SystemFlag> $systems radio, power and positioning, satellites and crews
     * @param list<list<Happening>> $chains strings of linked events, the newest string first, each oldest first
     * @param ?array{id: string, issued: DateTimeImmutable, kind: string, text: string, link: ?string} $notice the forecasters' newest notice
     * @param list<string> $missing the feeds that did not answer
     * @param Catalog $catalog every record behind the report, each as evidence that opens the records it is tied to
     */
    public function __construct(
        public DateTimeImmutable $at,
        public Outlook $outlook,
        public string $headline,
        public string $detail,
        public ?DateTimeImmutable $arrival,
        public ?float $kp,
        public array $fronts,
        public array $systems,
        public array $chains,
        public ?array $notice,
        public array $missing,
        public Catalog $catalog,
    ) {}

    /**
     * The report for $now from what DONKI answered. $feeds holds the data objects of each feed
     * under 'enlil', 'analyses', 'cmes', 'flares', 'storms', 'shocks', 'particles', 'belts',
     * 'crossings', 'streams' and 'notifications'; a feed left out or null did not answer.
     *
     * @param array<string, ?iterable<object>> $feeds
     * @param array<string, mixed> $rules config/space-weather.php
     * @param list<string> $unanswered feeds that did not answer this time, though $feeds holds what was kept of them before
     */
    public static function from(array $feeds, DateTimeImmutable $now, array $rules, array $unanswered = []): self
    {
        $names = ['enlil', 'analyses', 'cmes', 'flares', 'storms', 'shocks', 'particles', 'belts', 'crossings', 'streams', 'notifications'];
        $missing = array_values(array_filter($names, static fn (string $name): bool => is_null($feeds[$name] ?? null) || in_array($name, $unanswered, true)));
        $feed = static fn (string $name): array => self::listed($feeds[$name] ?? null);

        $fronts = self::fronts($feed('enlil'), $now, (float) $rules['reach_au']);
        $stands = (int) $rules['arrival_stands_hours'] * 3600;

        // The next arrival at Earth: the soonest still to come, or just past.
        $next = null;
        $kp = null;
        foreach (self::runs($feed('enlil')) as $run) {
            $arrival = self::time($run->estimatedShockArrivalTime);
            if (is_null($arrival) || $arrival->getTimestamp() < $now->getTimestamp() - $stands) {
                continue;
            }
            if (is_null($next) || $arrival < $next) {
                $next = $arrival;
                $forecast = array_filter([$run->kp_18, $run->kp_90, $run->kp_135, $run->kp_180], static fn ($value): bool => ! is_null($value));
                $kp = $forecast === [] ? null : (float) max($forecast);
            }
        }
        $glancing = false;
        foreach ($fronts as $front) {
            if (! is_null($next) && $front->arrival == $next) {
                $glancing = $front->glancing;
            }
        }

        // A storm under way: the highest Kp observed in the hours a storm stands for.
        $observed = null;
        $since = $now->getTimestamp() - (int) $rules['storm_hours'] * 3600;
        foreach ($feed('storms') as $storm) {
            foreach (self::listed($storm->allKpIndex) as $reading) {
                $at = self::time($reading->observedTime);
                if (! is_null($at) && $at->getTimestamp() >= $since && ! is_null($reading->kpIndex)) {
                    $observed = max($observed ?? 0.0, (float) $reading->kpIndex);
                }
            }
        }

        $stormKp = (float) $rules['storm_kp'];
        $systems = [
            self::radio($feed('flares'), $now, $rules),
            self::power($observed, $kp, $next, $stormKp),
            self::orbit($feed('particles'), $feed('belts'), $now, (int) $rules['particle_hours']),
        ];

        [$outlook, $headline, $detail] = self::verdict($now, $next, $kp, $glancing, $observed, $stormKp, $systems);

        return new self(
            at: $now,
            outlook: $outlook,
            headline: $headline,
            detail: $detail,
            arrival: $next,
            kp: $kp,
            fronts: $fronts,
            systems: $systems,
            chains: self::chains($feeds, (int) $rules['chains']),
            notice: self::notice($feed('notifications')),
            missing: $missing,
            catalog: new Catalog($feeds),
        );
    }

    /**
     * What is worth following right now, the most pressing first: each eruption still on its way
     * to Earth, the soonest first, then what reached Earth in the last $hours hours, then the
     * strongest flare of those hours. At most $most, each with what to call it and a line saying when.
     *
     * @return list<array{evidence: Evidence, title: string, when: string}>
     */
    public function worthFollowing(int $most, int $hours): array
    {
        $found = [];

        $fronts = array_filter($this->fronts, fn (Front $front): bool => ! is_null($front->arrival) && $front->arrival > $this->at);
        usort($fronts, static fn (Front $a, Front $b): int => $a->arrival <=> $b->arrival);
        foreach ($fronts as $front) {
            if (! is_null($evidence = $this->catalog->evidence($front->id))) {
                $found[$evidence->id] = ['evidence' => $evidence, 'title' => 'Eruption of '.$evidence->at->format('j M'), 'when' => ($front->glancing ? 'Glances Earth ' : 'Reaches Earth ').self::away($front->arrival, $this->at)];
            }
        }

        $since = $this->at->getTimestamp() - $hours * 3600;
        foreach ($this->catalog->all('earth') as $record) {
            if ($record->at->getTimestamp() >= $since) {
                $found[$record->id] ??= ['evidence' => $record, 'title' => $record->kind->label(), 'when' => ucfirst(self::away($record->at, $this->at))];
            }
        }

        $strongest = null;
        foreach ($this->catalog->all('sun') as $record) {
            if ($record->kind === EvidenceKind::FLARE && $record->at->getTimestamp() >= $since
                && (is_null($strongest) || self::flareRank($record->flare['class']) > self::flareRank($strongest->flare['class']))) {
                $strongest = $record;
            }
        }
        if (! is_null($strongest)) {
            $found[$strongest->id] ??= ['evidence' => $strongest, 'title' => 'Class '.$strongest->flare['class'].' flare', 'when' => 'Peaked '.self::away($strongest->at, $this->at)];
        }

        return array_slice(array_values($found), 0, $most);
    }

    /** The hours the map's scrubber spans, from its first moment: before now, and past the last arrival at Earth. */
    public function span(array $rules): array
    {
        $from = $this->at->modify('-'.(int) $rules['hours_before'].' hours');
        $last = $this->at;
        foreach ($this->fronts as $front) {
            if (! is_null($front->arrival) && $front->arrival > $last) {
                $last = $front->arrival;
            }
        }
        $hours = max((int) $rules['least_hours'], (int) ceil(($last->getTimestamp() - $from->getTimestamp()) / 3600) + (int) $rules['hours_after']);

        return [$from, $hours];
    }

    /** A DONKI time ("2026-12-23T14:52Z") as a moment; null when there is none or it does not read. */
    public static function time(?string $stamp): ?DateTimeImmutable
    {
        if (is_null($stamp) || $stamp === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($stamp, new DateTimeZone('UTC'));
        } catch (Throwable) {
            return null;
        }
    }

    /** How NOAA's scale names a Kp: "G2 (moderate)"; null below a storm. */
    public static function scale(float $kp): ?string
    {
        return match (true) {
            $kp >= 9 => 'G5 (extreme)',
            $kp >= 8 => 'G4 (severe)',
            $kp >= 7 => 'G3 (strong)',
            $kp >= 6 => 'G2 (moderate)',
            $kp >= 5 => 'G1 (minor)',
            default => null,
        };
    }

    /** "in 2 days", "in 5 hours", "3 hours ago": how far $when is from $now. */
    public static function away(DateTimeImmutable $when, DateTimeImmutable $now): string
    {
        $seconds = $when->getTimestamp() - $now->getTimestamp();
        $span = abs($seconds);
        $words = match (true) {
            $span < 5400 => max(1, (int) round($span / 60)).' minutes',
            $span < 129_600 => (int) round($span / 3600).' hours',
            default => (int) round($span / 86_400).' days',
        };
        $words = preg_replace('/^1 (\w+)s$/', '1 $1', $words);

        return $seconds >= 0 ? "in {$words}" : "{$words} ago";
    }

    /**
     * @param list<SystemFlag> $systems
     * @return array{Outlook, string, string}
     */
    private static function verdict(DateTimeImmutable $now, ?DateTimeImmutable $next, ?float $kp, bool $glancing, ?float $observed, float $stormKp, array $systems): array
    {
        if (! is_null($observed) && $observed >= $stormKp) {
            return [
                Outlook::STORM,
                'A geomagnetic storm is under way.',
                sprintf('Kp reached %s in the last day: %s on NOAA\'s scale.', self::number($observed), self::scale($observed)),
            ];
        }

        if (! is_null($next)) {
            $storm = ! is_null($kp) && $kp >= $stormKp;
            $what = $glancing ? 'A glancing blow from a solar eruption' : 'A solar eruption';
            $verb = $next >= $now ? 'is expected at Earth' : 'was expected at Earth';
            $strength = match (true) {
                is_null($kp) => 'The model gives no Kp for it.',
                $storm => sprintf('The model forecasts Kp up to %s: a %s geomagnetic storm.', self::number($kp), self::scale($kp)),
                default => sprintf('The model forecasts Kp up to %s, below storm level.', self::number($kp)),
            };

            return [$storm ? Outlook::STORM : Outlook::WATCH, "{$what} {$verb} ".self::away($next, $now).'.', $strength];
        }

        foreach ($systems as $system) {
            if ($system->flagged) {
                return [Outlook::WATCH, 'Nothing is headed for Earth, but the Sun is active.', $system->reason];
            }
        }

        return [Outlook::QUIET, 'Quiet. Nothing is headed for Earth.', 'No eruption in the models reaches Earth, and no storm is under way.'];
    }

    /**
     * @param list<object> $flares
     * @param array<string, mixed> $rules
     */
    private static function radio(array $flares, DateTimeImmutable $now, array $rules): SystemFlag
    {
        $since = $now->getTimestamp() - (int) $rules['radio_hours'] * 3600;
        $strongest = null;
        foreach ($flares as $flare) {
            $peak = self::time($flare->peakTime ?? $flare->beginTime);
            if (is_null($peak) || $peak->getTimestamp() < $since || is_null($flare->classType)) {
                continue;
            }
            if (is_null($strongest) || self::flareRank($flare->classType) > self::flareRank($strongest[0])) {
                $strongest = [$flare->classType, $peak];
            }
        }

        $days = (int) round((int) $rules['radio_hours'] / 24);
        if (is_null($strongest)) {
            return new SystemFlag('Radio', false, "No flares in the last {$days} days.");
        }

        [$class, $peak] = $strongest;
        if (in_array(strtoupper($class[0]), $rules['radio_flares'], true)) {
            return new SystemFlag('Radio', true, sprintf('A class %s flare peaked %s. Flares this strong black out HF radio on the sunlit side of Earth.', $class, self::away($peak, $now)));
        }

        return new SystemFlag('Radio', false, sprintf('The strongest flare in the last %d days was a %s, too weak to disturb radio.', $days, $class));
    }

    private static function power(?float $observed, ?float $forecast, ?DateTimeImmutable $arrival, float $stormKp): SystemFlag
    {
        $name = 'Power and positioning';

        return match (true) {
            ! is_null($observed) && $observed >= $stormKp => new SystemFlag($name, true, sprintf('Kp reached %s in the last day. Storms this size induce currents in power lines and degrade precise GPS.', self::number($observed))),
            ! is_null($forecast) && $forecast >= $stormKp => new SystemFlag($name, true, sprintf('Kp up to %s is forecast with the coming arrival, enough to disturb power grids and precise GPS.', self::number($forecast))),
            ! is_null($forecast) && ! is_null($arrival) => new SystemFlag($name, false, sprintf('Kp up to %s is forecast with the coming arrival, below the level that disturbs grids or GPS.', self::number($forecast))),
            default => new SystemFlag($name, false, 'No geomagnetic storm is under way or forecast.'),
        };
    }

    /**
     * @param list<object> $particles
     * @param list<object> $belts
     */
    private static function orbit(array $particles, array $belts, DateTimeImmutable $now, int $hours): SystemFlag
    {
        $name = 'Satellites and crews';
        $since = $now->getTimestamp() - $hours * 3600;
        $newest = static function (array $events) use ($since): ?DateTimeImmutable {
            $found = null;
            foreach ($events as $event) {
                $at = self::time($event->eventTime);
                if (! is_null($at) && $at->getTimestamp() >= $since && (is_null($found) || $at > $found)) {
                    $found = $at;
                }
            }

            return $found;
        };

        if (! is_null($at = $newest($particles))) {
            return new SystemFlag($name, true, sprintf('Energetic particles from the Sun were detected %s. They raise the radiation dose in orbit and upset electronics.', self::away($at, $now)));
        }
        if (! is_null($at = $newest($belts))) {
            return new SystemFlag($name, true, sprintf('The radiation belts were enhanced %s, which charges and wears satellites in high orbits.', self::away($at, $now)));
        }

        return new SystemFlag($name, false, sprintf('No particle events or radiation belt enhancements in the last %d days.', (int) round($hours / 24)));
    }

    /**
     * The eruptions still inside the map at $now, each from the newest model run that holds it.
     *
     * @param list<object> $enlil
     * @return list<Front>
     */
    private static function fronts(array $enlil, DateTimeImmutable $now, float $reach): array
    {
        // An eruption is in several runs. The newest run that has it reach Earth stands; with none,
        // the newest run of all.
        $runs = self::runs($enlil);
        usort($runs, static fn (object $a, object $b): int => is_null($a->estimatedShockArrivalTime) <=> is_null($b->estimatedShockArrivalTime));

        $fronts = [];
        foreach ($runs as $run) {
            $arrival = self::time($run->estimatedShockArrivalTime);
            $targets = [];
            foreach (self::listed($run->impactList) as $impact) {
                if (! is_null($impact->location)) {
                    $targets[] = ['location' => $impact->location, 'arrival' => self::time($impact->arrivalTime), 'glancing' => (bool) $impact->isGlancingBlow];
                }
            }

            foreach (self::listed($run->cmeInputs) as $input) {
                $left = self::time($input->time21_5);
                $id = $input->cmeid ?? $input->cmeStartTime;
                if (is_null($left) || is_null($id) || isset($fronts[$id]) || is_null($input->longitude) || is_null($input->halfAngle) || is_null($input->speed)) {
                    continue;
                }

                $front = new Front($id, $left, (float) $input->longitude, (float) $input->halfAngle, (float) $input->speed, $arrival, (bool) $run->isEarthGB, $targets);
                $out = $front->distance($now);
                if (! is_null($out) && $out > $reach && (is_null($arrival) || $arrival < $now)) {
                    continue;
                }
                $fronts[$id] = $front;
            }
        }

        $fronts = array_values($fronts);
        usort($fronts, static fn (Front $a, Front $b): int => $a->leftAt <=> $b->leftAt);

        return $fronts;
    }

    /**
     * The model runs, the newest completed first.
     *
     * @param list<object> $enlil
     * @return list<object>
     */
    private static function runs(array $enlil): array
    {
        usort($enlil, static fn (object $a, object $b): int => strcmp((string) $b->modelCompletionTime, (string) $a->modelCompletionTime));

        return $enlil;
    }

    /**
     * Every event as a line, tied into strings by DONKI's links.
     *
     * @param array<string, ?iterable<object>> $feeds
     * @return list<list<Happening>>
     */
    private static function chains(array $feeds, int $most): array
    {
        $events = [];
        $add = static function (?string $id, string $kind, ?string $stamp, string $summary, ?string $note, ?string $link, mixed $linked) use (&$events): void {
            $at = self::time($stamp);
            if (is_null($id) || is_null($at)) {
                return;
            }
            $ids = [];
            foreach (self::listed($linked) as $other) {
                $ids[] = $other->activityID;
            }
            $events[$id] = new Happening($id, $kind, $at, $summary, ($note ?? '') === '' ? null : trim($note), $link, $ids);
        };
        $seen = static fn (object $event): string => self::instruments($event->instruments ?? null);

        foreach (self::listed($feeds['flares'] ?? null) as $flare) {
            $where = ($flare->sourceLocation ?? '') === '' ? '' : " at {$flare->sourceLocation}";
            $add($flare->flrID, 'Solar flare', $flare->peakTime ?? $flare->beginTime, "Class {$flare->classType}{$where}.", $flare->note, $flare->link, $flare->linkedEvents);
        }
        foreach (self::listed($feeds['cmes'] ?? null) as $cme) {
            $best = null;
            foreach (self::listed($cme->cmeAnalyses) as $analysis) {
                if (is_null($best) || $analysis->isMostAccurate) {
                    $best = $analysis;
                }
            }
            $summary = is_null($best?->speed) ? 'An eruption left the Sun.' : sprintf('An eruption left the Sun at about %d km/s.', (int) round($best->speed));
            $add($cme->activityID, 'Coronal mass ejection', $cme->startTime, $summary, $cme->note, $cme->link, $cme->linkedEvents);
        }
        foreach (self::listed($feeds['shocks'] ?? null) as $shock) {
            $add($shock->activityID, 'Interplanetary shock', $shock->eventTime, 'A shock passed '.($shock->location ?? 'a spacecraft').'.'.$seen($shock), null, $shock->link, $shock->linkedEvents);
        }
        foreach (self::listed($feeds['storms'] ?? null) as $storm) {
            $peak = null;
            foreach (self::listed($storm->allKpIndex) as $reading) {
                $peak = max($peak ?? 0.0, (float) $reading->kpIndex);
            }
            $add($storm->gstID, 'Geomagnetic storm', $storm->startTime, is_null($peak) ? 'A geomagnetic storm began.' : 'A geomagnetic storm began; Kp reached '.self::number($peak).'.', null, $storm->link, $storm->linkedEvents);
        }
        foreach (self::listed($feeds['particles'] ?? null) as $event) {
            $add($event->sepID, 'Solar energetic particles', $event->eventTime, 'Energetic particles from the Sun were detected.'.$seen($event), null, $event->link, $event->linkedEvents);
        }
        foreach (self::listed($feeds['belts'] ?? null) as $event) {
            $add($event->rbeID, 'Radiation belt enhancement', $event->eventTime, 'Earth\'s radiation belts were enhanced.'.$seen($event), null, $event->link, $event->linkedEvents);
        }
        foreach (self::listed($feeds['crossings'] ?? null) as $event) {
            $add($event->mpcID, 'Magnetopause crossing', $event->eventTime, 'Earth\'s magnetic shield was pushed inside a satellite\'s orbit.'.$seen($event), null, $event->link, $event->linkedEvents);
        }
        foreach (self::listed($feeds['streams'] ?? null) as $event) {
            $add($event->hssID, 'High speed stream', $event->eventTime, 'A fast stream of solar wind reached Earth.'.$seen($event), null, $event->link, $event->linkedEvents);
        }

        // Events DONKI links, in either direction, belong to one string.
        $string = array_combine(array_keys($events), array_keys($events));
        $root = static function (string $id) use (&$string): string {
            while ($string[$id] !== $id) {
                $id = $string[$id] = $string[$string[$id]];
            }

            return $id;
        };
        foreach ($events as $id => $event) {
            foreach ($event->linked as $other) {
                if (isset($events[$other])) {
                    $string[$root($id)] = $root($other);
                }
            }
        }

        $chains = [];
        foreach ($events as $id => $event) {
            $chains[$root($id)][] = $event;
        }
        foreach ($chains as &$chain) {
            usort($chain, static fn (Happening $a, Happening $b): int => $a->at <=> $b->at);
        }
        unset($chain);

        // An eruption tied to nothing is on the map already; alone it tells no story.
        $chains = array_values(array_filter(
            $chains,
            static fn (array $chain): bool => count($chain) > 1 || $chain[0]->kind !== 'Coronal mass ejection',
        ));
        usort($chains, static fn (array $a, array $b): int => $b[count($b) - 1]->at <=> $a[count($a) - 1]->at);

        return array_slice($chains, 0, $most);
    }

    /**
     * The forecasters' newest notice, cut to its summary.
     *
     * @param list<object> $notifications
     * @return ?array{id: string, issued: DateTimeImmutable, kind: string, text: string, link: ?string}
     */
    private static function notice(array $notifications): ?array
    {
        $newest = null;
        foreach ($notifications as $notification) {
            $issued = self::time($notification->messageIssueTime);
            if (! is_null($issued) && ! is_null($notification->messageBody) && (is_null($newest) || $issued > $newest[0])) {
                $newest = [$issued, $notification];
            }
        }
        if (is_null($newest)) {
            return null;
        }

        [$issued, $notification] = $newest;
        $body = str_replace("\r", '', $notification->messageBody);
        // The notice's own words start at its Summary heading and end at its Notes.
        $text = preg_match('/## Summary:\s*(.*?)(?:\n## |\z)/s', $body, $found) ? $found[1] : preg_replace('/^##.*$/m', '', $body);
        $text = trim(preg_replace('/\n{3,}/', "\n\n", $text));

        return ['id' => $notification->messageID, 'issued' => $issued, 'kind' => (string) ($notification->messageType ?? 'Notice'), 'text' => $text, 'link' => $notification->messageURL];
    }

    /** " Seen by ACE and SOLAR-1." for an event's instruments; nothing for none. */
    private static function instruments(mixed $instruments): string
    {
        $crafts = [];
        foreach (self::listed($instruments) as $instrument) {
            $crafts[strtok($instrument->displayName, ':')] = true;
        }
        $crafts = array_keys($crafts);
        if ($crafts === []) {
            return '';
        }
        $last = array_pop($crafts);

        return ' Seen by '.($crafts === [] ? $last : implode(', ', $crafts).' and '.$last).'.';
    }

    /** A flare class as a number that orders flares: X2.2 above M9, above C9.7. */
    private static function flareRank(string $class): float
    {
        $band = ['A' => 0, 'B' => 1, 'C' => 2, 'M' => 3, 'X' => 4][strtoupper($class[0] ?? '')] ?? -1;

        return $band * 100 + (float) substr($class, 1);
    }

    /** A Kp without a needless ".0": 4, 5.33. */
    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /** @return list<object> */
    private static function listed(mixed $items): array
    {
        if (is_null($items)) {
            return [];
        }

        return is_array($items) ? array_values($items) : array_values(iterator_to_array($items, false));
    }
}
