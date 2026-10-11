<?php

namespace App\Support;

/**
 * Geometry for the animated festival illustrations in resources/views/components/site/festive.
 * Angles are in degrees, 0 pointing up and turning clockwise, like a clock face.
 */
final class FestiveArt
{
    /**
     * A pointed petal (or leaf, or flame) standing on the origin and pointing up.
     */
    public static function petal(float $length, float $width): string
    {
        return sprintf(
            'M0 0C%.1F %.1F %.1F %.1F 0 %.1FC%.1F %.1F %.1F %.1F 0 0Z',
            -$width, -$length * 0.35, -$width * 0.8, -$length * 0.8, -$length,
            $width * 0.8, -$length * 0.8, $width, -$length * 0.35,
        );
    }

    /**
     * A rounded, heart-shaped petal (hibiscus, rhododendron) standing on the origin.
     */
    public static function roundPetal(float $length, float $width): string
    {
        return sprintf(
            'M0 0C%.1F %.1F %.1F %.1F %.1F %.1FC%.1F %.1F %.1F %.1F %.1F %.1FC%.1F %.1F %.1F %.1F 0 0Z',
            -$width * 0.9, -$length * 0.15, -$width * 1.1, -$length * 0.85, -$width * 0.25, -$length,
            -$width * 0.08, -$length * 1.03, $width * 0.08, -$length * 1.03, $width * 0.25, -$length,
            $width * 1.1, -$length * 0.85, $width * 0.9, -$length * 0.15,
        );
    }

    /**
     * A five-pointed star centred on the origin.
     */
    public static function star(float $outer, float $inner): string
    {
        $points = [];

        for ($i = 0; $i < 10; $i++) {
            $point = self::polar($i % 2 === 0 ? $outer : $inner, $i * 36);
            $points[] = sprintf('%.1F %.1F', $point['x'], $point['y']);
        }

        return 'M'.implode('L', $points).'Z';
    }

    /**
     * @return array{x: float, y: float}
     */
    public static function polar(float $radius, float $degrees): array
    {
        $radians = deg2rad($degrees);

        return ['x' => round($radius * sin($radians), 1), 'y' => round(-$radius * cos($radians), 1)];
    }

    /**
     * Evenly spaced points on a string hung between two points at the same height, sagging by $droop.
     *
     * @return list<array{x: float, y: float}>
     */
    public static function along(float $x1, float $x2, float $y, float $droop, int $count): array
    {
        $points = [];

        for ($i = 0; $i < $count; $i++) {
            $t = $count === 1 ? 0.5 : $i / ($count - 1);
            $points[] = ['x' => round($x1 + ($x2 - $x1) * $t, 1), 'y' => round($y + 4 * $droop * $t * (1 - $t), 1)];
        }

        return $points;
    }

    /**
     * Rays around the origin, from $from to $to away from the centre.
     *
     * @return list<array{x1: float, y1: float, x2: float, y2: float}>
     */
    public static function rays(int $count, float $from, float $to): array
    {
        $rays = [];

        for ($i = 0; $i < $count; $i++) {
            $start = self::polar($from, $i * 360 / $count);
            $end = self::polar($to, $i * 360 / $count);
            $rays[] = ['x1' => $start['x'], 'y1' => $start['y'], 'x2' => $end['x'], 'y2' => $end['y']];
        }

        return $rays;
    }
}
