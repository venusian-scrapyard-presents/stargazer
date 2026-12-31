<?php

namespace App\Models;

use App\Worlds\Outcome;
use Voyager\Database\Instrument\Model;

/** One dip in starlight on NASA's list of candidates. */
class WorldCandidate extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'toi', 'tic', 'outcome', 'hours', 'midpoint', 'depth', 'crossing', 'size', 'star_radius', 'radius_spread',
        'star_mass', 'gravity_spread', 'star_kelvin', 'brightness', 'light_years', 'updated', 'measurable',
    ];

    protected function casts(): array
    {
        return ['outcome' => Outcome::class, 'measurable' => 'boolean', 'tic' => 'integer'];
    }

    /** What the rest of the app calls the star: "toi-7561.01". */
    public function key(): string
    {
        return "toi-{$this->toi}";
    }

    public static function named(string $id): ?self
    {
        return static::query()->firstWhere('toi', substr($id, 4));
    }

    /**
     * A row as the archive sends it, as it is kept here. The star's mass comes from its radius and
     * the gravity at its surface.
     *
     * @param array<string, mixed> $row columns of the archive's 'toi' table
     * @param array{least_hours: float, most_hours: float, least_depth: float, faintest: float} $measurable config('worlds.measurable')
     * @return array<string, mixed>
     */
    public static function row(array $row, array $measurable): array
    {
        [$radius, $gravity] = [$row['st_rad'], $row['st_logg']];
        $hours = is_null($row['pl_orbper']) || $row['pl_orbper'] <= 0 ? null : $row['pl_orbper'] * 24;
        $depth = is_null($row['pl_trandep']) ? null : $row['pl_trandep'] / 10_000;
        $whole = ! in_array(null, [$hours, $depth, $row['pl_trandurh'], $radius, $gravity, $row['st_tmag']], true);

        return [
            'toi' => (string) $row['toi'],
            'tic' => (int) $row['tid'],
            'outcome' => Outcome::of($row['tfopwg_disp'])?->value,
            'hours' => $hours,
            'midpoint' => $row['pl_tranmid'],
            'depth' => $depth,
            'crossing' => $row['pl_trandurh'],
            'size' => $row['pl_rade'],
            'star_radius' => $radius,
            'radius_spread' => is_null($radius) ? null : max(0.02, min(0.3, ($row['st_raderr1'] ?? $radius * 0.08) / $radius)),
            'star_mass' => is_null($radius) || is_null($gravity) ? null : 10 ** ($gravity - 4.438) * $radius ** 2,
            // An orbit's size goes as the cube root of the star's gravity.
            'gravity_spread' => max(0.04, min(0.25, ($row['st_loggerr1'] ?? 0.12) * M_LN10 / 3)),
            'star_kelvin' => $row['st_teff'],
            'brightness' => $row['st_tmag'],
            'light_years' => is_null($row['st_dist']) ? null : $row['st_dist'] * 3.2616,
            'updated' => (string) $row['rowupdate'],
            'measurable' => $whole && $hours >= $measurable['least_hours'] && $hours <= $measurable['most_hours']
                && $depth >= $measurable['least_depth'] && $row['st_tmag'] <= $measurable['faintest'],
        ];
    }
}
