<x-page :title="__('bookings.title')">
    <x-flash />

    @forelse ($bookings as $booking)
        @php $isHost = $booking->isHost(auth()->user()); @endphp
        <a href="{{ route('bookings.show', $booking) }}">
            <x-card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="break-words text-lg font-semibold text-ink-surface">{{ __('bookings.number', ['number' => $booking->id]) }} · {{ $booking->listing->title }}</p>
                        <p class="text-sm text-neutral-600">{{ $booking->starts_at->format('d/m/Y H:i') }} – {{ $booking->ends_at->format('d/m/Y H:i') }}</p>
                        <p class="text-sm text-neutral-600">{{ __($isHost ? 'bookings.you_host' : 'bookings.you_pet_owner', ['name' => ($isHost ? $booking->petOwner : $booking->host)->name]) }}</p>
                        @if ($booking->hasPendingInterruption())
                            <p class="text-sm font-semibold text-primary">{{ __('bookings.pending_interruption') }}</p>
                        @endif
                    </div>
                    <span class="rounded-full border border-ink px-3 py-1 text-sm font-semibold">{{ $booking->status->label() }}</span>
                </div>
            </x-card>
        </a>
    @empty
        <p>{{ __('bookings.none') }}</p>
    @endforelse

    {{ $bookings->links() }}
</x-page>
