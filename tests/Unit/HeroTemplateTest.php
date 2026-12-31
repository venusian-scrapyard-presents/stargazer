<?php

use App\Models\ApodDay;
use App\Discover\HeroTemplate;

function heroDay(string $type, string $url, ?int $width = null, ?int $height = null): ApodDay
{
    return new ApodDay(['date' => '2026-06-15', 'title' => 'A day', 'explanation' => null, 'url' => $url, 'hdurl' => null, 'media_type' => $type,
        'copyright' => null, 'thumbnail_url' => null, 'permalink' => null, 'alt' => null, 'width' => $width, 'height' => $height]);
}

function heroRules(string $shows = 'both'): array
{
    return ['min_width' => 1600, 'min_aspect' => 1, 'shows' => $shows];
}

it('fills the hero with a picture wide enough and no taller than it is wide', function (?int $width, ?int $height, ?HeroTemplate $template) {
    expect(HeroTemplate::for(heroDay('image', 'https://nasa.test/a.jpg', $width, $height), heroRules()))->toBe($template);
})->with([
    'wide' => [3840, 2160, HeroTemplate::FULL],
    'square, at the least width' => [1600, 1600, HeroTemplate::FULL],
    'a pixel too narrow' => [1599, 900, null],
    'a pixel too tall' => [1600, 1601, null],
    'never measured' => [null, null, null],
    'its height not known' => [1600, null, null],
]);

it('plays a video NASA serves as a file, and skips one in another site\'s player', function (string $url, ?HeroTemplate $template) {
    expect(HeroTemplate::for(heroDay('video', $url), heroRules()))->toBe($template);
})->with([
    'a file' => ['https://nasa.test/a.mp4', HeroTemplate::SPLIT],
    'YouTube' => ['https://www.youtube.com/embed/abc', null],
]);

it('keeps to the kind it is set to show', function (string $shows, ?HeroTemplate $picture, ?HeroTemplate $video) {
    expect(HeroTemplate::for(heroDay('image', 'https://nasa.test/a.jpg', 3840, 2160), heroRules($shows)))->toBe($picture)
        ->and(HeroTemplate::for(heroDay('video', 'https://nasa.test/a.mp4'), heroRules($shows)))->toBe($video);
})->with([
    ['both', HeroTemplate::FULL, HeroTemplate::SPLIT],
    ['image', HeroTemplate::FULL, null],
    ['video', null, HeroTemplate::SPLIT],
]);
