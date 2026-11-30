<x-guest-layout :title="__('auth.screens.reset_title')">
    <x-auth-heading :title="__('auth.screens.reset_title')" :subtitle="__('auth.screens.reset_subtitle')" />

    <form method="POST" action="{{ route('password.store') }}" class="flex flex-col gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-field name="email" type="email" :label="__('auth.screens.email')" :value="$request->email" required autocomplete="username" />
        <x-field name="password" type="password" :label="__('auth.screens.new_password')" required autofocus autocomplete="new-password" />
        <x-field name="password_confirmation" type="password" :label="__('auth.screens.password_confirmation')" required autocomplete="new-password" />

        <x-button type="submit" class="w-full">{{ __('auth.screens.reset_button') }}</x-button>
    </form>
</x-guest-layout>
