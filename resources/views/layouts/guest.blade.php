<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>HospedaPet</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=baloo-2:700|work-sans:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-body text-ink antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-neutral-100">
            <div>
                <a href="{{ url('/') }}" class="flex items-start gap-2.5" aria-label="{{ __('layout.home') }}">
                    <img src="{{ asset('images/brand/logo.png') }}" alt="" class="size-[52px] rounded-lg object-cover">
                    <span class="flex w-20 flex-col font-display text-xl font-bold leading-[19px] text-ink">
                        <span>{{ __('layout.brand_first_line') }}</span>
                        <span>{{ __('layout.brand_second_line') }}</span>
                    </span>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-neutral-50 shadow-elevation-3 overflow-hidden sm:rounded-xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
