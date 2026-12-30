<?php

namespace App\Earth;

use DateTimeZone;
use DateTimeImmutable;
use Surface\Fonts\Text;
use Surface\Images\Images;
use Surface\NutsAndBolts\Color;
use Surface\Drawing\PathBuilder;
use Surface\Drawing\CommandBuffer;
use Surface\Contracts\Drawing\Commands\Rect;
use Surface\Contracts\Drawing\Commands\Stroke;
use Surface\Contracts\Drawing\Commands\StrokeCap;
use Surface\Contracts\Drawing\Commands\StrokeJoin;

/**
 * The drawings of Earth's events: an event's path over its satellite picture, the events marked
 * on the whole disc, and how an event's size has changed. The satellite's picture is what was
 * seen; what is drawn over it is what was reported, and each drawing keeps the two apart.
 */
final class Pictures
{
    /**
     * An event over the satellite picture of $frame: where it was reported on each of its last
     * days, joined in order, the latest marked with a ring and its measure. With no picture the
     * path is drawn on the ground alone, with words saying so. A scale lies at the bottom left.
     *
     * @param ?string $picture the satellite picture's file; null when that day has none
     * @param list<Sighting> $path the reports drawn, the oldest first
     * @param ?string $missing what to say in place of a picture there is none of
     */
    public static function event(Event $event, array $path, Frame $frame, ?string $picture, float $width, float $height, Color $ground, ?string $missing = null): CommandBuffer
    {
        $buffer = new CommandBuffer();
        $buffer->paint(self::ink($ground));

        $image = is_null($picture) ? null : Images::image($picture);
        if (! is_null($image) && $image->width() > 0) {
            $buffer->drawImage($image, new Rect(0.0, 0.0, (float) $image->width(), (float) $image->height()), new Rect(0.0, 0.0, $width, $height));
        } elseif (! is_null($missing)) {
            self::word($buffer, $missing, 20.0, 30.0, sg_color('text-secondary'), 13.0);
        }

        $colour = sg_color($event->kind->colour());
        $halo = self::ink(sg_color('media'), 0.75);

        $points = [];
        foreach ($path as $sighting) {
            if ($frame->holds($sighting->longitude, $sighting->latitude)) {
                $points[] = [$sighting, ...$frame->place($sighting->longitude, $sighting->latitude, $width, $height)];
            }
        }

        if (count($points) > 1) {
            $line = new PathBuilder();
            foreach ($points as $index => [, $x, $y]) {
                $index === 0 ? $line->moveTo($x, $y) : $line->lineTo($x, $y);
            }
            // A dark line under the coloured one, so the path reads over cloud and over sea.
            $buffer->stroke($line->path(), new Stroke(5.0, StrokeCap::ROUND, StrokeJoin::ROUND), $halo);
            $buffer->stroke($line->path(), new Stroke(2.5, StrokeCap::ROUND, StrokeJoin::ROUND), self::ink($colour));
        }

        $last = array_key_last($points);
        foreach ($points as $index => [$sighting, $x, $y]) {
            if ($index === $last) {
                continue;
            }
            $buffer->fill((new PathBuilder())->ellipse($x, $y, 5.0, 5.0)->path(), $halo);
            $buffer->fill((new PathBuilder())->ellipse($x, $y, 3.5, 3.5)->path(), self::ink($colour));
        }

        // The first report drawn is dated, so the path's direction is plain.
        if (count($points) > 1) {
            [$sighting, $x, $y] = $points[0];
            self::tag($buffer, self::local($sighting->at)->format('j M'), $x + 10.0, $y + 4.0, $width);
        }

        if (! is_null($last)) {
            [$sighting, $x, $y] = $points[$last];
            $buffer->stroke((new PathBuilder())->ellipse($x, $y, 13.0, 13.0)->path(), new Stroke(4.5), $halo);
            $buffer->stroke((new PathBuilder())->ellipse($x, $y, 13.0, 13.0)->path(), new Stroke(2.5), self::ink($colour));
            $buffer->fill((new PathBuilder())->ellipse($x, $y, 4.0, 4.0)->path(), self::ink($colour));
            self::tag($buffer, implode(' · ', array_filter([self::local($sighting->at)->format('j M'), $sighting->measure()])), $x + 20.0, $y + 4.0, $width);
        }

        self::scale($buffer, $frame, $width, $height);

        return $buffer->finish();
    }

    /**
     * The whole sunlit Earth as EPIC saw it, with each event on the near side marked in its
     * kind's colour; the event with id $chosen has a ring. The picture is drawn square in the
     * middle of the drawing.
     *
     * @param ?string $picture EPIC's picture's file; null while it is being fetched
     * @param list<Event> $events
     */
    public static function disc(DiscView $view, ?string $picture, array $events, ?string $chosen, float $width, float $height, Color $ground): CommandBuffer
    {
        $buffer = new CommandBuffer();
        $buffer->paint(self::ink($ground));

        $size = min($width, $height);
        [$left, $top] = [($width - $size) / 2, ($height - $size) / 2];

        $image = is_null($picture) ? null : Images::image($picture);
        if (! is_null($image) && $image->width() > 0) {
            $buffer->drawImage($image, new Rect(0.0, 0.0, (float) $image->width(), (float) $image->height()), new Rect($left, $top, $size, $size));
        } else {
            // No picture yet: the disc's outline, so the marks have something to lie on.
            $buffer->stroke((new PathBuilder())->ellipse($width / 2, $height / 2, $view->radius * $size, $view->radius * $size)->path(), new Stroke(1.0), self::ink(sg_color('separator')));
        }

        $halo = self::ink(sg_color('media'), 0.8);
        // The chosen event last, so its ring lies over its neighbours.
        usort($events, static fn (Event $a, Event $b): int => ($a->id === $chosen) <=> ($b->id === $chosen));
        foreach ($events as $event) {
            $latest = $event->latest();
            $place = $view->place($latest->longitude, $latest->latitude, $size);
            if (is_null($place)) {
                continue;
            }
            [$x, $y] = [$left + $place[0], $top + $place[1]];
            $colour = self::ink(sg_color($event->kind->colour()));

            $buffer->fill((new PathBuilder())->ellipse($x, $y, 5.0, 5.0)->path(), $halo);
            $buffer->fill((new PathBuilder())->ellipse($x, $y, 3.5, 3.5)->path(), $colour);
            if ($event->id === $chosen) {
                $buffer->stroke((new PathBuilder())->ellipse($x, $y, 11.0, 11.0)->path(), new Stroke(4.0), $halo);
                $buffer->stroke((new PathBuilder())->ellipse($x, $y, 11.0, 11.0)->path(), new Stroke(2.0), $colour);
            }
        }

        return $buffer->finish();
    }

