<?php

namespace App\SpaceWeather;

use DateTimeZone;
use DateTimeImmutable;
use Surface\Fonts\Text;
use Surface\NutsAndBolts\Color;
use Surface\Drawing\PathBuilder;
use Surface\Drawing\CommandBuffer;
use Surface\Contracts\Drawing\Commands\Stroke;
use Surface\Contracts\Drawing\Commands\StrokeCap;
use Surface\Contracts\Drawing\Commands\StrokeJoin;

/**
 * The pictures of evidence that is not an eruption: where on the Sun a flare was and how it
 * rose and fell, and a storm's Kp readings against the level a storm begins at.
 */
final class Charts
{
    /**
     * A flare: the Sun's disc as seen from Earth with the flare marked on it, and beside it the
     * flare's brightness from when it began, through its peak, to when it ended. The curve's
     * shape is drawn from those three times; DONKI gives no readings in between.
     *
     * @param array{class: string, began: ?DateTimeImmutable, peaked: DateTimeImmutable, ended: ?DateTimeImmutable, latitude: ?float, longitude: ?float} $flare
     */
    public static function flare(array $flare, float $width, float $height, Color $ground): CommandBuffer
    {
        $buffer = new CommandBuffer();
        $buffer->paint(self::ink($ground));

        $radius = min(72.0, $height / 2 - 24);
        [$cx, $cy] = [28.0 + $radius, $height / 2];
        $buffer->fill((new PathBuilder())->ellipse($cx, $cy, $radius, $radius)->path(), self::ink(sg_color('sun'), 0.9));

        if (! is_null($flare['latitude']) && ! is_null($flare['longitude'])) {
            // West is to the right as the Sun is seen from Earth, north up.
            [$latitude, $longitude] = [deg2rad($flare['latitude']), deg2rad($flare['longitude'])];
            [$x, $y] = [$cx + $radius * sin($longitude) * cos($latitude), $cy - $radius * sin($latitude)];
            $buffer->fill((new PathBuilder())->ellipse($x, $y, 6.0, 6.0)->path(), self::ink(sg_color('danger')));
            $buffer->stroke((new PathBuilder())->ellipse($x, $y, 11.0, 11.0)->path(), new Stroke(1.5), self::ink(sg_color('media'), 0.8));
        }

        // The rise and fall: from the left third of the picture to its right edge.
        [$left, $right, $base, $top] = [$cx + $radius + 48.0, $width - 28.0, $height - 44.0, 36.0];
        $began = $flare['began'] ?? $flare['peaked']->modify('-10 minutes');
        $ended = $flare['ended'] ?? $flare['peaked']->modify('+20 minutes');
        $span = max(60, $ended->getTimestamp() - $began->getTimestamp());
        $peakX = $left + ($right - $left) * (0.12 + 0.76 * ($flare['peaked']->getTimestamp() - $began->getTimestamp()) / $span);
        [$startX, $endX] = [$left + ($right - $left) * 0.12, $left + ($right - $left) * 0.88];

        $buffer->stroke((new PathBuilder())->moveTo($left, $base)->lineTo($right, $base)->path(), new Stroke(1.0), self::ink(sg_color('separator')));

        $curve = (new PathBuilder())
            ->moveTo($left, $base - 4)
            ->lineTo($startX, $base - 4)
            // A flare rises fast and decays slowly.
            ->cubicTo($startX + ($peakX - $startX) * 0.7, $base - 4, $peakX - ($peakX - $startX) * 0.15, $top, $peakX, $top)
            ->cubicTo($peakX + ($endX - $peakX) * 0.25, $top, $peakX + ($endX - $peakX) * 0.45, $base - 4, $endX, $base - 4)
            ->lineTo($right, $base - 4)
            ->path();
        $buffer->stroke($curve, new Stroke(2.5, StrokeCap::ROUND, StrokeJoin::ROUND), self::ink(sg_color('sun')));

        self::word($buffer, 'Class '.$flare['class'], $peakX + 10, $top + 4, sg_color('text'), 13.0);
        foreach ([[$startX, $flare['began'], 'began'], [$peakX, $flare['peaked'], 'peak'], [$endX, $flare['ended'], 'ended']] as [$x, $moment, $name]) {
            if (! is_null($moment)) {
                $buffer->stroke((new PathBuilder())->moveTo($x, $base)->lineTo($x, $base + 5)->path(), new Stroke(1.0), self::ink(sg_color('text-tertiary')));
                self::word($buffer, self::clock($moment), $x - 16, $base + 19, sg_color('text-secondary'));
                self::word($buffer, $name, $x - 16, $base + 32, sg_color('text-tertiary'));
            }
        }

        return $buffer->finish();
    }

    /**
     * A storm's Kp readings as bars, oldest first, with the level a storm begins at drawn across.
     *
     * @param list<array{DateTimeImmutable, float}> $readings
     */
    public static function kp(array $readings, float $stormKp, float $width, float $height, Color $ground): CommandBuffer
    {
        $buffer = new CommandBuffer();
        $buffer->paint(self::ink($ground));

        [$left, $right, $base, $top] = [44.0, $width - 24.0, $height - 40.0, 24.0];
        $y = static fn (float $kp): float => $base - ($base - $top) * $kp / 9.0;

        foreach ([0, 3, 6, 9] as $mark) {
            $buffer->stroke((new PathBuilder())->moveTo($left, $y($mark))->lineTo($right, $y($mark))->path(), new Stroke(1.0), self::ink(sg_color('separator'), 0.5));
            self::word($buffer, (string) $mark, $left - 18, $y($mark) + 4, sg_color('text-tertiary'));
        }

        $count = max(1, count($readings));
        $step = ($right - $left) / $count;
        $bar = min(46.0, $step * 0.6);
        foreach ($readings as $index => [$moment, $kp]) {
            $x = $left + $step * ($index + 0.5) - $bar / 2;
            $colour = sg_color($kp >= $stormKp ? 'danger' : 'calm');
            $buffer->fill((new PathBuilder())->roundRect($x, $y($kp), $bar, $base - $y($kp), 3.0)->path(), self::ink($colour, 0.9));
            self::word($buffer, rtrim(rtrim(number_format($kp, 2), '0'), '.'), $x, $y($kp) - 6, sg_color('text'));
            self::word($buffer, self::clock($moment), $x - 4, $base + 16, sg_color('text-secondary'));
        }

        $buffer->stroke((new PathBuilder())->moveTo($left, $y($stormKp))->lineTo($right, $y($stormKp))->path(), new Stroke(1.5, dashes: [5.0, 4.0]), self::ink(sg_color('caution')));
        self::word($buffer, 'storm level', $right - 62, $y($stormKp) - 6, sg_color('caution'));

        return $buffer->finish();
    }

    /** "19:35": a moment's time of day in the user's timezone. */
    private static function clock(DateTimeImmutable $moment): string
    {
        return $moment->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('H:i');
    }

    private static function word(CommandBuffer $buffer, string $text, float $x, float $y, Color $colour, float $size = 11.0): void
    {
        $line = Text::line($text, 'diagram', $size);
        if (! is_null($line)) {
            $buffer->glyphs($line, $x, $y, self::ink($colour));
        }
    }

    /** A colour as the painter takes it, 0xAARRGGBB, at $opacity of its own. */
    private static function ink(Color $colour, float $opacity = 1.0): int
    {
        return ((int) round($colour->a * $opacity) << 24) | ($colour->r << 16) | ($colour->g << 8) | $colour->b;
    }
}
