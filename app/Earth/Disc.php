<?php

namespace App\Earth;

use Closure;
use Throwable;
use DateTimeZone;
use DateTimeImmutable;
use ProjectSaturnStudios\Stargazer\EPIC\Enums\EpicCollection;
use ProjectSaturnStudios\Stargazer\EPIC\Enums\EpicImageType;
use ProjectSaturnStudios\Stargazer\EPIC\DataObjects\EpicImage;

/**
 * The whole sunlit Earth, from EPIC: the pictures of its most recent day, and each picture's
 * file, kept on disk. EPIC's newest day is a day or two behind today. The list stands for as
 * long as EONET's events do (config/earth.php).
 */
final class Disc
{
    /** @var ?list<DiscView> the most recent day's pictures, the earliest first */
    private ?array $views = null;

    private int $askedAt = 0;

    /** @var list<Closure(list<DiscView>): void> */
    private array $waiting = [];

    private bool $asking = false;

    /** @var array<string, list<Closure(?string): void>> who waits on each picture being fetched */
    private array $fetching = [];

    public function __construct(private readonly string $directory) {}

    public static function make(): self
    {
        return new self(storage_path('app/earth/disc'));
    }

    /**
     * Hands $then the most recent day's pictures, at most 'most' of them spread through the day;
     * none when EPIC did not answer.
     *
     * @param Closure(list<DiscView>): void $then
     */
    public function views(Closure $then): void
    {
        $loop = app('event-loop');

        if (! is_null($this->views) && time() - $this->askedAt < (int) config('earth.recheck_minutes') * 60) {
            $views = $this->views;
            $loop->at(0.0, static fn () => $then($views));

            return;
        }

        $this->waiting[] = $then;
        if ($this->asking) {
            return;
        }
        $this->asking = true;

        $loop->async(function () use ($loop): void {
            $views = [];
            try {
                $images = $loop->await(nasa()->epic()->natural()->timeout((float) config('earth.disc.request_seconds'))->async());
                $views = self::read($images, (float) config('earth.disc.field_degrees'), (int) config('earth.disc.most'));
            } catch (Throwable) {
                // EPIC did not answer: the page goes without its disc.
                $views = [];
            } finally {
                [$waiting, $this->waiting, $this->asking] = [$this->waiting, [], false];
                if ($views !== []) {
                    [$this->views, $this->askedAt] = [$views, time()];
                }
                foreach ($waiting as $each) {
                    $each($views);
                }
            }
        });
    }

    /**
     * EPIC's pictures of a day as views, the earliest first, thinned to at most $most spread evenly.
     *
     * @param iterable<EpicImage> $images
     * @return list<DiscView>
     */
    public static function read(iterable $images, float $field, int $most): array
    {
        $views = [];
        foreach ($images as $image) {
            try {
                $at = new DateTimeImmutable($image->date, new DateTimeZone('UTC'));
            } catch (Throwable) {
                continue;
            }
            $from = $image->dscovrPosition;
            $views[] = new DiscView(
                $image->image,
                $at,
                $image->centroid->lon,
                $image->centroid->lat,
                DiscView::radiusFrom(sqrt($from->x ** 2 + $from->y ** 2 + $from->z ** 2), $field),
                $image->archiveUrl(EpicCollection::NATURAL, EpicImageType::JPG),
            );
        }
        usort($views, static fn (DiscView $a, DiscView $b): int => $a->at <=> $b->at);

        if (count($views) <= max(1, $most)) {
            return $views;
        }

        $kept = [];
        for ($slot = 0; $slot < $most; $slot++) {
            $kept[] = $views[(int) round($slot * (count($views) - 1) / ($most - 1))];
        }

        return $kept;
    }

    /**
     * The view of $views that faces $longitude most squarely: its place in the list.
     *
     * @param list<DiscView> $views never empty
     */
    public static function facing(array $views, float $longitude): int
    {
        $best = 0;
        foreach ($views as $index => $view) {
            if ($view->turnedFrom($longitude) < $views[$best]->turnedFrom($longitude)) {
                $best = $index;
            }
        }

        return $best;
    }

    /** The file of $view's picture if it is already on disk. */
    public function kept(DiscView $view): ?string
    {
        $path = "{$this->directory}/{$view->name}.jpg";

        return is_file($path) ? $path : null;
    }

    /**
     * Hands $then the file of $view's picture: at once when it is on disk, or when EPIC's archive
     * has sent it. $then gets null when it could not be had.
     *
     * @param Closure(?string): void $then
     */
    public function picture(DiscView $view, Closure $then): void
    {
        $loop = app('event-loop');
        $path = "{$this->directory}/{$view->name}.jpg";

        if (is_file($path)) {
            $loop->at(0.0, static fn () => $then($path));

            return;
        }

        $this->fetching[$path][] = $then;
        if (count($this->fetching[$path]) > 1) {
            return;
        }

        $loop->async(function () use ($loop, $view, $path): void {
            $found = null;
            try {
                $response = $loop->await(app('http')->async()->timeout((int) config('earth.disc.request_seconds'))->get($view->address));
                $bytes = (string) $response->body();
                $jpeg = str_starts_with($bytes, "\xFF\xD8");
                if ($response->successful() && $jpeg && (is_dir($this->directory) || mkdir($this->directory, 0755, true) || is_dir($this->directory))
                    && file_put_contents($path, $bytes) !== false) {
                    $found = $path;
                }
            } catch (Throwable) {
                // The archive did not send it: whoever waits is told there is no picture.
                $found = null;
            } finally {
                $waiting = $this->fetching[$path] ?? [];
                unset($this->fetching[$path]);
                foreach ($waiting as $each) {
                    $each($found);
                }
            }
        });
    }

    /** Every picture kept is removed; how many bytes that freed. */
    public function clear(): int
    {
        $freed = 0;
        foreach (glob("{$this->directory}/*.jpg") ?: [] as $file) {
            $freed += (int) filesize($file);
            unlink($file);
        }

        return $freed;
    }
}
