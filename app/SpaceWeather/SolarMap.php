<?php

namespace App\SpaceWeather;

use DateTimeImmutable;
use Surface\Fonts\Text;
use Surface\NutsAndBolts\Color;
use Surface\Drawing\PathBuilder;
use Surface\Drawing\CommandBuffer;
use Surface\Contracts\Drawing\Commands\Path;
use Surface\Contracts\Drawing\Commands\Stroke;
use Surface\Contracts\Drawing\Commands\StrokeCap;
use Surface\Contracts\Drawing\Commands\StrokeJoin;

/**
 * The inner solar system seen from above the Sun's north pole, with Earth held to the right of
 * the Sun: the planets where they are, and each eruption reaching as far as it has got. One
 * that the model has reach Earth is a filled wedge with a bright leading edge, in the warning
 * colour, or the caution colour for a glancing blow; one that misses is only a faint grey
 * edge. Past Earth's orbit an eruption fades, and when one arrives a ring spreads from Earth.
 * Angles follow DONKI: counted from the line from the Sun to Earth, west positive, which is
 * counter-clockwise here.
 */
final class SolarMap
{
    /**
     * The whole map, the Sun in the middle, out to $reach astronomical units: for a drawer or a
     * page. An arrival rings at Earth for $rings hours after it. $marks adds what is not an
     * eruption: 'stream' with the moment a fast stream reached Earth, 'particles' with the moment
     * energetic particles were detected, 'shock' with the moment and the place a shock was seen.
     *
     * @param list<Front> $fronts
     * @param array{stream?: DateTimeImmutable, particles?: DateTimeImmutable, shock?: array{DateTimeImmutable, ?string}} $marks
     */
    public static function whole(array $fronts, DateTimeImmutable $at, float $width, float $height, float $reach, Color $ground, float $rings, array $marks = []): CommandBuffer
    {
        $scale = (min($width, $height) / 2 - 18) / $reach;

        return self::draw($fronts, $at, $width / 2, $height / 2, $scale, $reach, $ground, true, true, $rings, $marks);
    }

    /**
     * The stretch from the Sun to Earth, the Sun near the left edge and Earth near the right,
     * with only the eruptions that reach Earth: for the card, which is wide and low.
     *
     * @param list<Front> $fronts
     */
    public static function towardEarth(array $fronts, DateTimeImmutable $at, float $width, float $height, Color $ground): CommandBuffer
    {
        $scale = $width * 0.66;

        return self::draw($fronts, $at, $width * 0.14, $height / 2, $scale, 1.05, $ground, false, false, 0.0);
    }

