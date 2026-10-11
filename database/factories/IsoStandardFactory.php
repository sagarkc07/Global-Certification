<?php

namespace Database\Factories;

use App\Models\IsoStandard;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<IsoStandard>
 */
class IsoStandardFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(10000, 99999);

        return [
            'code' => "ISO {$number}:2015",
            'slug' => "iso-{$number}-".Str::random(4),
            'name' => rtrim(fake()->sentence(3), '.').' Management',
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'benefits' => [fake()->sentence(), fake()->sentence()],
            'color' => 'teal',
            'is_featured' => false,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }
}
