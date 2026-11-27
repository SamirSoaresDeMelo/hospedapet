<x-page :title="__('bookings.confirm.'.$action.'.title')" width="max-w-xl">
    <x-flash />

    <x-card>
        <p class="text-sm font-semibold text-neutral-600">{{ __('bookings.acting_as.'.$booking->roleOf(auth()->user())) }}</p>
        <h2 class="text-xl font-semibold text-ink-surface">{{ __('bookings.number', ['number' => $booking->id]) }} · {{ $booking->listing->title }}</h2>
        <p>{{ $booking->starts_at->format('d/m/Y H:i') }} – {{ $booking->ends_at->format('d/m/Y H:i') }}</p>

        @include('bookings.partials.shares', ['price' => $booking->price_cents, 'refund' => $shares->refund, 'payout' => $shares->payout, 'fee' => $shares->fee])

        <p class="text-sm text-neutral-600">{{ __('bookings.confirm.'.$action.'.warning', ['hours' => config('hospedapet.full_refund_hours')]) }}</p>

        {{-- One click only: the button is disabled while the request is sent. --}}
        <form method="POST" action="{{ $url }}" class="flex flex-col gap-4" onsubmit="this.querySelector('[type=submit]').disabled = true">
            @csrf
            @if ($action === 'cancel')
                <x-field name="reason" :label="__('bookings.reason_optional')" maxlength="200" />
            @endif
            <div class="flex flex-wrap items-center justify-end gap-4">
                <a href="{{ route('bookings.show', $booking) }}" class="underline">{{ __('bookings.back') }}</a>
                <x-button type="submit" class="px-8">{{ __('bookings.confirm.'.$action.'.button') }}</x-button>
            </div>
        </form>
    </x-card>

    {{-- A copy restored by the back button is reloaded, so the server decides whether the action is still possible. --}}
    <script>
        window.addEventListener('pageshow', (event) => { if (event.persisted) location.reload(); });
    </script>
</x-page>
