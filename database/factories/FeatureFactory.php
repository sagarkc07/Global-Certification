<?php

namespace Database\Factories;

use App\Enums\FeatureGroup;
use App\Models\Feature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feature>
 */
class FeatureFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group' => FeatureGroup::Software,
            'icon' => 'squares',
            'title' => rtrim(fake()->unique()->sentence(3), '.'),
            'description' => fake()->sentence(12),
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function web(): static
    {
        return $this->state(fn (array $attributes) => ['group' => FeatureGroup::Web, 'icon' => 'globe']);
    }
}
