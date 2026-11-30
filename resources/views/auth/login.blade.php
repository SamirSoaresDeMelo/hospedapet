@php
    // Step 1 asks only for the e-mail (Figma "Entrar ou cadastrar-se"); step 2 the password.
    // The steps never reveal whether an account exists for the e-mail (RF-02).
    $email = old('email', request()->query('email'));
    $hasEmail = is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
@endphp

<x-guest-layout :title="__('auth.screens.login_title')" :back="$hasEmail ? route('login') : null">
    <x-auth-heading :title="__('auth.screens.login_title')" :subtitle="$hasEmail ? __('auth.screens.login_subtitle') : null" logo />

    <x-auth-session-status :status="session('status')" />

    @if (! $hasEmail)
        <form method="GET" action="{{ route('login') }}" class="flex flex-col gap-4">
            <x-field name="email" type="email" :label="__('auth.screens.email')" :placeholder="__('auth.screens.email_placeholder')" required autofocus autocomplete="username" />
            <p class="-mt-2 text-sm text-neutral-600">{{ __('auth.screens.email_hint') }}</p>
            <x-button type="submit" class="w-full">{{ __('auth.screens.continue') }}</x-button>
        </form>
    @else
        <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
            @csrf

            <x-field name="email" type="email" :label="__('auth.screens.email')" :value="$email" required autocomplete="username" />
            <x-field name="password" type="password" :label="__('auth.screens.password')" required autofocus autocomplete="current-password" />

            <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                <label class="flex items-center gap-2 text-ink">
                    <input type="checkbox" name="remember" class="size-4 rounded border-neutral-300 text-primary focus:ring-primary">
                    {{ __('auth.screens.remember') }}
                </label>
                <a href="{{ route('password.request', ['email' => $email]) }}" class="font-medium text-ink-surface underline">{{ __('auth.screens.forgot') }}</a>
            </div>

            <x-button type="submit" class="w-full">{{ __('auth.screens.log_in') }}</x-button>
        </form>

        <p class="text-center text-sm text-ink">
            {{ __('auth.screens.no_account') }}
            <a href="{{ route('register', ['email' => $email]) }}" class="font-semibold text-primary underline">{{ __('auth.screens.create_account') }}</a>
        </p>
    @endif
</x-guest-layout>
