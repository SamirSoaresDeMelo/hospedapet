{{-- Step "Vagas e pets": how many pets at the same time (RN-03) and the kinds accepted (RF-08). Expects $listing. --}}
@php
    use App\Enums\PetSize;
    use App\Enums\PetSpecies;

    $species = collect(PetSpecies::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all();
    $sizes = collect(PetSize::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all();
    $maximum = config('hospedapet.max_capacity');
@endphp

<div class="flex flex-col gap-6">
    <x-card>
        <div>
            <h2 class="text-xl font-semibold text-ink-surface">{{ __('listings.editor.capacity_title') }}</h2>
            <p class="text-sm text-neutral-600">{{ __('listings.editor.capacity_hint') }}</p>
        </div>

        <x-ajax-form :action="route('listings.capacity.update', $listing)" method="PUT" class="flex flex-wrap items-center justify-between gap-4" x-data="{ count: {{ (int) $listing->capacity }} }">
            <div class="flex items-center gap-4">
                <button type="button" x-on:click="count = Math.max(1, count - 1)" :disabled="count <= 1" class="flex size-10 items-center justify-center rounded-full bg-neutral-200 text-xl text-ink transition-colors duration-150 hover:bg-neutral-300 disabled:opacity-40" aria-label="{{ __('listings.editor.less') }}">−</button>
                <span class="w-12 text-center font-display text-3xl font-bold text-ink-surface" x-text="count" aria-live="polite">{{ $listing->capacity }}</span>
                <button type="button" x-on:click="count = Math.min({{ $maximum }}, count + 1)" :disabled="count >= {{ $maximum }}" class="flex size-10 items-center justify-center rounded-full bg-neutral-200 text-xl text-ink transition-colors duration-150 hover:bg-neutral-300 disabled:opacity-40" aria-label="{{ __('listings.editor.more') }}">+</button>
                <input type="hidden" name="capacity" :value="count" value="{{ $listing->capacity }}">
                <span class="text-neutral-600" x-text="count === 1 ? @js(__('listings.editor.slot')) : @js(__('listings.editor.slots'))"></span>
            </div>
            <x-button type="submit" variant="tertiary" class="px-8" x-bind:disabled="sending">{{ __('listings.editor.save') }}</x-button>
            <p data-error-for="capacity" class="w-full text-sm text-red-700 empty:hidden"></p>
        </x-ajax-form>
    </x-card>

    <x-card>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-ink-surface">{{ __('listings.pets.title') }}</h2>
                <p class="text-sm text-neutral-600">{{ __('listings.pets.hint') }}</p>
            </div>
            <x-button class="px-5" x-on:click="$dispatch('open-dialog', 'add-pet-type')">+ {{ __('listings.pets.add') }}</x-button>
        </div>

        @if ($listing->rates->isEmpty())
            <p class="rounded-xl border border-dashed border-neutral-300 px-4 py-6 text-center text-neutral-600">{{ __('listings.pets.none') }}</p>
        @else
            <ul class="grid gap-3 sm:grid-cols-2">
                @foreach ($listing->rates->sortBy(fn ($rate) => array_search($rate->species, PetSpecies::cases(), true).array_search($rate->size, PetSize::cases(), true)) as $rate)
                    <li class="flex animate-fade-in-up items-center justify-between gap-3 rounded-xl border border-neutral-200 bg-neutral-0 px-4 py-3">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-full bg-primary-light text-primary" aria-hidden="true">
                                <svg class="size-5" viewBox="0 0 24 24" fill="currentColor"><circle cx="6" cy="10" r="2" /><circle cx="10" cy="6" r="2" /><circle cx="14" cy="6" r="2" /><circle cx="18" cy="10" r="2" /><path d="M12 11c-3 0-6 4.5-6 7a2 2 0 0 0 2 2c1.5 0 2.5-1 4-1s2.5 1 4 1a2 2 0 0 0 2-2c0-2.5-3-7-6-7z" /></svg>
                            </span>
                            <div>
                                <p class="font-semibold text-ink-surface">{{ $rate->species->label() }} · {{ $rate->size->label() }}</p>
                                <p @class(['text-xs', 'text-secondary' => $rate->isPriced(), 'text-primary' => ! $rate->isPriced()])>
                                    @if ($rate->isPriced())
                                        {{ __('listings.pets.priced') }} <x-money :cents="$rate->daily_rate_cents" />
                                    @else
                                        {{ __('listings.pets.unpriced') }}
                                    @endif
                                </p>
                            </div>
                        </div>
                        <x-ajax-form :action="route('listings.pet-types.destroy', [$listing, $rate])" method="DELETE"
                                     :confirm="__('listings.pets.remove_confirm', ['type' => $rate->species->label().' · '.mb_strtolower($rate->size->label())])" :confirm-label="__('listings.pets.remove')" danger>
                            <button type="submit" class="flex size-8 items-center justify-center rounded-full text-red-700 transition-colors duration-150 hover:bg-red-50" aria-label="{{ __('listings.pets.remove') }}">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                            </button>
                        </x-ajax-form>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    <x-dialog name="add-pet-type" :title="__('listings.pets.add')" class="max-w-md">
        <x-ajax-form :action="route('listings.pet-types.store', $listing)" dialog="add-pet-type" class="flex flex-col gap-4">
            <p class="text-sm text-neutral-600">{{ __('listings.pets.add_hint') }}</p>
            <x-select-field name="species" id="add_pet_species" :label="__('pets.species')" :options="$species" :placeholder="__('pets.choose')" fresh />
            <x-select-field name="size" id="add_pet_size" :label="__('pets.size')" :options="$sizes" :placeholder="__('pets.choose')" fresh />
            <div class="flex justify-end gap-3">
                <x-button variant="tertiary" x-on:click="open = false">{{ __('layout.confirm.cancel') }}</x-button>
                <x-button type="submit" class="px-6">{{ __('listings.pets.add_button') }}</x-button>
            </div>
        </x-ajax-form>
    </x-dialog>
</div>
