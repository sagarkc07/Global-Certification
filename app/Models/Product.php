<?php

namespace App\Models;

use App\Enums\EnquiryService;
use App\Enums\PanelType;
use App\Enums\SmartPlatform;
use App\Enums\StockStatus;
use App\Enums\TvResolution;
use App\Models\Concerns\HasDisplayOrder;
use App\Support\PublicDisk;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/**
 * @property int $id
 * @property int $product_category_id
 * @property string $name
 * @property string|null $brand
 * @property string|null $model_number
 * @property int|null $screen_size
 * @property TvResolution|null $resolution
 * @property PanelType|null $panel_type
 * @property SmartPlatform|null $smart_platform
 * @property int|null $refresh_rate
 * @property string $slug
 * @property string $short_description
 * @property string|null $description
 * @property array<int, string>|null $highlights
 * @property array<string, string>|null $specifications
 * @property string|null $price
 * @property string|null $price_note
 * @property StockStatus $stock_status
 * @property int|null $stock_quantity
 * @property string|null $image_path
 * @property array<int, string>|null $gallery
 * @property bool $is_featured
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProductCategory $category
 */
#[Fillable([
    'product_category_id', 'name', 'brand', 'model_number', 'screen_size', 'resolution', 'panel_type',
    'smart_platform', 'refresh_rate', 'slug', 'short_description', 'description', 'highlights',
    'specifications', 'price', 'price_note', 'stock_status', 'stock_quantity', 'image_path', 'gallery', 'is_featured',
    'sort_order', 'is_active',
])]
// The stock count is for admins only.
#[Hidden(['stock_quantity'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasDisplayOrder, HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'stock_status' => 'in_stock',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'screen_size' => 'integer',
            'refresh_rate' => 'integer',
            'resolution' => TvResolution::class,
            'panel_type' => PanelType::class,
            'smart_platform' => SmartPlatform::class,
            'stock_status' => StockStatus::class,
            'stock_quantity' => 'integer',
            'highlights' => 'array',
            'specifications' => 'array',
            'gallery' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function isTv(): bool
    {
        return $this->screen_size !== null;
    }

    /**
     * Physical goods have stock; software, websites and ISO document kits don't.
     */
    public function isStocked(): bool
    {
        return in_array($this->category->enquiryService(), [EnquiryService::SmartTv, EnquiryService::Other], true);
    }

    public function markOutOfStock(): void
    {
        $this->update(['stock_status' => StockStatus::OutOfStock, 'stock_quantity' => 0]);
    }

    /**
     * Without a count the product is simply "In stock" and its stock isn't tracked.
     */
    public function restock(?int $quantity): void
    {
        $this->update([
            'stock_status' => $quantity === null ? StockStatus::InStock : StockStatus::forQuantity($quantity),
            'stock_quantity' => $quantity,
        ]);
    }

    public function hasPrice(): bool
    {
        return $this->price !== null;
    }

    public function formattedPrice(): string
    {
        if ($this->price === null) {
            return __('Price on request');
        }

        return 'Rs. '.Number::format((float) $this->price, maxPrecision: 0);
    }

    public function imageUrl(): ?string
    {
        return PublicDisk::url($this->image_path);
    }

    /**
     * Main image followed by the gallery images.
     *
     * @return array<int, string>
     */
    public function imageUrls(): array
    {
        $paths = array_values(array_unique(array_filter([$this->image_path, ...($this->gallery ?? [])])));

        return array_values(array_filter(array_map(PublicDisk::url(...), $paths)));
    }

    /**
     * Short spec line for listings, e.g. "55″ · 4K · QLED · Google TV".
     *
     * @return array<int, string>
     */
    public function keySpecs(): array
    {
        return array_values(array_filter([
            $this->screen_size ? "{$this->screen_size}″" : null,
            $this->resolution?->shortLabel(),
            $this->panel_type?->getLabel(),
            $this->smart_platform?->getLabel(),
        ]));
    }

    /**
     * Full specification table: structured TV fields first, then free-form specifications.
     *
     * @return array<string, string>
     */
    public function specificationTable(): array
    {
        $structured = array_filter([
            'Brand' => $this->brand,
            'Model' => $this->model_number,
            'Screen size' => $this->screen_size ? "{$this->screen_size} inches" : null,
            'Resolution' => $this->resolution?->getLabel(),
            'Panel' => $this->panel_type?->getLabel(),
            'Smart platform' => $this->smart_platform?->getLabel(),
            'Refresh rate' => $this->refresh_rate ? "{$this->refresh_rate} Hz" : null,
        ]);

        return [...$structured, ...($this->specifications ?? [])];
    }
}
