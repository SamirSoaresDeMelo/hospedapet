{{--
    The error pages (RNF-13). Standalone, without the site navigation: an error may come before
    the session or the database are available.
--}}
@php
    $code = (int) ($code ?? 500);
    $texts = __("errors.{$code}");
    $texts = is_array($texts) ? $texts : __('errors.500');
    // An abort() with its own message in Portuguese tells more than the generic one.
    $custom = isset($exception) ? $exception->getMessage() : '';
    $message = $custom !== '' && $custom !== 'This action is unauthorized.' && $code === 403 ? $custom : $texts['message'];
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $texts['title'] }} · {{ config('app.name', 'HospedaPet') }}</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=baloo-2:700|inter:400,500,600|work-sans:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-neutral-100 px-4 py-12 font-body text-ink antialiased">
        <main class="flex w-full max-w-lg animate-pop-in flex-col items-center gap-6 rounded-xl bg-neutral-50 p-8 text-center shadow-elevation-3 sm:p-12">
            <a href="{{ url('/') }}" aria-label="{{ __('layout.home') }}">
                <img src="{{ asset('images/brand/hospedapet-icon-text-below-light.png') }}" alt="" class="h-28 w-auto">
            </a>
            <p class="text-sm font-semibold uppercase tracking-wide text-primary">{{ __('errors.code', ['code' => $code]) }}</p>
            <h1 class="font-display text-3xl font-bold text-ink-surface">{{ $texts['title'] }}</h1>
            <p class="text-lg text-ink">{{ $message }}</p>
            <div class="flex flex-wrap justify-center gap-3">
                <a href="javascript:history.back()" class="inline-flex h-[47px] items-center justify-center rounded-lg border border-ink px-6 text-lg font-semibold text-ink transition hover:bg-ink/5">{{ __('errors.go_back') }}</a>
                <a href="{{ url('/') }}" class="inline-flex h-[47px] items-center justify-center rounded-lg bg-primary px-6 text-lg font-semibold text-neutral-0 transition hover:bg-primary/90">{{ __('errors.back_home') }}</a>
            </div>
        </main>
    </body>
</html>
