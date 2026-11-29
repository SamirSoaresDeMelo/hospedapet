@php
    // Periods already over no longer affect anything, so only the current and future ones are listed.
    $periods = $listing->unavailablePeriods()->where('ends_at', '>', now())->orderBy('starts_at')->get();
@endphp

<x-card>
    <section class="flex flex-col gap-4" aria-labelledby="unavailability-title">
        <div>
            <h2 id="unavailability-title" class="text-lg font-semibold text-ink-surface">{{ __('listings.unavailability.title') }}</h2>
            <p class="text-sm text-neutral-600">{{ __('listings.unavailability.hint') }}</p>
        </div>

        @if ($periods->isEmpty())
            <p class="text-ink">{{ __('listings.unavailability.none') }}</p>
        @else
            <ul class="flex flex-col divide-y divide-neutral-200">
                @foreach ($periods as $period)
                    @php
                        $start = $period->starts_at->format('d/m/Y H:i');
                        $end = $period->ends_at->format('d/m/Y H:i');
                    @endphp
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span class="text-ink">{{ __('listings.unavailability.period', ['start' => $start, 'end' => $end]) }}</span>
                        <form method="POST" action="{{ route('listings.unavailable-periods.destroy', [$listing, $period]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-medium text-primary underline" aria-label="{{ __('listings.unavailability.remove_label', ['start' => $start, 'end' => $end]) }}">
                                {{ __('listings.unavailability.remove') }}
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('listings.unavailable-periods.store', $listing) }}" class="flex flex-col gap-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <x-date-time-field name="starts_at" :label="__('listings.unavailability.starts_at')" />
                <x-date-time-field name="ends_at" :label="__('listings.unavailability.ends_at')" />
            </div>
            <div class="flex justify-end">
                <x-button type="submit" variant="tertiary" class="px-8">{{ __('listings.unavailability.add') }}</x-button>
            </div>
        </form>
    </section>
</x-card>