    private static function draw(array $fronts, DateTimeImmutable $at, float $cx, float $cy, float $scale, float $reach, Color $ground, bool $labels, bool $misses, float $rings, array $marks = []): CommandBuffer
    {
        $buffer = new CommandBuffer();
        $buffer->paint(self::ink($ground));

        $thin = new Stroke(1.0);
        $edge = new Stroke(2.5, StrokeCap::ROUND, StrokeJoin::ROUND);
        $faint = new Stroke(1.5, StrokeCap::ROUND, StrokeJoin::ROUND);
        $orbit = self::ink(sg_color('separator'), 0.55);

        foreach (Planet::cases() as $planet) {
            if ($planet->orbit() <= $reach) {
                $buffer->stroke(self::ring($cx, $cy, $planet->orbit() * $scale), $thin, $orbit);
            }
        }

        // Eruptions that miss first, so those that reach Earth are drawn over them.
        usort($fronts, static fn (Front $a, Front $b): int => $a->reachesEarth() <=> $b->reachesEarth());
        foreach ($fronts as $front) {
            $out = $front->distance($at);
            if (is_null($out) || $out > $reach * 1.15 || (! $misses && ! $front->reachesEarth())) {
                continue;
            }

            $colour = match (true) {
                $front->reachesEarth() && ! $front->glancing => sg_color('danger'),
                $front->reachesEarth() => sg_color('caution'),
                default => sg_color('text-tertiary'),
            };
            // Past Earth's orbit an eruption thins out: it fades to nothing at the map's edge.
            $fade = $out <= 1.0 ? 1.0 : max(0.0, 1.0 - ($out - 1.0) / max(0.01, $reach * 1.15 - 1.0));

            if ($front->reachesEarth()) {
                $buffer->fill(self::wedge($cx, $cy, $out * $scale, $front->longitude, $front->halfAngle, true), self::ink($colour, 0.16 * $fade));
                $buffer->stroke(self::wedge($cx, $cy, $out * $scale, $front->longitude, $front->halfAngle, false), $edge, self::ink($colour, 0.95 * $fade));
            } else {
                $buffer->stroke(self::wedge($cx, $cy, $out * $scale, $front->longitude, $front->halfAngle, false), $faint, self::ink($colour, 0.45 * $fade));
            }
        }

        // A fast stream: the arm the Sun's turning winds it into, sweeping round to reach Earth when it was seen to.
        if (isset($marks['stream'])) {
            $arm = new PathBuilder();
            $steps = 48;
            foreach ([0.0, -28.0] as $side => $behind) {
                for ($step = 0; $step <= $steps; $step++) {
                    $r = $reach * 1.1 * ($side === 0 ? $step : $steps - $step) / $steps;
                    [$x, $y] = self::point($cx, $cy, $r * $scale, self::spiral($r, $at, $marks['stream'], 600.0) + $behind);
                    $side === 0 && $step === 0 ? $arm->moveTo($x, $y) : $arm->lineTo($x, $y);
                }
            }
            $buffer->fill($arm->close()->path(), self::ink(sg_color('earth'), 0.22));
            $buffer->stroke(self::spiralPath($cx, $cy, $scale, $reach * 1.1, $at, $marks['stream'], 600.0), $edge, self::ink(sg_color('earth'), 0.9));
        }

        // Energetic particles: the field line that leads to Earth, and particles running out along it from
        // half an hour before they were detected.
        if (isset($marks['particles'])) {
            $buffer->stroke(self::spiralPath($cx, $cy, $scale, $reach, $at, $marks['particles'], 400.0), $faint, self::ink(sg_color('text-tertiary'), 0.8));
            $hours = ($at->getTimestamp() - $marks['particles']->getTimestamp()) / 3600 + 0.5;
            // Drawn at one astronomical unit an hour and a half: far slower than they travel, so they can be seen.
            $head = $hours / 1.5;
            for ($dot = 0; $dot < 14 && $hours > 0; $dot++) {
                $r = $head - $dot * 0.11;
                $r = $r > $reach ? fmod($r, $reach) : $r;
                if ($r > 0.03) {
                    [$x, $y] = self::point($cx, $cy, $r * $scale, self::spiral($r, $at, $marks['particles'], 400.0));
                    $buffer->fill((new PathBuilder())->ellipse($x, $y, 2.5, 2.5)->path(), self::ink(sg_color('danger'), 0.95));
                }
            }
        }

        // An arrival at Earth: a ring that spreads from Earth and fades over the hours after it.
        [$earthAway] = Planet::EARTH->fromEarthLine($at);
        foreach ($fronts as $front) {
            if (is_null($front->arrival) || $rings <= 0.0) {
                continue;
            }
            $since = ($at->getTimestamp() - $front->arrival->getTimestamp()) / 3600;
            if ($since < 0.0 || $since > $rings) {
                continue;
            }
            $spread = $since / $rings;
            $colour = sg_color($front->glancing ? 'caution' : 'danger');
            $buffer->stroke(self::ring($cx + $earthAway * $scale, $cy, 8.0 + 26.0 * $spread), $edge, self::ink($colour, 1.0 - $spread));
        }

        // A shock, where it was seen: a ring in Earth's own colour, apart from the model's arrival ring.
        if (isset($marks['shock']) && $rings > 0.0) {
            [$seen, $where] = $marks['shock'];
            $since = ($at->getTimestamp() - $seen->getTimestamp()) / 3600;
            $place = Planet::tryFrom((string) $where);
            if (! is_null($place) && $since >= 0.0 && $since <= $rings) {
                [$away, $longitude] = $place->fromEarthLine($at);
                [$x, $y] = self::point($cx, $cy, $away * $scale, $longitude);
                $buffer->stroke(self::ring($x, $y, 8.0 + 26.0 * $since / $rings), $edge, self::ink(sg_color('earth'), 1.0 - $since / $rings));
            }
        }

        $buffer->fill((new PathBuilder())->ellipse($cx, $cy, 7.0, 7.0)->path(), self::ink(sg_color('sun')));
        if ($labels) {
            self::word($buffer, 'Sun', $cx + 11, $cy + 4, sg_color('text-secondary'));
        }

        foreach (Planet::cases() as $planet) {
            [$distance, $longitude] = $planet->fromEarthLine($at);
            if ($distance > $reach) {
                continue;
            }

            [$x, $y] = self::point($cx, $cy, $distance * $scale, $longitude);
            $earth = $planet === Planet::EARTH;
            $radius = $earth ? 5.0 : 3.0;
            $buffer->fill((new PathBuilder())->ellipse($x, $y, $radius, $radius)->path(), self::ink(sg_color($earth ? 'earth' : 'text-secondary')));
            if ($labels || $earth) {
                self::word($buffer, $planet->value, $x + $radius + 5, $y + 4, sg_color($earth ? 'text' : 'text-secondary'));
            }
        }

        return $buffer->finish();
    }

