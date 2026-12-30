<?php

namespace App\Models;

use ProjectSaturnStudios\Stargazer\APOD\DataObjects\AstronomyPicture;
use Voyager\Database\Instrument\Model;

/**
 * One APOD day as NASA gave it, with its picture's original size, once downloaded where the
 * picture is, and what the user kept of it (the like, notes, when it was discovered).
 */
class ApodDay extends Model
{
    protected $fillable = [
        'date', 'title', 'explanation', 'url', 'hdurl', 'media_type', 'copyright', 'thumbnail_url', 'permalink', 'alt',
        'width', 'height', 'image_path', 'liked', 'liked_at', 'notes', 'discovered_at', 'fresh',
    ];

    /**
     * AstronomyPicture's fields, which are this table's columns.
     *
     * @return list<string>
     */
    public static function pictureFields(): array
    {
        return ['date', 'title', 'explanation', 'url', 'hdurl', 'media_type', 'copyright', 'thumbnail_url', 'permalink', 'alt'];
    }

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'liked' => 'boolean',
            'liked_at' => 'datetime',
            'discovered_at' => 'datetime',
            'fresh' => 'boolean',
        ];
    }

    /**
     * What the day is, which names its icon in assets/media/: 'youtube' for a YouTube embed,
     * else NASA's media type when it is image, video or iframe, else 'other'.
     */
    public function kind(): string
    {
        if ($this->media_type === 'video' && preg_match('~youtube(?:-nocookie)?\.com/embed/~', (string) $this->url) === 1) {
            return 'youtube';
        }

        return in_array($this->media_type, ['image', 'video', 'iframe'], true) ? $this->media_type : 'other';
    }

    public function toPicture(): AstronomyPicture
    {
        return new AstronomyPicture(...array_intersect_key($this->getAttributes(), array_flip(self::pictureFields())));
    }
}
