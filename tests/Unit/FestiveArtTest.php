<?php

namespace Tests\Unit;

use App\Support\FestiveArt;
use PHPUnit\Framework\TestCase;

class FestiveArtTest extends TestCase
{
    public function test_angles_start_at_the_top_and_turn_clockwise(): void
    {
        $this->assertEquals(['x' => 0.0, 'y' => -10.0], FestiveArt::polar(10, 0));
        $this->assertEquals(['x' => 10.0, 'y' => 0.0], FestiveArt::polar(10, 90));
        $this->assertEquals(['x' => 0.0, 'y' => 10.0], FestiveArt::polar(10, 180));
    }

    public function test_a_string_of_points_hangs_lowest_in_the_middle(): void
    {
        $points = FestiveArt::along(0, 100, 10, 30, 5);

        $this->assertCount(5, $points);
        $this->assertEquals(['x' => 0.0, 'y' => 10.0], $points[0]);
        $this->assertEquals(['x' => 50.0, 'y' => 40.0], $points[2]);
        $this->assertEquals(['x' => 100.0, 'y' => 10.0], $points[4]);
    }

    public function test_shapes_are_closed_paths_with_plain_numbers(): void
    {
        $shapes = [FestiveArt::petal(40, 12), FestiveArt::roundPetal(40, 20), FestiveArt::star(20, 8)];

        foreach ($shapes as $path) {
            $this->assertMatchesRegularExpression('/^M[-0-9. CLZ]+Z$/', $path);
        }

        $this->assertSame(10, substr_count(FestiveArt::star(20, 8), 'L') + 1);
        $this->assertCount(12, FestiveArt::rays(12, 5, 10));
    }
}
