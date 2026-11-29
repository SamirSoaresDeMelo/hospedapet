<x-page :title="__('wallet.title')">
    <x-card>
        <p class="text-sm font-medium text-neutral-600">{{ __('wallet.balance') }}</p>
        <p class="font-display text-4xl font-bold text-ink-surface"><x-money :cents="$balanceCents" /></p>
        <p class="text-sm text-neutral-600">{{ __('wallet.simulated') }}</p>
    </x-card>

    @if ($held->isNotEmpty())
        <x-card>
            <h2 class="text-lg font-semibold text-ink-surface">{{ __('wallet.held_title') }}</h2>
            <p class="text-sm text-neutral-600">{{ __('wallet.held_hint') }}</p>
            <ul class="flex flex-col divide-y divide-neutral-200">
                @foreach ($held as $booking)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span>
                            <a href="{{ route('bookings.show', $booking) }}" class="font-medium underline">{{ __('bookings.number', ['number' => $booking->id]) }}</a>
                            · {{ $booking->listing->title }}
                            · {{ $booking->isHost(auth()->user()) ? __('wallet.you_receive') : __('wallet.you_paid') }}
                        </span>
                        <x-money :cents="$booking->isHost(auth()->user()) ? ($booking->payout_cents ?? $booking->base_amount_cents) : $booking->price_cents" class="whitespace-nowrap font-semibold" />
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif

    <x-card>
        <h2 class="text-lg font-semibold text-ink-surface">{{ __('wallet.statement') }}</h2>

        @if ($entries->isEmpty())
            <p class="text-ink">{{ __('wallet.no_entries') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="text-sm text-neutral-600">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('wallet.date') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('wallet.type') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('wallet.booking') }}</th>
                            <th scope="col" class="py-2 text-right font-medium">{{ __('wallet.amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $entry)
                            <tr class="border-t border-neutral-200">
                                <td class="whitespace-nowrap py-2 pr-4">{{ $entry->created_at->format('d/m/Y H:i') }}</td>
                                <td class="py-2 pr-4">{{ $entry->type->label() }}</td>
                                <td class="py-2 pr-4">
                                    <a href="{{ route('bookings.show', $entry->booking_id) }}" class="underline">{{ __('bookings.number', ['number' => $entry->booking_id]) }}</a>
                                    <span class="text-sm text-neutral-600">· {{ $entry->booking->listing->title }}</span>
                                </td>
                                <td @class(['whitespace-nowrap py-2 text-right font-semibold', 'text-secondary' => $entry->amount_cents > 0, 'text-red-700' => $entry->amount_cents < 0])>
                                    {{ $entry->amount_cents < 0 ? '−' : '+' }} <x-money :cents="abs($entry->amount_cents)" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $entries->links() }}
        @endif
    </x-card>
</x-page>
