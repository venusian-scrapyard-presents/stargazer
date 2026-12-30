<?php

namespace App\SpaceWeather;

use DateTimeImmutable;
use DateTimeZone;

/**
 * DONKI's records as one web of evidence. Every record names the records it is tied to, and the
 * ties run both ways: a flare names its eruption and the eruption its flare, a model run names
 * the eruptions it was made from and the shock that later arrived. The catalog holds each record
 * under its id and adds the ties DONKI leaves to be worked out: the model runs an eruption is
 * in, and the events a notice is about.
 */
final class Catalog
{
    /** @var array<string, array{EvidenceKind, object}> each record under its id */
    private array $records = [];

    /** @var array<string, list<string>> the model runs each eruption is in, newest first */
    private array $runsOf = [];

    /** @var array<string, list<string>> the notices sent about each event */
    private array $noticesOf = [];

    /** @var array<string, Evidence> what has been laid out already */
    private array $made = [];

    /**
     * @param array<string, ?iterable<object>> $feeds as Report::from() takes them
     */
    public function __construct(array $feeds)
    {
        $ids = [
            'flares' => [EvidenceKind::FLARE, 'flrID'],
            'cmes' => [EvidenceKind::ERUPTION, 'activityID'],
            'shocks' => [EvidenceKind::SHOCK, 'activityID'],
            'storms' => [EvidenceKind::STORM, 'gstID'],
            'particles' => [EvidenceKind::PARTICLES, 'sepID'],
            'belts' => [EvidenceKind::BELTS, 'rbeID'],
            'crossings' => [EvidenceKind::CROSSING, 'mpcID'],
            'streams' => [EvidenceKind::STREAM, 'hssID'],
            'notifications' => [EvidenceKind::NOTICE, 'messageID'],
        ];
        foreach ($ids as $feed => [$kind, $key]) {
            foreach (self::listed($feeds[$feed] ?? null) as $record) {
                $this->records[$record->{$key}] = [$kind, $record];
            }
        }

        $runs = self::listed($feeds['enlil'] ?? null);
        usort($runs, static fn (object $a, object $b): int => strcmp((string) $b->modelCompletionTime, (string) $a->modelCompletionTime));
        foreach ($runs as $run) {
            $this->records[$run->simulationID] = [EvidenceKind::RUN, $run];
            foreach (self::listed($run->cmeInputs) as $input) {
                if (! is_null($input->cmeid)) {
                    $this->runsOf[$input->cmeid][] = $run->simulationID;
                }
            }
        }

        foreach ($this->records as $id => [$kind, $record]) {
            if ($kind === EvidenceKind::NOTICE) {
                foreach (self::listed($record->linkedEvents) as $event) {
                    $this->noticesOf[$event->activityID][] = $id;
                }
            } else {
                foreach (self::listed($record->sentNotifications ?? null) as $sent) {
                    $this->noticesOf[$id][] = $sent->messageID;
                }
            }
        }
    }

    /** The record with $id laid out as evidence; null for one outside what was asked of DONKI. */
    public function evidence(string $id): ?Evidence
    {
        if (! isset($this->records[$id])) {
            return null;
        }

        return $this->made[$id] ??= $this->layOut($id, ...$this->records[$id]);
    }

    /** The data object DONKI's own row was made into, for a reader that needs what its evidence leaves out. */
    public function record(string $id): ?object
    {
        return $this->records[$id][1] ?? null;
    }

    /**
     * The records a piece of evidence is tied to that the catalog holds, the newest first.
     *
     * @return list<Evidence>
     */
    public function doors(Evidence $evidence): array
    {
        $doors = [];
        foreach ($evidence->linked as $id) {
            if ($id !== $evidence->id && ! is_null($door = $this->evidence($id))) {
                $doors[$id] = $door;
            }
        }
        $doors = array_values($doors);
        usort($doors, static fn (Evidence $a, Evidence $b): int => $b->at <=> $a->at);

        return $doors;
    }

