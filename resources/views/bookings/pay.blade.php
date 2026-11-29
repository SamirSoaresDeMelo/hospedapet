<x-page :title="__('bookings.payment.title')" width="max-w-xl">
    <x-flash />

    <x-card>
        <h2 class="text-xl font-semibold text-ink-surface">{{ __('bookings.number', ['number' => $booking->id]) }} · {{ $booking->listing->title }}</h2>
        <p>{{ $booking->starts_at->format('d/m/Y H:i') }} – {{ $booking->ends_at->format('d/m/Y H:i') }}</p>
        <p>{{ __('bookings.pets') }}: {{ $booking->pets->pluck('name')->join(', ') }}</p>

        <dl class="flex flex-col gap-2">
            <div class="flex justify-between gap-4">
                <dt>{{ __('bookings.request.base') }}</dt>
                <dd class="whitespace-nowrap"><x-money :cents="$booking->base_amount_cents" /></dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt>{{ __('bookings.request.service_fee', ['percent' => $booking->service_fee_percent]) }}</dt>
                <dd class="whitespace-nowrap"><x-money :cents="$booking->price_cents - $booking->base_amount_cents" /></dd>
            </div>
            <div class="flex justify-between gap-4 border-t border-neutral-200 pt-2 text-lg font-semibold text-ink-surface">
                <dt>{{ __('bookings.request.total') }}</dt>
                <dd class="whitespace-nowrap"><x-money :cents="$booking->price_cents" /></dd>
            </div>
        </dl>

        <p class="text-sm text-neutral-600">{{ __('bookings.payment.warning') }}</p>
        <p class="text-sm font-medium text-primary">{{ __('bookings.payment.due', ['date' => $booking->payment_due_at?->min($booking->starts_at)->format('d/m/Y H:i') ?? $booking->starts_at->format('d/m/Y H:i')]) }}</p>

        {{-- One click only: the button is disabled while the request is sent. --}}
        <form method="POST" action="{{ route('bookings.pay', $booking) }}" class="flex flex-wrap items-center justify-end gap-4" onsubmit="this.querySelector('[type=submit]').disabled = true">
            @csrf
            <a href="{{ route('bookings.show', $booking) }}" class="underline">{{ __('bookings.back') }}</a>
            <x-button type="submit" class="px-8">{{ __('bookings.payment.button') }}</x-button>
        </form>
    </x-card>

    <script>
        window.addEventListener('pageshow', (event) => { if (event.persisted) location.reload(); });
    </script>
</x-page>
