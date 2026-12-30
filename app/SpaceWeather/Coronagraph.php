<?php

namespace App\SpaceWeather;

use DateTimeImmutable;
use Surface\Fonts\Text;
use Surface\NutsAndBolts\Color;
use Surface\Drawing\PathBuilder;
use Surface\Drawing\CommandBuffer;
use Surface\Contracts\Drawing\Commands\Stroke;
use Surface\Contracts\Drawing\Commands\StrokeCap;
use Surface\Contracts\Drawing\Commands\StrokeJoin;

/**
 * An eruption as a coronagraph sees it: the Sun hidden behind a disc, north up and east to the
 * left, and the eruption a cone leaving the Sun's edge. For an eruption measured only in the
 * plane of the sky, which has an angle from the Sun's equator, a width and a speed, and no
 * direction toward or away from Earth to place it on the map by.
 */
final class Coronagraph
{
    /** How far out the picture reaches, in solar radii: the field of SOHO's wide coronagraph. */
    public static function field(): float
    {
        return 30.0;
    }

    /**
     * How far from the Sun's middle the eruption's leading edge is at $at, in solar radii; null
     * before it has cleared the disc. It crossed 21.5 radii at $sky['crossed'] and keeps its speed.
     *
     * @param array{latitude: float, halfAngle: float, speed: float, crossed: DateTimeImmutable, side: ?string} $sky
     */
    public static function distance(array $sky, DateTimeImmutable $at): ?float
    {
        $radii = 21.5 + $sky['speed'] * ($at->getTimestamp() - $sky['crossed']->getTimestamp()) / 695_700.0;

        return $radii < self::disc() ? null : $radii;
    }

    /**
     * @param array{latitude: float, halfAngle: float, speed: float, crossed: DateTimeImmutable, side: ?string} $sky
     */
    public static function draw(array $sky, DateTimeImmutable $at, float $width, float $height, Color $ground): CommandBuffer
    {
        $buffer = new CommandBuffer();
        $buffer->paint(self::ink($ground));

        [$cx, $cy] = [$width / 2, $height / 2];
        $radius = (min($width, $height) / 2 - 18) / self::field();

        // The edge of the field, and how far out it is.
        $buffer->stroke((new PathBuilder())->ellipse($cx, $cy, self::field() * $radius, self::field() * $radius)->path(), new Stroke(1.0), self::ink(sg_color('separator'), 0.6));
        self::word($buffer, '30 solar radii', $cx + self::field() * $radius * 0.72, $cy + self::field() * $radius * 0.74, sg_color('text-tertiary'));

        // North is up. East is left, as the Sun is seen from Earth. Straight up or down when the note names neither side.
        $angle = match ($sky['side']) {
            'east' => 180.0 - $sky['latitude'],
            'west' => $sky['latitude'],
            default => $sky['latitude'] >= 0 ? 90.0 : -90.0,
        };

        $out = self::distance($sky, $at);
        if (! is_null($out)) {
            // Past the field's edge it has left the picture, and fades as it goes.
            $fade = $out <= self::field() ? 1.0 : max(0.0, 1.0 - ($out - self::field()) / 6.0);
            $reach = min($out, self::field()) * $radius;

            $cone = (new PathBuilder())->moveTo($cx, $cy);
            $edge = new PathBuilder();
            $steps = max(2, (int) ceil($sky['halfAngle'] * 2 / 3));
            for ($step = 0; $step <= $steps; $step++) {
                $theta = deg2rad($angle - $sky['halfAngle'] + 2 * $sky['halfAngle'] * $step / $steps);
                [$x, $y] = [$cx + $reach * cos($theta), $cy - $reach * sin($theta)];
                $cone->lineTo($x, $y);
                $step === 0 ? $edge->moveTo($x, $y) : $edge->lineTo($x, $y);
            }
            $buffer->fill($cone->close()->path(), self::ink(sg_color('caution'), 0.22 * $fade));
            if ($out <= self::field()) {
                $buffer->stroke($edge->path(), new Stroke(2.5, StrokeCap::ROUND, StrokeJoin::ROUND), self::ink(sg_color('caution'), 0.95));
            }
        }

        // The disc that hides the Sun, and the Sun's own size on it.
        $buffer->fill((new PathBuilder())->ellipse($cx, $cy, self::disc() * $radius, self::disc() * $radius)->path(), self::ink(sg_color('raised')));
        $buffer->stroke((new PathBuilder())->ellipse($cx, $cy, $radius, $radius)->path(), new Stroke(1.5), self::ink(sg_color('sun')));

        self::word($buffer, 'N', $cx - 4, $cy - self::field() * $radius - 5, sg_color('text-secondary'));
        self::word($buffer, 'E', $cx - self::field() * $radius - 14, $cy + 4, sg_color('text-secondary'));
        self::word($buffer, 'W', $cx + self::field() * $radius + 6, $cy + 4, sg_color('text-secondary'));

        return $buffer->finish();
    }

    /** The disc's size, in solar radii. */
    private static function disc(): float
    {
        return 2.5;
    }

    private static function word(CommandBuffer $buffer, string $text, float $x, float $y, Color $colour): void
    {
        $line = Text::line($text, 'diagram', 11.0);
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
