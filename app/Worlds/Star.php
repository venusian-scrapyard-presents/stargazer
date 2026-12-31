<?php

namespace App\Worlds;

use App\Models\WorldCandidate;

/** A star Other Worlds measures, with what is known of it and of what crosses it: one of the app's own (config/worlds.php), or one on NASA's list. */
final readonly class Star
{
    /**
     * @param array{float, float, float} $sizes the least, the most and the first size the size slider gives, in Earths
     * @param ?int $tic its number in TESS's catalog, which its light is fetched by; null for one whose light comes with the app
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $note,
        public ?int $lightYears,
        public string $color,
        public float $radius,
        public float $radiusSpread,
        public float $mass,
        public float $gravitySpread,
        public array $sizes,
        public float $windowHours,
        public float $daysShown,
        public Published $published,
        public ?int $tic = null,
    ) {}

    /** @param array<string, mixed> $known the star's entry in config('worlds.stars') */
    public static function from(string $id, array $known): self
    {
        return new self(
            id: $id,
            name: $known['name'],
            note: $known['note'],
            lightYears: $known['light_years'],
            color: $known['color'],
            radius: $known['radius'],
            radiusSpread: $known['radius_spread'],
            mass: $known['mass'],
            gravitySpread: $known['gravity_spread'],
            sizes: $known['sizes'],
            windowHours: $known['window_hours'],
            daysShown: $known['days_shown'],
            published: new Published(...$known['published']),
        );
    }

    /** One on NASA's list; null when the list lacks what measuring it needs. */
    public static function of(WorldCandidate $candidate): ?self
    {
        [$hours, $radius, $mass] = [$candidate->hours, $candidate->star_radius, $candidate->star_mass];
        if (is_null($hours) || is_null($radius) || is_null($mass) || is_null($candidate->depth)) {
            return null;
        }

        $size = $candidate->size ?? sqrt($candidate->depth / 100) * $radius * 109.1;
        $least = max(0.3, $size / 5);
        $crossing = $candidate->crossing ?? 3.0;

        return new self(
            id: $candidate->key(),
            name: "TOI-{$candidate->toi}",
            note: is_null($candidate->outcome) ? 'Nobody has settled this one' : 'Settled. Measure it, then find out what it is',
            lightYears: is_null($candidate->light_years) ? null : (int) round($candidate->light_years),
            color: self::colorAt($candidate->star_kelvin),
            radius: $radius,
            radiusSpread: $candidate->radius_spread,
            mass: $mass,
            gravitySpread: $candidate->gravity_spread,
            // The slider begins well short of the size that fits, wherever that is.
            sizes: [$least, min($radius * 109.1, max($size * 3, $least * 8)), $least * 1.8],
            windowHours: round(min($hours * 0.45, max(1.2, min(8.0, $crossing * 1.5))), 1),
            daysShown: max(3.0, min(20.0, round($hours / 24 * 4.6, 1))),
            published: new Published($size, $hours, outcome: $candidate->outcome, crossing: $crossing, updated: $candidate->updated),
            tic: $candidate->tic,
        );
    }

    /** The color a star of $kelvin looks: red when cool, white and then blue when hot. */
    private static function colorAt(?float $kelvin): string
    {
        return match (true) {
            is_null($kelvin) => '#FFF1C9',
            $kelvin < 3900.0 => '#FF9A5C',
            $kelvin < 5200.0 => '#FFC98A',
            $kelvin < 6000.0 => '#FFE9A8',
            $kelvin < 7300.0 => '#FFF1C9',
            default => '#DCE6FF',
        };
    }

    /** The star's radius in Earths. */
    public function radiusInEarths(): float
    {
        return $this->radius * 109.1;
    }

    /** Astronomers have settled what crosses it. */
    public function settled(): bool
    {
        return ! is_null($this->published->outcome);
    }

    /** It is one to learn on: what crosses it is no secret. */
    public function known(): bool
    {
        return ! is_null($this->published->year);
    }

    /** "403 light-years away". */
    public function away(): string
    {
        return is_null($this->lightYears) ? 'distance not known' : number_format($this->lightYears).' light-years away';
    }
}
