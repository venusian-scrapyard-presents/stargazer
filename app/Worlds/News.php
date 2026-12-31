<?php

namespace App\Worlds;

use App\Models\WorldCandidate;
use App\Models\WorldMeasurement;

/**
 * The stars the user measured, and said what they think of, that astronomers have settled since.
 * Each is news until its star is opened. One settled another way later is news again.
 */
final class News
{
    public function __construct(private readonly Observatory $observatory) {}

    public function count(): int
    {
        return count($this->untold());
    }

    /** @return list<Settlement> the latest settled first */
    public function all(): array
    {
        $news = [];
        foreach ($this->untold() as $kept) {
            $star = $this->observatory->star($kept->star);
            is_null($star) || $news[] = new Settlement($star, $kept);
        }
        usort($news, static fn (Settlement $a, Settlement $b): int => (string) $b->star->published->updated <=> (string) $a->star->published->updated);

        return $news;
    }

    /** The user has seen what their star was settled as, where they have said what they think: before that it is kept from them. */
    public function told(WorldMeasurement $kept): void
    {
        if (is_null($kept->opinion)) {
            return;
        }
        $outcome = $this->outcomes([$kept->star])[$kept->star] ?? null;
        if (! is_null($outcome) && $kept->told !== $outcome) {
            $kept->update(['told' => $outcome]);
        }
    }

    /** @return list<WorldMeasurement> */
    private function untold(): array
    {
        $said = WorldMeasurement::query()->whereNotNull('opinion')->get()->all();
        $outcomes = $this->outcomes(array_map(static fn (WorldMeasurement $kept): string => $kept->star, $said));

        return array_values(array_filter($said, static fn (WorldMeasurement $kept): bool => isset($outcomes[$kept->star]) && $outcomes[$kept->star] !== $kept->told));
    }

    /**
     * @param list<string> $stars
     * @return array<string, string> what each settled star was settled as
     */
    private function outcomes(array $stars): array
    {
        if ($stars === []) {
            return [];
        }
        $numbers = array_map(static fn (string $star): string => (string) (config('worlds.stars')[$star]['toi'] ?? substr($star, 4)), $stars);
        $settled = WorldCandidate::query()->toBase()->whereIn('toi', $numbers)->whereNotNull('outcome')->pluck('outcome', 'toi')->all();

        return array_filter(array_map(static fn (string $number): ?string => $settled[$number] ?? null, array_combine($stars, $numbers)));
    }
}
