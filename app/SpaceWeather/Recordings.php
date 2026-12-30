<?php

namespace App\SpaceWeather;

use App\Models\SpaceWeatherRecording;

/**
 * The recordings the user opened. Opening one checks it is a recording, keeps a copy of it
 * under storage, and lists it, so it plays again later without the file it came from. A
 * recording is the user's own: nothing fetches it again, and only its Remove deletes it.
 */
final class Recordings
{
    /** The most a recording's file may be, in bytes: a year of DONKI is about a tenth of this. */
    public static function mostBytes(): int
    {
        return (int) config('space-weather.recording_most_megabytes') * 1024 * 1024;
    }

    /**
     * Opens the file at $path as a recording and keeps it. Null when it is not one: unreadable,
     * too large, or not a recording this version reads.
     */
    public function open(string $path): ?SpaceWeatherRecording
    {
        if (! is_file($path) || ! is_readable($path) || filesize($path) > self::mostBytes()) {
            return null;
        }

        $text = (string) file_get_contents($path);
        $held = Recording::unpack($text);
        if (is_null($held)) {
            return null;
        }

        $folder = $this->folder();
        if (! is_dir($folder) && ! mkdir($folder, 0755, true) && ! is_dir($folder)) {
            return null;
        }
        $file = $folder.'/'.bin2hex(random_bytes(8)).'.'.Recording::extension();
        if (file_put_contents($file, $text) === false) {
            return null;
        }

        return SpaceWeatherRecording::query()->create([
            'name' => pathinfo($path, PATHINFO_FILENAME),
            'from' => $held['from'],
            'to' => $held['to'],
            'records' => array_sum(array_map('count', $held['rows'])),
            'file' => $file,
        ]);
    }

    /**
     * The recordings kept, the newest opened first.
     *
     * @return list<SpaceWeatherRecording>
     */
    public function all(): array
    {
        return SpaceWeatherRecording::query()->orderByDesc('id')->get()->all();
    }

    public function find(int $id): ?SpaceWeatherRecording
    {
        return SpaceWeatherRecording::query()->where('id', $id)->first();
    }

    /**
     * A kept recording's rows, as NASA sent them; null when its copy has gone or no longer reads.
     *
     * @return ?array{from: string, to: string, rows: array<string, list<array<string, mixed>>>}
     */
    public function rows(SpaceWeatherRecording $recording): ?array
    {
        return is_file((string) $recording->file) ? Recording::unpack((string) file_get_contents((string) $recording->file)) : null;
    }

    /** A kept recording as a period to look through and play; null when its copy has gone. */
    public function period(SpaceWeatherRecording $recording): ?Period
    {
        $held = $this->rows($recording);

        return is_null($held) ? null : Recording::period($held['rows'], $held['from'], $held['to'], (string) $recording->name);
    }

    /** The recording is forgotten and its copy deleted. */
    public function remove(SpaceWeatherRecording $recording): void
    {
        if (is_file((string) $recording->file)) {
            unlink((string) $recording->file);
        }
        SpaceWeatherRecording::query()->where('id', $recording->id)->delete();
    }

    private function folder(): string
    {
        return storage_path('app/recordings');
    }
}
