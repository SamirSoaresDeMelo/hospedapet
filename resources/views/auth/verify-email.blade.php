<x-guest-layout :title="__('auth.screens.verify_title')">
    <x-auth-heading :title="__('auth.screens.verify_title')" :subtitle="__('auth.screens.verify_subtitle', ['email' => auth()->user()->email])" />

    <p class="text-center text-ink">{{ __('auth.screens.verify_instructions') }}</p>

    @if (session('status') === 'verification-link-sent')
        <p role="status" class="rounded-lg border border-secondary bg-neutral-0 px-4 py-3 text-center text-secondary">{{ __('auth.screens.verify_sent') }}</p>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="text-center text-sm text-ink">
        @csrf
        {{ __('auth.screens.verify_not_received') }}
        <button type="submit" class="font-semibold text-ink-surface underline">{{ __('auth.screens.verify_resend') }}</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="text-center">
        @csrf
        <button type="submit" class="text-sm text-neutral-600 underline">{{ __('auth.screens.log_out') }}</button>
    </form>
</x-guest-layout>
