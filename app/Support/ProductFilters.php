<?php

namespace App\Support;

use App\Enums\PanelType;
use App\Enums\SmartPlatform;
use App\Enums\StockStatus;
use App\Enums\TvResolution;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Parses the product listing query string, applies it to the catalogue and builds the
 * filter sidebar. Each facet's counts ignore that facet's own selection, so choosing
 * "Samsung" still shows how many LG models exist.
 */
final class ProductFilters
{
    public const PER_PAGE = 12;

    /**
     * Keys must stay non-numeric: PHP would cast "65" to an int key and break strict matching.
     *
     * @var array<string, array{label: string, min: int, max: int}>
     */
    public const SIZES = [
        'up-to-32' => ['label' => 'Up to 32″', 'min' => 0, 'max' => 32],
        '40-43' => ['label' => '40″ – 43″', 'min' => 33, 'max' => 45],
        '50-55' => ['label' => '50″ – 55″', 'min' => 46, 'max' => 59],
        '65-inch' => ['label' => '65″', 'min' => 60, 'max' => 69],
        '75-plus' => ['label' => '75″ and larger', 'min' => 70, 'max' => 999],
    ];

    /** @var array<string, array{label: string, min: int, max: int|null}> */
    public const PRICES = [
        'under-50k' => ['label' => 'Under Rs. 50,000', 'min' => 0, 'max' => 49999],
        '50k-100k' => ['label' => 'Rs. 50,000 – 1,00,000', 'min' => 50000, 'max' => 99999],
        '100k-200k' => ['label' => 'Rs. 1,00,000 – 2,00,000', 'min' => 100000, 'max' => 199999],
        'over-200k' => ['label' => 'Above Rs. 2,00,000', 'min' => 200000, 'max' => null],
    ];

    /** @var array<string, string> */
    public const SORTS = [
        'featured' => 'Featured',
        'price-asc' => 'Price: low to high',
        'price-desc' => 'Price: high to low',
        'size-desc' => 'Screen size: largest first',
        'newest' => 'Newest arrivals',
    ];

    /**
     * @param  array<int, string>  $brands
     * @param  array<int, string>  $sizes
     * @param  array<int, string>  $resolutions
     * @param  array<int, string>  $panels
     * @param  array<int, string>  $platforms
     */
    public function __construct(
        public readonly ?ProductCategory $category = null,
        public readonly string $search = '',
        public readonly array $brands = [],
        public readonly array $sizes = [],
        public readonly array $resolutions = [],
        public readonly array $panels = [],
        public readonly array $platforms = [],
        public readonly ?string $price = null,
        public readonly bool $inStock = false,
        public readonly string $sort = 'featured',
    ) {}

