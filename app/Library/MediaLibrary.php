<?php

namespace App\Library;

use Closure;
use Throwable;
use ProjectSaturnStudios\Stargazer\ImageLibrary\DataObjects\ImageSearchPage;
use ProjectSaturnStudios\Stargazer\ImageLibrary\DataObjects\ImageLocation;
use ProjectSaturnStudios\Stargazer\ImageLibrary\DataObjects\ImageMetadata;
use ProjectSaturnStudios\Stargazer\ImageLibrary\DataObjects\ImageAssetFile;
use ProjectSaturnStudios\Stargazer\ImageLibrary\DataObjects\ImageAssetManifest;
use ProjectSaturnStudios\Stargazer\ImageLibrary\DataObjects\ImageSearchItem;
use ProjectSaturnStudios\Stargazer\ImageLibrary\Enums\ImageMediaType;

/**
 * NASA's Image and Video Library (images-api.nasa.gov, which takes no API key): a search a
 * page at a time, each result's preview picture kept on disk, an image's larger picture kept
 * on disk, a video's or a recording's address to play, its metadata file, and its original
 * downloaded where the user chooses.
 */
final class MediaLibrary
{
    /** Results NASA is asked for at a time. */
    public const int PAGE_SIZE = 60;

    /** The width a card's preview is asked for at, in pixels. */
    public const int PREVIEW_WIDTH = 640;

    /** How long a search may take, and a preview's download, in seconds. */
    public const int SEARCH_SECONDS = 20;

    public const int DOWNLOAD_SECONDS = 60;

    /** Previews fetched at a time: what a browser opens to one host. */
    public const int PREVIEWS_AT_ONCE = 6;

    public function __construct(private readonly string $directory) {}

    public static function make(): self
    {
        return new self(storage_path('app/library'));
    }

    /**
     * One page of a search, on the event loop.
     *
     * @param list<ImageMediaType> $types what to look among
     * @param int $page from 1
     * @param Closure(list<LibraryItem>, int): void $found the page's items and how many NASA has in all
     * @param Closure(Throwable): void $failed
     */
    public function search(string $query, array $types, int $page, Closure $found, Closure $failed): void
    {
        nasa()->imageLibrary()->search($query)
            ->media_type(implode(',', array_map(static fn (ImageMediaType $type): string => $type->value, $types)))
            ->page($page)
            ->page_size(self::PAGE_SIZE)
            ->timeout(self::SEARCH_SECONDS)
            ->async()
            ->then(
                function (ImageSearchPage $result) use ($found): void {
                    $items = $result->items
                        ->map(fn (ImageSearchItem $item): ?LibraryItem => LibraryItem::from($item, self::PREVIEW_WIDTH))
                        ->filter()
                        ->map(fn (LibraryItem $item): LibraryItem => $item->withImage($this->previewOnDisk($item)))
                        ->values()
                        ->all();

                    $found($items, $result->totalHits ?? count($items));
                },
                static fn (Throwable $error) => $failed($error),
            );
    }

    /** The item's preview file, when it has been fetched. */
    public function previewOnDisk(LibraryItem $item): ?string
    {
        $path = $this->pathFor($item);

        return is_null($item->preview) || ! is_file($path) ? null : $path;
    }

    /**
     * Fetch the item's preview on the event loop; $then gets the file, or null when it has
     * none or it did not come as a picture.
     *
     * @param Closure(?string): void $then
     */
    public function previewLater(LibraryItem $item, Closure $then): void
    {
        if (is_null($item->preview)) {
            $then(null);

            return;
        }

        $path = $this->pathFor($item);
        if (is_file($path)) {
            $then($path);

            return;
        }

        $part = "{$path}.part";
        app('http')->async()->timeout(self::DOWNLOAD_SECONDS)->sink($part)->get(self::address($item->preview))->then(
            static function ($response) use ($part, $path, $then): void {
                if (! $response->successful() || @getimagesize($part) === false) {
                    @unlink($part);
                    $then(null);

                    return;
                }
                rename($part, $path);
                $then($path);
            },
            static function () use ($part, $then): void {
                @unlink($part);
                $then(null);
            },
        );
    }

