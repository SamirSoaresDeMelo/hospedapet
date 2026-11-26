<x-page :title="$name" width="max-w-xl">
    <x-card class="items-center text-center">
        @if ($photoUrl)
            <img src="{{ $photoUrl }}" alt="{{ __('account.photo_of', ['name' => $name]) }}" class="size-32 rounded-full object-cover">
        @else
            <img src="{{ asset('images/placeholders/avatar-host.svg') }}" alt="{{ __('account.no_photo') }}" class="size-32">
        @endif

        @if ($city || $neighborhood)
            <p class="text-lg">{{ collect([$neighborhood, $city])->filter()->join(', ') }}</p>
        @endif

        {{-- Reputation comes from reviews, which do not exist yet: a profile without them shows "Novo". --}}
        <p class="text-neutral-600">{{ __('account.reputation') }}: <strong>{{ __('listings.new') }}</strong></p>
    </x-card>
</x-page>
