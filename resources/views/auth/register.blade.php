@php
    $section = 'text-base font-semibold text-ink-surface';
@endphp

<x-guest-layout :title="__('auth.screens.register_title')" :back="route('login', array_filter(['email' => request()->query('email')]))">
    <x-auth-heading :title="__('auth.screens.register_title')" :subtitle="__('auth.screens.register_subtitle')" />

    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-6">
        @csrf

        <fieldset class="flex flex-col gap-3">
            <legend class="{{ $section }} mb-3">{{ __('auth.screens.name_section') }}</legend>
            <x-field name="name" :label="__('auth.screens.full_name')" maxlength="100" required autofocus autocomplete="name" />
            <p class="text-sm text-neutral-600">{{ __('auth.screens.name_hint') }}</p>
        </fieldset>

        {{-- RF-01: contact data, shown only to the other party of a booking (RNF-03). --}}
        <fieldset class="flex flex-col gap-3">
            <legend class="{{ $section }} mb-3">{{ __('auth.screens.contact_section') }}</legend>
            <x-field name="email" type="email" :label="__('auth.screens.email')" :value="request()->query('email')" maxlength="100" required autocomplete="username" />
            <x-field name="phone" type="tel" :label="__('account.phone')" :placeholder="__('auth.screens.phone_placeholder')" maxlength="15" required autocomplete="tel-national" />
        </fieldset>

        <fieldset class="flex flex-col gap-3">
            <legend class="{{ $section }} mb-3">{{ __('auth.screens.address_section') }}</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <x-field name="city" :label="__('account.city')" maxlength="60" required autocomplete="address-level2" />
                <x-field name="neighborhood" :label="__('account.neighborhood')" maxlength="60" required autocomplete="address-level3" />
            </div>
            <p class="text-sm text-neutral-600">{{ __('auth.screens.address_hint') }}</p>
        </fieldset>

        <fieldset class="flex flex-col gap-3">
            <legend class="{{ $section }} mb-3">{{ __('auth.screens.password_section') }}</legend>
            <x-field name="password" type="password" :label="__('auth.screens.password')" required autocomplete="new-password" />
            <x-field name="password_confirmation" type="password" :label="__('auth.screens.password_confirmation')" required autocomplete="new-password" />
        </fieldset>

        {{-- RF-04: without the acceptance there is no account. --}}
        <div class="flex flex-col gap-1">
            <label class="flex items-start gap-3 text-sm text-ink">
                <input type="checkbox" name="terms" value="1" required @checked(old('terms')) class="mt-0.5 size-4 rounded border-neutral-300 text-primary focus:ring-primary">
                <span>
                    {{ __('account.accept_prefix') }}
                    <a href="{{ route('legal.terms') }}" target="_blank" class="font-medium underline">{{ __('legal.terms_title') }}</a>
                    {{ __('account.accept_and') }}
                    <a href="{{ route('legal.privacy') }}" target="_blank" class="font-medium underline">{{ __('legal.privacy_title') }}</a>.
                </span>
            </label>
            @error('terms')
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <x-button type="submit" class="w-full">{{ __('auth.screens.agree_and_continue') }}</x-button>
    </form>
</x-guest-layout>