    /**
     * Fetch the previews of $items that are not on disk, PREVIEWS_AT_ONCE at a time; $each
     * gets every item whose picture landed, with its file.
     *
     * @param list<LibraryItem> $items
     * @param Closure(LibraryItem): void $each
     */
    public function previews(array $items, Closure $each): void
    {
        $waiting = array_values(array_filter($items, static fn (LibraryItem $item): bool => is_null($item->image) && ! is_null($item->preview)));
        $next = function () use (&$waiting, &$next, $each): void {
            $item = array_shift($waiting);
            if (is_null($item)) {
                return;
            }
            $this->previewLater($item, function (?string $file) use ($item, $each, &$next): void {
                if (! is_null($file)) {
                    $each($item->withImage($file));
                }
                $next();
            });
        };

        for ($i = 0; $i < self::PREVIEWS_AT_ONCE; $i++) {
            $next();
        }
    }

    /**
     * An image's picture to show in its drawer, on the event loop: the first rendition its
     * asset list has of config('library.renditions'), kept on disk. $then gets the file, or
     * null; $answered is false when NASA did not answer.
     *
     * @param Closure(?string, bool): void $then
     */
    public function picture(LibraryItem $item, Closure $then): void
    {
        $kept = glob("{$this->directory}/".sha1('picture|'.$item->id).'.*') ?: [];
        if ($kept !== []) {
            $then($kept[0], true);

            return;
        }

        $this->assets($item, function (?ImageAssetManifest $manifest) use ($item, $then): void {
            $href = is_null($manifest) ? null : self::rendition($manifest);
            if (is_null($href)) {
                $then(null, ! is_null($manifest));

                return;
            }

            $path = "{$this->directory}/".sha1('picture|'.$item->id).'.'.self::extension($href);
            $this->fetch($href, $path, static fn (bool $done) => $then($done ? $path : null, $done));
        });
    }

    /**
     * A video's address to play, on the event loop: the first rendition its asset list has of
     * config('library.video_renditions'). $then gets it, or null; $answered is false when NASA
     * did not answer.
     *
     * @param Closure(?string, bool): void $then
     */
    public function video(LibraryItem $item, Closure $then): void
    {
        $this->assets($item, static function (?ImageAssetManifest $manifest) use ($then): void {
            $href = is_null($manifest) ? null : self::playable($manifest, (array) config('library.video_renditions', []), 'mp4');
            $then(is_null($href) ? null : self::address($href), ! is_null($manifest));
        });
    }

    /**
     * A recording's address to play, on the event loop: the first rendition its asset list has
     * of config('library.audio_renditions') as an mp3. $then gets it, or null; $answered is
     * false when NASA did not answer.
     *
     * @param Closure(?string, bool): void $then
     */
    public function audio(LibraryItem $item, Closure $then): void
    {
        $this->assets($item, static function (?ImageAssetManifest $manifest) use ($then): void {
            $href = is_null($manifest) ? null : self::playable($manifest, (array) config('library.audio_renditions', []), 'mp3');
            $then(is_null($href) ? null : self::address($href), ! is_null($manifest));
        });
    }

    /**
     * An item's metadata file, on the event loop.
     *
     * @param Closure(ImageMetadata): void $found
     * @param Closure(Throwable): void $failed
     */
    public function details(LibraryItem $item, Closure $found, Closure $failed): void
    {
        nasa()->imageLibrary()->metadata($item->id)->timeout(self::SEARCH_SECONDS)->async()->then(
            static function (ImageLocation $location) use ($found, $failed): void {
                $location->fetch()->then(
                    static function ($response) use ($found, $failed): void {
                        $data = $response->successful() ? $response->json() : null;
                        is_array($data) ? $found(ImageMetadata::fromArray($data)) : $failed(new \RuntimeException("NASA answered {$response->status()} for the metadata file."));
                    },
                    static fn (Throwable $error) => $failed($error),
                );
            },
            static fn (Throwable $error) => $failed($error),
        );
    }

