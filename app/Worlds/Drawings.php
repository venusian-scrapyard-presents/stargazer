<?php

namespace App\Worlds;

use WeakMap;
use Surface\Fonts\Text;
use Surface\Contracts\Fonts\SetLine;
use Surface\Contracts\Drawing\Commands\Matrix;
use Surface\NutsAndBolts\Color;
use Surface\Drawing\PathBuilder;
use Surface\Drawing\CommandBuffer;
use Surface\Contracts\Drawing\Commands\Stroke;
use Surface\Contracts\Drawing\Commands\StrokeCap;
use Surface\Contracts\Drawing\Commands\StrokeJoin;

/**
 * Other Worlds' drawings, each on black: a stretch of a star's light, every crossing on top of
 * each other, the planet crossing its star to scale, and the scale of sizes. White dots are what
 * was measured, the caution color is the user's own, and the focus color marks what they picked.
 */
final class Drawings
{
    /**
     * Each light's dots, recorded once for a size: sliding through the days moves the same drawing,
     * and a painter in another process is sent it once.
     *
     * @var ?WeakMap<Light, array{string, CommandBuffer}>
     */
    private static ?WeakMap $lights = null;

    /** @var array<string, SetLine> each word the drawings say, set once */
    private static array $words = [];

    /**
     * $span days of light from day $from, the marks on it, and a band at every crossing $days and
     * $start predict.
     *
     * @param list<float> $marks days
     */
    public static function strip(Light $light, float $from, float $span, array $marks, ?float $days, float $start, float $width, float $height): CommandBuffer
    {
        $buffer = self::black();
        $x = static fn (float $day): float => ($day - $from) / $span * $width;

        if (! is_null($days)) {
            $bands = new PathBuilder();
            for ($lap = (int) floor(($from - $start) / $days); $start + $lap * $days < $from + $span + $days; $lap++) {
                $bands->rect($x($start + $lap * $days) - 5, 0, 10, $height - 20);
            }
            $buffer->fill($bands->path(), self::ink(sg_color('focus'), 0.25));
        }

        $buffer->save();
        $buffer->transform(new Matrix(1.0, 0.0, 0.0, 1.0, $x(0.0), 0.0));
        for ($piece = (int) ($from / 3); $piece * 3 <= $from + $span; $piece++) {
            $buffer->drawBuffer(self::light($light, $piece, $span, $width, $height));
        }
        $buffer->restore();

        $step = $span > 12.0 ? 2 : 1;
        for ($day = (int) (ceil($from / $step) * $step); $day <= $from + $span; $day += $step) {
            if ($x($day) > 24 && $x($day) < $width - 24) {
                self::word($buffer, 'Day '.($day + 1), $x($day), $height - 6, sg_color('text-tertiary'), 0.5);
            }
        }

        foreach ($marks as $i => $mark) {
            $at = $x($mark);
            $buffer->stroke((new PathBuilder())->moveTo($at, 0)->lineTo($at, $height - 20)->path(), new Stroke(2.0), self::ink(sg_color('focus')));
            $buffer->fill((new PathBuilder())->ellipse($at, 9, 8, 8)->path(), self::ink(sg_color('focus')));
            self::word($buffer, (string) ($i + 1), $at, 13, sg_color('on-picture'), 0.5);
        }

        return $buffer->finish();
    }

