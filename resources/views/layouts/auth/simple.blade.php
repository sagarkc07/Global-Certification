@php
    $company = $site->string('company_name');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <meta name="robots" content="noindex, nofollow" />
        <meta name="color-scheme" content="light" />

        <title>{{ filled($title ?? null) ? $title.' - '.$company : $company }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="auth-shell min-h-svh bg-[#f5f5f7] text-zinc-900 antialiased">
        <div class="flex min-h-svh flex-col items-center justify-center px-5 py-10">
            <a href="{{ route('home') }}" class="mb-7 flex flex-col items-center gap-2">
                <img src="{{ asset('images/logo-sm.png') }}" alt="" width="240" height="228" class="h-24 w-auto">
                <span class="text-[15px] font-semibold tracking-[-0.01em]">{{ $company }}</span>
            </a>

            <main class="w-full max-w-[400px] rounded-2xl bg-white p-6 shadow-[0_0_0_1px_rgb(0_0_0/0.05),0_2px_4px_rgb(0_0_0/0.03),0_24px_48px_-24px_rgb(0_0_0/0.18)] sm:p-8">
                {{ $slot }}
            </main>

            <p class="mt-6 flex items-center gap-1.5 text-[12px] text-zinc-500">
                <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" /></svg>
                {{ __('Secure staff area') }}
            </p>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
