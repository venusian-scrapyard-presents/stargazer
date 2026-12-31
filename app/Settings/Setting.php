<?php

namespace App\Settings;

/**
 * The keys the app keeps settings and bookkeeping under in persistent_variables.
 */
enum Setting: string
{
    /** The user's NASA API key. */
    case NASA_KEY = 'nasa.api_key';

    /** The time zone that decides what "today" is. */
    case TIMEZONE = 'app.timezone';

    /** When NASA was last asked for today's Astronomy Picture of the Day. */
    case APOD_CHECKED_AT = 'apod.checked_at';

    /** When the Exoplanet Archive was last asked what has changed on its list of candidates. */
    case WORLDS_CHECKED_AT = 'worlds.checked_at';

    /** The value a fresh database starts with (config/settings.php); null when it has none. */
    public function fallback(): mixed
    {
        return config("settings.defaults.{$this->value}");
    }
}
