@props(['variant' => 'primary'])

@php
$variantClasses = match ($variant) {
    'secondary' => 'h-[53px] bg-secondary px-6 py-4 text-neutral-0 hover:bg-secondary/90',
    'tertiary' => 'h-[55px] border border-ink px-6 py-4 text-ink hover:bg-ink/5',
    default => 'h-[47px] bg-primary py-3.5 text-neutral-0 hover:bg-primary/90',
};
@endphp

<button {{ $attributes->merge(['type' => 'button', 'class' => "inline-flex items-center justify-center whitespace-nowrap rounded-lg font-body text-lg font-semibold transition leading-[normal] focus:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 {$variantClasses}"]) }}>
    {{ $slot }}
</button>
