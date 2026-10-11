<?php

namespace Database\Factories;

use App\Models\HeroSlide;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HeroSlide>
 */
class HeroSlideFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'eyebrow' => 'ISO certification',
            'title' => rtrim(fake()->unique()->sentence(5), '.'),
            'subtitle' => fake()->sentence(12),
            'image_path' => null,
            'primary_label' => 'Request a quotation',
            'primary_url' => '/request-certification',
            'secondary_label' => null,
            'secondary_url' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
