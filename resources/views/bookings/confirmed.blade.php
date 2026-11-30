@php
    $listing = $booking->listing;
    $cover = $listing->photos->first();
    $hostPhoto = $booking->host->photoUrl();
@endphp

<x-site-layout :title="__('bookings.confirmed.title')">
    <div class="mx-auto flex w-full max-w-[1240px] flex-col gap-10 px-4 py-10 sm:px-10">
        <h1 class="font-display text-4xl font-bold text-ink-surface sm:text-5xl">{{ __('bookings.confirmed.title') }}</h1>

        <div class="grid gap-10 lg:grid-cols-[740px_1fr] lg:items-start">
            <article class="overflow-hidden rounded-xl bg-neutral-50 shadow-elevation-3">
                <div class="aspect-[740/368] bg-neutral-600">
                    @if ($cover)
                        <img src="{{ $cover->url() }}" alt="" class="size-full object-cover">
                    @endif
                </div>
                <div class="flex items-center justify-between gap-4 px-6 py-4">
                    <div class="min-w-0">
                        <h2 class="break-words text-2xl font-semibold text-ink-surface">{{ $listing->title }}</h2>
                        <p class="text-ink">{{ __('listings.hosted_by', ['name' => $booking->host->name]) }}</p>
                    </div>
                    <img src="{{ $hostPhoto ?? asset('images/placeholders/avatar-56.svg') }}" alt="" class="size-16 shrink-0 rounded-full object-cover">
                </div>
            </article>

            <dl class="flex flex-col divide-y divide-neutral-300 text-ink">
                <div class="flex flex-col gap-3 pb-5">
                    <dt class="font-semibold text-ink-surface">{{ __('bookings.address') }}</dt>
                    <dd>
                        {{ $listing->street }}, {{ $listing->street_number }} – {{ $listing->neighborhood }}<br>
                        {{ $listing->city }}, {{ $listing->state }}
                    </dd>
                </div>

                <div class="grid grid-cols-2 gap-4 py-5">
                    <div class="flex flex-col gap-3">
                        <dt class="font-semibold text-ink-surface">{{ __('bookings.confirmed.check_in') }}</dt>
                        <dd>{{ $booking->starts_at->format('H:i') }}<br>{{ $booking->starts_at->format('d/m/Y') }}</dd>
                    </div>
                    <div class="flex flex-col gap-3">
                        <dt class="font-semibold text-ink-surface">{{ __('bookings.confirmed.check_out') }}</dt>
                        <dd>{{ __('bookings.confirmed.until', ['time' => $booking->ends_at->format('H:i')]) }}<br>{{ $booking->ends_at->format('d/m/Y') }}</dd>
                    </div>
                </div>

                <div class="flex flex-col gap-3 py-5">
                    <dt class="font-semibold text-ink-surface">{{ __('bookings.pets') }}</dt>
                    <dd>{{ $booking->pets->pluck('name')->join(', ') }}</dd>
                </div>

                <div class="flex items-center justify-between gap-4 py-5">
                    <dt class="font-semibold text-ink-surface">{{ __('bookings.confirmed.code') }}</dt>
                    <dd class="font-medium">{{ __('bookings.number', ['number' => $booking->id]) }}</dd>
                </div>

                <div class="flex items-center justify-between gap-4 py-5">
                    <div class="flex flex-col gap-3">
                        <dt class="font-semibold text-ink-surface">{{ __('bookings.request.total') }}</dt>
                        <dd><x-money :cents="$booking->price_cents" /></dd>
                    </div>
                    <a href="{{ route('bookings.show', $booking) }}" class="font-medium text-primary">{{ __('bookings.confirmed.details') }}</a>
                </div>

                <div class="flex flex-col gap-4 pt-5">
                    @if ($booking->canBeCancelled())
                        <a href="{{ route('bookings.cancel.confirm', $booking) }}" class="inline-flex h-[47px] items-center justify-center rounded-lg border border-ink px-6 font-body text-lg font-semibold text-ink hover:bg-ink/5">{{ __('bookings.cancel') }}</a>
                    @endif
                    <a href="{{ route('bookings.index') }}" class="inline-flex h-[47px] items-center justify-center rounded-lg bg-secondary px-6 font-body text-lg font-semibold text-neutral-0 hover:bg-secondary/90">{{ __('bookings.confirmed.continue') }}</a>
                </div>
            </dl>
        </div>
    </div>
</x-site-layout>