    /**
     * How an event's size has changed: each report that measured it, joined in order, between the
     * least and the most it has been, with the first and last dated.
     *
     * @param list<Sighting> $measured the reports with a magnitude, the oldest first; at least two
     */
    public static function measures(EventKind $kind, array $measured, float $width, float $height, Color $ground): CommandBuffer
    {
        $buffer = new CommandBuffer();
        $buffer->paint(self::ink($ground));

        [$left, $right, $base, $top] = [64.0, $width - 28.0, $height - 40.0, 28.0];
        $values = array_map(static fn (Sighting $sighting): float => (float) $sighting->magnitude, $measured);
        [$least, $most] = [min($values), max($values)];
        // A size that never changed is drawn across the middle.
        $room = $most - $least > 0.0 ? $most - $least : 1.0;
        $low = $most - $least > 0.0 ? $least : $least - 0.5;

        [$from, $to] = [$measured[0]->at->getTimestamp(), $measured[array_key_last($measured)]->at->getTimestamp()];
        $span = max(1, $to - $from);
        $x = static fn (DateTimeImmutable $at): float => $left + ($right - $left) * ($at->getTimestamp() - $from) / $span;
        $y = static fn (float $value): float => $base - ($base - $top) * ($value - $low) / $room;

        foreach (array_unique([$least, $most]) as $mark) {
            $buffer->stroke((new PathBuilder())->moveTo($left, $y($mark))->lineTo($right, $y($mark))->path(), new Stroke(1.0), self::ink(sg_color('separator'), 0.5));
            self::word($buffer, number_format($mark), 14.0, $y($mark) + 4, sg_color('text-tertiary'));
        }

        $colour = self::ink(sg_color($kind->colour()));
        $line = new PathBuilder();
        foreach ($measured as $index => $sighting) {
            $index === 0 ? $line->moveTo($x($sighting->at), $y((float) $sighting->magnitude)) : $line->lineTo($x($sighting->at), $y((float) $sighting->magnitude));
        }
        $buffer->stroke($line->path(), new Stroke(2.5, StrokeCap::ROUND, StrokeJoin::ROUND), $colour);
        foreach ($measured as $sighting) {
            $buffer->fill((new PathBuilder())->ellipse($x($sighting->at), $y((float) $sighting->magnitude), 3.0, 3.0)->path(), $colour);
        }

        $dated = $span > 3 * 86400 ? 'j M Y' : 'j M, H:i';
        self::word($buffer, self::local($measured[0]->at)->format($dated), $left, $base + 22, sg_color('text-secondary'));
        self::word($buffer, self::local($measured[array_key_last($measured)]->at)->format($dated), $right - 92, $base + 22, sg_color('text-secondary'));

        return $buffer->finish();
    }

    /** A round length that fits a quarter of the picture, drawn as a bar with its length in words. */
    private static function scale(CommandBuffer $buffer, Frame $frame, float $width, float $height): void
    {
        $across = $frame->kilometresWide();
        if ($across <= 0.0) {
            return;
        }

        $fits = $across / 4;
        $length = 1.0;
        foreach ([1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000] as $round) {
            if ($round <= $fits) {
                $length = (float) $round;
            }
        }

        [$x, $y, $long] = [18.0, $height - 18.0, $length / $across * $width];
        $bar = (new PathBuilder())->moveTo($x, $y - 5)->lineTo($x, $y)->lineTo($x + $long, $y)->lineTo($x + $long, $y - 5)->path();
        $buffer->stroke($bar, new Stroke(4.0, StrokeCap::ROUND, StrokeJoin::ROUND), self::ink(sg_color('media'), 0.75));
        $buffer->stroke($bar, new Stroke(1.5, StrokeCap::ROUND, StrokeJoin::ROUND), self::ink(sg_color('on-picture')));
        self::tag($buffer, number_format($length).' km', $x + $long + 8.0, $y + 3.0, $width);
    }

    /** Words over a picture, on a dark plate so they read over cloud; kept inside the picture's right edge. */
    private static function tag(CommandBuffer $buffer, string $text, float $x, float $y, float $width): void
    {
        $long = mb_strlen($text) * 6.6 + 12.0;
        $x = min($x, $width - $long - 6.0);
        $buffer->fill((new PathBuilder())->roundRect($x - 6.0, $y - 13.0, $long, 19.0, 5.0)->path(), self::ink(sg_color('media'), 0.7));
        self::word($buffer, $text, $x, $y, sg_color('on-picture'), 12.0);
    }

    /** A moment in the timezone saved in Settings, which the app makes PHP's own: every time drawn is in it. */
    private static function local(DateTimeImmutable $at): DateTimeImmutable
    {
        return $at->setTimezone(new DateTimeZone(date_default_timezone_get()));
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
