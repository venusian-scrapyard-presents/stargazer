<?php

namespace App\SpaceWeather\Simulator;

use b3Vec3;
use b3BodyId;
use b3Filter;
use b3Sphere;
use b3WorldId;
use Generator;
use DateTimeImmutable;
use App\SpaceWeather\Front;

/**
 * Carries eruptions out from the Sun in a Box3D world. Each eruption's leading edge is a body
 * launched at its measured speed; every step the solar wind drags on it by the drag-based model,
 * a = -drag (v - wind) |v - wind|, and Box3D integrates the rest. A target inside an eruption's
 * spread gets a sensor on the eruption's path at the target's distance from the Sun, and the
 * sensor's touch is the arrival.
 *
 * The world's lengths are solar radii and its time is hours, which keeps every number Box3D
 * holds within a few hundred of one. The same launches and conditions give the same outcome.
 */
final class Engine
{
    /**
     * @param float $step hours of the world's time in one step
     * @param int $slice steps run before the engine hands back to whoever drives it
     * @param float $edge astronomical units from the Sun past which an eruption is let go
     * @param float $longest hours after the last eruption leaves before a run ends regardless
     * @param float $reach the radius of each body and each sensor, in solar radii
     */
    public function __construct(
        private readonly float $step = 0.05,
        private readonly int $slice = 400,
        private readonly float $edge = 1.7,
        private readonly float $longest = 240.0,
        private readonly float $reach = 0.5,
    ) {}

    /**
     * Runs $launches to their end in one go.
     *
     * @param list<Launch> $launches
     * @param list<Target>|null $targets null for the inner planets where they are as each eruption leaves
     */
    public function run(array $launches, Conditions $conditions, ?array $targets = null): Outcome
    {
        $run = $this->steps($launches, $conditions, $targets);
        while ($run->valid()) {
            $run->next();
        }

        return $run->getReturn();
    }

    /**
     * Runs $launches a slice of steps at a time, yielding how far through it is (0 to 1) after
     * each, so a task on the event loop can let the interface turn between slices. The outcome is
     * the generator's return.
     *
     * @param list<Launch> $launches
     * @param list<Target>|null $targets
     * @return Generator<int, float, mixed, Outcome>
     */
    public function steps(array $launches, Conditions $conditions, ?array $targets = null): Generator
    {
        usort($launches, fn (Launch $a, Launch $b): int => $a->leftAt <=> $b->leftAt);
        if ($launches === []) {
            return new Outcome($conditions, [], [], 0);
        }

        $perHour = 3600.0 / self::solarRadius();
        $wind = $conditions->wind * $perHour;
        $drag = $conditions->drag * self::solarRadius();
        $start = $launches[0]->leftAt->getTimestamp();
        $ends = ($launches[array_key_last($launches)]->leftAt->getTimestamp() - $start) / 3600.0 + $this->longest;
        $edge = $this->edge * self::astronomicalUnit();

        $definition = b3DefaultWorldDef();
        $definition->gravity = new b3Vec3(0.0, 0.0, 0.0);
        $definition->enableSleep = false;
        $world = b3CreateWorld($definition);

        try {
            $waiting = $launches;
            $bodies = [];
            $gates = [];
            $tracks = [];
            $arrivals = [];
            $kept = [];
            $hours = 0.0;
            $steps = 0;

            while ($hours < $ends && ($waiting !== [] || $bodies !== [])) {
                while ($waiting !== [] && ($waiting[0]->leftAt->getTimestamp() - $start) / 3600.0 <= $hours) {
                    $launch = array_shift($waiting);
                    $number = count($tracks);
                    $bodies[$number] = [$launch, $this->launch($world, $launch, $perHour, $number)];
                    $tracks[$launch->id] = [];
                    $kept[$launch->id] = -1;
                    foreach ($targets ?? Target::planets($launch->leftAt) as $target) {
                        $gate = $this->gate($world, $launch, $target, count($gates));
                        if (! is_null($gate)) {
                            $gates[] = [$number, $target, ...$gate];
                        }
                    }
                }

                foreach ($bodies as $number => [$launch, $body]) {
                    $place = b3Body_GetPosition($body);
                    $out = b3Length($place);
                    if ((int) floor($hours) > $kept[$launch->id]) {
                        $kept[$launch->id] = (int) floor($hours);
                        $tracks[$launch->id][] = [$start + (int) round($hours * 3600.0), $out / self::astronomicalUnit(), b3Length(b3Body_GetLinearVelocity($body)) / $perHour];
                    }
                    if ($out > $edge) {
                        b3DestroyBody($body);
                        unset($bodies[$number]);

                        continue;
                    }
                    // The wind blows straight out from the Sun, so what drags is the body's speed past it.
                    $past = b3Sub(b3Body_GetLinearVelocity($body), b3MulSV($wind, b3Normalize($place)));
                    b3Body_ApplyForceToCenter($body, b3MulSV(-$drag * b3Body_GetMass($body) * b3Length($past), $past), true);
                }

                b3World_Step($world, $this->step, 4);
                $hours += $this->step;
                $steps++;

                foreach (b3World_GetSensorEvents($world)->beginEvents as $touch) {
                    [$number, $target, $offAxis, $headOn] = $gates[b3Shape_GetUserData($touch->sensorShapeId)];
                    if (b3Shape_GetUserData($touch->visitorShapeId) !== $number || ! isset($bodies[$number])) {
                        continue;      // another eruption crossing this one's sensor
                    }
                    [$launch, $body] = $bodies[$number];
                    $arrivals[] = new Arrival(
                        $launch->id,
                        $target->name,
                        new DateTimeImmutable('@'.($start + (int) round($hours * 3600.0))),
                        b3Length(b3Body_GetLinearVelocity($body)) / $perHour,
                        $offAxis,
                        $headOn,
                    );
                }

                if ($steps % $this->slice === 0) {
                    yield min(1.0, $hours / $ends);
                }
            }

            return new Outcome($conditions, $tracks, $arrivals, $steps);
        } finally {
            b3DestroyWorld($world);
        }
    }