    /**
     * Every record, the newest first; of one place when $place is given (EvidenceKind::place()).
     *
     * @return list<Evidence>
     */
    public function all(?string $place = null): array
    {
        $all = [];
        foreach ($this->records as $id => [$kind]) {
            if ((is_null($place) || $kind->place() === $place) && ! is_null($evidence = $this->evidence($id))) {
                $all[] = $evidence;
            }
        }
        usort($all, static fn (Evidence $a, Evidence $b): int => $b->at <=> $a->at);

        return $all;
    }

    private function layOut(string $id, EvidenceKind $kind, object $record): ?Evidence
    {
        return match ($kind) {
            EvidenceKind::ERUPTION => $this->eruption($id, $record),
            EvidenceKind::RUN => $this->run($id, $record),
            EvidenceKind::FLARE => $this->flare($id, $record),
            EvidenceKind::STORM => $this->storm($id, $record),
            EvidenceKind::NOTICE => $this->notice($id, $record),
            // A stretch of days is not one of DONKI's records: Period lays it out.
            EvidenceKind::PERIOD => null,
            default => $this->sighting($id, $kind, $record),
        };
    }

    private function eruption(string $id, object $cme): ?Evidence
    {
        $at = Report::time($cme->startTime);
        if (is_null($at)) {
            return null;
        }

        $best = null;
        foreach (self::listed($cme->cmeAnalyses) as $analysis) {
            if (is_null($best) || $analysis->isMostAccurate) {
                $best = $analysis;
            }
        }

        $facts = [['Left the Sun', self::when($at)]];
        if (! is_null($best?->speed)) {
            $facts[] = ['Speed', number_format($best->speed).' km/s'];
        }
        if (! is_null($best?->longitude) && ! is_null($best?->latitude)) {
            $facts[] = ['Direction', self::direction($best->longitude, $best->latitude)];
        } elseif (! is_null($best?->latitude)) {
            $facts[] = ['Angle in the sky', self::number(abs($best->latitude)).'° '.($best->latitude >= 0 ? 'north' : 'south').' of the Sun\'s equator'];
        }
        if (! is_null($best?->halfAngle)) {
            $facts[] = ['Spread', self::number($best->halfAngle).'° either side'];
        }
        if (($cme->sourceLocation ?? '') !== '') {
            $facts[] = ['Came from', $cme->sourceLocation.(is_null($cme->activeRegionNum) ? '' : ", active region {$cme->activeRegionNum}")];
        }
        if (! is_null($best?->measurementTechnique)) {
            $facts[] = ['Measured by', $best->measurementTechnique.(is_null($best->imageType) ? '' : " on {$best->imageType} images")];
        }
        if (($seen = self::instruments($cme->instruments)) !== '') {
            $facts[] = ['Seen by', $seen];
        }

        // Its place on the map: as the newest model run that has it reach Earth has it; with none, as the
        // newest run of all; with no run, as it was measured.
        $front = null;
        $runs = $this->runsOf[$id] ?? [];
        foreach ([true, false] as $reaching) {
            foreach ($runs as $runId) {
                $run = $this->records[$runId][1];
                if (is_null($front) && (! $reaching || ! is_null($run->estimatedShockArrivalTime))) {
                    foreach ($this->fronts($run) as $candidate) {
                        $front = $candidate->id === $id ? $candidate : $front;
                    }
                }
            }
        }
        $left = Report::time($best?->time21_5);
        if (is_null($front) && ! is_null($left) && ! is_null($best->longitude) && ! is_null($best->halfAngle) && ! is_null($best->speed)) {
            $front = new Front($id, $left, (float) $best->longitude, (float) $best->halfAngle, (float) $best->speed, null, false, []);
        }

        // Measured only in the plane of the sky: an angle from the Sun's equator, a width and a speed, and no
        // direction toward or away from Earth. It is drawn as the coronagraph saw it. Which side of the Sun it
        // left from is in the analyst's note alone: "seen to the NE", "visible to the west".
        $sky = null;
        if (is_null($front) && ! is_null($left) && ! is_null($best->latitude) && ! is_null($best->halfAngle) && ! is_null($best->speed) && $best->speed > 0) {
            $side = preg_match('/\\bto the (north|south)?(east|west)\\b|\\bto the [NS]{0,2}([EW])[NS]?\\b/i', (string) $cme->note, $found)
                ? (in_array(strtolower($found[2] !== '' ? $found[2] : $found[3]), ['east', 'e'], true) ? 'east' : 'west')
                : null;
            $sky = ['latitude' => (float) $best->latitude, 'halfAngle' => (float) $best->halfAngle, 'speed' => (float) $best->speed, 'crossed' => $left, 'side' => $side];
        }

        $summary = match (true) {
            ! is_null($sky) => sprintf('An eruption that left the Sun at about %s km/s. How far toward or away from Earth it was headed could not be measured.', number_format($sky['speed'])),
            is_null($front) => 'An eruption left the Sun. Its direction could not be measured.',
            $front->reachesEarth() => sprintf('An eruption that left the Sun at about %s km/s. The model has it reach Earth %s.', number_format($front->speed), self::when($front->arrival)),
            $runs !== [] => sprintf('An eruption that left the Sun at about %s km/s. The model has it miss Earth.', number_format($front->speed)),
            default => sprintf('An eruption that left the Sun at about %s km/s. No model run was made of it.', number_format($front->speed)),
        };

        return new Evidence(
            id: $id,
            kind: EvidenceKind::ERUPTION,
            at: $at,
            summary: $summary,
            facts: $facts,
            note: self::words($cme->note),
            link: $cme->link,
            linked: [...self::ids($cme->linkedEvents), ...array_slice($runs, 0, 6), ...($this->noticesOf[$id] ?? [])],
            fronts: is_null($front) ? [] : [$front],
            scene: is_null($sky) ? null : 'sky',
            caption: is_null($sky) ? null : 'The eruption as a coronagraph saw it, the Sun hidden behind a disc: north is up and east is to the left. Its angle from the Sun\'s equator, its width and its speed were measured in the plane of the sky'
                .(is_null($sky['side']) ? '; the analyst\'s note names no side, so it is drawn straight up or down.' : '; the side it left from is read from the analyst\'s note.')
                .' How far toward or away from Earth it was headed could not be measured, so it has no place on the map.',
            sky: $sky,
        );
    }

