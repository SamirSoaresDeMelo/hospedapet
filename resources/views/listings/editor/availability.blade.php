{{-- Step "Disponibilidade" (RF-10): periods the listing takes no pets. Expects $listing. --}}
@php
    // Periods already over no longer affect anything, so only the current and future ones are listed.
    $periods = $listing->unavailablePeriods->where('ends_at', '>', now())->sortBy('starts_at');
@endphp

<div class="flex flex-col gap-6">
    <x-card>
        <div>
            <h2 class="text-xl font-semibold text-ink-surface">{{ __('listings.unavailability.title') }}</h2>
            <p class="text-sm text-neutral-600">{{ __('listings.unavailability.hint') }}</p>
        </div>

        <x-ajax-form :action="route('listings.unavailable-periods.store', $listing)" class="flex flex-col gap-4">
            <p data-error-for="*" class="text-sm text-red-700 empty:hidden"></p>
            <x-date-range-field start="starts_at" end="ends_at" :label="__('listings.editor.unavailable_dates')" />
            <div class="flex justify-end">
                <x-button type="submit" class="px-8" x-bind:disabled="sending">{{ __('listings.unavailability.add') }}</x-button>
            </div>
        </x-ajax-form>
    </x-card>

    <x-card>
        <h2 class="text-lg font-semibold text-ink-surface">{{ __('listings.editor.blocked_periods') }}</h2>

        @if ($periods->isEmpty())
            <p class="text-neutral-600">{{ __('listings.unavailability.none') }}</p>
        @else
            <ul class="flex flex-col divide-y divide-neutral-200">
                @foreach ($periods as $period)
                    @php
                        $start = $period->starts_at->format('d/m/Y H:i');
                        $end = $period->ends_at->format('d/m/Y H:i');
                    @endphp
                    <li class="flex animate-fade-in-up flex-wrap items-center justify-between gap-2 py-3">
                        <span class="flex items-center gap-3 text-ink">
                            <svg class="size-5 text-neutral-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M3 10h18M8 3v4M16 3v4" stroke-linecap="round" /></svg>
                            {{ __('listings.unavailability.period', ['start' => $start, 'end' => $end]) }}
                        </span>
                        <x-ajax-form :action="route('listings.unavailable-periods.destroy', [$listing, $period])" method="DELETE"
                                     :confirm="__('listings.editor.free_period_confirm', ['start' => $start, 'end' => $end])" :confirm-label="__('listings.unavailability.remove')">
                            <button type="submit" class="text-sm font-semibold text-primary underline" aria-label="{{ __('listings.unavailability.remove_label', ['start' => $start, 'end' => $end]) }}">{{ __('listings.unavailability.remove') }}</button>
                        </x-ajax-form>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>