    /**
     * Every crossing laid on top of each other, with the light $shadow would leave, and a line at
     * the hour $at.
     *
     * @param list<array{float, float}> $dots Beat::$dots
     */
    public static function fold(array $dots, float $window, ?Shadow $shadow, ?float $at, float $width, float $height): CommandBuffer
    {
        $buffer = self::black();
        $lowest = min(array_column($dots, 1)) * 1.18;
        [$left, $right, $top, $base] = [54.0, $width - 12.0, 16.0, $height - 26.0];
        $x = static fn (float $hours): float => $left + ($hours + $window) / (2 * $window) * ($right - $left);
        $y = static fn (float $percent): float => $top + $percent / $lowest * ($base - $top);

        $step = match (true) {
            $lowest < -0.9 => 0.5,
            $lowest < -0.4 => 0.2,
            default => 0.1,
        };
        for ($percent = 0.0; $percent > $lowest; $percent -= $step) {
            $buffer->stroke((new PathBuilder())->moveTo($left, $y($percent))->lineTo($right, $y($percent))->path(), new Stroke(1.0), self::ink(sg_color('separator'), 0.5));
            self::word($buffer, $percent > -0.01 ? 'Full' : '−'.number_format(-$percent, 1).'%', 8, $y($percent) + 4, sg_color('text-tertiary'));
        }
        $every = match (true) {
            $window > 5.0 => 2.0,
            $window > 2.0 => 1.0,
            default => 0.5,
        };
        for ($hours = -floor($window / $every) * $every; $hours <= $window; $hours += $every) {
            self::word($buffer, abs($hours) < 0.01 ? 'Middle' : ($hours > 0 ? '+' : '−').abs($hours).' h', $x($hours), $height - 7, sg_color('text-tertiary'), 0.5);
        }

        self::dots($buffer, array_map(static fn (array $dot): array => [$x($dot[0]), $y($dot[1])], $dots), 2.4, sg_color('on-picture'));

        if (! is_null($shadow)) {
            $line = new PathBuilder();
            for ($i = 0; $i <= 140; $i++) {
                $hours = -$window + 2 * $window * $i / 140;
                $i === 0 ? $line->moveTo($x($hours), $y($shadow->light($hours))) : $line->lineTo($x($hours), $y($shadow->light($hours)));
            }
            $buffer->stroke($line->path(), new Stroke(2.0, StrokeCap::ROUND, StrokeJoin::ROUND), self::ink(sg_color('caution')));
        }
        if (! is_null($at)) {
            $buffer->stroke((new PathBuilder())->moveTo($x($at), 6)->lineTo($x($at), $base + 6)->path(), new Stroke(1.5), self::ink(sg_color('focus')));
        }

        return $buffer->finish();
    }

    /** How many points a star's radius is in a crossing drawn $height points high. */
    public static function starPoints(float $height): float
    {
        return $height * 0.37;
    }

    /** The planet $hours from the middle of its crossing, its star and its path, all to one scale. */
    public static function crossing(Shadow $shadow, float $hours, float $width, float $height): CommandBuffer
    {
        $buffer = self::black();
        self::across($buffer, $shadow, $hours, $width, $height);
        self::word($buffer, 'To scale', 10, $height - 9, sg_color('text-tertiary'));

        return $buffer->finish();
    }

    /**
     * The crossing over the light it was measured in: the picture Other Worlds opens with.
     *
     * @param list<array{float, float}> $dots Beat::$dots
     */
    public static function opening(Shadow $shadow, array $dots, float $hours, float $width, float $height, ?Outcome $outcome = null): CommandBuffer
    {
        $buffer = self::black();
        self::across($buffer, $shadow, $hours, $width, $height * 0.66, $outcome === Outcome::FALSE_ALARM ? 'danger' : 'earth');

        $window = $shadow->star->windowHours;
        $lowest = min(array_column($dots, 1));
        $x = static fn (float $at): float => 14 + ($at + $window) / (2 * $window) * ($width - 28);
        $y = static fn (float $percent): float => $height * 0.7 + $percent / $lowest * $height * 0.24;
        self::dots($buffer, array_map(static fn (array $dot): array => [$x($dot[0]), $y($dot[1])], $dots), 1.6, sg_color('on-picture'));
        if (! is_null($outcome)) {
            $line = new PathBuilder();
            for ($step = 0; $step <= 120; $step++) {
                $at = ($step / 60 - 1) * $window;
                $step === 0 ? $line->moveTo($x($at), $y($shadow->light($at))) : $line->lineTo($x($at), $y($shadow->light($at)));
            }
            $buffer->stroke($line->path(), new Stroke(2.0, StrokeCap::ROUND, StrokeJoin::ROUND), self::ink(sg_color('caution')));
        }
        $buffer->stroke((new PathBuilder())->moveTo($x($hours), $height * 0.67)->lineTo($x($hours), $height * 0.97)->path(), new Stroke(1.5), self::ink(sg_color('focus')));

        return $buffer->finish();
    }

