<?php

namespace App\Discover;

use App\Apod\ApodCatalog;
use App\Exceptions\Offline;

/**
 * What the Discover page shows, prepared before the page first renders, so the page has no
 * loading state. Each step adds what one part of the page needs; later content is another
 * step.
 */
final readonly class DiscoverContent
{
    /**
     * @param list<HeroSlide> $slides the hero's slides, in order
     */
    public function __construct(public array $slides) {}

    /**
     * @throws Offline When the network is needed and there is none.
     */
    public static function prepare(): self
    {
        return new self(slides: self::heroSlides());
    }

    /**
     * @return list<HeroSlide>
     * @throws Offline
     */
    private static function heroSlides(): array
    {
        $catalog = ApodCatalog::make();
        $picture = $catalog->heroPicture();

        // A video day is played from NASA's own file; its address may hold spaces.
        $video = $picture?->toPicture()->mediaKind() === 'video' ? str_replace(' ', '%20', (string) $picture->url) : null;

        // The hero opens the newest day's story: its related days and pictures are ready too.
        $latest = $catalog->latestDay();
        if (! is_null($latest)) {
            $catalog->prepareStory($latest->date);
        }

        return [
            new HeroSlide(
                label: 'ASTRONOMY PICTURE OF THE DAY',
                title: 'Adventure Awaits',
                subtitle: 'Uncover something new about the universe every day!',
                image: $video ? null : $picture?->image_path,
                opens: $latest?->date,
                video: $video,
                template: $catalog->heroTemplate($picture) ?? HeroTemplate::FULL,
            ),
        ];
    }
}
