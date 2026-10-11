<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\IsoStandard;
use App\Models\Product;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $pages = collect(['home', 'iso.index', 'products.index', 'clients.index', 'team.index', 'contact', 'iso-requests.create'])
            ->map(fn (string $route): string => route($route));

        $standards = IsoStandard::query()->visible()->get(['slug', 'updated_at']);
        $products = Product::query()->visible()->get(['slug', 'updated_at']);

        return response()
            ->view('site.sitemap', ['pages' => $pages, 'standards' => $standards, 'products' => $products])
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /dashboard', 'Disallow: /settings', 'Disallow: /thank-you', 'Disallow: /products/*/order', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain');
    }
}
