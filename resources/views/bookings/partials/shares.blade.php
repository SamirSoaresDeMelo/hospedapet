{{-- Expects $price, $refund, $payout and $fee in cents. --}}
<dl class="flex flex-col gap-1">
    <div class="flex justify-between gap-4"><dt>{{ __('bookings.price') }}</dt><dd><x-money :cents="$price" /></dd></div>
    <div class="flex justify-between gap-4 border-t border-neutral-200 pt-2 font-semibold"><dt>{{ __('bookings.refund') }}</dt><dd><x-money :cents="$refund" /></dd></div>
    <div class="flex justify-between gap-4"><dt>{{ __('bookings.payout') }}</dt><dd><x-money :cents="$payout" /></dd></div>
    <div class="flex justify-between gap-4"><dt>{{ __('bookings.fee') }}</dt><dd><x-money :cents="$fee" /></dd></div>
</dl>
