<?php

namespace App\Discover;

use App\Models\ApodDay;

/**
 * How the Discover hero lays a day out.
 */
enum HeroTemplate: string
{
    /** The picture fills the hero, with the copy over it: a picture wide enough to be cropped to the band. */
    case FULL = 'full';

    /** The copy in a column of its own on the left, a playing video beside it. */
    case SPLIT = 'split';

    /**
     * How the hero lays $day out, or null when it has no place for it:
     *
     * - a video NASA serves as a file plays in the split hero;
     * - a picture at least min_width wide and min_aspect in shape fills the hero;
     * - anything else is skipped: an embedded player, a smaller or taller picture;
     * - shows keeps it to videos or to pictures alone.
     *
     * @param array{min_width: int, min_aspect: float|int, shows?: string} $rules config('apod.hero')
     */
    public static function for(ApodDay $day, array $rules): ?self
    {
        $shows = $rules['shows'] ?? 'both';

        if ($day->toPicture()->mediaKind() === 'video') {
            return $shows === 'image' ? null : self::SPLIT;
        }

        $fills = $shows !== 'video'
            && $day->media_type === 'image'
            && (int) $day->height > 0
            && $day->width >= $rules['min_width']
            && $day->width / $day->height >= $rules['min_aspect'];

        return $fills ? self::FULL : null;
    }
}