    private function run(string $id, object $run): ?Evidence
    {
        $at = Report::time($run->modelCompletionTime);
        if (is_null($at)) {
            return null;
        }

        $arrival = Report::time($run->estimatedShockArrivalTime);
        $kp = array_filter([$run->kp_18, $run->kp_90, $run->kp_135, $run->kp_180], static fn ($value): bool => ! is_null($value));

        $facts = [['Completed', self::when($at)]];
        $facts[] = ['At Earth', is_null($arrival) ? 'No arrival' : self::when($arrival).($run->isEarthGB ? ', a glancing blow' : '')];
        if ($kp !== []) {
            $scale = Report::scale((float) max($kp));
            $facts[] = ['Kp forecast', self::number((float) min($kp)).' to '.self::number((float) max($kp)).(is_null($scale) ? ', below storm level' : ", {$scale}")];
        }
        if (! is_null($run->estimatedDuration)) {
            $facts[] = ['Lasting', self::number((float) $run->estimatedDuration).' hours'];
        }
        foreach (self::listed($run->impactList) as $impact) {
            $when = Report::time($impact->arrivalTime);
            if (! is_null($impact->location) && ! is_null($when)) {
                $facts[] = [$impact->location, self::when($when).($impact->isGlancingBlow ? ', a glancing blow' : '')];
            }
        }

        $linked = [];
        foreach (self::listed($run->cmeInputs) as $input) {
            if (! is_null($input->cmeid)) {
                $linked[] = $input->cmeid;
            }
            array_push($linked, ...self::ids($input->ipsList));
        }

        $count = count(self::listed($run->cmeInputs));

        return new Evidence(
            id: $id,
            kind: EvidenceKind::RUN,
            at: $at,
            summary: sprintf(
                'A WSA-Enlil run of %s. %s',
                $count === 1 ? 'one eruption' : "{$count} eruptions",
                is_null($arrival) ? 'It has nothing reach Earth.' : 'It has '.($run->isEarthGB ? 'a glancing blow' : 'an arrival').' at Earth '.self::when($arrival).'.',
            ),
            facts: $facts,
            link: $run->link,
            linked: array_values(array_unique($linked)),
            fronts: $this->fronts($run),
            movies: $run->simulationOutputLinks,
        );
    }

