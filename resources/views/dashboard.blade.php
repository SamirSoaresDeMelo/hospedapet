<x-page :title="__('dashboard.greeting', ['name' => $user->name])">
    <p class="-mt-4 text-neutral-600">{{ __('dashboard.intro') }}</p>

    @if ($interruptionsToAnswer > 0)
        <a href="{{ route('bookings.index') }}" role="alert" class="rounded-lg border-l-4 border-primary bg-primary-light px-4 py-3 font-semibold text-ink underline-offset-2 hover:underline">
            {{ trans_choice('dashboard.interruptions_to_answer', $interruptionsToAnswer) }}
        </a>
    @endif

    {{-- The cards share their rows (subgrid): titles, figures and buttons line up across them. --}}
    <div class="grid gap-x-6 gap-y-6 md:grid-cols-2">
        <x-card class="row-span-3 grid grid-rows-subgrid border-t-4 border-primary">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-neutral-600">{{ __('layout.as_pet_owner') }}</p>
                <h2 class="text-xl font-semibold text-ink-surface">{{ __('dashboard.pet_owner.title') }}</h2>
                <p class="text-neutral-600">{{ __('dashboard.pet_owner.description') }}</p>
            </div>

            <dl class="flex flex-col gap-1">
                <div class="flex justify-between gap-4"><dt>{{ __('dashboard.pet_owner.open') }}</dt><dd class="font-semibold">{{ $openRequests }}</dd></div>
                <div class="flex justify-between gap-4"><dt>{{ __('dashboard.pet_owner.pets') }}</dt><dd class="font-semibold">{{ $pets }}</dd></div>
            </dl>

            <div class="flex flex-col items-start gap-3">
                <a href="{{ route('listings.search') }}" class="rounded-lg bg-primary px-5 py-2.5 font-semibold text-neutral-0">{{ __('layout.search') }}</a>
                <a href="{{ route('bookings.index') }}" class="underline">{{ __('layout.my_requests') }}</a>
                <a href="{{ route('pets.index') }}" class="underline">{{ __('layout.my_pets') }}</a>
            </div>
        </x-card>

        <x-card class="row-span-3 grid grid-rows-subgrid border-t-4 border-secondary">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-neutral-600">{{ __('layout.as_host') }}</p>
                <h2 class="text-xl font-semibold text-ink-surface">{{ __('dashboard.host.title') }}</h2>
                <p class="text-neutral-600">{{ __('dashboard.host.description') }}</p>
            </div>

            <dl class="flex flex-col gap-1">
                <div class="flex justify-between gap-4"><dt>{{ __('dashboard.host.open') }}</dt><dd class="font-semibold">{{ $openReceived }}</dd></div>
            </dl>

            <div class="flex flex-col items-start gap-3">
                <a href="{{ route('bookings.received') }}" class="rounded-lg bg-secondary px-5 py-2.5 font-semibold text-neutral-0">{{ __('layout.received_bookings') }}</a>
            </div>
        </x-card>
    </div>
</x-page>
