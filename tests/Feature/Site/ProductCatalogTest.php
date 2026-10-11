<?php

namespace Tests\Feature\Site;

use App\Enums\PanelType;
use App\Enums\SmartPlatform;
use App\Enums\StockStatus;
use App\Enums\TvResolution;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    private ProductCategory $tvs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->tvs = ProductCategory::factory()->create(['name' => 'Smart TVs', 'slug' => 'smart-tvs', 'icon' => 'tv']);
    }

    private function tv(string $name, string $brand, int $size, ?int $price, TvResolution $resolution = TvResolution::Uhd4k, PanelType $panel = PanelType::Led, SmartPlatform $platform = SmartPlatform::GoogleTv): Product
    {
        return Product::factory()
            ->for($this->tvs, 'category')
            ->tv($brand, $size, $resolution, $panel, $platform)
            ->create(['name' => $name, 'slug' => str($name)->slug()->toString(), 'price' => $price]);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function listing(array $query = []): TestResponse
    {
        return $this->get(route('products.index', ['category' => 'smart-tvs', ...$query]))->assertOk();
    }

    public function test_a_tv_shows_delivery_and_warranty_even_without_its_tv_details(): void
    {
        $plainTv = Product::factory()->for($this->tvs, 'category')->create(['name' => 'TV added without a screen size']);
        $software = Product::factory()->for(ProductCategory::factory()->create(['icon' => 'code']), 'category')->create();

        $this->get(route('products.show', $plainTv))->assertOk()
            ->assertSee('Delivery and wall mounting')
            ->assertSee('Official brand warranty')
            ->assertDontSee('Support after launch');

        $this->get(route('products.show', $software))->assertOk()
            ->assertSee('Support after launch')
            ->assertDontSee('Delivery and wall mounting');
    }

    public function test_brand_filter_keeps_other_brand_counts_visible(): void
    {
        $this->tv('Samsung Alpha', 'Samsung', 55, 100000);
        $this->tv('Samsung Beta', 'Samsung', 65, 150000);
        $this->tv('LG Gamma', 'LG', 55, 90000);

        $response = $this->listing(['brand' => ['Samsung']])
            ->assertSee('Samsung Alpha')
            ->assertSee('Samsung Beta')
            ->assertDontSee('LG Gamma');

        $facets = $response->viewData('facets');
        $this->assertSame(
            ['LG' => 1, 'Samsung' => 2],
            collect($facets['brand']['options'])->pluck('count', 'value')->all(),
        );
        $this->assertSame(2, $response->viewData('products')->total());
    }

    public function test_unknown_filter_values_are_ignored(): void
    {
        $this->tv('Samsung Alpha', 'Samsung', 55, 100000);

        $this->listing(['brand' => ['Nope'], 'size' => ['999'], 'price' => 'free', 'sort' => 'DROP TABLE'])
            ->assertSee('Samsung Alpha');
    }

    public function test_size_resolution_panel_and_platform_filters(): void
    {
        $this->tv('Small HD', 'TCL', 32, 25000, TvResolution::Hd, PanelType::Led, SmartPlatform::AndroidTv);
        $this->tv('Big OLED', 'LG', 65, 250000, TvResolution::Uhd4k, PanelType::Oled, SmartPlatform::WebOs);
        $this->tv('Huge 8K', 'Samsung', 85, null, TvResolution::Uhd8k, PanelType::MiniLed, SmartPlatform::Tizen);

        $this->listing(['size' => ['up-to-32']])->assertSee('Small HD')->assertDontSee('Big OLED')->assertDontSee('Huge 8K');
        $this->listing(['size' => ['65-inch', '75-plus']])->assertDontSee('Small HD')->assertSee('Big OLED')->assertSee('Huge 8K');
        $this->listing(['resolution' => ['uhd_8k']])->assertSee('Huge 8K')->assertDontSee('Big OLED');
        $this->listing(['panel' => ['oled']])->assertSee('Big OLED')->assertDontSee('Huge 8K');
        $this->listing(['platform' => ['android_tv']])->assertSee('Small HD')->assertDontSee('Big OLED');
    }

    public function test_price_filter_excludes_price_on_request(): void
    {
        $this->tv('Budget', 'TCL', 32, 25000);
        $this->tv('Premium', 'LG', 65, 250000);
        $this->tv('On Request', 'Samsung', 85, null);

        $this->listing(['price' => 'under-50k'])->assertSee('Budget')->assertDontSee('Premium')->assertDontSee('On Request');
        $this->listing(['price' => 'over-200k'])->assertSee('Premium')->assertDontSee('Budget')->assertDontSee('On Request');
    }

    public function test_in_stock_filter(): void
    {
        $this->tv('Available', 'TCL', 50, 60000);
        $this->tv('Few Left', 'LG', 50, 60000)->update(['stock_status' => StockStatus::LowStock]);
        $this->tv('Sold Out', 'Sony', 50, 60000)->update(['stock_status' => StockStatus::OutOfStock]);

        $this->listing(['in_stock' => 1])
            ->assertSee('Available')
            ->assertSee('Few Left')
            ->assertDontSee('Sold Out');
    }

    public function test_search_matches_brand_and_model(): void
    {
        $this->tv('Living Room TV', 'Hisense', 55, 80000)->update(['model_number' => '55E7N']);
        $this->tv('Bedroom TV', 'TCL', 32, 25000);

        $this->listing(['q' => 'hisense'])->assertSee('Living Room TV')->assertDontSee('Bedroom TV');
        $this->listing(['q' => '55E7'])->assertSee('Living Room TV')->assertDontSee('Bedroom TV');
        $this->listing(['q' => '%'])->assertSee('Living Room TV')->assertSee('Bedroom TV');
    }

    public function test_sort_by_price_puts_price_on_request_last(): void
    {
        $this->tv('Mid', 'LG', 55, 90000);
        $this->tv('Quote', 'Samsung', 85, null);
        $this->tv('Cheap', 'TCL', 32, 25000);

        $this->listing(['sort' => 'price-asc'])->assertSeeInOrder(['Cheap', 'Mid', 'Quote']);
        $this->listing(['sort' => 'price-desc'])->assertSeeInOrder(['Mid', 'Cheap', 'Quote']);
        $this->listing(['sort' => 'size-desc'])->assertSeeInOrder(['Quote', 'Mid', 'Cheap']);
    }

    public function test_active_filters_can_be_removed_individually(): void
    {
        $this->tv('Samsung Alpha', 'Samsung', 55, 100000);
        $this->tv('LG Gamma', 'LG', 55, 90000);

        $this->listing(['brand' => ['Samsung', 'LG']])
            ->assertSee('Remove filter')
            ->assertSee(e(route('products.index', ['category' => 'smart-tvs', 'brand' => ['LG']])), false);
    }

    public function test_listing_is_paginated(): void
    {
        foreach (range(1, 14) as $i) {
            $this->tv("Model {$i}", 'TCL', 43, 40000 + $i);
        }

        $this->assertSame(12, $this->listing()->viewData('products')->count());
        $this->assertSame(2, $this->listing(['page' => 2])->viewData('products')->count());
    }

    public function test_empty_results_show_helpful_message(): void
    {
        $this->tv('Samsung Alpha', 'Samsung', 55, 100000);

        $this->listing(['q' => 'nothing-matches-this'])->assertSee('No products match these filters');
    }

    public function test_product_page_shows_details_specs_and_expert_form(): void
    {
        $product = $this->tv('Samsung 55 QLED', 'Samsung', 55, 104900, TvResolution::Uhd4k, PanelType::Qled, SmartPlatform::Tizen);
        $product->update([
            'highlights' => ['Quantum Dot colour'],
            'specifications' => ['Warranty' => '2 years'],
        ]);
        $related = $this->tv('Samsung 65 QLED', 'Samsung', 65, 150000);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Samsung 55 QLED |', false)
            ->assertSee('Rs. 104,900')
            ->assertSee('Quantum Dot colour')
            ->assertSee('2 years')
            ->assertSee('Talk to an expert')
            ->assertSee('name="product_id" value="'.$product->id.'"', false)
            ->assertSee('name="service" value="smart_tv"', false)
            ->assertSee(route('orders.create', $product), false)
            ->assertSee($related->name)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('class="buy-bar', false);
    }

    public function test_listing_offers_filters_as_a_phone_sheet_with_explicit_submit(): void
    {
        $this->tv('Samsung Alpha', 'Samsung', 55, 100000);

        $this->listing()
            ->assertSee('id="filters-toggle"', false)
            ->assertSee('class="filter-sheet', false)
            ->assertSee('Show results');
    }

    public function test_product_page_for_inactive_product_is_not_found(): void
    {
        $product = Product::factory()->inactive()->create();

        $this->get(route('products.show', $product))->assertNotFound();
    }

    public function test_product_cards_link_to_product_page_not_order_form(): void
    {
        $product = $this->tv('Samsung Alpha', 'Samsung', 55, 100000);

        $this->listing()
            ->assertSee(route('products.show', $product), false)
            ->assertDontSee(route('orders.create', $product), false);
    }
}
