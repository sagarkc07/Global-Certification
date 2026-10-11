<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'logo_path' => null,
            'logo_has_name' => false,
            'website' => null,
            'industry' => 'Manufacturing',
            'case_note' => null,
            'show_on_home' => true,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function withLogo(bool $includesName = false): static
    {
        return $this->state(fn (array $attributes) => ['logo_path' => 'clients/logo.png', 'logo_has_name' => $includesName]);
    }

    public function hiddenFromHome(): static
    {
        return $this->state(fn (array $attributes) => ['show_on_home' => false]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
