<section class="flex w-full flex-col items-start gap-6">
    <div class="flex flex-col gap-1">
        <h2 class="text-2xl font-medium text-ink-surface leading-[normal]">{{ __('listings.pricing_title') }}</h2>
        <p class="text-base text-neutral-600 leading-[normal]">{{ __('listings.pricing_fee_note') }}</p>
    </div>

    <div class="w-full overflow-hidden rounded-xl bg-neutral-50 shadow-elevation-3 sm:max-w-[480px]">
        <table class="w-full text-left text-base text-ink sm:text-lg sm:leading-[normal] leading-[normal]">
            <thead class="text-sm font-medium text-neutral-600">
                <tr>
                    <th scope="col" class="px-3 pb-3 pt-5 first:pl-4 last:pr-4 sm:px-6 sm:first:pl-6 sm:last:pr-6">{{ __('listings.species_label') }}</th>
                    <th scope="col" class="px-3 pb-3 pt-5 first:pl-4 last:pr-4 sm:px-6 sm:first:pl-6 sm:last:pr-6">{{ __('listings.size_label') }}</th>
                    <th scope="col" class="px-3 pb-3 pt-5 first:pl-4 last:pr-4 sm:px-6 sm:first:pl-6 sm:last:pr-6 text-right">{{ __('listings.daily_rate_label') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($listing['daily_rates'] as $rate)
                    <tr class="border-t border-neutral-200">
                        <td class="px-3 py-4 first:pl-4 last:pr-4 sm:px-6 sm:first:pl-6 sm:last:pr-6">{{ __("listings.species.{$rate['species']}") }}</td>
                        <td class="px-3 py-4 first:pl-4 last:pr-4 sm:px-6 sm:first:pl-6 sm:last:pr-6">{{ __("listings.sizes.{$rate['size']}") }}</td>
                        <td class="whitespace-nowrap px-3 py-4 first:pl-4 last:pr-4 sm:px-6 sm:first:pl-6 sm:last:pr-6 text-right font-medium text-ink-surface">
                            <x-money :cents="$rate['price_cents']" />
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
