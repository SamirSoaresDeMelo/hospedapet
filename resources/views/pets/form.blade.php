@php
    $speciesOptions = collect(\App\Enums\PetSpecies::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all();
    $sizeOptions = collect(\App\Enums\PetSize::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all();
@endphp

<x-page :title="__($pet->exists ? 'pets.edit' : 'pets.new')" width="max-w-xl">
    <x-card>
        <form method="POST" action="{{ $pet->exists ? route('pets.update', $pet) : route('pets.store') }}" enctype="multipart/form-data" class="flex flex-col gap-4">
            @csrf
            @if ($pet->exists)
                @method('PUT')
            @endif

            <x-field name="name" :label="__('pets.name')" :value="$pet->name" maxlength="60" required />
            <x-field name="species" :label="__('pets.species')" :value="$pet->species?->value" :options="$speciesOptions" :placeholder="__('pets.choose')" required />
            <x-field name="size" :label="__('pets.size')" :value="$pet->size?->value" :options="$sizeOptions" :placeholder="__('pets.choose')" required />
            <x-field name="breed" :label="__('pets.breed')" :value="$pet->breed" maxlength="60" />
            <x-field name="age_years" type="number" :label="__('pets.age_years')" :value="$pet->age_years" min="0" max="60" />
            <x-field name="special_needs" type="textarea" :label="__('pets.special_needs')" :value="$pet->special_needs" maxlength="500" />

            @if ($pet->photoUrl())
                <img src="{{ $pet->photoUrl() }}" alt="{{ __('pets.photo_of', ['name' => $pet->name]) }}" class="size-24 rounded-full object-cover">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="remove_photo" value="1" class="rounded border-neutral-300 text-primary focus:ring-primary">
                    {{ __('pets.remove_photo') }}
                </label>
            @endif

            <x-field name="photo" type="file" :label="__('pets.photo', ['size' => intdiv(config('hospedapet.photo_max_kilobytes'), 1024)])" accept="image/jpeg,image/png,image/webp" />

            <div class="flex items-center justify-end gap-4">
                <a href="{{ route('pets.index') }}" class="underline">{{ __('pets.back') }}</a>
                <x-button type="submit" class="px-8">{{ __('pets.save') }}</x-button>
            </div>
        </form>
    </x-card>
</x-page>