    /** $front as a launch, at $latitude degrees from the plane of Earth's orbit. */
    public static function launchOf(Front $front, float $latitude = 0.0): Launch
    {
        return new Launch($front->id, $front->leftAt, $front->longitude, $latitude, $front->halfAngle, $front->speed);
    }

    /** The body for $launch's leading edge, at 21.5 solar radii and moving straight out. */
    private function launch(b3WorldId $world, Launch $launch, float $perHour, int $number): b3BodyId
    {
        $heading = self::heading($launch->longitude, $launch->latitude);

        $definition = b3DefaultBodyDef();
        $definition->type = b3_dynamicBody;
        $definition->position = b3MulSV(21.5, $heading);
        $definition->linearVelocity = b3MulSV($launch->speed * $perHour, $heading);
        $body = b3CreateBody($world, $definition);

        $shape = b3DefaultShapeDef();
        $shape->enableSensorEvents = true;
        $shape->userData = $number;
        $shape->filter = new b3Filter(self::fronts(), self::gates(), 0);
        b3CreateSphereShape($body, $shape, new b3Sphere(new b3Vec3(), $this->reach));

        return $body;
    }

    /**
     * The sensor that marks $launch reaching $target, or null when $target is outside its spread.
     * The leading edge is taken as a shell around the Sun, so the sensor sits on the eruption's own
     * path at the target's distance, set back so the two spheres meet as the edge gets there.
     *
     * @return array{float, float}|null degrees off the eruption's heading, and how head-on that is
     */
    private function gate(b3WorldId $world, Launch $launch, Target $target, int $number): ?array
    {
        $heading = self::heading($launch->longitude, $launch->latitude);
        $toward = self::heading($target->longitude, $target->latitude);
        $offAxis = rad2deg(b3Atan2(b3Length(b3Cross($heading, $toward)), b3Dot($heading, $toward)));
        if ($launch->halfAngle <= 0.0 || $offAxis > $launch->halfAngle) {
            return null;
        }

        $definition = b3DefaultBodyDef();
        $definition->position = b3MulSV($target->distance * self::astronomicalUnit() + 2 * $this->reach, $heading);
        $body = b3CreateBody($world, $definition);

        $shape = b3DefaultShapeDef();
        $shape->isSensor = true;
        $shape->enableSensorEvents = true;
        $shape->userData = $number;
        $shape->filter = new b3Filter(self::gates(), self::fronts(), 0);
        b3CreateSphereShape($body, $shape, new b3Sphere(new b3Vec3(), $this->reach));

        return [$offAxis, 1.0 - $offAxis / $launch->halfAngle];
    }

    /** The unit vector for a direction: x along the line from the Sun to Earth, y to its west, z north. */
    private static function heading(float $longitude, float $latitude): b3Vec3
    {
        $around = b3ComputeCosSin(deg2rad($longitude));
        $up = b3ComputeCosSin(deg2rad($latitude));

        return new b3Vec3($up->cosine * $around->cosine, $up->cosine * $around->sine, $up->sine);
    }

    /** The collision category of an eruption's leading edge. */
    private static function fronts(): int
    {
        return 2;
    }

    /** The collision category of a sensor: edges and sensors meet each other and nothing else. */
    private static function gates(): int
    {
        return 1;
    }

    /** The Sun's radius in kilometres. */
    private static function solarRadius(): float
    {
        return 695_700.0;
    }

    /** One astronomical unit in solar radii. */
    private static function astronomicalUnit(): float
    {
        return Front::kilometresInAu() / self::solarRadius();
    }
}
