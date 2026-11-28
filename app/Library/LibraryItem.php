<?php

namespace App\Library;

use ProjectSaturnStudios\Stargazer\ImageLibrary\DataObjects\ImageLink;
use ProjectSaturnStudios\Stargazer\ImageLibrary\DataObjects\ImageSearchItem;
use ProjectSaturnStudios\Stargazer\ImageLibrary\Enums\ImageMediaType;

/**
 * One result from NASA's Image and Video Library as a card shows it: what it is, when and
 * where it was made, its original's size when NASA gives it, and its preview picture: the
 * address NASA gives, and the file on disk once it has been fetched (null until then, and
 * always for audio, which has none).
 */
final readonly class LibraryItem
{
    /**
     * @param list<string> $keywords
     * @param list<string> $album the albums NASA keeps it in
     */
    public function __construct(
        public string $id,
        public ImageMediaType $type,
        public string $title,
        public string $description,
        public ?string $date,
        public ?string $center,
        public ?string $photographer,
        public ?string $location,
        public array $keywords,
        public ?string $preview,
        public ?int $width = null,
        public ?int $height = null,
        public array $album = [],
        public ?string $image = null,
    ) {}

    /**
     * Null for a result with nothing to show: no data, or a media type NASA does not name.
     *
     * @param int $width the preview's width in pixels: the narrowest NASA has that is at
     *        least this wide, else its widest
     */
    public static function from(ImageSearchItem $found, int $width): ?self
    {
        $data = $found->data->first();
        if (is_null($data) || is_null($data->mediaType)) {
            return null;
        }
        $original = $found->links->first(static fn (ImageLink $link): bool => $link->rel === 'canonical');

        return new self(
            id: $data->nasaId,
            type: $data->mediaType,
            title: trim((string) ($data->title ?? $data->nasaId)),
            description: trim((string) $data->description),
            date: is_null($data->dateCreated) ? null : substr($data->dateCreated, 0, 10),
            center: $data->center,
            photographer: $data->photographer,
            location: $data->location,
            keywords: $data->keywords->all(),
            preview: self::preview($found->links->all(), $width),
            width: $original?->width,
            height: $original?->height,
            album: $data->album->all(),
        );
    }

    /** The same item with its preview on disk. */
    public function withImage(?string $file): self
    {
        return new self($this->id, $this->type, $this->title, $this->description, $this->date, $this->center,
            $this->photographer, $this->location, $this->keywords, $this->preview, $this->width, $this->height, $this->album, $file);
    }

    /** "2016-11-02 · GSFC": the date and the center, whichever there are. */
    public function byline(): string
    {
        return implode(' · ', array_filter([$this->date, $this->center]));
    }

    /**
     * "April 18, 2014 · Johnson Space Center · James Blair - NASA - JSC": the date, the center
     * spelled out (config/library.php), the photographer and the location, whichever there are.
     */
    public function credits(): string
    {
        $date = is_null($this->date) ? null : date('F j, Y', strtotime($this->date));
        $centers = array_change_key_case((array) config('library.centers', []), CASE_UPPER);
        $center = is_null($this->center) ? null : ($centers[strtoupper($this->center)] ?? $this->center);

        return implode(' · ', array_filter([$date, $center, $this->photographer, $this->location]));
    }

    /** The item's page on images.nasa.gov. */
    public function page(): string
    {
        return 'https://images.nasa.gov/details/'.rawurlencode($this->id);
    }

    /**
     * @param list<ImageLink> $links
     */
    private static function preview(array $links, int $width): ?string
    {
        $pictures = array_values(array_filter($links, static fn (ImageLink $link): bool => $link->render === 'image'));
        if ($pictures === []) {
            return null;
        }

        $sized = array_values(array_filter($pictures, static fn (ImageLink $link): bool => ! is_null($link->width)));
        if ($sized === []) {
            return $pictures[0]->href;
        }

        usort($sized, static fn (ImageLink $a, ImageLink $b): int => $a->width <=> $b->width);
        foreach ($sized as $link) {
            if ($link->width >= $width) {
                return $link->href;
            }
        }

        return end($sized)->href;
    }
}
