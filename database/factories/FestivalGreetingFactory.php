<?php

namespace Database\Factories;

use App\Enums\FestivalTheme;
use App\Models\FestivalGreeting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FestivalGreeting>
 */
class FestivalGreetingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Dashain '.fake()->unique()->numberBetween(2080, 2999),
            'theme' => FestivalTheme::Dashain,
            'display' => 'card',
            'image_path' => null,
            ...FestivalTheme::Dashain->suggestedText(now()),
            'link_label' => 'Request ISO certification',
            'link_url' => null,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addWeek(),
            'is_active' => true,
        ];
    }

    public function theme(FestivalTheme $theme): static
    {
        return $this->state(fn (array $attributes) => ['theme' => $theme, ...$theme->suggestedText(now())]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
