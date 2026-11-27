<x-site-layout :title="__('layout.profile')">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-8">
        <div class="flex flex-col gap-1">
            <h1 class="font-display text-3xl font-bold text-ink-surface">{{ __('layout.profile') }}</h1>
            <p class="text-neutral-600">{{ auth()->user()->name }} · {{ auth()->user()->email }}</p>
        </div>

        @foreach (['update-profile-information-form', 'update-password-form', 'delete-user-form'] as $section)
            <div class="rounded-xl bg-neutral-50 p-6 shadow-elevation-3 sm:p-8">
                <div class="max-w-xl">
                    @include('profile.partials.'.$section)
                </div>
            </div>
        @endforeach
    </div>
</x-site-layout>
