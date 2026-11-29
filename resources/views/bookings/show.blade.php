@php
    use App\Enums\BookingStatus;

    $user = auth()->user();
    $isHost = $booking->isHost($user);
    $canWithdraw = $booking->canBeWithdrawnBy($user);
    $canCancel = $booking->canBeCancelled();
    $pending = $booking->hasPendingInterruption();
    $canInterrupt = ! $isHost && $booking->canBeInterrupted();
    $canRequest = $isHost && $booking->canBeInterrupted() && ! $pending;
@endphp

<x-page :title="__('bookings.number', ['number' => $booking->id])">
    <x-slot name="actions">
        <span class="rounded-full border border-ink px-3 py-1 text-sm font-semibold">{{ $booking->status->label() }}</span>
    </x-slot>

    <x-flash />

    <x-card>
        <h2 class="break-words text-xl font-semibold text-ink-surface">{{ $booking->listing->title }}</h2>
        <p>{{ $booking->starts_at->format('d/m/Y H:i') }} – {{ $booking->ends_at->format('d/m/Y H:i') }}</p>
        <p>{{ __($isHost ? 'bookings.you_host' : 'bookings.you_pet_owner', ['name' => ($isHost ? $booking->petOwner : $booking->host)->name]) }}</p>
        <p class="text-sm text-neutral-600">{{ __('bookings.pets') }}: {{ $booking->pets->pluck('name')->join(', ') }}</p>

        @if ($booking->price_cents !== null)
            @if ($booking->refund_cents === null)
                <p>{{ __('bookings.total') }}: <x-money :cents="$booking->price_cents" class="font-semibold" /></p>
            @else
                @include('bookings.partials.shares', ['price' => $booking->price_cents, 'refund' => $booking->refund_cents, 'payout' => $booking->payout_cents, 'fee' => $booking->fee_cents])
                @if ($booking->status === BookingStatus::Interrupted)
                    <p class="text-sm text-neutral-600">{{ __('bookings.held_until_release') }}</p>
                @endif
            @endif
        @endif
    </x-card>

    @if ($pending)
        <x-card>
            <h2 class="text-xl font-semibold text-ink-surface">{{ __('bookings.pending_interruption') }}</h2>
            <p class="break-words">{{ __('bookings.reason') }}: {{ $booking->interruption_reason }}</p>

            @if ($isHost)
                <p class="text-sm text-neutral-600">{{ __('bookings.waiting_answer') }}</p>
            @else
                <p class="text-sm text-neutral-600">{{ __('bookings.answer_help') }}</p>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('bookings.interruption.confirm', $booking) }}" class="rounded-lg bg-primary px-6 py-3 font-semibold text-neutral-0">{{ __('bookings.see_amount') }}</a>
                    <form method="POST" action="{{ route('bookings.interruption.refuse', $booking) }}">
                        @csrf
                        <button type="submit" class="underline">{{ __('bookings.refuse') }}</button>
                    </form>
                </div>
            @endif
        </x-card>
    @endif

    @if ($canWithdraw || $canCancel || $canInterrupt || $canRequest)
        <x-card>
            @if ($canWithdraw)
                <p class="text-sm text-neutral-600">{{ __('bookings.withdraw_help') }}</p>
                <form method="POST" action="{{ route('bookings.withdraw', $booking) }}" onsubmit="return confirm(@js(__('bookings.confirm_withdraw')))">
                    @csrf
                    <button type="submit" class="font-semibold text-red-700 underline">{{ __('bookings.withdraw') }}</button>
                </form>
            @endif

            @if ($canCancel)
                <a href="{{ route('bookings.cancel.confirm', $booking) }}" class="font-semibold text-red-700 underline">{{ __('bookings.cancel') }}</a>
            @endif

            @if ($canInterrupt)
                <a href="{{ route('bookings.interrupt.confirm', $booking) }}" class="font-semibold text-red-700 underline">{{ __('bookings.interrupt') }}</a>
            @endif

            @if ($canRequest)
                <form method="POST" action="{{ route('bookings.interruption.request', $booking) }}" class="flex flex-col gap-3">
                    @csrf
                    <x-field name="reason" :label="__('bookings.request_reason')" maxlength="200" required />
                    <x-button type="submit" variant="secondary" class="self-start">{{ __('bookings.request_interruption') }}</x-button>
                </form>
            @endif
        </x-card>
    @endif

    @if ($booking->walletEntries->isNotEmpty())
        <x-card>
            <h2 class="text-xl font-semibold text-ink-surface">{{ __('bookings.wallet') }}</h2>
            <ul class="flex flex-col gap-1">
                @foreach ($booking->walletEntries as $entry)
                    <li class="flex justify-between gap-4">
                        <span>{{ $entry->type->label() }} · {{ $entry->user_id === null ? __('bookings.platform') : ($entry->user_id === $booking->host_id ? $booking->host->name : $booking->petOwner->name) }}</span>
                        <span class="whitespace-nowrap">{{ $entry->amount_cents < 0 ? '−' : '+' }} <x-money :cents="abs($entry->amount_cents)" /></span>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif

    @if ($booking->events->isNotEmpty())
        <x-card>
            <h2 class="text-xl font-semibold text-ink-surface">{{ __('bookings.history') }}</h2>
            <ol class="flex flex-col gap-2">
                @foreach ($booking->events as $event)
                    <li>
                        {{ $event->occurred_at->format('d/m/Y H:i') }} · <strong>{{ $event->to_status->label() }}</strong>
                        · {{ $event->actor?->name ?? __('bookings.system') }}
                        @if ($event->reason)
                            <span class="block break-words text-sm text-neutral-600">{{ $event->reason }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </x-card>
    @endif

    <a href="{{ route('bookings.index') }}" class="underline">{{ __('bookings.back_to_list') }}</a>
</x-page>
