<x-guest-layout :title="__('auth.screens.confirm_title')">
    <x-auth-heading :title="__('auth.screens.confirm_title')" :subtitle="__('auth.screens.confirm_subtitle')" />

    <form method="POST" action="{{ route('password.confirm') }}" class="flex flex-col gap-4">
        @csrf
        <x-field name="password" type="password" :label="__('auth.screens.password')" required autofocus autocomplete="current-password" />
        <x-button type="submit" class="w-full">{{ __('auth.screens.confirm_button') }}</x-button>
    </form>
</x-guest-layout>
