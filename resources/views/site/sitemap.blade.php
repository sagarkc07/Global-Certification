{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($pages as $url)
    <url>
        <loc>{{ $url }}</loc>
    </url>
@endforeach
@foreach ($standards as $standard)
    <url>
        <loc>{{ route('iso.show', $standard) }}</loc>
        @if ($standard->updated_at)
            <lastmod>{{ $standard->updated_at->toAtomString() }}</lastmod>
        @endif
    </url>
@endforeach
@foreach ($products as $product)
    <url>
        <loc>{{ route('products.show', $product) }}</loc>
        @if ($product->updated_at)
            <lastmod>{{ $product->updated_at->toAtomString() }}</lastmod>
        @endif
    </url>
@endforeach
</urlset>
