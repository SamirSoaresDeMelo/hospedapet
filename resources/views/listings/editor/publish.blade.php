{{-- Step "Publicação" (RF-11): what is missing, a summary and the status actions. Expects $listing and $checklist. --}}
@php
    use App\Enums\ListingStatus;
    use App\Enums\PetSize;
    use App\Support\Money;

    $status = $listing->status;
    $percent = $checklist->percent();
    $steps = ['data' => 'data', 'photos' => 'data', 'address' => 'address', 'pets' => 'pets', 'prices' => 'pricing'];
    $rates = $listing->rates->sortBy(fn ($rate) => $rate->species->value.array_search($rate->size, PetSize::cases(), true));
    $futurePeriods = $listing->unavailablePeriods->where('ends_at', '>', now())->count();
@endphp

<div class="flex flex-col gap-6">
    @unless ($status === ListingStatus::Published)
        <x-card>
            <div class="flex items-baseline justify-between gap-4">
                <h2 class="text-xl font-semibold text-ink-surface">{{ __('listings.checklist.title') }}</h2>
                <span class="font-display text-2xl font-bold text-ink-surface">{{ $percent }}%</span>
            </div>
            <div class="h-3 overflow-hidden rounded-full bg-neutral-200" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                <div class="h-full rounded-full bg-secondary transition-all duration-700 ease-out" x-data="{ width: 0 }" x-init="$nextTick(() => width = {{ $percent }})" :style="`width: ${width}%`"></div>
            </div>
            <ul class="flex flex-col gap-2">
                @foreach ($checklist->items as $item => $done)
                    <li class="flex items-center justify-between gap-3">
                        <span class="flex items-center gap-3">
                            <span @class(['flex size-6 items-center justify-center rounded-full', 'bg-secondary text-neutral-0' => $done, 'bg-neutral-200 text-neutral-600' => ! $done])>
                                @if ($done)
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 5 5 9-10" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                @else
                                    <span class="size-1.5 rounded-full bg-neutral-500"></span>
                                @endif
                            </span>
                            <span @class(['text-ink', 'line-through decoration-neutral-400' => $done])>{{ __("listings.checklist.items.{$item}") }}</span>
                        </span>
                        @unless ($done)
                            <button type="button" x-on:click="$dispatch('open-section', @js($steps[$item]))" class="text-sm font-semibold text-primary underline">{{ __('listings.checklist.go') }}</button>
                        @endunless
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endunless

    <x-card>
        <h2 class="text-xl font-semibold text-ink-surface">{{ __('listings.checklist.summary') }}</h2>
        <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[10rem_1fr]">
            <dt class="font-semibold text-ink-surface">{{ __('listings.manage.title_field') }}</dt>
            <dd class="break-words text-ink">{{ $listing->title }}</dd>

            <dt class="font-semibold text-ink-surface">{{ __('listings.photo_manager.title') }}</dt>
            <dd class="text-ink">{{ trans_choice('listings.manage.photo_count', $listing->photos->count()) }}</dd>

            <dt class="font-semibold text-ink-surface">{{ __('listings.manage.address') }}</dt>
            <dd class="text-ink">
                @if ($checklist->items['address'])
                    {{ $listing->street }}, {{ $listing->street_number }} – {{ $listing->neighborhood }}, {{ $listing->city }}/{{ $listing->state }}
                @else
                    <span class="text-neutral-600">{{ __('listings.checklist.not_set') }}</span>
                @endif
            </dd>

            <dt class="font-semibold text-ink-surface">{{ __('listings.editor.capacity_title') }}</dt>
            <dd class="text-ink">{{ trans_choice('listings.manage.capacity', $listing->capacity) }}</dd>

            <dt class="font-semibold text-ink-surface">{{ __('listings.pets.title') }}</dt>
            <dd class="flex flex-col gap-1 text-ink">
                @forelse ($rates as $rate)
                    <span>
                        {{ $rate->species->label() }} · {{ $rate->size->label() }}:
                        @if ($rate->isPriced())
                            <x-money :cents="$rate->daily_rate_cents" class="font-semibold" />
                            <span class="text-neutral-600">({{ __('listings.rate_manager.owner_sees') }} <x-money :cents="Money::withServiceFee($rate->daily_rate_cents)" />)</span>
                        @else
                            <span class="text-primary">{{ __('listings.pets.unpriced') }}</span>
                        @endif
                    </span>
                @empty
                    <span class="text-neutral-600">{{ __('listings.checklist.not_set') }}</span>
                @endforelse
            </dd>

            <dt class="font-semibold text-ink-surface">{{ __('listings.food_manager.title') }}</dt>
            <dd class="text-ink">
                @forelse ($listing->rates->filter(fn ($rate) => $rate->offersFood()) as $rate)
                    <span class="block">{{ $rate->species->label() }} {{ mb_strtolower($rate->size->label()) }}: {{ $rate->food_description }} · <x-money :cents="$rate->food_daily_price_cents" /> {{ __('listings.pricing.per_pet_day') }}</span>
                @empty
                    <span class="text-neutral-600">{{ __('listings.food_not_offered') }}</span>
                @endforelse
            </dd>

            <dt class="font-semibold text-ink-surface">{{ __('listings.editor.sections.availability') }}</dt>
            <dd class="text-ink">{{ trans_choice('listings.checklist.periods', $futurePeriods) }}</dd>
        </dl>
    </x-card>

    {{-- RF-11: publish when complete; once published, pause or archive. --}}
    <x-card>
        <div>
            <h2 class="text-xl font-semibold text-ink-surface">{{ __('listings.status_actions.title') }}</h2>
            <p class="text-sm text-neutral-600">{{ __("listings.status_actions.explain_{$status->value}") }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if ($status->canTransitionTo(ListingStatus::Published))
                <x-ajax-form :action="route('listings.publish', $listing)">
                    <x-button type="submit" class="px-8" :disabled="! $checklist->isComplete()">{{ __($status === ListingStatus::Paused ? 'listings.status_actions.resume' : 'listings.status_actions.publish') }}</x-button>
                </x-ajax-form>
            @endif
            @if ($status->canTransitionTo(ListingStatus::Paused))
                <x-ajax-form :action="route('listings.pause', $listing)" :confirm="__('listings.status_actions.confirm_pause')" :confirm-label="__('listings.status_actions.confirm_pause_button')">
                    <x-button type="submit" variant="secondary" class="px-8">{{ __('listings.status_actions.pause') }}</x-button>
                </x-ajax-form>
            @endif
            @if ($status->canTransitionTo(ListingStatus::Archived))
                <x-ajax-form :action="route('listings.archive', $listing)" :confirm="__('listings.status_actions.confirm_archive')" :confirm-label="__('listings.status_actions.confirm_archive_button')" danger>
                    <x-button type="submit" variant="tertiary" class="px-8">{{ __('listings.status_actions.archive') }}</x-button>
                </x-ajax-form>
            @endif
        </div>

        @unless ($checklist->isComplete() || $status !== ListingStatus::Draft)
            <p class="text-sm text-neutral-600">{{ __('listings.checklist.complete_to_publish') }}</p>
        @endunless
    </x-card>
</div>