    /**
     * @param  Collection<int, ProductCategory>  $categories
     */
    public static function fromRequest(Request $request, Collection $categories): self
    {
        $knownBrands = Product::query()->where('is_active', true)->whereNotNull('brand')->distinct()->pluck('brand')->all();

        $price = $request->query('price');
        $sort = $request->query('sort');

        return new self(
            category: $categories->firstWhere('slug', $request->query('category')),
            search: mb_substr(trim(str_replace(['%', '_'], ' ', (string) (is_string($request->query('q')) ? $request->query('q') : ''))), 0, 100),
            brands: self::allowed($request, 'brand', $knownBrands),
            sizes: self::allowed($request, 'size', array_keys(self::SIZES)),
            resolutions: self::allowed($request, 'resolution', array_column(TvResolution::cases(), 'value')),
            panels: self::allowed($request, 'panel', array_column(PanelType::cases(), 'value')),
            platforms: self::allowed($request, 'platform', array_column(SmartPlatform::cases(), 'value')),
            price: is_string($price) && isset(self::PRICES[$price]) ? $price : null,
            inStock: $request->boolean('in_stock'),
            sort: is_string($sort) && isset(self::SORTS[$sort]) ? $sort : 'featured',
        );
    }

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(): LengthAwarePaginator
    {
        $query = $this->query()->with('category');

        match ($this->sort) {
            'price-asc' => $query->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')->orderBy('price'),
            'price-desc' => $query->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')->orderByDesc('price'),
            'size-desc' => $query->orderByRaw('CASE WHEN screen_size IS NULL THEN 1 ELSE 0 END')->orderByDesc('screen_size'),
            'newest' => $query->orderByDesc('id'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order'),
        };

        return $query->orderBy('id')->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * Active products matching every filter, optionally ignoring one facet.
     *
     * @return Builder<Product>
     */
    public function query(?string $except = null): Builder
    {
        $query = Product::query()->where('is_active', true);

        if ($this->category) {
            $query->where('product_category_id', $this->category->id);
        }

        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $query->where(fn ($q) => $q
                ->where('name', 'like', $term)
                ->orWhere('brand', 'like', $term)
                ->orWhere('model_number', 'like', $term)
                ->orWhere('short_description', 'like', $term));
        }

        if ($except !== 'brand' && $this->brands !== []) {
            $query->whereIn('brand', $this->brands);
        }

        if ($except !== 'size' && $this->sizes !== []) {
            $query->where(function ($q): void {
                foreach ($this->sizes as $size) {
                    $q->orWhereBetween('screen_size', [self::SIZES[$size]['min'], self::SIZES[$size]['max']]);
                }
            });
        }

        if ($except !== 'resolution' && $this->resolutions !== []) {
            $query->whereIn('resolution', $this->resolutions);
        }

        if ($except !== 'panel' && $this->panels !== []) {
            $query->whereIn('panel_type', $this->panels);
        }

        if ($except !== 'platform' && $this->platforms !== []) {
            $query->whereIn('smart_platform', $this->platforms);
        }

        if ($except !== 'price' && $this->price !== null) {
            $range = self::PRICES[$this->price];
            $query->where('price', '>=', $range['min']);

            if ($range['max'] !== null) {
                $query->where('price', '<=', $range['max'] + 0.99);
            }
        }

        if ($except !== 'in_stock' && $this->inStock) {
            $query->whereIn('stock_status', [StockStatus::InStock->value, StockStatus::LowStock->value]);
        }

        return $query;
    }

    /**
     * Sidebar options with result counts. Options with no results are hidden unless selected.
     *
     * @return array<string, array{title: string, name: string, multiple: bool, options: array<int, array{value: string, label: string, count: int, checked: bool}>}>
     */
    public function facets(): array
    {
        $brandCounts = $this->rawValues('brand', 'brand')->countBy()->all();
        ksort($brandCounts, SORT_NATURAL | SORT_FLAG_CASE);

        $sizeCounts = [];
        foreach ($this->rawValues('size', 'screen_size') as $inches) {
            foreach (self::SIZES as $key => $bucket) {
                if ($inches >= $bucket['min'] && $inches <= $bucket['max']) {
                    $sizeCounts[$key] = ($sizeCounts[$key] ?? 0) + 1;
                }
            }
        }

        $priceCounts = [];
        foreach ($this->rawValues('price', 'price') as $price) {
            foreach (self::PRICES as $key => $bucket) {
                if ($price >= $bucket['min'] && ($bucket['max'] === null || $price < $bucket['max'] + 1)) {
                    $priceCounts[$key] = ($priceCounts[$key] ?? 0) + 1;
                }
            }
        }

        $facets = [
            'brand' => ['Brand', 'brand', true, array_combine(array_keys($brandCounts), array_keys($brandCounts)), $brandCounts, $this->brands],
            'size' => ['Screen size', 'size', true, array_map(fn (array $b): string => $b['label'], self::SIZES), $sizeCounts, $this->sizes],
            'resolution' => ['Resolution', 'resolution', true, self::enumLabels(TvResolution::cases()), $this->rawValues('resolution', 'resolution')->countBy()->all(), $this->resolutions],
            'panel' => ['Display technology', 'panel', true, self::enumLabels(PanelType::cases()), $this->rawValues('panel', 'panel_type')->countBy()->all(), $this->panels],
            'platform' => ['Smart platform', 'platform', true, self::enumLabels(SmartPlatform::cases()), $this->rawValues('platform', 'smart_platform')->countBy()->all(), $this->platforms],
            'price' => ['Price', 'price', false, array_map(fn (array $b): string => $b['label'], self::PRICES), $priceCounts, array_filter([$this->price])],
        ];

        $result = [];

        foreach ($facets as $key => [$title, $name, $multiple, $labels, $counts, $selected]) {
            $options = [];

            foreach ($labels as $value => $label) {
                $value = (string) $value;
                $count = (int) ($counts[$value] ?? 0);
                $checked = in_array($value, $selected, true);

                if ($count > 0 || $checked) {
                    $options[] = ['value' => $value, 'label' => (string) $label, 'count' => $count, 'checked' => $checked];
                }
            }

            if ($options !== []) {
                $result[$key] = ['title' => $title, 'name' => $name, 'multiple' => $multiple, 'options' => $options];
            }
        }

        return $result;
    }

    public function inStockCount(): int
    {
        return $this->query('in_stock')
            ->whereIn('stock_status', [StockStatus::InStock->value, StockStatus::LowStock->value])
            ->count();
    }

    public function hasActiveFilters(): bool
    {
        return $this->activeFilters() !== [];
    }

    /**
     * Removable chips for the current selection (category excluded, it has its own tabs).
     *
     * @return array<int, array{label: string, url: string}>
     */
    public function activeFilters(): array
    {
        $chips = [];

        if ($this->search !== '') {
            $chips[] = ['label' => '“'.$this->search.'”', 'url' => $this->url(['q' => null])];
        }

        $groups = [
            'brand' => [$this->brands, fn (string $v): string => $v],
            'size' => [$this->sizes, fn (string $v): string => self::SIZES[$v]['label']],
            'resolution' => [$this->resolutions, fn (string $v): string => TvResolution::from($v)->shortLabel()],
            'panel' => [$this->panels, fn (string $v): string => PanelType::from($v)->getLabel()],
            'platform' => [$this->platforms, fn (string $v): string => SmartPlatform::from($v)->getLabel()],
        ];

        foreach ($groups as $param => [$values, $label]) {
            foreach ($values as $value) {
                $chips[] = ['label' => $label($value), 'url' => $this->url([$param => array_values(array_diff($values, [$value]))])];
            }
        }

        if ($this->price !== null) {
            $chips[] = ['label' => self::PRICES[$this->price]['label'], 'url' => $this->url(['price' => null])];
        }

        if ($this->inStock) {
            $chips[] = ['label' => 'In stock', 'url' => $this->url(['in_stock' => null])];
        }

        return $chips;
    }

    /**
     * Listing URL for the current filters with some parameters replaced. Always resets the page.
     *
     * @param  array<string, mixed>  $overrides
     */
    public function url(array $overrides = []): string
    {
        $params = array_merge($this->parameters(), $overrides);

        return route('products.index', array_filter($params, fn (mixed $v): bool => $v !== null && $v !== [] && $v !== ''));
    }

    /**
     * @return array<string, mixed>
     */
    public function parameters(): array
    {
        return [
            'category' => $this->category?->slug,
            'q' => $this->search,
            'brand' => $this->brands,
            'size' => $this->sizes,
            'resolution' => $this->resolutions,
            'panel' => $this->panels,
            'platform' => $this->platforms,
            'price' => $this->price,
            'in_stock' => $this->inStock ? 1 : null,
            'sort' => $this->sort === 'featured' ? null : $this->sort,
        ];
    }

    /**
     * @return Collection<int, mixed>
     */
    private function rawValues(string $facet, string $column): Collection
    {
        return $this->query($facet)->whereNotNull($column)->toBase()->pluck($column);
    }

    /**
     * @param  array<int, string>  $allowed
     * @return array<int, string>
     */
    private static function allowed(Request $request, string $key, array $allowed): array
    {
        $values = $request->query($key, []);
        $values = is_array($values) ? $values : [$values];

        return array_values(array_unique(array_filter(
            $values,
            fn (mixed $value): bool => is_string($value) && in_array($value, $allowed, true),
        )));
    }

    /**
     * @param  array<int, TvResolution|PanelType|SmartPlatform>  $cases
     * @return array<string, string>
     */
    private static function enumLabels(array $cases): array
    {
        $labels = [];

        foreach ($cases as $case) {
            $labels[$case->value] = $case->getLabel();
        }

        return $labels;
    }
}
