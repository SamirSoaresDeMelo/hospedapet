@php
    $stateOptions = collect(\App\Enums\BrazilianState::cases())->mapWithKeys(fn ($case) => [$case->value => $case->value])->all();
@endphp

<x-page :title="__($listing->exists ? 'listings.manage.edit' : 'listings.manage.new')" width="max-w-2xl">
    @if (session('success'))
        <p role="status" class="rounded-lg border border-secondary bg-neutral-0 px-4 py-3 text-secondary">{{ session('success') }}</p>
    @endif

    <x-card>
        <form method="POST" action="{{ $listing->exists ? route('listings.update', $listing) : route('listings.store') }}" class="flex flex-col gap-4">
            @csrf
            @if ($listing->exists)
                @method('PUT')
            @endif

            <x-field name="title" :label="__('listings.manage.title_field')" :value="$listing->title" maxlength="100" required />
            <x-field name="description" type="textarea" :label="__('listings.manage.description')" :value="$listing->description" maxlength="2000" required />

            <fieldset class="flex flex-col gap-4">
                <legend class="text-lg font-semibold text-ink-surface">{{ __('listings.manage.address') }}</legend>
                {{-- RN-22: the public pages show only the neighborhood and the city. --}}
                <p class="text-sm text-neutral-600">{{ __('listings.manage.address_note') }}</p>

                <div class="grid gap-4 sm:grid-cols-3">
                    {{-- Shown as 39400-000; SaveListingRequest keeps only the digits. --}}
                    <x-field
                        name="zip_code"
                        :label="__('listings.manage.zip_code')"
                        :value="$listing->zip_code"
                        :placeholder="__('listings.manage.zip_code_placeholder')"
                        inputmode="numeric"
                        maxlength="9"
                        autocomplete="postal-code"
                        required
                        x-data="{ mask: (text) => text.replace(/\D/g, '').slice(0, 8).replace(/^(\d{5})(\d)/, '$1-$2') }"
                        x-init="$el.value = mask($el.value)"
                        x-on:input="$el.value = mask($el.value)"
                    />
                    <div class="sm:col-span-2">
                        <x-field name="street" :label="__('listings.manage.street')" :value="$listing->street" maxlength="120" autocomplete="address-line1" required />
                    </div>
                    <x-field name="street_number" :label="__('listings.manage.street_number')" :value="$listing->street_number" maxlength="10" required />
                    <x-field name="neighborhood" :label="__('listings.manage.neighborhood')" :value="$listing->neighborhood" maxlength="60" autocomplete="address-level3" required />
                    <x-field name="city" :label="__('listings.manage.city')" :value="$listing->city" maxlength="60" autocomplete="address-level2" required />
                    <x-field name="state" :label="__('listings.manage.state')" :value="$listing->state" :options="$stateOptions" :placeholder="__('listings.manage.choose')" required />
                </div>
            </fieldset>

            <x-field name="capacity" type="number" :label="__('listings.manage.capacity_field')" :value="$listing->capacity ?? 1" min="1" :max="config('hospedapet.max_capacity')" required />

            <div class="flex items-center justify-end gap-4">
                <a href="{{ route('listings.index') }}" class="underline">{{ __('listings.manage.back') }}</a>
                <x-button type="submit" class="px-8">{{ __('listings.manage.save') }}</x-button>
            </div>
        </form>
    </x-card>

    @if ($listing->exists)
        @include('listings.partials.photo-manager')
        @include('listings.partials.rate-manager')
        @include('listings.partials.food-manager')
        @include('listings.partials.unavailability-manager')
        @include('listings.partials.status-actions')
    @endif
</x-page>
