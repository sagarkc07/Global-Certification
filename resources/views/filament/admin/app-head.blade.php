{{-- Makes the admin panel installable on a phone's home screen ("GC Admin"). --}}
<link rel="manifest" href="{{ route('admin-app.manifest') }}">
<meta name="theme-color" content="#ffffff">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ \App\Http\Controllers\AdminAppController::SHORT_NAME }}">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<meta name="admin-app-worker" content="{{ asset('admin-sw.js') }}" data-scope="{{ parse_url(url('admin'), PHP_URL_PATH) }}">
@vite('resources/js/admin-app.js')
