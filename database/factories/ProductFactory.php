<?php

namespace Database\Factories;

use App\Enums\PanelType;
use App\Enums\SmartPlatform;
use App\Enums\StockStatus;
use App\Enums\TvResolution;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = rtrim(fake()->unique()->sentence(3), '.');

        return [
            'product_category_id' => ProductCategory::factory(),
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'price' => fake()->numberBetween(5000, 200000),
            'price_note' => null,
            'image_path' => null,
            'is_featured' => false,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function tv(
        string $brand = 'Samsung',
        int $size = 55,
        TvResolution $resolution = TvResolution::Uhd4k,
        PanelType $panel = PanelType::Qled,
        SmartPlatform $platform = SmartPlatform::Tizen,
    ): static {
        return $this->state(fn (array $attributes) => [
            'brand' => $brand,
            'model_number' => strtoupper(fake()->bothify('??##??###')),
            'screen_size' => $size,
            'resolution' => $resolution,
            'panel_type' => $panel,
            'smart_platform' => $platform,
            'refresh_rate' => 60,
            'stock_status' => StockStatus::InStock,
        ]);
    }

    public function stock(StockStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['stock_status' => $status]);
    }

    public function quoteOnRequest(): static
    {
        return $this->state(fn (array $attributes) => ['price' => null]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => ['is_featured' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
