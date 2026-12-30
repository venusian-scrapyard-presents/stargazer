<?php

namespace App\Settings;

use App\Models\PersistentVariable;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Throwable;

/**
 * The app's time zone: the one saved in Settings, else the default in config/settings.php (NASA
 * posts APOD on US Eastern time, so its "today" is Eastern; a named zone follows daylight saving,
 * a fixed EST would not). apply() makes it PHP's default zone and binds it in the container as
 * 'timezone'.
 */
final class Timezone
{
    public static function apply(): void
    {
        self::use(self::stored() ?? self::fallback());
    }

    /** The zone a database starts with. */
    public static function fallback(): string
    {
        $zone = Setting::TIMEZONE->fallback();

        return is_string($zone) && self::valid($zone) ? $zone : 'America/New_York';
    }

    /** The zone saved in Settings, or null when none is (or the table is not there yet). */
    public static function stored(): ?string
    {
        try {
            $zone = PersistentVariable::recall(Setting::TIMEZONE->value);
        } catch (Throwable) {
            return null;
        }

        return is_string($zone) && self::valid($zone) ? $zone : null;
    }

    public static function current(): string
    {
        return date_default_timezone_get();
    }

    /** @throws InvalidArgumentException When $zone is not an IANA zone name. */
    public static function store(string $zone): void
    {
        $zone = trim($zone);
        if (! self::valid($zone)) {
            throw new InvalidArgumentException("\"{$zone}\" is not a time zone. Pick one from the list.");
        }
        PersistentVariable::remember(Setting::TIMEZONE->value, $zone);
        self::use($zone);
    }

    /** @return list<string> every IANA zone name PHP knows */
    public static function all(): array
    {
        return DateTimeZone::listIdentifiers();
    }

    /**
     * The zones whose name holds every word of $query, case and _ / separators ignored, so "new york",
     * "york" and "America/New" all find America/New_York.
     * @return list<string>
     */
    public static function search(string $query, int $limit = 50): array
    {
        $words = preg_split('/[\s_\/]+/', strtolower(trim($query)), -1, PREG_SPLIT_NO_EMPTY);
        $found = array_filter(self::all(), function (string $zone) use ($words): bool {
            $name = strtolower(str_replace(['_', '/'], ' ', $zone));
            foreach ($words as $word) {
                if (! str_contains($name, $word)) {
                    return false;
                }
            }

            return true;
        });

        return array_slice(array_values($found), 0, $limit);
    }

    /** "America/New_York · EST, UTC−05:00", at this moment. */
    public static function describe(?string $zone = null): string
    {
        $now = new DateTimeImmutable('now', new DateTimeZone($zone ?? self::current()));
        $offset = str_replace('-', '−', $now->format('P'));

        return ($zone ?? self::current()).' · '.$now->format('T').', UTC'.$offset;
    }

    private static function valid(string $zone): bool
    {
        return in_array($zone, self::all(), true);
    }

    private static function use(string $zone): void
    {
        date_default_timezone_set($zone);
        config()->set('app.timezone', $zone);
        app()->registerInstance('timezone', new DateTimeZone($zone));
    }
}
