<?php

/** What runs beside the window runs on threads: each process of a Mac app is another icon in the Dock. */
it('works on threads and never in processes', function () {
    $root = dirname(__DIR__, 2);
    $pools = (require $root.'/config/io-pools.php')['pool_workers'];

    expect($pools['threads']['enabled'])->toBeTrue()
        ->and($pools['process']['enabled'])->toBeFalse()
        ->and(file_get_contents($root.'/app/Drawing/Sheet.php'))->not->toContain('PaintingRoute::PROCESS');
});

it('is packaged on a thread-safe PHP with ext-parallel, whatever it is built for', function (string $build) {
    $manifest = json_decode(file_get_contents(dirname(__DIR__, 2)."/build.{$build}.json"), true);

    expect($manifest['zts'])->toBeTrue()->and($manifest['extensions'])->toContain('pecl/parallel');
})->with(['macos', 'gtk-linux', 'qt-linux']);