    private function flare(string $id, object $flare): ?Evidence
    {
        $peak = Report::time($flare->peakTime ?? $flare->beginTime);
        if (is_null($peak)) {
            return null;
        }

        [$began, $ended] = [Report::time($flare->beginTime), Report::time($flare->endTime)];
        // "N15W74": degrees north or south of the Sun's equator, east or west of its middle as seen from Earth.
        [$latitude, $longitude] = preg_match('/^([NS])(\d+)([EW])(\d+)$/', (string) $flare->sourceLocation, $found)
            ? [($found[1] === 'N' ? 1 : -1) * (float) $found[2], ($found[3] === 'W' ? 1 : -1) * (float) $found[4]]
            : [null, null];

        $facts = [['Class', (string) $flare->classType]];
        if (! is_null($began)) {
            $facts[] = ['Began', self::when($began)];
        }
        $facts[] = ['Peaked', self::when($peak)];
        if (! is_null($ended)) {
            $facts[] = ['Ended', self::when($ended)];
        }
        if (($flare->sourceLocation ?? '') !== '') {
            $facts[] = ['On the Sun at', $flare->sourceLocation.(is_null($flare->activeRegionNum) ? '' : ", active region {$flare->activeRegionNum}")];
        }
        if (($seen = self::instruments($flare->instruments)) !== '') {
            $facts[] = ['Seen by', $seen];
        }

        return new Evidence(
            id: $id,
            kind: EvidenceKind::FLARE,
            at: $peak,
            summary: sprintf('A class %s flare%s.', $flare->classType, ($flare->sourceLocation ?? '') === '' ? '' : " at {$flare->sourceLocation}"),
            facts: $facts,
            note: self::words($flare->note),
            link: $flare->link,
            linked: [...self::ids($flare->linkedEvents), ...($this->noticesOf[$id] ?? [])],
            flare: ['class' => (string) $flare->classType, 'began' => $began, 'peaked' => $peak, 'ended' => $ended, 'latitude' => $latitude, 'longitude' => $longitude],
        );
    }

