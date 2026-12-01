{{-- RF-14, RN-06 and RN-07: the amounts of the request, from BookingRequestController::summary(). Expects $summary. --}}
<dl class="flex flex-col gap-2 text-ink">
    @foreach ($summary['lines'] as $line)
        <div class="flex justify-between gap-4">
            <dt>{{ $line['name'] }}: <x-money :cents="$line['daily_rate_cents']" /> × {{ trans_choice('bookings.request.nights', $summary['nights']) }}</dt>
            <dd class="whitespace-nowrap"><x-money :cents="$line['rates_cents']" /></dd>
        </div>
        @if ($line['food_cents'] > 0)
            <div class="flex justify-between gap-4 text-sm">
                <dt>{{ __('bookings.request.food_of', ['name' => $line['name']]) }}</dt>
                <dd class="whitespace-nowrap"><x-money :cents="$line['food_cents']" /></dd>
            </div>
        @endif
    @endforeach
    <div class="flex justify-between gap-4 border-t border-neutral-200 pt-2">
        <dt>{{ __('bookings.request.base') }}</dt>
        <dd class="whitespace-nowrap"><x-money :cents="$summary['base_cents']" /></dd>
    </div>
    <div class="flex justify-between gap-4">
        <dt>{{ __('bookings.request.service_fee', ['percent' => $summary['fee_percent']]) }}</dt>
        <dd class="whitespace-nowrap"><x-money :cents="$summary['fee_cents']" /></dd>
    </div>
    <div class="flex justify-between gap-4 border-t border-neutral-200 pt-2 text-lg font-semibold text-ink-surface">
        <dt>{{ __('bookings.request.total') }}</dt>
        <dd class="whitespace-nowrap"><x-money :cents="$summary['price_cents']" /></dd>
    </div>
</dl>
