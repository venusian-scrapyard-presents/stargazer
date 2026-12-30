<?php

namespace App\SpaceWeather;

use DateTimeImmutable;

/**
 * One record of DONKI's catalog laid out as evidence: what it is, when, what was measured, and
 * the records DONKI ties it to. Opening one of those is the next piece of evidence.
 */
final readonly class Evidence
{
    /**
     * @param string $summary what happened, in a line
     * @param list<array{string, string}> $facts what was measured or decided, each a name and its value
     * @param ?string $note the analyst's own words
     * @param ?string $link the record's page at NASA's CCMC
     * @param list<string> $linked the ids of the records it is tied to
     * @param list<Front> $fronts the eruptions it can be drawn from: an eruption's own, a model run's inputs
     * @param ?array{class: string, began: ?DateTimeImmutable, peaked: DateTimeImmutable, ended: ?DateTimeImmutable, latitude: ?float, longitude: ?float} $flare
     * @param list<array{DateTimeImmutable, float}> $kp a storm's Kp readings, oldest first
     * @param list<string> $movies a model run's own animations
     * @param ?string $text a notice's own words
     * @param ?string $scene what its picture is of when it is not an eruption's journey alone: 'shock', 'stream',
     *                       'particles', 'belts', 'crossing', or 'sky' for an eruption as a coronagraph saw it
     * @param ?array{latitude: float, halfAngle: float, speed: float, crossed: DateTimeImmutable, side: ?string} $sky an eruption
     *                       measured only in the plane of the sky
     * @param ?string $where where it was seen: "Earth", "STEREO A"
     * @param ?string $caption what in its picture is measured and what is drawn from the usual physics
     */
    public function __construct(
        public string $id,
        public EvidenceKind $kind,
        public DateTimeImmutable $at,
        public string $summary,
        public array $facts = [],
        public ?string $note = null,
        public ?string $link = null,
        public array $linked = [],
        public array $fronts = [],
        public ?array $flare = null,
        public array $kp = [],
        public array $movies = [],
        public ?string $text = null,
        public ?string $scene = null,
        public ?string $where = null,
        public ?string $caption = null,
        public ?array $sky = null,
    ) {}

    /** Whether it has a picture that plays: an eruption's journey, or a scene of its own. */
    public function plays(): bool
    {
        return $this->fronts !== [] || ! is_null($this->scene);
    }

    /**
     * The stretch of time its map plays over: from just before its first eruption left until its
     * last has reached Earth or the map's edge, and where in it the clock starts.
     *
     * @return array{DateTimeImmutable, int, float} the first moment, the hours it spans, the hour the clock starts at
     */
    public function span(float $reach, DateTimeImmutable $now): array
    {
        $from = null;
        $to = null;
        foreach ($this->fronts as $front) {
            $left = $front->leftAt;
            // Out to the map's edge at its own pace: a day and a half for the fastest, about a week for the slowest.
            $seconds = (int) min(10 * 86_400, ($reach - Front::startAu()) / max(1e-9, $front->pace()));
            $gone = $left->modify("+{$seconds} seconds");

            $from = is_null($from) || $left < $from ? $left : $from;
            $to = is_null($to) || $gone > $to ? $gone : $to;
        }
        if (! is_null($this->sky)) {
            // From half an hour before it cleared the disc until it reaches the edge of the coronagraph's field.
            $second = 695_700.0 / $this->sky['speed'];
            $cleared = $this->sky['crossed']->modify('-'.(int) round(19.0 * $second).' seconds')->modify('-30 minutes');
            $left = $this->sky['crossed']->modify('+'.(int) round((Coronagraph::field() - 21.5) * $second).' seconds');

            return [$cleared, max(1, (int) ceil(($left->getTimestamp() - $cleared->getTimestamp()) / 3600)), 0.0];
        }

        if (is_null($from) || is_null($to)) {
            // No eruption to follow: the hours around when it was seen, played from their start.
            [$before, $hours] = match ($this->scene) {
                'stream' => [48, 72],
                'particles' => [3, 15],
                default => [12, 24],
            };

            return [$this->at->modify("-{$before} hours"), $hours, 0.0];
        }

        $from = $from->modify('-3 hours');
        $hours = max(1, (int) ceil(($to->getTimestamp() - $from->getTimestamp()) / 3600));
        $start = ($now->getTimestamp() - $from->getTimestamp()) / 3600;

        // An eruption still on its way starts at now; one long gone, or not yet left, plays from its start.
        return [$from, $hours, $start > 0 && $start < $hours ? $start : 0.0];
    }
}
