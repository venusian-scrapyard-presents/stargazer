<?php

namespace App\Apod;

use DateTimeImmutable;
use App\Models\ApodDay;

/**
 * An APOD day as a story shows it: its dateline the way APOD writes dates, its title, NASA's
 * explanation, the credit, the picture on disk (null until it is) with the original's size
 * when NASA gave it, on an embed day the player's address with the day's article (the page
 * the player belongs to), on an mp4 day the video's address, what kind of day it is, which
 * names its icon in assets/media/, and what the user kept of it: the like and notes.
 */
final readonly class StoryDay
{
    public function __construct(
        public string $date,
        public string $dateline,
        public string $title,
        public string $explanation,
        public string $creditLabel,
        public ?string $credit,
        public ?string $image,
        public ?string $player = null,
        public ?string $article = null,
        public string $kind = 'other',
        public ?string $video = null,
        public ?int $pixelWidth = null,
        public ?int $pixelHeight = null,
        public bool $liked = false,
        public string $notes = '',
    ) {}

    public static function from(ApodDay $day, ApodCatalog $catalog): self
    {
        return new self(
            date: $day->date,
            dateline: (new DateTimeImmutable($day->date))->format('Y F j'),
            title: trim((string) $day->title),
            explanation: trim((string) $day->explanation),
            creditLabel: $day->media_type === 'video' ? 'Video Credit:' : 'Image Credit:',
            credit: is_null($day->copyright) || trim($day->copyright) === '' ? null : trim($day->copyright),
            image: $catalog->hasFile($day) ? $day->image_path : null,
            player: self::player($day),
            article: $day->permalink,
            kind: $day->kind(),
            video: self::video($day),
            pixelWidth: (int) $day->width > 0 ? (int) $day->width : null,
            pixelHeight: (int) $day->height > 0 ? (int) $day->height : null,
            liked: (bool) $day->liked,
            notes: (string) $day->notes,
        );
    }

    /**
     * An embed day's player (a YouTube or Vimeo address); null for a picture or an mp4 day.
     */
    private static function player(ApodDay $day): ?string
    {
        $picture = $day->toPicture();

        return $day->media_type === 'video' && is_null($picture->mediaKind()) && ! is_null($day->url) ? $day->url : null;
    }

    /**
     * An mp4 day's video (a media file NASA serves itself, which a video view plays); null on
     * any other day. NASA writes some addresses with spaces in them: a URL has them encoded.
     */
    private static function video(ApodDay $day): ?string
    {
        return $day->toPicture()->mediaKind() === 'video' ? str_replace(' ', '%20', (string) $day->url) : null;
    }

    /**
     * The page a web view shows the player in: the player framed alone, so its origin is the
     * day's article (YouTube refuses a player loaded with no page around it).
     */
    public function playerPage(): string
    {
        $src = htmlspecialchars((string) $this->player, ENT_QUOTES | ENT_HTML5);

        return "<!DOCTYPE html><html><head><style>html,body{margin:0;height:100%;overflow:hidden;background:#000}iframe{display:block;border:0;width:100%;height:100%}</style></head><body><iframe src=\"{$src}\" allow=\"autoplay; encrypted-media; fullscreen; picture-in-picture\" allowfullscreen></iframe></body></html>";
    }

    /**
     * The bold lead-in: the date and the title, ending in a full stop unless the title has
     * its own.
     */
    public function lead(): string
    {
        $title = preg_match('/[.?!]$/u', $this->title) ? $this->title : "{$this->title}.";

        return "{$this->dateline}: {$title}";
    }

    /**
     * The explanation's first sentence, for a card.
     */
    public function firstSentence(): string
    {
        return preg_match('/^.+?[.?!](?=\s|$)/us', $this->explanation, $found) ? $found[0] : $this->explanation;
    }
}
