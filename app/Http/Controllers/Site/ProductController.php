<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\ProductFilters;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $categories = ProductCategory::query()
            ->ordered()
            ->withCount(['products' => fn ($query) => $query->where('is_active', true)])
            ->get()
            ->filter(fn (ProductCategory $category): bool => $category->products_count > 0)
            ->values();

        $filters = ProductFilters::fromRequest($request, $categories);

        return view('site.products.index', [
            'categories' => $categories,
            'filters' => $filters,
            'products' => $filters->paginate(),
            'facets' => $filters->facets(),
            'inStockCount' => $filters->inStockCount(),
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load('category');

        $related = Product::query()
            ->where('is_active', true)
            ->whereKeyNot($product->getKey())
            ->where('product_category_id', $product->product_category_id)
            ->with('category')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit(4)
            ->get();

        return view('site.products.show', [
            'product' => $product,
            'related' => $related,
        ]);
    }
}
