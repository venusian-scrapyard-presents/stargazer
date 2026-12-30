<?php

namespace App\SpaceWeather;

use DateTimeZone;
use DateTimeImmutable;

/**
 * A stretch of DONKI's catalog as a file. Inside, each feed's rows are exactly as NASA sent
 * them, under the feed's name at DONKI ("FLR", "CME", "WSAEnlilSimulations"), so anything that
 * reads DONKI's own answers reads these. Around them is what Stargazer needs to know the file
 * is one of its own: a format name, a version, the days it covers and when it was made.
 */
final class Recording
{
    public static function format(): string
    {
        return 'stargazer.space-weather';
    }

    public static function version(): int
    {
        return 1;
    }

    public static function extension(): string
    {
        return 'json';
    }

    /**
     * The file's text for the rows of $from to $to.
     *
     * @param array<string, list<array<string, mixed>>> $rows each feed's rows under the feed's own name (Feed's value)
     */
    public static function pack(array $rows, string $from, string $to): string
    {
        $feeds = [];
        foreach (Feed::cases() as $feed) {
            $feeds[$feed->endpoint()] = array_values($rows[$feed->value] ?? []);
        }

        return json_encode([
            'format' => self::format(),
            'version' => self::version(),
            'source' => 'NASA CCMC DONKI (https://ccmc.gsfc.nasa.gov/tools/DONKI)',
            'exported_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'from' => $from,
            'to' => $to,
            'feeds' => $feeds,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * What a file's text holds, when it is a recording this version reads: the days it covers and
     * each feed's rows under the feed's own name. Null for anything else: not JSON, another
     * format, a later version, no days, or no feed it knows.
     *
     * @return ?array{from: string, to: string, rows: array<string, list<array<string, mixed>>>}
     */
    public static function unpack(string $text): ?array
    {
        $file = json_decode($text, true);
        if (! is_array($file) || ($file['format'] ?? null) !== self::format() || ! is_int($file['version'] ?? null) || $file['version'] > self::version()) {
            return null;
        }

        [$from, $to] = [$file['from'] ?? null, $file['to'] ?? null];
        if (! self::isDay($from) || ! self::isDay($to) || $from > $to || ! is_array($file['feeds'] ?? null)) {
            return null;
        }

        $rows = [];
        $known = false;
        foreach (Feed::cases() as $feed) {
            $given = $file['feeds'][$feed->endpoint()] ?? [];
            $known = $known || array_key_exists($feed->endpoint(), $file['feeds']);
            $rows[$feed->value] = is_array($given) ? array_values(array_filter($given, 'is_array')) : [];
        }

        return $known ? ['from' => $from, 'to' => $to, 'rows' => $rows] : null;
    }

    /**
     * The rows as a period: each made into its data object, and those into a catalog.
     *
     * @param array<string, list<array<string, mixed>>> $rows
     */
    public static function period(array $rows, string $from, string $to, ?string $name = null): Period
    {
        $feeds = [];
        foreach (Feed::cases() as $feed) {
            $feeds[$feed->value] = array_map($feed->make(...), $rows[$feed->value] ?? []);
        }

        return new Period(new Catalog($feeds), new DateTimeImmutable('now', new DateTimeZone('UTC')), $from, $to, $name);
    }

    /**
     * A catalog's records as a table for a spreadsheet, the oldest first: when, what, where it
     * was seen, what happened, its id and its page at NASA.
     */
    public static function csv(Catalog $catalog): string
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['when_utc', 'kind', 'summary', 'id', 'link'], ',', '"', '');
        foreach (array_reverse($catalog->all()) as $record) {
            fputcsv($out, [$record->at->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i\Z'), $record->kind->label(), $record->summary, $record->id, (string) $record->link], ',', '"', '');
        }
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    private static function isDay(mixed $day): bool
    {
        return is_string($day) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) === 1 && ! is_null(Report::time($day));
    }
}