    /**
     * The address of an item's original file, from its asset list, on the event loop. $then
     * gets it, or null; $answered is false when NASA did not answer.
     *
     * @param Closure(?string, bool): void $then
     */
    public function original(LibraryItem $item, Closure $then): void
    {
        $this->assets($item, static function (?ImageAssetManifest $manifest) use ($then): void {
            $then(is_null($manifest) ? null : self::named($manifest, 'orig'), ! is_null($manifest));
        });
    }

    /**
     * Download $href (an original's address) to $path, on the event loop. $then gets whether
     * the file is there.
     *
     * @param Closure(bool): void $then
     */
    public function download(string $href, string $path, Closure $then): void
    {
        $this->fetch($href, $path, $then);
    }

    /** "jsc2014e036774.jpg": the name an original is saved as. */
    public static function fileName(LibraryItem $item, string $href): string
    {
        return preg_replace('/[\/:]+/', '-', $item->id).'.'.self::extension($href);
    }

    /**
     * @param Closure(?ImageAssetManifest): void $then null when NASA did not answer
     */
    private function assets(LibraryItem $item, Closure $then): void
    {
        nasa()->imageLibrary()->asset($item->id)->timeout(self::SEARCH_SECONDS)->async()->then(
            static fn (ImageAssetManifest $manifest) => $then($manifest),
            static fn () => $then(null),
        );
    }

    /**
     * Fetch $href to $path through a .part file; $then gets whether it arrived whole.
     *
     * @param Closure(bool): void $then
     */
    private function fetch(string $href, string $path, Closure $then): void
    {
        is_dir(dirname($path)) || mkdir(dirname($path), 0755, true);
        $part = "{$path}.part";
        app('http')->async()->timeout(self::DOWNLOAD_SECONDS)->sink($part)->get(self::address($href))->then(
            static function ($response) use ($part, $path, $then): void {
                if (! $response->successful()) {
                    @unlink($part);
                    $then(false);

                    return;
                }
                $then(rename($part, $path));
            },
            static function () use ($part, $then): void {
                @unlink($part);
                $then(false);
            },
        );
    }

    /** The first rendition of config('library.renditions') the manifest has that a picture can be shown from. */
    private static function rendition(ImageAssetManifest $manifest): ?string
    {
        foreach ((array) config('library.renditions', []) as $name) {
            $href = self::named($manifest, (string) $name);
            if (! is_null($href) && in_array(self::extension($href), ['jpg', 'jpeg', 'png'], true)) {
                return $href;
            }
        }

        return null;
    }

    /**
     * The first of $renditions the manifest has as a "~<name>.$extension" file, as https. A
     * manifest can hold one rendition in more than one format (~128k.m4a and ~128k.mp3), and a
     * name with a second extension (~128k.m4a.aac), so each file's own extension is checked.
     *
     * @param array<int, mixed> $renditions
     */
    private static function playable(ImageAssetManifest $manifest, array $renditions, string $extension): ?string
    {
        foreach ($renditions as $name) {
            $file = $manifest->items->first(static fn (ImageAssetFile $file): bool => str_contains(basename($file->href), "~{$name}.")
                && self::extension($file->href) === $extension);
            if (! is_null($file)) {
                return preg_replace('#^http://#', 'https://', $file->href);
            }
        }

        return null;
    }

    /** The manifest's file named "~$name.<extension>", as https. */
    private static function named(ImageAssetManifest $manifest, string $name): ?string
    {
        $file = $manifest->items->first(static fn (ImageAssetFile $file): bool => str_contains(basename($file->href), "~{$name}."));

        return is_null($file) ? null : preg_replace('#^http://#', 'https://', $file->href);
    }

    private static function extension(string $href): string
    {
        return strtolower(pathinfo((string) parse_url($href, PHP_URL_PATH), PATHINFO_EXTENSION));
    }

    /** NASA writes some addresses with spaces in them: a request needs them encoded. */
    private static function address(string $href): string
    {
        return str_replace(' ', '%20', $href);
    }

    private function pathFor(LibraryItem $item): string
    {
        is_dir($this->directory) || mkdir($this->directory, 0755, true);

        return "{$this->directory}/".sha1($item->id.'|'.$item->preview).'.jpg';
    }
}
