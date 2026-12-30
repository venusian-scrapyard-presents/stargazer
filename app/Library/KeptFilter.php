<?php

namespace App\Library;

/**
 * What My Library shows: every kept item, or those with one mark. The cases are in the order
 * the page's segmented control lists them.
 */
enum KeptFilter: string
{
    case ALL = 'all';
    case LIKED = 'liked';
    case SAVED = 'saved';
    case NOTES = 'notes';

    public function label(): string
    {
        return match ($this) {
            self::ALL => 'All',
            self::LIKED => 'Favorites',
            self::SAVED => 'Saved',
            self::NOTES => 'Notes',
        };
    }

    /** What the list says when it has nothing under this filter. */
    public function nothing(): string
    {
        return match ($this) {
            self::LIKED => 'No favorites yet.',
            self::SAVED => 'Nothing saved yet.',
            self::NOTES => 'No notes yet.',
            self::ALL => 'Nothing here yet. Search NASA’s library, open a result, and mark it with the heart or the bookmark.',
        };
    }

    /** @return list<string> every filter's label, in the control's order */
    public static function labels(): array
    {
        return array_map(static fn (self $filter): string => $filter->label(), self::cases());
    }
}
