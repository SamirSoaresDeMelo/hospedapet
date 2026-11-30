{{-- Step "Endereço" (RF-07). Only the neighborhood and the city are public (RN-22). Expects $listing. --}}
@php
    $states = collect(\App\Enums\BrazilianState::cases())->mapWithKeys(fn ($case) => [$case->value => $case->value])->all();
    $zip = $listing->zip_code ? substr($listing->zip_code, 0, 5).'-'.substr($listing->zip_code, 5) : null;
@endphp

<x-card>
    <div>
        <h2 class="text-xl font-semibold text-ink-surface">{{ __('listings.manage.address') }}</h2>
        <p class="text-sm text-neutral-600">{{ __('listings.manage.address_note') }}</p>
    </div>

    <x-ajax-form :action="route('listings.address.update', $listing)" method="PUT" class="flex flex-col gap-4">
        <p data-error-for="*" class="text-sm text-red-700 empty:hidden"></p>
        <div class="grid gap-4 sm:grid-cols-3">
            <x-field name="zip_code" :label="__('listings.manage.zip_code')" :value="$zip" :placeholder="__('listings.manage.zip_code_placeholder')"
                     inputmode="numeric" maxlength="9" autocomplete="postal-code" required
                     x-data="{ mask: (text) => text.replace(/\D/g, '').slice(0, 8).replace(/^(\d{5})(\d)/, '$1-$2') }"
                     x-on:input="$el.value = mask($el.value)" />
            <div class="sm:col-span-2">
                <x-field name="street" :label="__('listings.manage.street')" :value="$listing->street" :placeholder="__('listings.editor.street_placeholder')" maxlength="120" autocomplete="address-line1" required />
            </div>
            <x-field name="street_number" :label="__('listings.manage.street_number')" :value="$listing->street_number" :placeholder="__('listings.editor.number_placeholder')" maxlength="10" required />
            <div class="sm:col-span-2">
                <x-field name="neighborhood" :label="__('listings.manage.neighborhood')" :value="$listing->neighborhood" :placeholder="__('auth.screens.neighborhood_placeholder')" maxlength="60" autocomplete="address-level3" required />
            </div>
            <div class="sm:col-span-2">
                <x-field name="city" :label="__('listings.manage.city')" :value="$listing->city" :placeholder="__('auth.screens.city_placeholder')" maxlength="60" autocomplete="address-level2" required />
            </div>
            <x-select-field name="state" :label="__('listings.manage.state')" :value="$listing->state" :options="$states" :placeholder="__('listings.manage.choose')" />
        </div>
        <div class="flex justify-end">
            <x-button type="submit" class="px-8" x-bind:disabled="sending">{{ __('listings.editor.save') }}</x-button>
        </div>
    </x-ajax-form>
</x-card>
