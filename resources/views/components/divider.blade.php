@props(['variant' => 'default'])

@php
$image = match ($variant) {
    'light' => 'images/icons/divider-light.svg',
    'primary' => 'images/icons/divider-primary.svg',
    default => 'images/icons/divider.svg',
};
@endphp

<img src="{{ asset($image) }}" alt="" {{ $attributes->merge(['class' => 'block h-px w-full']) }}>
