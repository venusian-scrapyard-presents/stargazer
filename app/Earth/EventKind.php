<?php

namespace App\Earth;

/** What kind of natural event it is, by EONET's categories. */
enum EventKind: string
{
    case STORM = 'severeStorms';
    case VOLCANO = 'volcanoes';
    case WILDFIRE = 'wildfires';
    case FLOOD = 'floods';
    case DUST = 'dustHaze';
    case DROUGHT = 'drought';
    case EARTHQUAKE = 'earthquakes';
    case LANDSLIDE = 'landslides';
    case SNOW = 'snow';
    case TEMPERATURE = 'tempExtremes';
    case WATER = 'waterColor';
    case MANMADE = 'manmade';
    case ICE = 'seaLakeIce';
    case OTHER = 'other';

    /** The kind for one of EONET's category ids; OTHER for one it has added since. */
    public static function of(?string $category): self
    {
        return self::tryFrom((string) $category) ?? self::OTHER;
    }

    public function label(): string
    {
        return match ($this) {
            self::STORM => 'Severe storm',
            self::VOLCANO => 'Volcano',
            self::WILDFIRE => 'Wildfire',
            self::FLOOD => 'Flood',
            self::DUST => 'Dust and haze',
            self::DROUGHT => 'Drought',
            self::EARTHQUAKE => 'Earthquake',
            self::LANDSLIDE => 'Landslide',
            self::SNOW => 'Snow',
            self::TEMPERATURE => 'Temperature extreme',
            self::WATER => 'Water colour',
            self::MANMADE => 'Manmade',
            self::ICE => 'Sea and lake ice',
            self::OTHER => 'Natural event',
        };
    }

    /** What several of them are called, for a filter: "Storms". */
    public function plural(): string
    {
        return match ($this) {
            self::STORM => 'Storms',
            self::VOLCANO => 'Volcanoes',
            self::WILDFIRE => 'Wildfires',
            self::FLOOD => 'Floods',
            self::DUST => 'Dust',
            self::DROUGHT => 'Droughts',
            self::EARTHQUAKE => 'Earthquakes',
            self::LANDSLIDE => 'Landslides',
            self::SNOW => 'Snow',
            self::TEMPERATURE => 'Temperature',
            self::WATER => 'Water',
            self::MANMADE => 'Manmade',
            self::ICE => 'Ice',
            self::OTHER => 'Other',
        };
    }

    /** Its colour in config/colors.php. */
    public function colour(): string
    {
        return match ($this) {
            self::STORM, self::FLOOD, self::WATER => 'earth',
            self::VOLCANO, self::WILDFIRE, self::EARTHQUAKE, self::MANMADE => 'danger',
            self::DUST, self::DROUGHT, self::TEMPERATURE, self::LANDSLIDE => 'caution',
            self::ICE, self::SNOW => 'ice',
            self::OTHER => 'text-tertiary',
        };
    }

    /**
     * Where it stands among what is worth seeing first, the least first: a storm or an eruption
     * changes by the hour and can be seen from orbit; an iceberg drifts for years.
     */
    public function rank(): int
    {
        return match ($this) {
            self::STORM => 0,
            self::VOLCANO => 1,
            self::FLOOD, self::DUST, self::EARTHQUAKE, self::LANDSLIDE => 2,
            self::WILDFIRE => 3,
            self::ICE => 5,
            default => 4,
        };
    }

    /**
     * Degrees of latitude its picture shows from top to bottom.
     *
     * @param array<string, float> $spans config/earth.php's 'span'
     */
    public function span(array $spans): float
    {
        return (float) ($spans[$this->value] ?? $spans['default']);
    }
}
