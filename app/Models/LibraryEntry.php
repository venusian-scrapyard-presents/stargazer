<?php

namespace App\Models;

use Voyager\Database\Instrument\Model;

/**
 * A NASA library item the user marked or wrote on: the item as the search gave it, whether it
 * is a favorite and saved (and since when), and the user's notes.
 */
class LibraryEntry extends Model
{
    protected $table = 'library_entries';

    protected $fillable = [
        'nasa_id', 'media_type', 'title', 'description', 'date', 'center', 'photographer', 'location',
        'keywords', 'preview', 'width', 'height', 'liked', 'liked_at', 'saved', 'saved_at', 'notes', 'album',
    ];

    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'album' => 'array',
            'width' => 'integer',
            'height' => 'integer',
            'liked' => 'boolean',
            'saved' => 'boolean',
            'liked_at' => 'datetime',
            'saved_at' => 'datetime',
        ];
    }
}
