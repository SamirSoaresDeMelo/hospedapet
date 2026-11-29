<x-page :title="$name" width="max-w-xl">
    <x-card class="items-center text-center">
        @if ($photoUrl)
            <img src="{{ $photoUrl }}" alt="{{ __('account.photo_of', ['name' => $name]) }}" class="size-32 rounded-full object-cover">
        @else
            <img src="{{ asset('images/placeholders/avatar-56.svg') }}" alt="{{ __('account.no_photo') }}" class="size-32">
        @endif

        @if ($city || $neighborhood)
            <p class="text-lg">{{ collect([$neighborhood, $city])->filter()->join(', ') }}</p>
        @endif

        {{-- RF-28: as a host; a profile without reviews shows "Novo". --}}
        <p class="text-neutral-600">
            {{ __('account.reputation') }}: <strong>★ {{ $reputation->label() }}</strong>
            @if ($reputation->count > 0)
                · {{ __('listings.reviews_count', ['count' => $reputation->count]) }}
            @endif
        </p>
    </x-card>
</x-page>