    /** Every size the light allows on a scale from Mars up, with where planets stop and, once it is no secret, the published size. */
    public static function sizes(Sizes $sizes, ?Published $published, float $width, float $height): CommandBuffer
    {
        $buffer = self::black();
        [$largest, $landmarks] = [(float) config('worlds.largest_planet'), (array) config('worlds.landmarks')];
        $x = static fn (float $earths): float => 30 + log(max(0.5, min(40.0, $earths)) / 0.5) / log(80) * ($width - 60);
        $y = $height * 0.46;

        $buffer->fill((new PathBuilder())->rect($x($largest), 0, $width - $x($largest), $height)->path(), self::ink(sg_color('danger'), 0.16));
        self::word($buffer, 'Too big for a planet', ($x($largest) + $width) / 2, 14, sg_color('text-tertiary'), 0.5);
        $buffer->stroke((new PathBuilder())->moveTo($x(0.5), $y)->lineTo($x(40), $y)->path(), new Stroke(1.0), self::ink(sg_color('separator')));
        foreach ($landmarks as $name => $earths) {
            $buffer->fill((new PathBuilder())->ellipse($x($earths), $y, 3, 3)->path(), self::ink(sg_color('separator')));
            self::word($buffer, $name, $x($earths), $height - 14, sg_color('text-tertiary'), 0.5);
        }

        [$least, $most] = [$x($sizes->least), $x($sizes->most)];
        $buffer->stroke((new PathBuilder())->moveTo($least, $y)->lineTo(max($most, $least + 1), $y)->path(), new Stroke(10.0, StrokeCap::ROUND), self::ink(sg_color('caution')));
        self::word($buffer, 'Yours', ($least + $most) / 2, $y - 14, sg_color('caution'), 0.5);

        if (is_null($published)) {
            return $buffer->finish();
        }
        $at = $x($published->size);
        $buffer->stroke((new PathBuilder())->moveTo($at, $y - 9)->lineTo($at, $y + 20)->path(), new Stroke(2.0), self::ink(sg_color('on-picture')));
        // Near the right edge the word goes on the line's other side.
        $late = $at > $width - 100;
        self::word($buffer, is_null($published->outcome) ? 'First estimate' : 'Published', $at + ($late ? -6 : 6), $y + 20, sg_color('on-picture'), $late ? 1.0 : 0.0);

        return $buffer->finish();
    }

    /** $days of light on a card, where there is the most of it, $margin points clear of its top and bottom, going out over the last $fade points. */
    public static function glimpse(Light $light, float $days, float $width, float $height, float $margin = 4.0, float $fade = 0.0): CommandBuffer
    {
        $buffer = new CommandBuffer();
        $buffer->paint(self::ink(sg_color('card')));
        [$lowest, $from] = [$light->lowest(), $light->fullest($days)];
        $dots = [];
        foreach ($light->moments as $i => $day) {
            if ($day >= $from && $day <= $from + $days) {
                $dots[] = [($day - $from) / $days * $width, $margin + (0.15 - $light->percents[$i]) / (0.15 - $lowest) * ($height - 2 * $margin)];
            }
        }
        // Going out is a few steps of opacity, so the dots are still few paths.
        $steps = [];
        foreach ($dots as $dot) {
            $steps[$fade <= 0.0 ? 6 : (int) ceil(min(1.0, ($width - $dot[0]) / $fade) * 6)][] = $dot;
        }
        foreach ($steps as $step => $some) {
            self::dots($buffer, $some, 0.7, sg_color('text-secondary'), $step / 6);
        }

        return $buffer->finish();
    }

