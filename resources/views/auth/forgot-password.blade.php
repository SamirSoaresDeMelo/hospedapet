<x-guest-layout :title="__('auth.screens.forgot_title')" :back="route('login', array_filter(['email' => request()->query('email')]))">
    <x-auth-heading :title="__('auth.screens.forgot_title')" :subtitle="__('auth.screens.forgot_subtitle')" />

    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
        @csrf
        <x-field name="email" type="email" :label="__('auth.screens.email')" :value="request()->query('email')" required autofocus autocomplete="username" />
        <x-button type="submit" class="w-full">{{ __('auth.screens.send_reset_link') }}</x-button>
    </form>
</x-guest-layout>
