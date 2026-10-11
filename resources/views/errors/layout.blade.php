{{-- Self-contained on purpose (inline CSS, no database, no Vite): it must still render when the database is down or during maintenance. --}}
@php($company = config('site.defaults.company_name', config('app.name')))
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | {{ $company }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 32px 20px; background: #f5f5f7; color: #1d1d1f; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; -webkit-font-smoothing: antialiased; }
        .card { width: 100%; max-width: 480px; background: #fff; border-radius: 20px; padding: 36px 28px; text-align: center; box-shadow: 0 1px 2px rgb(0 0 0 / 0.04), 0 8px 28px rgb(0 0 0 / 0.06); }
        .brand { display: inline-flex; align-items: center; gap: 10px; color: inherit; text-decoration: none; font-weight: 600; font-size: 15px; }
        .brand img { height: 40px; width: auto; }
        .code { margin: 28px 0 0; font-size: 13px; font-weight: 600; letter-spacing: 0.08em; color: #0071e3; }
        h1 { margin: 6px 0 0; font-size: 26px; line-height: 1.2; letter-spacing: -0.02em; }
        p { margin: 12px 0 0; font-size: 15px; line-height: 1.55; color: #6e6e73; }
        .actions { margin-top: 26px; display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
        .button { display: inline-block; padding: 11px 20px; border-radius: 999px; font-size: 15px; font-weight: 500; text-decoration: none; background: #0071e3; color: #fff; }
        .button.secondary { background: #fff; color: #1d1d1f; box-shadow: inset 0 0 0 1px rgb(0 0 0 / 0.12); }
        .button:focus-visible { outline: 3px solid #0071e3; outline-offset: 3px; }
    </style>
</head>
<body>
    <main class="card">
        <a class="brand" href="{{ url('/') }}">
            <img src="{{ asset('images/logo-sm.png') }}" alt="" width="240" height="228">
            <span>{{ $company }}</span>
        </a>
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            @hasSection('actions')
                @yield('actions')
            @else
                <a class="button" href="{{ url('/') }}">Go to the homepage</a>
                <a class="button secondary" href="{{ url('/contact') }}">Contact us</a>
            @endif
        </div>
    </main>
</body>
</html>