    /**
     * Where the Sun's spiral is $r astronomical units out at $at, in degrees from the line to Earth: the
     * spiral that passes through Earth at $through, for a wind of $speed kilometres a second. The Sun
     * turns once in 27.27 days as seen from Earth, so the spiral sweeps 13.2 degrees a day; wind
     * that left later is closer in and further round, which is what winds it.
     */
    private static function spiral(float $r, DateTimeImmutable $at, DateTimeImmutable $through, float $speed): float
    {
        $turning = 360.0 / 27.27;
        $winding = Front::kilometresInAu() / $speed / 86_400 * $turning;

        return $winding * (1.0 - $r) + $turning * ($at->getTimestamp() - $through->getTimestamp()) / 86_400;
    }

    private static function spiralPath(float $cx, float $cy, float $scale, float $out, DateTimeImmutable $at, DateTimeImmutable $through, float $speed): Path
    {
        $path = new PathBuilder();
        for ($step = 0; $step <= 48; $step++) {
            $r = $out * $step / 48;
            [$x, $y] = self::point($cx, $cy, $r * $scale, self::spiral($r, $at, $through, $speed));
            $step === 0 ? $path->moveTo($x, $y) : $path->lineTo($x, $y);
        }

        return $path->path();
    }

    /** A circle round the Sun. */
    private static function ring(float $cx, float $cy, float $radius): Path
    {
        return (new PathBuilder())->ellipse($cx, $cy, $radius, $radius)->path();
    }

    /**
     * An eruption's wedge: from the Sun out to $radius, $half degrees either side of $longitude.
     * Closed, it is the whole wedge; open, only its leading edge.
     */
    private static function wedge(float $cx, float $cy, float $radius, float $longitude, float $half, bool $closed): Path
    {
        $path = new PathBuilder();
        $steps = max(2, (int) ceil($half * 2 / 3));

        if ($closed) {
            $path->moveTo($cx, $cy);
        }
        for ($step = 0; $step <= $steps; $step++) {
            [$x, $y] = self::point($cx, $cy, $radius, $longitude - $half + 2 * $half * $step / $steps);
            $closed || $step > 0 ? $path->lineTo($x, $y) : $path->moveTo($x, $y);
        }
        if ($closed) {
            $path->close();
        }

        return $path->path();
    }

    /**
     * The point $radius from the Sun at $longitude degrees from the line to Earth.
     *
     * @return array{float, float}
     */
    private static function point(float $cx, float $cy, float $radius, float $longitude): array
    {
        $angle = deg2rad($longitude);

        return [$cx + $radius * cos($angle), $cy - $radius * sin($angle)];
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