    private function storm(string $id, object $storm): ?Evidence
    {
        $at = Report::time($storm->startTime);
        if (is_null($at)) {
            return null;
        }

        $readings = [];
        foreach (self::listed($storm->allKpIndex) as $reading) {
            $when = Report::time($reading->observedTime);
            if (! is_null($when) && ! is_null($reading->kpIndex)) {
                $readings[] = [$when, (float) $reading->kpIndex];
            }
        }
        usort($readings, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
        $peak = $readings === [] ? null : max(array_column($readings, 1));

        $facts = [['Began', self::when($at)]];
        if (! is_null($peak)) {
            $facts[] = ['Kp reached', self::number($peak).(is_null($scale = Report::scale($peak)) ? '' : ", {$scale}")];
        }

        return new Evidence(
            id: $id,
            kind: EvidenceKind::STORM,
            at: $at,
            summary: is_null($peak) ? 'A geomagnetic storm began.' : 'A geomagnetic storm in which Kp reached '.self::number($peak).'.',
            facts: $facts,
            link: $storm->link,
            linked: [...self::ids($storm->linkedEvents), ...($this->noticesOf[$id] ?? [])],
            kp: $readings,
        );
    }

    private function notice(string $id, object $notice): ?Evidence
    {
        $at = Report::time($notice->messageIssueTime);
        if (is_null($at)) {
            return null;
        }

        $body = str_replace("\r", '', (string) $notice->messageBody);
        // The notice's own words start at its Summary heading.
        $text = preg_match('/## Summary:\s*(.*?)(?:\n## |\z)/s', $body, $found) ? $found[1] : preg_replace('/^##.*$/m', '', $body);
        $text = trim(preg_replace('/\n{3,}/', "\n\n", $text));

        return new Evidence(
            id: $id,
            kind: EvidenceKind::NOTICE,
            at: $at,
            summary: 'A notice about '.self::about((string) $notice->messageType).'.',
            facts: [['Issued', self::when($at)], ['Notice', $id]],
            link: $notice->messageURL,
            linked: self::ids($notice->linkedEvents),
            text: $text,
        );
    }

    /** A shock, a stream, a particle event, a belt enhancement or a magnetopause crossing: something an instrument saw. */
    private function sighting(string $id, EvidenceKind $kind, object $record): ?Evidence
    {
        $at = Report::time($record->eventTime);
        if (is_null($at)) {
            return null;
        }

        $where = $record->location ?? ($kind === EvidenceKind::SHOCK ? null : 'Earth');
        $linked = self::ids($record->linkedEvents);

        $facts = [['Seen', self::when($at)]];
        if (! is_null($record->location ?? null)) {
            $facts[] = ['At', $record->location];
        }
        if (($seen = self::instruments($record->instruments)) !== '') {
            $facts[] = ['Seen by', $seen];
        }

        // A shock is an eruption arriving: the eruptions DONKI ties it to are drawn on their way to it.
        $fronts = [];
        if ($kind === EvidenceKind::SHOCK) {
            foreach ($linked as $other) {
                if (($this->records[$other][0] ?? null) === EvidenceKind::ERUPTION) {
                    array_push($fronts, ...($this->evidence($other)?->fronts ?? []));
                }
            }
            foreach ($fronts as $front) {
                if ($where === 'Earth' && ! is_null($front->arrival)) {
                    $hours = ($at->getTimestamp() - $front->arrival->getTimestamp()) / 3600;
                    $facts[] = ['The model had it', self::when($front->arrival).', '.self::number(abs(round($hours, 1))).' hours '.($hours < 0 ? 'later than it came' : 'earlier than it came')];
                }
            }
        }

        [$summary, $scene, $caption] = match ($kind) {
            EvidenceKind::SHOCK => [
                'A shock in the solar wind passed '.($where ?? 'a spacecraft').'.',
                'shock',
                $fronts === []
                    ? 'The ring marks where and when the shock was seen. DONKI ties it to no eruption, so nothing is drawn on its way.'
                    : 'The eruption DONKI ties the shock to, on its way out, and a ring where and when the shock was seen. The eruption\'s pace is the model\'s, or its speed as measured near the Sun.',
            ],
            EvidenceKind::STREAM => [
                'A fast stream of solar wind reached Earth.',
                'stream',
                'A stream flows from one patch of the Sun, and the Sun\'s turning winds it into a spiral arm that sweeps past the planets. When it reached Earth is measured; the arm is drawn for a wind of 600 km/s, a usual speed for one, since DONKI records no speed.',
            ],
            EvidenceKind::PARTICLES => [
                'Energetic particles from the Sun were detected.',
                'particles',
                'Energetic particles follow the spiral of the Sun\'s magnetic field, here the line that leads to Earth for a wind of 400 km/s. When they were detected is measured; the particles are drawn slower than they travel, so they can be seen.',
            ],
            EvidenceKind::BELTS => [
                'Earth\'s radiation belts were enhanced.',
                'belts',
                'Earth from above its north pole, the Sun to the left, with its two radiation belts and the orbit of the satellite that saw the outer one fill. When it filled is measured; the belts\' sizes are their usual ones.',
            ],
            default => [
                'Earth\'s magnetic shield was pushed inside a satellite\'s orbit.',
                'crossing',
                'Earth from above its north pole, the Sun to the left. The solar wind presses Earth\'s magnetic shield in; here it crosses inside the orbit of the satellite that found itself outside it. When it crossed is measured; the shield\'s shape and its usual distance are the standard model\'s.',
            ],
        };

        return new Evidence(
            id: $id,
            kind: $kind,
            at: $at,
            summary: $summary,
            facts: $facts,
            link: $record->link,
            linked: [...$linked, ...($this->noticesOf[$id] ?? [])],
            fronts: $fronts,
            scene: $scene,
            where: $where,
            caption: $caption,
        );
    }

    /**
     * A model run's eruptions as fronts, each with the run's arrival at Earth.
     *
     * @return list<Front>
     */
    private function fronts(object $run): array
    {
        $arrival = Report::time($run->estimatedShockArrivalTime);
        $targets = [];
        foreach (self::listed($run->impactList) as $impact) {
            if (! is_null($impact->location)) {
                $targets[] = ['location' => $impact->location, 'arrival' => Report::time($impact->arrivalTime), 'glancing' => (bool) $impact->isGlancingBlow];
            }
        }

        $fronts = [];
        foreach (self::listed($run->cmeInputs) as $input) {
            $left = Report::time($input->time21_5);
            $id = $input->cmeid ?? $input->cmeStartTime;
            if (is_null($left) || is_null($id) || is_null($input->longitude) || is_null($input->halfAngle) || is_null($input->speed)) {
                continue;
            }
            $fronts[] = new Front($id, $left, (float) $input->longitude, (float) $input->halfAngle, (float) $input->speed, $arrival, (bool) $run->isEarthGB, $targets);
        }

        return $fronts;
    }

    /** "45° west of the Sun–Earth line, 5° north": where an eruption is headed. */
    private static function direction(float $longitude, float $latitude): string
    {
        $across = abs($longitude) < 0.5 ? 'along the Sun–Earth line' : self::number(abs($longitude)).'° '.($longitude > 0 ? 'west' : 'east').' of the Sun–Earth line';
        $up = abs($latitude) < 0.5 ? '' : ', '.self::number(abs($latitude)).'° '.($latitude > 0 ? 'north' : 'south');

        return $across.$up;
    }

    /** What a notice's type means: "a coronal mass ejection". */
    private static function about(string $type): string
    {
        return match (strtoupper($type)) {
            'CME' => 'a coronal mass ejection',
            'FLR' => 'a solar flare',
            'GST' => 'a geomagnetic storm',
            'IPS' => 'an interplanetary shock',
            'SEP' => 'solar energetic particles',
            'RBE' => 'a radiation belt enhancement',
            'MPC' => 'a magnetopause crossing',
            'HSS' => 'a high speed stream',
            'REPORT' => 'the week\'s space weather',
            default => 'space weather',
        };
    }

    /** "ACE, IMAP and SOLAR-1": the spacecraft behind a record's instruments. */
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

        return $crafts === [] ? $last : implode(', ', $crafts).' and '.$last;
    }

    /** @return list<string> */
    private static function ids(mixed $linked): array
    {
        $ids = [];
        foreach (self::listed($linked) as $event) {
            $ids[] = $event->activityID;
        }

        return $ids;
    }

    private static function words(?string $note): ?string
    {
        $note = trim((string) $note);

        return $note === '' ? null : $note;
    }

    /** A moment in the user's timezone: "Wed 23 Dec, 09:52". */
    private static function when(DateTimeImmutable $at): string
    {
        return $at->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('D j M, H:i');
    }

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
