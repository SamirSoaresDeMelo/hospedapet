{{--
    An amount typed in reais (80,00), with the price the pet owner sees, service fee included
    (resources/js/money-field.js). The error is shown under it, keyed like the request field.
--}}
@props(['name', 'label', 'cents' => null, 'placeholder' => null, 'errorKey' => null])

@php
    use App\Support\Money;

    $id = $attributes->get('id', str_replace(['[', ']'], ['_', ''], $name));
    $typed = $cents === null ? '' : number_format($cents / 100, 2, ',', '.');
@endphp

<div class="flex min-w-0 flex-col gap-1" x-data="moneyField(@js($typed), {{ config('hospedapet.service_fee_percent') }})">
    <label for="{{ $id }}" class="text-sm font-medium text-ink-surface">{{ $label }}</label>
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-neutral-600">R$</span>
        <input id="{{ $id }}" type="text" name="{{ $name }}" x-model="value" value="{{ $typed }}" inputmode="decimal" maxlength="12" placeholder="{{ $placeholder }}"
               class="w-full rounded-lg border-neutral-300 bg-neutral-0 pl-10 text-ink focus:border-primary focus:ring-primary"
               x-on:input="$el.value = $el.value.replace(/[^\d.,]/g, '')">
    </div>
    <p class="text-xs text-neutral-600" x-show="priceWithFee" x-transition.opacity @if ($cents === null) style="display: none" @endif>
        {{ __('listings.rate_manager.owner_sees') }} <strong x-text="priceWithFee">@if ($cents !== null)<x-money :cents="Money::withServiceFee($cents)" />@endif</strong>
    </p>
    <p data-error-for="{{ $errorKey ?? str_replace(['[', ']'], ['.', ''], $name) }}" class="text-sm text-red-700 empty:hidden"></p>
</div>
