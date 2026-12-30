<?php

namespace App\SpaceWeather;

use DateTimeImmutable;

/** One event in DONKI's catalog, as a line of a chain: a flare, an eruption, a shock, a storm. */
final readonly class Happening
{
    /**
     * @param string $kind what it is, in words: "Solar flare"
     * @param string $summary what happened, in a line
     * @param list<string> $linked the ids of the events DONKI ties it to
     */
    public function __construct(
        public string $id,
        public string $kind,
        public DateTimeImmutable $at,
        public string $summary,
        public ?string $note,
        public ?string $link,
        public array $linked,
    ) {}
}
