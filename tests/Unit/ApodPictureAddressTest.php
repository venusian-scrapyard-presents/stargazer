<?php

use App\Models\ApodDay;
use App\Apod\ApodCatalog;

it('reads the original\'s size from NASA\'s link when the link has it', function (?string $link, array $size) {
    expect(ApodCatalog::size($link))->toBe($size);
})->with([
    'both' => ['https://nasa.test/a.jpg?w=3709&h=2772&fit=clip', [3709, 2772]],
    'none' => ['https://nasa.test/a.jpg', [null, null]],
    'not a number' => ['https://nasa.test/a.jpg?w=wide&h=2772', [null, 2772]],
    'no link' => [null, [null, null]],
]);

it('asks NASA\'s picture service for the width needed, never more than the original', function (?int $width, ?int $height, string $query) {
    $day = new ApodDay(['hdurl' => 'https://assets.science.nasa.gov/content/dam/science/apod/a.jpg?w=1&h=1', 'width' => $width, 'height' => $height]);

    expect(ApodCatalog::sized($day, 1560))->toBe("https://assets.science.nasa.gov/dynamicimage/assets/science/apod/a.jpg?{$query}");
})->with([
    'a larger original' => [3120, 2000, 'w=1560&h=1000&fit=clip'],
    'a smaller original' => [800, 600, 'w=800&h=600&fit=clip'],
    'never measured' => [null, null, 'w=1560&fit=clip'],
]);

it('leaves a link to any other host as it is', function () {
    $day = new ApodDay(['hdurl' => 'https://example.test/a.jpg?x=1', 'width' => 3120, 'height' => 2000]);

    expect(ApodCatalog::sized($day, 1560))->toBe('https://example.test/a.jpg?x=1');
});
