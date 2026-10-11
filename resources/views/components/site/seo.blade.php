@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'noindex' => false,
])

@php
    $company = $site->string('company_name');
    $fullTitle = filled($title) ? "{$title} | {$company}" : "{$site->string('tagline')} | {$company}";
    $metaDescription = str($description ?: $site->string('meta_description'))->squish()->limit(160)->toString();
    $canonical = url()->current();
    $ogImage = $image ?: ($site->string('og_image') !== '' ? asset($site->string('og_image')) : asset('images/site/iso-certificate.jpg'));

    $analyticsId = (string) config('site.analytics.google_analytics_id');
    $analyticsId = preg_match('/^G-[A-Z0-9]{4,20}$/', $analyticsId) === 1 ? $analyticsId : null;
    $googleVerification = (string) config('site.analytics.google_site_verification');
    $bingVerification = (string) config('site.analytics.bing_site_verification');

    $sameAs = array_values(array_filter(array_map(
        fn (string $key): ?string => \App\Support\SafeUrl::sanitize($site->string($key)),
        ['social_facebook', 'social_linkedin', 'social_instagram'],
    )));

    $business = array_filter([
        '@type' => 'ProfessionalService',
        '@id' => url('/').'#organization',
        'name' => $company,
        'alternateName' => config('site.alternate_names'),
        'slogan' => $site->string('tagline'),
        'url' => url('/'),
        'logo' => asset('images/logo.png'),
        'image' => asset('images/site/iso-certificate.jpg'),
        'description' => $site->string('meta_description'),
        'email' => $site->string('contact_email') ?: null,
        'telephone' => $site->string('contact_phone') ?: null,
        'address' => array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $site->string('contact_address'),
            'addressLocality' => $site->string('contact_city'),
            'addressRegion' => $site->string('contact_region'),
            'postalCode' => $site->string('contact_postcode'),
            'addressCountry' => 'NP',
        ]),
        'areaServed' => ['@type' => 'Country', 'name' => 'Nepal'],
        'knowsAbout' => ['ISO certification in Nepal', 'IAF accredited ISO certification', 'ISO 21001', 'ISO 9001', 'ISO 14001', 'ISO 45001', 'ISO/IEC 27001', 'ISO 22000', 'Software development', 'Website design'],
        'sameAs' => $sameAs ?: null,
    ]);

    $website = [
        '@type' => 'WebSite',
        'name' => $company,
        'url' => url('/'),
        'publisher' => ['@id' => url('/').'#organization'],
        'inLanguage' => 'en',
    ];
@endphp

<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
<link rel="canonical" href="{{ $canonical }}">
@if ($noindex)
    <meta name="robots" content="noindex, nofollow">
@else
    <meta name="robots" content="index, follow, max-image-preview:large">
@endif
@if ($googleVerification !== '')
    <meta name="google-site-verification" content="{{ $googleVerification }}">
@endif
@if ($bingVerification !== '')
    <meta name="msvalidate.01" content="{{ $bingVerification }}">
@endif
<meta name="geo.region" content="NP">
<meta name="geo.placename" content="{{ $site->string('contact_city') }}, Nepal">

<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $company }}">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:locale" content="en_US">
<meta property="og:image" content="{{ $ogImage }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $metaDescription }}">
<meta name="twitter:image" content="{{ $ogImage }}">

<x-site.schema :data="$business" />
@if (request()->routeIs('home'))
    <x-site.schema :data="$website" />
@endif

@if ($analyticsId)
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $analyticsId }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @js($analyticsId));
    </script>
@endif
