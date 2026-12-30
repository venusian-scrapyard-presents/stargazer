<?php

/**
 * Every toolkit's file in config/toolkits answers the same things, for every icon and colour the
 * app has. No window is opened and no toolkit is loaded: the files are read as they are.
 */
function toolkitFiles(): array
{
    $files = [];
    foreach (glob(dirname(__DIR__, 2).'/config/toolkits/*.php') as $path) {
        $files[basename($path, '.php')] = require $path;
    }

    return $files;
}

it('has a file for each toolkit the app is built with', function () {
    expect(array_keys(toolkitFiles()))->toBe(['appkit', 'gtk', 'qt', 'raven']);
});

it('answers the same four things in every toolkit\'s file', function (string $toolkit) {
    expect(array_keys(toolkitFiles()[$toolkit]))->toBe(['icons', 'theme', 'colors', 'features']);
})->with(['appkit', 'gtk', 'qt', 'raven']);

it('gives every one of the app\'s icons an entry, and no other', function (string $toolkit) {
    $icons = require dirname(__DIR__, 2).'/config/icons.php';

    expect(array_keys(toolkitFiles()[$toolkit]['icons']))->toBe(array_keys($icons));
})->with(['appkit', 'gtk', 'qt', 'raven']);

it('names only icon files that are in assets', function (string $toolkit) {
    $assets = dirname(__DIR__, 2).'/assets/';
    $missing = [];
    foreach (toolkitFiles()[$toolkit]['icons'] as $name => $entry) {
        if (is_array($entry) && ! is_file($assets.($entry['file'] ?? ''))) {
            $missing[] = $name;
        }
    }

    expect($missing)->toBe([]);
})->with(['appkit', 'gtk', 'qt', 'raven']);

it('keeps each icon\'s own file in assets', function () {
    $assets = dirname(__DIR__, 2).'/assets/';
    $missing = array_keys(array_filter(
        require dirname(__DIR__, 2).'/config/icons.php',
        static fn (?string $file): bool => is_string($file) && ! is_file($assets.$file),
    ));

    expect($missing)->toBe([]);
});

it('names system colours only for colours the app has', function (string $toolkit) {
    $colors = require dirname(__DIR__, 2).'/config/colors.php';

    expect(array_diff(array_keys(toolkitFiles()[$toolkit]['colors']), array_keys($colors)))->toBe([]);
})->with(['appkit', 'gtk', 'qt', 'raven']);

it('answers the same features in every toolkit\'s file', function (string $toolkit) {
    expect(array_keys(toolkitFiles()[$toolkit]['features']))->toBe(array_keys(toolkitFiles()['appkit']['features']));
})->with(['appkit', 'gtk', 'qt', 'raven']);