    private static function across(CommandBuffer $buffer, Shadow $shadow, float $hours, float $width, float $height, string $ring = 'earth'): void
    {
        $radius = self::starPoints($height);
        [$cx, $cy] = [$width / 2, $height / 2];
        $y = $cy - $radius * $shadow->path;
        $buffer->fill((new PathBuilder())->ellipse($cx, $cy, $radius, $radius)->path(), self::ink(Color::hex($shadow->star->color)));
        $buffer->stroke((new PathBuilder())->moveTo(0, $y)->lineTo($width, $y)->path(), new Stroke(1.0, dashes: [3.0, 4.0]), self::ink(sg_color('separator')));

        $planet = (new PathBuilder())->ellipse($cx + $radius * $shadow->along($hours), $y, $radius * $shadow->width(), $radius * $shadow->width())->path();
        $buffer->fill($planet, self::ink(sg_color('media')));
        $buffer->stroke($planet, new Stroke(1.5), self::ink(sg_color($ring)));
    }

    /**
     * Three days of a star's light, $piece counted from its first: recorded once, and drawn again
     * wherever the strip has moved to. A painter in another process is sent only the pieces that
     * have come into view, each once.
     */
    private static function light(Light $light, int $piece, float $span, float $width, float $height): CommandBuffer
    {
        self::$lights ??= new WeakMap();
        $size = "{$span}:{$width}:{$height}";
        if ((self::$lights[$light][0] ?? null) !== $size) {
            self::$lights[$light] = [$size, []];
        }
        if (! isset(self::$lights[$light][1][$piece])) {
            [$top, $base, $lowest] = [18.0, $height - 26.0, $light->lowest() * 1.12];
            $dots = [];
            foreach ($light->moments as $i => $day) {
                if ((int) ($day / 3) === $piece) {
                    $dots[] = [$day / $span * $width, $top + (0.25 - $light->percents[$i]) / (0.25 - $lowest) * ($base - $top)];
                }
            }
            $buffer = new CommandBuffer();
            self::dots($buffer, $dots, 1.5, sg_color('on-picture'));
            [$size, $pieces] = self::$lights[$light];
            self::$lights[$light] = [$size, $pieces + [$piece => $buffer->finish()]];
        }

        return self::$lights[$light][1][$piece];
    }
    /**
     * A dot at each point, a few dozen to a path: a painter takes ten times as long over one path
     * of a thousand dots as over the same dots in short ones.
     *
     * @param list<array{float, float}> $points
     */
    private static function dots(CommandBuffer $buffer, array $points, float $radius, Color $color, float $opacity = 1.0): void
    {
        foreach (array_chunk($points, 50) as $some) {
            $path = new PathBuilder();
            foreach ($some as [$x, $y]) {
                $path->ellipse($x, $y, $radius, $radius);
            }
            $buffer->fill($path->path(), self::ink($color, $opacity));
        }
    }

    private static function black(): CommandBuffer
    {
        $buffer = new CommandBuffer();
        $buffer->paint(self::ink(sg_color('media')));

        return $buffer;
    }

    /** $text with $anchor of its width before $x: 0 starts it there, 0.5 centers it. */
    private static function word(CommandBuffer $buffer, string $text, float $x, float $y, Color $color, float $anchor = 0.0): void
    {
        $line = self::$words[$text] ?? Text::line($text, 'diagram', 11.0);
        if (! is_null($line)) {
            self::$words[$text] = $line;
            $buffer->glyphs($line, $x - $line->advance() * $anchor, $y, self::ink($color));
        }
    }

    /** A color as the painter takes it, 0xAARRGGBB, at $opacity of its own. */
    private static function ink(Color $color, float $opacity = 1.0): int
    {
        return ((int) round($color->a * $opacity) << 24) | ($color->r << 16) | ($color->g << 8) | $color->b;
    }
}
