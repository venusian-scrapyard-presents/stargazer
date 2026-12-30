<?php

namespace App\Settings;

use App\Models\PersistentVariable;
use InvalidArgumentException;
use ProjectSaturnStudios\Stargazer\NasaClient;

/**
 * The user's NASA API key, kept in persistent_variables. A stored key replaces the one config has
 * (the environment's NASA_API_KEY, or DEMO_KEY); clearing it puts that one back.
 */
final class NasaKey
{
    /** The key config had before a stored key replaced it. */
    private static ?string $fallback = null;

    /** NASA's shared demo key, which allows only a few requests an hour. */
    public static function demo(): string
    {
        return 'DEMO_KEY';
    }

    /** At bootstrap: the stored key, when there is one, becomes the key the app uses. */
    public static function apply(): void
    {
        self::$fallback ??= (string) config('nasa.api_key', self::demo());
        self::use(self::stored() ?? self::$fallback);
    }

    public static function stored(): ?string
    {
        $key = PersistentVariable::recall(Setting::NASA_KEY->value);

        return is_string($key) && $key !== '' ? $key : null;
    }

    /** Whether the app runs on NASA's shared demo key. */
    public static function isDemo(): bool
    {
        return config('nasa.api_key', self::demo()) === self::demo();
    }

    /** The stored key's last four characters behind dots, for showing; null when none is stored. */
    public static function hint(): ?string
    {
        $key = self::stored();

        return is_null($key) ? null : '••••'.substr($key, -4);
    }

    /**
     * Keep the key and use it from now on.
     *
     * @throws InvalidArgumentException When the key is empty, has white space in it, or is the demo key.
     */
    public static function store(string $key): void
    {
        $key = trim($key);

        if ($key === '') {
            throw new InvalidArgumentException('Enter your NASA API key first.');
        }
        if (preg_match('/\s/', $key) === 1) {
            throw new InvalidArgumentException('A NASA API key has no spaces in it.');
        }
        if ($key === self::demo()) {
            throw new InvalidArgumentException('DEMO_KEY is the demo key. Enter your own key.');
        }

        self::$fallback ??= (string) config('nasa.api_key', self::demo());
        PersistentVariable::remember(Setting::NASA_KEY->value, $key);
        self::use($key);
    }

    /** Forget the stored key: the app goes back to the key it had without one. */
    public static function clear(): void
    {
        PersistentVariable::query()->where('key', Setting::NASA_KEY->value)->delete();
        self::use(self::$fallback ?? self::demo());
    }

    private static function use(string $key): void
    {
        config()->set('nasa.api_key', $key);

        // A client made before this change holds the old key: replace it.
        if (app()->isResolved('nasa')) {
            app()->registerInstance('nasa', new NasaClient(api_key: $key, http: app('http')));
        }
    }
}
