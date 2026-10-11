@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'noindex' => false,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <script>document.documentElement.classList.add('js')</script>

        <x-site.seo :title="$title" :description="$description" :image="$image" :noindex="$noindex" />

        <meta name="theme-color" content="#ffffff">
        <meta name="color-scheme" content="light">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @vite(['resources/css/site.css', 'resources/js/site.js'])
        @stack('head')
    </head>
    <body class="flex min-h-screen flex-col">
        <a href="#main" class="sr-only z-[60] rounded-full bg-ink px-4 py-2 text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">
            {{ __('Skip to content') }}
        </a>
        <x-site.nav />

        <main id="main" class="flex-1">
            {{ $slot }}
        </main>

        <x-site.footer />

        <x-site.festival-greeting />
    </body>
</html>
