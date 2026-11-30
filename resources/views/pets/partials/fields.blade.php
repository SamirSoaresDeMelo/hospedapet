{{-- The fields of a pet (RF-06), in the modal of the pets page and in the edit page. Expects $pet. --}}
@php
    $speciesOptions = collect(\App\Enums\PetSpecies::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all();
    $sizeOptions = collect(\App\Enums\PetSize::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all();
@endphp

<x-field name="name" :label="__('pets.name')" :value="$pet->name" :placeholder="__('pets.placeholders.name')" maxlength="60" required />

<div class="grid gap-4 sm:grid-cols-2">
    <x-select-field name="species" :label="__('pets.species')" :value="$pet->species?->value" :options="$speciesOptions" :placeholder="__('pets.choose')" />
    <x-select-field name="size" :label="__('pets.size')" :value="$pet->size?->value" :options="$sizeOptions" :placeholder="__('pets.choose')" />
</div>

<div class="grid gap-4 sm:grid-cols-[1fr_10rem]">
    <x-field name="breed" :label="__('pets.breed')" :value="$pet->breed" :placeholder="__('pets.placeholders.breed')" maxlength="60" />
    <x-field name="age_years" type="number" :label="__('pets.age_years')" :value="$pet->age_years" :placeholder="__('pets.placeholders.age_years')" min="0" max="60" />
</div>

<x-field name="special_needs" type="textarea" :label="__('pets.special_needs')" :value="$pet->special_needs" :placeholder="__('pets.placeholders.special_needs')" maxlength="500" rows="3" />

<x-photo-field name="photo" :label="__('pets.photo_label')" :current="$pet->photoUrl()" :remove-name="$pet->exists ? 'remove_photo' : null" />
