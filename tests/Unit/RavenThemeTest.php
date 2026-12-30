<?php

use App\Theme\RavenTheme;

/**
 * Raven's theme reader, on Raven's renderer that draws nothing: no window is opened.
 */
it('reads a colour role of the look Raven wears, and knows no other name', function () {
    if (! extension_loaded('raven')) {
        $this->markTestSkipped('ext-raven is not loaded.');
    }

    $theme = new RavenTheme();
    expect($theme->hex('text'))->toBeNull();

    Rinit(R_BACKEND_NULL);
    try {
        Rlook_set(R_LOOK_RAVEN_DARK);

        expect($theme->hex('text'))->toMatch('/^#[0-9A-F]{6}([0-9A-F]{2})?$/')
            ->and($theme->hex('window'))->toMatch('/^#[0-9A-F]{6}([0-9A-F]{2})?$/')
            ->and($theme->hex('text_placeholder'))->toMatch('/^#[0-9A-F]{6}([0-9A-F]{2})?$/')
            ->and($theme->hex('no_such_role'))->toBeNull()
            ->and($theme->hex(''))->toBeNull();
    } finally {
        Rshutdown();
    }
});

it('names only colour roles Raven has in the app\'s Raven file', function () {
    if (! extension_loaded('raven')) {
        $this->markTestSkipped('ext-raven is not loaded.');
    }

    $named = (require dirname(__DIR__, 2).'/config/toolkits/raven.php')['colors'];
    // A colour made see-through names its role under 'of'.
    $named = array_map(static fn (string|array $role): string => is_array($role) ? $role['of'] : $role, $named);
    $unknown = array_filter($named, static fn (string $role): bool => ! str_starts_with($role, '#') && ! defined('R_COLOR_'.strtoupper($role)));

    expect($unknown)->toBe([]);
});
