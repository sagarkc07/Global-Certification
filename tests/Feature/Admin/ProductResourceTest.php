<?php

namespace Tests\Feature\Admin;

use App\Enums\StockStatus;
use App\Enums\TvResolution;
use App\Filament\Resources\ProductCategories\Pages\ManageProductCategories;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProductResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_admin_can_list_and_search_products(): void
    {
        $products = Product::factory()->count(3)->create();
        $tv = Product::factory()->tv(brand: 'Hisense')->create(['name' => 'Hisense 65 inch ULED']);

        Livewire::test(ListProducts::class)
            ->assertOk()
            ->assertCanSeeTableRecords([...$products, $tv])
            ->searchTable('Hisense')
            ->assertCanSeeTableRecords([$tv])
            ->assertCanNotSeeTableRecords($products);
    }

    public function test_admin_can_add_a_product_with_photos_description_highlights_and_specifications(): void
    {
        $category = ProductCategory::factory()->create(['icon' => 'tv']);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Sony Bravia 55 inch 4K',
                'product_category_id' => $category->id,
                'short_description' => 'Bright 4K picture with Google TV.',
                'description' => "First paragraph.\n\nSecond paragraph.",
                'image_path' => UploadedFile::fake()->image('front.jpg', 1200, 900),
                'gallery' => [UploadedFile::fake()->image('side.jpg'), UploadedFile::fake()->image('back.jpg')],
                'highlights' => ['Dolby Vision', '2-year warranty'],
                'specifications' => ['HDMI ports' => '4', 'Speakers' => '20 W'],
                'price' => '125000',
                'stock_status' => StockStatus::LowStock->value,
                'brand' => 'Sony',
                'screen_size' => 55,
                'resolution' => TvResolution::Uhd4k->value,
                'is_active' => true,
            ])
            ->assertSchemaStateSet(['slug' => 'sony-bravia-55-inch-4k'])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->where('slug', 'sony-bravia-55-inch-4k')->firstOrFail();

        $this->assertSame($category->id, $product->product_category_id);
        $this->assertSame(['Dolby Vision', '2-year warranty'], $product->highlights);
        $this->assertSame(['HDMI ports' => '4', 'Speakers' => '20 W'], $product->specifications);
        $this->assertSame('125000.00', $product->price);
        $this->assertSame(StockStatus::LowStock, $product->stock_status);
        $this->assertSame(55, $product->screen_size);
        $this->assertNotNull($product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
        $this->assertCount(2, $product->gallery ?? []);
        $this->assertCount(3, $product->imageUrls());

        $this->get(route('products.show', $product))->assertOk()->assertSee('Sony Bravia 55 inch 4K');
    }

    public function test_product_needs_a_name_category_description_and_unique_web_address(): void
    {
        $existing = Product::factory()->create(['slug' => 'taken']);

        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => '', 'product_category_id' => null, 'short_description' => '', 'slug' => $existing->slug])
            ->call('create')
            ->assertHasFormErrors([
                'name' => 'required',
                'product_category_id' => 'required',
                'short_description' => 'required',
                'slug' => 'unique',
            ]);
    }

    public function test_admin_can_edit_and_hide_a_product(): void
    {
        $product = Product::factory()->create();

        Livewire::test(EditProduct::class, ['record' => $product->getKey()])
            ->assertOk()
            ->fillForm(['name' => 'Renamed product', 'price' => null, 'is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $product->refresh();
        $this->assertSame('Renamed product', $product->name);
        $this->assertNull($product->price);
        $this->assertFalse($product->is_active);
        $this->get(route('products.show', $product))->assertNotFound();
    }

    public function test_entering_a_stock_quantity_updates_the_availability(): void
    {
        $product = Product::factory()->create();

        Livewire::test(EditProduct::class, ['record' => $product->getKey()])
            ->fillForm(['stock_quantity' => 3])
            ->assertSchemaStateSet(['stock_status' => StockStatus::LowStock])
            ->fillForm(['stock_quantity' => 0])
            ->assertSchemaStateSet(['stock_status' => StockStatus::OutOfStock])
            ->fillForm(['stock_quantity' => 40])
            ->assertSchemaStateSet(['stock_status' => StockStatus::InStock])
            ->call('save')
            ->assertHasNoFormErrors();

        $product->refresh();
        $this->assertSame(40, $product->stock_quantity);
        $this->assertSame(StockStatus::InStock, $product->stock_status);
    }

    public function test_stock_quantity_must_be_a_whole_number_of_zero_or_more(): void
    {
        $product = Product::factory()->create();

        Livewire::test(EditProduct::class, ['record' => $product->getKey()])
            ->fillForm(['stock_quantity' => -1])
            ->call('save')
            ->assertHasFormErrors(['stock_quantity']);

        Livewire::test(EditProduct::class, ['record' => $product->getKey()])
            ->fillForm(['stock_quantity' => 2.5])
            ->call('save')
            ->assertHasFormErrors(['stock_quantity']);
    }

    public function test_admin_can_mark_a_product_out_of_stock_and_back_in_stock_from_the_list(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 12]);

        Livewire::test(ListProducts::class)
            ->assertActionHidden(TestAction::make('restock')->table($product))
            ->callAction(TestAction::make('markOutOfStock')->table($product))
            ->assertNotified();

        $product->refresh();
        $this->assertSame(StockStatus::OutOfStock, $product->stock_status);
        $this->assertSame(0, $product->stock_quantity);

        Livewire::test(ListProducts::class)
            ->assertActionHidden(TestAction::make('markOutOfStock')->table($product))
            ->callAction(TestAction::make('restock')->table($product), ['quantity' => 4])
            ->assertHasNoFormErrors();

        $product->refresh();
        $this->assertSame(StockStatus::LowStock, $product->stock_status);
        $this->assertSame(4, $product->stock_quantity);
    }

    public function test_services_have_no_stock_buttons(): void
    {
        $software = Product::factory()->for(ProductCategory::factory()->create(['icon' => 'code']), 'category')->create();
        $tv = Product::factory()->for(ProductCategory::factory()->create(['icon' => 'tv']), 'category')->create();

        Livewire::test(ListProducts::class)
            ->assertActionHidden(TestAction::make('markOutOfStock')->table($software))
            ->assertActionVisible(TestAction::make('markOutOfStock')->table($tv));
    }

    public function test_admin_can_mark_several_products_out_of_stock_at_once(): void
    {
        $products = Product::factory()->count(2)->create(['stock_quantity' => 9]);
        $untouched = Product::factory()->create();

        Livewire::test(ListProducts::class)
            ->selectTableRecords($products)
            ->callAction(TestAction::make('markOutOfStock')->table()->bulk());

        foreach ($products as $product) {
            $this->assertSame(StockStatus::OutOfStock, $product->refresh()->stock_status);
            $this->assertSame(0, $product->stock_quantity);
        }
        $this->assertSame(StockStatus::InStock, $untouched->refresh()->stock_status);
    }

    public function test_stock_quantity_is_never_shown_to_customers(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 918273, 'stock_status' => StockStatus::InStock]);

        $this->withoutVite();
        $this->get(route('products.show', $product))->assertOk()->assertDontSee('918273');
        $this->get(route('products.index'))->assertOk()->assertDontSee('918273');
        $this->assertArrayNotHasKey('stock_quantity', $product->toArray());

        $product->markOutOfStock();
        $this->get(route('products.show', $product))->assertOk()->assertSee('Out of stock')->assertSee('Request a quote');
    }

    public function test_admin_can_delete_a_product(): void
    {
        $product = Product::factory()->create();

        Livewire::test(EditProduct::class, ['record' => $product->getKey()])
            ->callAction(DeleteAction::class);

        $this->assertModelMissing($product);
    }

    public function test_admin_can_add_a_category(): void
    {
        Livewire::test(ManageProductCategories::class)
            ->callAction(CreateAction::class, ['name' => 'Projectors', 'slug' => 'projectors', 'icon' => 'tv'])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('product_categories', ['name' => 'Projectors', 'slug' => 'projectors', 'icon' => 'tv']);
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $used = Product::factory()->create()->category;
        $empty = ProductCategory::factory()->create();

        Livewire::test(ManageProductCategories::class)
            ->assertActionDisabled(TestAction::make(DeleteAction::class)->table($used))
            ->assertActionEnabled(TestAction::make(DeleteAction::class)->table($empty))
            ->callAction(TestAction::make(DeleteAction::class)->table($empty));

        $this->assertModelExists($used);
        $this->assertModelMissing($empty);
    }

    public function test_links_to_a_product_in_the_admin_open_its_edit_page(): void
    {
        $product = Product::factory()->create(['slug' => 'custom-business-software']);
        $url = ProductResource::getUrl('edit', ['record' => $product]);

        $this->assertSame(url("/admin/products/{$product->id}/edit"), $url);
        $this->get($url)->assertOk()->assertSee($product->name);
        $this->get('/admin/products')->assertOk()->assertSee($url, false);
    }

    public function test_catalog_pages_open_for_admins_only(): void
    {
        $product = Product::factory()->create();

        $this->get('/admin/products')->assertOk();
        $this->get('/admin/products/create')->assertOk();
        $this->get("/admin/products/{$product->id}/edit")->assertOk();
        $this->get('/admin/product-categories')->assertOk();

        $this->actingAs(User::factory()->create());

        $this->get('/admin/products')->assertForbidden();
        $this->get('/admin/product-categories')->assertForbidden();
    }
}
