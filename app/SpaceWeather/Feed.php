<?php

namespace App\SpaceWeather;

use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\Cme;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\Flare;
use ProjectSaturnStudios\Stargazer\PendingNasaRequest;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\CmeAnalysis;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\Notification;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\HighSpeedStream;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\GeomagneticStorm;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\WsaEnlilSimulation;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\InterplanetaryShock;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\MagnetopauseCrossing;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\SolarEnergeticParticle;
use ProjectSaturnStudios\Stargazer\DONKI\DataObjects\RadiationBeltEnhancement;

/**
 * DONKI's eleven feeds, each by the name Report::from() and the catalog know it by: how it is
 * asked for, what a row of it is made into, and where a row's id and its moment are.
 */
enum Feed: string
{
    case ENLIL = 'enlil';
    case ANALYSES = 'analyses';
    case CMES = 'cmes';
    case FLARES = 'flares';
    case STORMS = 'storms';
    case SHOCKS = 'shocks';
    case PARTICLES = 'particles';
    case BELTS = 'belts';
    case CROSSINGS = 'crossings';
    case STREAMS = 'streams';
    case NOTIFICATIONS = 'notifications';

    /** The request for the feed's records from $from to $to, as dates. */
    public function request(string $from, string $to): PendingNasaRequest
    {
        $donki = nasa()->donki();

        return match ($this) {
            self::ENLIL => $donki->wsaEnlilSimulations($from, $to),
            self::ANALYSES => $donki->cmeAnalysis($from, $to),
            self::CMES => $donki->cme($from, $to),
            self::FLARES => $donki->flr($from, $to),
            self::STORMS => $donki->gst($from, $to),
            self::SHOCKS => $donki->ips($from, $to),
            self::PARTICLES => $donki->sep($from, $to),
            self::BELTS => $donki->rbe($from, $to),
            self::CROSSINGS => $donki->mpc($from, $to),
            self::STREAMS => $donki->hss($from, $to),
            self::NOTIFICATIONS => $donki->notifications($from, $to),
        };
    }

    /** The feed's name at DONKI, which a recording files its rows under: "FLR", "WSAEnlilSimulations". */
    public function endpoint(): string
    {
        return match ($this) {
            self::ENLIL => 'WSAEnlilSimulations',
            self::ANALYSES => 'CMEAnalysis',
            self::CMES => 'CME',
            self::FLARES => 'FLR',
            self::STORMS => 'GST',
            self::SHOCKS => 'IPS',
            self::PARTICLES => 'SEP',
            self::BELTS => 'RBE',
            self::CROSSINGS => 'MPC',
            self::STREAMS => 'HSS',
            self::NOTIFICATIONS => 'notifications',
        };
    }

    /** One row of the feed, as NASA sent it, made into its data object. */
    public function make(array $row): object
    {
        return match ($this) {
            self::ENLIL => WsaEnlilSimulation::fromArray($row),
            self::ANALYSES => CmeAnalysis::fromArray($row),
            self::CMES => Cme::fromArray($row),
            self::FLARES => Flare::fromArray($row),
            self::STORMS => GeomagneticStorm::fromArray($row),
            self::SHOCKS => InterplanetaryShock::fromArray($row),
            self::PARTICLES => SolarEnergeticParticle::fromArray($row),
            self::BELTS => RadiationBeltEnhancement::fromArray($row),
            self::CROSSINGS => MagnetopauseCrossing::fromArray($row),
            self::STREAMS => HighSpeedStream::fromArray($row),
            self::NOTIFICATIONS => Notification::fromArray($row),
        };
    }

    /** A row's own id; null for a row with none, which is not kept. An analysis has none of its own. */
    public function id(array $row): ?string
    {
        $id = match ($this) {
            self::ENLIL => $row['simulationID'] ?? null,
            self::ANALYSES => isset($row['associatedCMEID'], $row['time21_5']) ? $row['associatedCMEID'].'@'.$row['time21_5'].'#'.($row['versionId'] ?? 0).($row['measurementTechnique'] ?? '') : null,
            self::CMES, self::SHOCKS => $row['activityID'] ?? null,
            self::FLARES => $row['flrID'] ?? null,
            self::STORMS => $row['gstID'] ?? null,
            self::PARTICLES => $row['sepID'] ?? null,
            self::BELTS => $row['rbeID'] ?? null,
            self::CROSSINGS => $row['mpcID'] ?? null,
            self::STREAMS => $row['hssID'] ?? null,
            self::NOTIFICATIONS => $row['messageID'] ?? null,
        };

        return is_string($id) && $id !== '' ? $id : null;
    }

    /** When a row happened, as DONKI words it. */
    public function moment(array $row): ?string
    {
        $moment = match ($this) {
            self::ENLIL => $row['modelCompletionTime'] ?? null,
            self::ANALYSES => $row['time21_5'] ?? $row['associatedCMEstartTime'] ?? null,
            self::CMES, self::STORMS => $row['startTime'] ?? null,
            self::FLARES => $row['peakTime'] ?? $row['beginTime'] ?? null,
            self::NOTIFICATIONS => $row['messageIssueTime'] ?? null,
            default => $row['eventTime'] ?? null,
        };

        return is_string($moment) && $moment !== '' ? $moment : null;
    }

    /** What orders a row among its kind: a flare by its class, a storm by its highest Kp; null for the rest. */
    public function strength(array $row): ?float
    {
        if ($this === self::FLARES && is_string($row['classType'] ?? null) && $row['classType'] !== '') {
            $band = ['A' => 0, 'B' => 1, 'C' => 2, 'M' => 3, 'X' => 4][strtoupper($row['classType'][0])] ?? 0;

            return $band * 100 + (float) substr($row['classType'], 1);
        }
        if ($this === self::STORMS) {
            $kp = array_column((array) ($row['allKpIndex'] ?? []), 'kpIndex');

            return $kp === [] ? null : (float) max($kp);
        }

        return null;
    }

    /** What a search reads of a row: what it is, its class, where, the analyst's note, a notice's words. */
    public function words(array $row): string
    {
        $parts = [$this->kind()?->label(), $row['classType'] ?? null, $row['sourceLocation'] ?? null, $row['location'] ?? null, $row['note'] ?? null, $row['messageType'] ?? null, $row['messageBody'] ?? null, $this->id($row)];
        foreach ((array) ($row['instruments'] ?? []) as $instrument) {
            $parts[] = $instrument['displayName'] ?? null;
        }

        return mb_strtolower(implode(' ', array_filter($parts, 'is_string')));
    }

    /** The feed whose records are of $kind; null for a kind that is no record of DONKI's. */
    public static function of(EvidenceKind $kind): ?self
    {
        foreach (self::cases() as $feed) {
            if ($feed->kind() === $kind) {
                return $feed;
            }
        }

        return null;
    }

    /** What the feed's records are in the catalog; null for the analyses, which are part of their eruptions. */
    public function kind(): ?EvidenceKind
    {
        return match ($this) {
            self::ENLIL => EvidenceKind::RUN,
            self::ANALYSES => null,
            self::CMES => EvidenceKind::ERUPTION,
            self::FLARES => EvidenceKind::FLARE,
            self::STORMS => EvidenceKind::STORM,
            self::SHOCKS => EvidenceKind::SHOCK,
            self::PARTICLES => EvidenceKind::PARTICLES,
            self::BELTS => EvidenceKind::BELTS,
            self::CROSSINGS => EvidenceKind::CROSSING,
            self::STREAMS => EvidenceKind::STREAM,
            self::NOTIFICATIONS => EvidenceKind::NOTICE,
        };
    }
}
