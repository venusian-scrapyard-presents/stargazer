<?php

namespace App\SpaceWeather;

use DateTimeImmutable;
use Surface\Fonts\Text;
use Surface\NutsAndBolts\Color;
use Surface\Drawing\PathBuilder;
use Surface\Drawing\CommandBuffer;
use Surface\Contracts\Drawing\Commands\Path;
use Surface\Contracts\Drawing\Commands\Stroke;
use Surface\Contracts\Drawing\Commands\FillRule;
use Surface\Contracts\Drawing\Commands\StrokeCap;
use Surface\Contracts\Drawing\Commands\StrokeJoin;

/**
 * Near Earth, seen from above its north pole with the Sun to the left: Earth, the orbit of the
 * geostationary satellites that watch it (6.6 Earth radii out), and what an event did there.
 * Only the moment of an event is measured; the sizes and shapes are the usual ones, and the
 * view that shows a picture says so.
 */
final class Geospace
{
    /**
     * A radiation belt enhancement: the inner belt and the outer belt as rings round Earth, the
     * outer one filling over the three hours before $event and staying full.
     */
    public static function belts(DateTimeImmutable $at, DateTimeImmutable $event, float $width, float $height, Color $ground): CommandBuffer
    {
        [$buffer, $cx, $cy, $re] = self::ground($width, $height, $ground, 9.0);

        $hours = ($at->getTimestamp() - $event->getTimestamp()) / 3600;
        $filled = max(0.0, min(1.0, ($hours + 3.0) / 3.0));

        $buffer->fill(self::annulus($cx, $cy, 1.5 * $re, 2.5 * $re), self::ink(sg_color('caution'), 0.28), FillRule::EVEN_ODD);
        $buffer->fill(self::annulus($cx, $cy, 3.5 * $re, 7.0 * $re), self::ink(sg_color('danger'), 0.12 + 0.5 * $filled), FillRule::EVEN_ODD);

        self::orbit($buffer, $cx, $cy, $re);
        self::earth($buffer, $cx, $cy, $re);
        self::word($buffer, 'Inner belt', $cx + 1.5 * $re, $cy - 2.6 * $re, sg_color('text-secondary'));
        self::word($buffer, $filled >= 1.0 ? 'Outer belt, enhanced' : 'Outer belt', $cx + 3.0 * $re, $cy - 7.2 * $re, sg_color($filled >= 1.0 ? 'text' : 'text-secondary'));

        return $buffer->finish();
    }

    /**
     * A magnetopause crossing: Earth's magnetic shield, which the solar wind usually holds ten
     * Earth radii out on the side facing the Sun, pressed in to six over the two hours either
     * side of $event, inside the satellites' orbit.
     */
    public static function crossing(DateTimeImmutable $at, DateTimeImmutable $event, float $width, float $height, Color $ground): CommandBuffer
    {
        [$buffer, $cx, $cy, $re] = self::ground($width, $height, $ground, 13.0);

        $hours = ($at->getTimestamp() - $event->getTimestamp()) / 3600;
        // Pressed in most at the moment it was seen, easing back over two hours either side.
        $standoff = 10.0 - 4.0 * exp(-($hours * $hours) / 2.0);
        $inside = $standoff < 6.6;

        // The shield's shape for a distance on the Sun's side (Shue's model): wider the further round it is.
        $shield = new PathBuilder();
        for ($step = 0; $step <= 80; $step++) {
            $theta = deg2rad(-125.0 + 250.0 * $step / 80);
            $r = $standoff * (2.0 / (1.0 + cos($theta))) ** 0.6 * $re;
            // The Sun is to the left: the angle is counted from there.
            [$x, $y] = [$cx - $r * cos($theta), $cy - $r * sin($theta)];
            $step === 0 ? $shield->moveTo($x, $y) : $shield->lineTo($x, $y);
        }
        $buffer->stroke($shield->path(), new Stroke(2.5, StrokeCap::ROUND, StrokeJoin::ROUND), self::ink(sg_color($inside ? 'danger' : 'earth')));

        // The solar wind, coming from the Sun.
        foreach ([-4.0, 0.0, 4.0] as $row) {
            $y = $cy + $row * $re;
            $buffer->stroke((new PathBuilder())->moveTo(18.0, $y)->lineTo(54.0, $y)->lineTo(46.0, $y - 5)->moveTo(54.0, $y)->lineTo(46.0, $y + 5)->path(), new Stroke(1.5, StrokeCap::ROUND, StrokeJoin::ROUND), self::ink(sg_color('text-tertiary')));
        }
        self::word($buffer, 'Solar wind', 18.0, $cy - 4.0 * $re - 10, sg_color('text-tertiary'));

        self::orbit($buffer, $cx, $cy, $re);
        // The satellite on the side facing the Sun, where the shield crosses its orbit.
        $buffer->fill((new PathBuilder())->ellipse($cx - 6.6 * $re, $cy, 4.0, 4.0)->path(), self::ink(sg_color($inside ? 'danger' : 'text')));
        self::earth($buffer, $cx, $cy, $re);
        self::word($buffer, $inside ? 'The shield is inside the satellites\' orbit' : 'Earth\'s magnetic shield', $cx - 2.0 * $re, $cy - 10.4 * $re, sg_color($inside ? 'text' : 'text-secondary'));

        return $buffer->finish();
    }

    /**
     * The picture's ground, its middle, and how many points an Earth radius is when $span radii fit from the middle to the nearer edge.
     *
     * @return array{CommandBuffer, float, float, float}
     */
    private static function ground(float $width, float $height, Color $ground, float $span): array
    {
        $buffer = new CommandBuffer();
        $buffer->paint(self::ink($ground));

        return [$buffer, $width / 2, $height / 2, (min($width, $height) / 2 - 16) / $span];
    }

    private static function earth(CommandBuffer $buffer, float $cx, float $cy, float $re): void
    {
        $buffer->fill((new PathBuilder())->ellipse($cx, $cy, $re, $re)->path(), self::ink(sg_color('earth')));
        self::word($buffer, 'Earth', $cx - 14, $cy + $re + 14, sg_color('text'));
    }

    /** The geostationary orbit, 6.6 Earth radii out, dashed. */
    private static function orbit(CommandBuffer $buffer, float $cx, float $cy, float $re): void
    {
        $buffer->stroke((new PathBuilder())->ellipse($cx, $cy, 6.6 * $re, 6.6 * $re)->path(), new Stroke(1.0, dashes: [4.0, 4.0]), self::ink(sg_color('text-secondary'), 0.8));
        self::word($buffer, 'Geostationary orbit', $cx + 4.9 * $re, $cy + 5.2 * $re, sg_color('text-secondary'));
    }

    /** A ring: what is between two circles, filled by the even-odd rule. */
    private static function annulus(float $cx, float $cy, float $inner, float $outer): Path
    {
        return (new PathBuilder())->ellipse($cx, $cy, $outer, $outer)->ellipse($cx, $cy, $inner, $inner)->path();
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
