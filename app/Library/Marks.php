<?php

namespace App\Library;

use App\Models\LibraryEntry;
use ProjectSaturnStudios\Stargazer\ImageLibrary\Enums\ImageMediaType;

/**
 * What the user kept of NASA's library: favorites, saved entries and notes, one row per item
 * (library_entries) holding the item as the search gave it. A row with nothing kept is removed.
 */
final class Marks
{
    /** What My Library shows, by key: every kept item, or those with one mark. */
    public const array FILTERS = ['all' => 'All', 'liked' => 'Favorites', 'saved' => 'Saved', 'notes' => 'Notes'];

    /** How My Library orders them, by key. */
    public const array ORDERS = ['added' => 'Recently Added', 'newest' => 'Newest', 'oldest' => 'Oldest'];

    /**
     * Which of $ids are favorites, saved, and have notes.
     *
     * @param list<string> $ids
     * @return array<string, array{liked: bool, saved: bool, noted: bool}>
     */
    public function of(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $marks = [];
        foreach (LibraryEntry::query()->whereIn('nasa_id', $ids)->get() as $entry) {
            $marks[$entry->nasa_id] = ['liked' => (bool) $entry->liked, 'saved' => (bool) $entry->saved, 'noted' => ! blank($entry->notes)];
        }

        return $marks;
    }

    /**
     * The kept items with $filter's mark (a key of FILTERS), of $type (null: every kind), in
     * $order (a key of ORDERS). Recently Added goes by when the filter's mark was made, and on
     * All and Notes by when the item was last marked; Newest and Oldest by the item's own date,
     * an item with none last.
     *
     * @return list<LibraryItem>
     */
    public function kept(string $filter = 'all', ?ImageMediaType $type = null, string $order = 'added'): array
    {
        $query = LibraryEntry::query();
        match ($filter) {
            'liked' => $query->where('liked', true),
            'saved' => $query->where('saved', true),
            'notes' => $query->whereNotNull('notes'),
            default => null,
        };
        is_null($type) || $query->where('media_type', $type->value);

        match ($order) {
            'newest' => $query->orderByRaw('date is null')->orderByDesc('date'),
            'oldest' => $query->orderByRaw('date is null')->orderBy('date'),
            default => $query->orderByDesc(match ($filter) {
                'liked' => 'liked_at',
                'saved' => 'saved_at',
                default => 'updated_at',
            }),
        };

        return $query->orderByDesc('id')->get()->map(static fn (LibraryEntry $entry): LibraryItem => new LibraryItem(
            id: $entry->nasa_id,
            type: ImageMediaType::from($entry->media_type),
            title: $entry->title,
            description: (string) $entry->description,
            date: $entry->date,
            center: $entry->center,
            photographer: $entry->photographer,
            location: $entry->location,
            keywords: $entry->keywords ?? [],
            preview: $entry->preview,
            width: $entry->width,
            height: $entry->height,
            album: $entry->album ?? [],
        ))->all();
    }

    /** The user's notes on an item; '' when there are none. */
    public function notes(string $id): string
    {
        return (string) LibraryEntry::query()->where('nasa_id', $id)->value('notes');
    }

    public function like(LibraryItem $item, bool $liked): void
    {
        $this->keep($item, ['liked' => $liked, 'liked_at' => $liked ? now() : null]);
    }

    public function save(LibraryItem $item, bool $saved): void
    {
        $this->keep($item, ['saved' => $saved, 'saved_at' => $saved ? now() : null]);
    }

    public function writeNotes(LibraryItem $item, string $notes): void
    {
        $this->keep($item, ['notes' => trim($notes) === '' ? null : $notes]);
    }

    /**
     * @param array<string, mixed> $change
     */
    private function keep(LibraryItem $item, array $change): void
    {
        $entry = LibraryEntry::query()->updateOrCreate(['nasa_id' => $item->id], [
            'media_type' => $item->type->value,
            'title' => $item->title,
            'description' => $item->description,
            'date' => $item->date,
            'center' => $item->center,
            'photographer' => $item->photographer,
            'location' => $item->location,
            'keywords' => $item->keywords,
            'album' => $item->album,
            'preview' => $item->preview,
            'width' => $item->width,
            'height' => $item->height,
            ...$change,
        ]);

        if (! $entry->liked && ! $entry->saved && blank($entry->notes)) {
            $entry->delete();
        }
    }
}
