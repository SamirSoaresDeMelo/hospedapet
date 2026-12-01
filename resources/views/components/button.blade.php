{{-- A button, or a link that looks like one when it has an $href. --}}
@props(['variant' => 'primary', 'href' => null])

@php
// Every variant has the same height, so buttons side by side always match. The focus ring is
// drawn inside, so a focused button does not look bigger than its neighbors.
$variantClasses = match ($variant) {
    'secondary' => 'bg-secondary px-6 text-neutral-0 hover:bg-secondary/90',
    'tertiary' => 'border border-ink px-6 text-ink hover:bg-ink/5',
    'danger' => 'bg-red-700 px-6 text-neutral-0 hover:bg-red-800',
    default => 'bg-primary text-neutral-0 hover:bg-primary/90',
};
@endphp

@php
$classes = "inline-flex h-[47px] items-center justify-center whitespace-nowrap rounded-lg font-body text-lg font-semibold transition leading-[normal] focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink/60 disabled:cursor-not-allowed disabled:opacity-50 {$variantClasses}";
@endphp

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
