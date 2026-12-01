<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name', 'HospedaPet') }}</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" type="image/png" href="{{ asset('images/brand/hospedapet-icon-only-light.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/brand/hospedapet-icon-only-light.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=baloo-2:700|inter:400,500,600|work-sans:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-neutral-100 font-body text-ink antialiased">
        <div class="flex min-h-screen flex-col">
            @include('layouts.site-navigation')

            <main class="flex-1 animate-fade-in">
                {{ $slot }}
            </main>

            @include('layouts.site-footer')
        </div>

        {{-- Dialogs stay outside main, so its fade in never puts them under the header. --}}
        {{ $overlay ?? '' }}

        @guest
            @include('layouts.auth-modal')
        @endguest

        @include('layouts.confirm-dialog')
        @include('layouts.toast')
    </body>
</html>
