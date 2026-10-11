{{-- $items: label => absolute URL, starting after "Home". --}}
@props(['items' => []])

@php
    $elements = [];
    foreach ([__('Home') => route('home'), ...$items] as $label => $url) {
        $elements[] = ['@type' => 'ListItem', 'position' => count($elements) + 1, 'name' => $label, 'item' => $url];
    }
    $breadcrumbSchema = ['@type' => 'BreadcrumbList', 'itemListElement' => $elements];
@endphp

@push('head')
    <x-site.schema :data="$breadcrumbSchema" />
@endpush
