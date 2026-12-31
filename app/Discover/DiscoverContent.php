<?php

namespace App\Discover;

use App\Models\ApodDay;
use App\Apod\ApodCatalog;

/**
 * What the Discover page shows at its top: the hero's slides. App\Discover\Discover makes it.
 */
final readonly class DiscoverContent
{
    /**
     * @param list<HeroSlide> $slides the hero's slides, in order
     */
    public function __construct(public array $slides) {}

    /**
     * The hero showing $picture, a click on it opening the story of $latest; with neither, the
     * hero's words on a plain card.
     */
    public static function of(ApodCatalog $catalog, ?ApodDay $picture = null, ?ApodDay $latest = null): self
    {
        // A video day is played from NASA's own file; its address may hold spaces.
        $video = $picture?->toPicture()->mediaKind() === 'video' ? str_replace(' ', '%20', (string) $picture->url) : null;

        return new self(slides: [
            new HeroSlide(
                label: 'ASTRONOMY PICTURE OF THE DAY',
                title: 'Adventure Awaits',
                subtitle: 'Uncover something new about the universe every day!',
                image: $video ? null : $picture?->image_path,
                opens: $latest?->date,
                video: $video,
                template: $catalog->heroTemplate($picture) ?? HeroTemplate::FULL,
            ),
        ]);
    }
}
