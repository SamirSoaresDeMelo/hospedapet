@props(['status'])

@php
    use App\Enums\ListingStatus;

    $classes = match ($status) {
        ListingStatus::Draft => 'border border-neutral-300 bg-neutral-0 text-ink',
        ListingStatus::Published => 'bg-secondary text-neutral-0',
        ListingStatus::Paused => 'bg-honey-light text-ink',
        ListingStatus::Archived => 'border border-neutral-500 bg-neutral-50 text-ink',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold leading-[normal] {$classes}"]) }}>
    {{ __("listings.statuses.{$status->value}") }}
</span>
