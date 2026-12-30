<?php

namespace App\SpaceWeather\Simulator;

use DateTimeImmutable;
use App\SpaceWeather\Feed;

/**
 * A run written down the way DONKI writes its catalog: each eruption a row of the eruption feed,
 * each arrival a row of the shock feed, and what an arrival does at Earth a row of the storm or the
 * magnetopause crossing feed, all tied to each other. A catalog, the map, the evidence
 * drawers and a recording read those rows exactly as they read NASA's.
 */
final class Record
{
    /**
     * @param list<Launch> $launches the eruptions the run carried, with the values it carried them at
     * @param ?Effects $effects what the wind brings to Earth, and the flare $subject left with; null for arrivals alone
     * @param ?string $subject the id of the eruption the run is worked from
     * @return array<string, list<array<string, mixed>>> by feed name, as Recording::period() and Recording::pack() take them
     */
    public static function rows(array $launches, Outcome $outcome, ?Effects $effects = null, ?string $subject = null): array
    {
        $shocks = [];
        $storms = [];
        $crossings = [];
        $reached = [];
        foreach ($outcome->arrivals as $number => $arrival) {
            $moment = $arrival->at->format('Y-m-d\TH:i');
            $id = sprintf('%s:00-IPS-%03d', $moment, $number + 1);
            $reached[$arrival->launch][] = $id;
            $shocks[] = [
                'catalog' => self::catalog(),
                'activityID' => $id,
                'location' => $arrival->target,
                'eventTime' => $moment.'Z',
                'link' => null,
                'instruments' => [['displayName' => sprintf('Simulated: the leading edge arrives at %s km/s, %s° off the eruption\'s heading', number_format($arrival->speed), number_format($arrival->offAxis))]],
                'linkedEvents' => [['activityID' => $arrival->launch]],
            ];

            // What the arrival does at Earth, by the wind it brings: a storm from Kp 5, NOAA's G1, and a
            // crossing when the shield is pressed inside the geostationary satellites' orbit.
            if (is_null($effects) || $arrival->target !== 'Earth') {
                continue;
            }
            $kp = round($effects->kp($arrival->speed), 2);
            if (! is_null(Effects::storm($kp))) {
                $storm = sprintf('%s:00-GST-%03d', $moment, count($storms) + 1);
                $reached[$arrival->launch][] = $storm;
                $storms[] = [
                    'gstID' => $storm,
                    'startTime' => $moment.'Z',
                    'allKpIndex' => [['observedTime' => $moment.'Z', 'kpIndex' => $kp, 'source' => 'Simulated by Newell et al. (2008)']],
                    'link' => null,
                    'linkedEvents' => [['activityID' => $arrival->launch], ['activityID' => $id]],
                ];
            }
            if ($effects->standoff($arrival->speed) < Effects::geostationary()) {
                $crossing = sprintf('%s:00-MPC-%03d', $moment, count($crossings) + 1);
                $reached[$arrival->launch][] = $crossing;
                $crossings[] = [
                    'mpcID' => $crossing,
                    'eventTime' => $moment.'Z',
                    'instruments' => [['displayName' => sprintf('Simulated by Shue et al. (1998): the shield pressed in to %.1f Earth radii', $effects->standoff($arrival->speed))]],
                    'link' => null,
                    'linkedEvents' => [['activityID' => $arrival->launch], ['activityID' => $id]],
                ];
            }
        }

        // The flare the subject left with, where the eruption's heading puts it on the side of the Sun
        // that faces Earth. Its moment is the eruption's start: 21.5 solar radii back at its speed.
        $flares = [];
        foreach ($launches as $launch) {
            if (is_null($effects?->flare) || $launch->id !== $subject || abs($launch->longitude) > 90.0) {
                continue;
            }
            $peak = $launch->leftAt->modify('-'.(int) round(20.5 * 695_700.0 / $launch->speed).' seconds')->format('Y-m-d\TH:i');
            $flare = $peak.':00-FLR-001';
            $reached[$launch->id][] = $flare;
            $flares[] = [
                'flrID' => $flare,
                'catalog' => self::catalog(),
                'instruments' => [['displayName' => 'Stargazer simulator']],
                'beginTime' => $peak.'Z',
                'peakTime' => $peak.'Z',
                'endTime' => null,
                'classType' => $effects->flare,
                'sourceLocation' => sprintf('%s%02d%s%02d', $launch->latitude < 0 ? 'S' : 'N', abs(round($launch->latitude)), $launch->longitude < 0 ? 'E' : 'W', abs(round($launch->longitude))),
                'link' => null,
                'linkedEvents' => [['activityID' => $launch->id]],
            ];
        }

        $eruptions = [];
        foreach ($launches as $launch) {
            $left = $launch->leftAt->format('Y-m-d\TH:i\Z');
            $eruptions[] = [
                'catalog' => self::catalog(),
                'activityID' => $launch->id,
                'startTime' => $left,
                'sourceLocation' => '',
                'note' => 'Carried out by the simulator with the drag-based model, at a solar wind of '.number_format($outcome->conditions->wind).' km/s. A simplified estimate, never a forecast.',
                'link' => null,
                'instruments' => [['displayName' => 'Stargazer simulator']],
                'cmeAnalyses' => [[
                    'isMostAccurate' => true,
                    'time21_5' => $left,
                    'latitude' => $launch->latitude,
                    'longitude' => $launch->longitude,
                    'halfAngle' => $launch->halfAngle,
                    'speed' => $launch->speed,
                    'type' => self::speedType($launch->speed),
                    'note' => '',
                ]],
                'linkedEvents' => array_map(static fn (string $id): array => ['activityID' => $id], $reached[$launch->id] ?? []),
            ];
        }

        return [Feed::FLARES->value => $flares, Feed::CMES->value => $eruptions, Feed::SHOCKS->value => $shocks, Feed::STORMS->value => $storms, Feed::CROSSINGS->value => $crossings];
    }

    /**
     * The first and last day the rows cover, as dates.
     *
     * @param list<Launch> $launches
     * @return array{string, string}
     */
    public static function days(array $launches, Outcome $outcome): array
    {
        $moments = array_map(static fn (Launch $launch): DateTimeImmutable => $launch->leftAt, $launches);
        foreach ($outcome->arrivals as $arrival) {
            $moments[] = $arrival->at;
        }

        return [min($moments)->format('Y-m-d'), max($moments)->format('Y-m-d')];
    }

    /** An eruption's id as DONKI forms one, from the moment it crossed 21.5 solar radii. */
    public static function eruptionId(DateTimeImmutable $leftAt, int $number = 1): string
    {
        return sprintf('%s:00-CME-%03d', $leftAt->format('Y-m-d\TH:i'), $number);
    }

    /** The catalog name every simulated row carries, where NASA's carry "M2M_CATALOG". */
    public static function catalog(): string
    {
        return 'STARGAZER_SIMULATOR';
    }

    /** CCMC's speed classes: S below 500 km/s, C to 999, O to 1,999, R to 2,999, ER from 3,000. */
    private static function speedType(float $speed): string
    {
        return match (true) {
            $speed < 500.0 => 'S',
            $speed < 1000.0 => 'C',
            $speed < 2000.0 => 'O',
            $speed < 3000.0 => 'R',
            default => 'ER',
        };
    }
}
