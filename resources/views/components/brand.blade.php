{{-- The HospedaPet logo with its name beside it, centered on it. On a dark background with dark. --}}
@props(['dark' => false])

<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'flex shrink-0 items-center gap-2.5']) }} aria-label="{{ __('layout.home') }}">
    <img src="{{ asset('images/brand/logo.png') }}" alt="" class="size-[52px] rounded-lg object-cover">
    <span @class(['flex w-20 flex-col font-display text-xl font-bold leading-[19px]', 'text-ink' => ! $dark, 'text-primary-light' => $dark])>
        <span>{{ __('layout.brand_first_line') }}</span>
        <span>{{ __('layout.brand_second_line') }}</span>
    </span>
</a>
