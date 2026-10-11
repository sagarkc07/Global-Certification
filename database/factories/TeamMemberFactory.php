<?php

namespace Database\Factories;

use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->name(),
            'role' => fake()->jobTitle(),
            'bio' => fake()->sentence(14),
            'photo_path' => null,
            'message' => fake()->sentence(18),
            'show_on_home' => true,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    public function hiddenFromHome(): static
    {
        return $this->state(fn (array $attributes) => ['show_on_home' => false]);
    }
}
