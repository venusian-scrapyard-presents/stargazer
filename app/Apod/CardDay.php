<?php

namespace App\Apod;

use DateTimeImmutable;
use App\Models\ApodDay;

/**
 * An APOD day as an archive card shows it: its title and date, what kind of day it is (its icon
 * in assets/media/), its card picture on disk (null until it is), whether it has a picture at
 * all (when not, the explanation's first sentence stands in), and whether it is a favorite and
 * new (discovered, opened only once).
 */
final readonly class CardDay
{
    public function __construct(
        public string $date,
        public string $title,
        public string $when,
        public string $kind,
        public ?string $image,
        public bool $pictured,
        public string $blurb,
        public bool $liked,
        public bool $fresh,
    ) {}

    public static function from(ApodDay $day, ApodCatalog $catalog): self
    {
        $explanation = trim((string) $day->explanation);

        return new self(
            date: $day->date,
            title: trim((string) $day->title),
            when: (new DateTimeImmutable($day->date))->format('F j, Y'),
            kind: $day->kind(),
            image: $catalog->cardFile($day),
            pictured: $catalog->showsPicture($day),
            blurb: preg_match('/^.+?[.?!](?=\s|$)/us', $explanation, $found) ? $found[0] : $explanation,
            liked: (bool) $day->liked,
            fresh: (bool) $day->fresh,
        );
    }
}
