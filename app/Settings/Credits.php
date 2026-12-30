<?php

namespace App\Settings;

/**
 * Who the app's open-source credits name: the third-party PHP packages it ships, by vendor.
 */
final class Credits
{
    /**
     * The third-party PHP packages the app ships (no dev packages), by vendor, from Composer's
     * installed.json. Ecosystem packages are not credits: their vendor is one of ours
     * (config/settings.php), or their homepage is on projectsaturnstudios.com.
     *
     * @return array<string, array{count: int, licenses: list<string>}> vendor => its packages, most first
     */
    public static function vendors(): array
    {
        $file = base_path('vendor/composer/installed.json');
        $installed = is_file($file) ? json_decode(file_get_contents($file), true) : [];
        $dev = $installed['dev-package-names'] ?? [];
        $ours = (array) config('settings.our_vendors', []);

        $vendors = [];
        foreach ($installed['packages'] ?? [] as $package) {
            [$vendor] = explode('/', $package['name']);
            if (in_array($package['name'], $dev, true) || in_array($vendor, $ours, true)
                || str_contains($package['homepage'] ?? '', 'projectsaturnstudios.com')) {
                continue;
            }

            $vendors[$vendor]['count'] = ($vendors[$vendor]['count'] ?? 0) + 1;
            $license = implode(' or ', $package['license'] ?? ['unknown']);
            $vendors[$vendor]['licenses'][$license] = $license;
        }

        uksort($vendors, fn (string $a, string $b): int => [$vendors[$b]['count'], $a] <=> [$vendors[$a]['count'], $b]);

        return array_map(fn (array $v): array => ['count' => $v['count'], 'licenses' => array_values($v['licenses'])], $vendors);
    }

    /** "MIT · 3 packages" */
    public static function describe(array $set): string
    {
        return implode(', ', $set['licenses']).' · '.$set['count'].($set['count'] === 1 ? ' package' : ' packages');
    }
}
