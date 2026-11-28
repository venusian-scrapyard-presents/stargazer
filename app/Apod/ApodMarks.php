<?php

namespace App\Apod;

use DateTimeImmutable;
use App\Models\ApodDay;

/**
 * What the user kept of APOD days, on the days' own rows: likes, notes, and discoveries. A day
 * is discovered the first time its story opens and stays fresh (marked new) until it opens
 * again.
 */
final class ApodMarks
{
    /** How Favorites can be ordered, by key. */
    public const array ORDERS = ['liked' => 'Recently Liked', 'newest' => 'Newest Posts', 'oldest' => 'Oldest Posts'];

    public function like(string $date, bool $liked): void
    {
        ApodDay::query()->where('date', $date)->update(['liked' => $liked, 'liked_at' => $liked ? now() : null]);
    }

    public function writeNotes(string $date, string $notes): void
    {
        ApodDay::query()->where('date', $date)->update(['notes' => trim($notes) === '' ? null : $notes]);
    }

    /**
     * The day's story opened: the first time discovers it, fresh; the next time it is no
     * longer fresh.
     */
    public function seen(string $date): void
    {
        $day = ApodDay::query()->where('date', $date)->first();
        if (is_null($day)) {
            return;
        }

        if (is_null($day->discovered_at)) {
            $day->update(['discovered_at' => now(), 'fresh' => true]);
        } elseif ($day->fresh) {
            $day->update(['fresh' => false]);
        }
    }

    /**
     * The liked days' dates, in $order (a key of ORDERS).
     *
     * @return list<string>
     */
    public function favorites(string $order = 'liked'): array
    {
        $query = ApodDay::query()->where('liked', true);
        $query = match ($order) {
            'newest' => $query->orderByDesc('date'),
            'oldest' => $query->orderBy('date'),
            default => $query->orderByDesc('liked_at')->orderByDesc('date'),
        };

        return $query->pluck('date')->all();
    }

    /**
     * The discovered days' dates, newest first.
     *
     * @return list<string>
     */
    public function discovered(): array
    {
        return ApodDay::query()->whereNotNull('discovered_at')->orderByDesc('date')->pluck('date')->all();
    }

    public function discoveredCount(): int
    {
        return ApodDay::query()->whereNotNull('discovered_at')->count();
    }

    /**
     * Every day from APOD's first to $today.
     */
    public function dayCount(DateTimeImmutable $today): int
    {
        return (int) (new DateTimeImmutable(ApodCatalog::FIRST_DAY))->diff($today)->days + 1;
    }
}
