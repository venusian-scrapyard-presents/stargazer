<?php

namespace App\Earth;

use Closure;
use Throwable;
use ProjectSaturnStudios\Stargazer\GIBS\DataObjects\GibsBox;
use ProjectSaturnStudios\Stargazer\GIBS\Enums\GibsMapFormat;

/**
 * Satellite pictures of a part of Earth on a day, from GIBS, kept on disk: a picture is asked
 * for once. Each of the layers in config/earth.php is tried in turn, since GIBS answers a day a
 * layer does not hold with a blank picture.
 */
final class Imagery
{
    /** @var array<string, list<Closure(?string): void>> who waits on each picture being fetched */
    private array $waiting = [];

    public function __construct(private readonly string $directory) {}

    public static function make(): self
    {
        return new self(storage_path('app/earth/pictures'));
    }

    /** Where the picture of $frame on $day is kept, whether or not it is there yet. */
    public function path(Frame $frame, string $day): string
    {
        return "{$this->directory}/{$day}_{$frame->key()}.jpg";
    }

    /** The picture's file if it is already on disk. */
    public function kept(Frame $frame, string $day): ?string
    {
        $path = $this->path($frame, $day);

        return is_file($path) ? $path : null;
    }

    /**
     * Hands $then the file of the picture of $frame on $day ("2026-12-22"): at once when it is on
     * disk, or when GIBS has answered. $then gets null when no layer has a picture of that day.
     *
     * @param Closure(?string): void $then
     */
    public function picture(Frame $frame, string $day, Closure $then): void
    {
        $loop = app('event-loop');
        $path = $this->path($frame, $day);

        if (is_file($path)) {
            $loop->at(0.0, static fn () => $then($path));

            return;
        }

        $this->waiting[$path][] = $then;
        if (count($this->waiting[$path]) > 1) {
            return;
        }

        $loop->async(function () use ($loop, $frame, $day, $path): void {
            $found = null;
            try {
                $found = $this->fetch($loop, $frame, $day, $path) ? $path : null;
            } finally {
                $waiting = $this->waiting[$path] ?? [];
                unset($this->waiting[$path]);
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

    /** Asks each layer in turn until one answers with a picture, and writes it to $path. */
    private function fetch(object $loop, Frame $frame, string $day, string $path): bool
    {
        $rules = (array) config('earth.picture');
        $box = new GibsBox($frame->west, $frame->south, $frame->east, $frame->north);

        foreach ((array) $rules['layers'] as $layer) {
            try {
                $response = $loop->await(nasa()->gibs()->wms()
                    ->map((string) $layer, $box, (int) $rules['width'], (int) $rules['height'], GibsMapFormat::JPEG, $day)
                    ->timeout((float) $rules['request_seconds'])
                    ->async());
                $bytes = (string) $response->body();
            } catch (Throwable) {
                continue;      // this layer did not answer; the next may
            }

            if (strlen($bytes) < (int) $rules['blank_bytes']) {
                continue;      // a blank picture: the layer has nothing of that day
            }

            if (! is_dir($this->directory) && ! mkdir($this->directory, 0755, true) && ! is_dir($this->directory)) {
                return false;
            }

            return file_put_contents($path, $bytes) !== false;
        }

        return false;
    }
}
