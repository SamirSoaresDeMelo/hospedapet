@php
    use App\Enums\BookingStatus;

    $user = auth()->user();
    $isHost = $booking->isHost($user);
    $canAnswer = $booking->canBeAnsweredBy($user);
    $canPay = $booking->canBePaidBy($user);
    $canConfirmReturn = $booking->canConfirmReturn($user);
    $canWithdraw = $booking->canBeWithdrawnBy($user);
    $canCancel = $booking->canBeCancelled();
    $pending = $booking->hasPendingInterruption();
    $canInterrupt = ! $isHost && $booking->canBeInterrupted();
    $canRequest = $isHost && $booking->canBeInterrupted() && ! $pending;
@endphp

<x-page :title="__('bookings.number', ['number' => $booking->id])">
    <x-slot name="actions">
        @include('bookings.partials.status', ['status' => $booking->status])
    </x-slot>

    <div @class([
        '-mt-2 rounded-lg border-l-4 bg-neutral-50 px-4 py-3',
        'border-secondary' => $isHost,
        'border-primary' => ! $isHost,
    ])>
        <p class="font-semibold text-ink-surface">{{ __('bookings.acting_as.'.$role) }}</p>
        <p class="text-sm text-neutral-600">{{ __('bookings.context.'.$role) }}</p>
    </div>

    <x-flash />

    <x-card>
        <h2 class="text-xl font-semibold text-ink-surface">{{ __('bookings.participants') }}</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            @include('bookings.partials.person', ['person' => $booking->petOwner, 'role' => 'pet_owner', 'isYou' => ! $isHost])
            @include('bookings.partials.person', ['person' => $booking->host, 'role' => 'host', 'isYou' => $isHost])
        </div>
    </x-card>

    @include('bookings.partials.request-details')

    <x-card>
        <h2 class="text-xl font-semibold text-ink-surface">{{ __('bookings.amounts') }}</h2>

        @if ($booking->price_cents === null)
            <p class="text-neutral-600">{{ __('bookings.without_amounts') }}</p>
        @else
            @if ($booking->base_amount_cents !== null)
                <p>{{ __('bookings.request.base') }}: <x-money :cents="$booking->base_amount_cents" /></p>
                <p>{{ __('bookings.request.service_fee', ['percent' => $booking->service_fee_percent]) }}: <x-money :cents="$booking->price_cents - $booking->base_amount_cents" /></p>
            @endif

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

    @if ($booking->released_at)
        <x-card>
            <h2 class="text-xl font-semibold text-ink-surface">{{ __('bookings.release.title') }}</h2>
            <p>{{ __($booking->return_presumed ? 'bookings.release.presumed' : 'bookings.release.confirmed', ['date' => $booking->released_at->format('d/m/Y H:i')]) }}</p>
        </x-card>
    @elseif ($booking->awaitsRelease() && $isHost)
        <x-card>
            <h2 class="text-xl font-semibold text-ink-surface">{{ __('bookings.release.title') }}</h2>
            <p>{{ __('bookings.release.waiting', ['date' => $booking->automaticReleaseAt()->format('d/m/Y H:i')]) }}</p>
        </x-card>
    @endif

    @if ($booking->review)
        <x-card>
            <h2 class="text-xl font-semibold text-ink-surface">{{ __($isHost ? 'reviews.host_review' : 'reviews.yours') }}</h2>
            <p class="text-lg font-semibold text-ink-surface" aria-label="{{ trans_choice('reviews.stars', $booking->review->rating) }}">{{ str_repeat('★', $booking->review->rating) }}{{ str_repeat('☆', 5 - $booking->review->rating) }}</p>
            @if ($booking->review->comment)
                <p class="whitespace-pre-line break-words">{{ $booking->review->comment }}</p>
            @endif
            @if (! $isHost && $booking->review->isEditable())
                <a href="{{ route('bookings.review.edit', $booking) }}" class="self-start font-semibold text-primary underline">{{ __('reviews.edit') }}</a>
            @endif
        </x-card>
    @elseif ($booking->canBeReviewedBy($user))
        <x-card>
            <h2 class="text-xl font-semibold text-ink-surface">{{ __('reviews.write') }}</h2>
            <p class="text-sm text-neutral-600">{{ __('reviews.public_note') }}</p>
            <a href="{{ route('bookings.review.edit', $booking) }}" class="inline-flex h-[47px] items-center justify-center self-start rounded-lg bg-primary px-8 font-body text-lg font-semibold text-neutral-0 hover:bg-primary/90">{{ __('reviews.write') }}</a>
        </x-card>
    @endif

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

    @if ($canConfirmReturn || $canPay || $canAnswer || $canWithdraw || $canCancel || $canInterrupt || $canRequest)
        <x-card>
            <h2 class="text-xl font-semibold text-ink-surface">{{ __('bookings.your_actions') }}</h2>
            @if ($canConfirmReturn)
                <p class="text-sm text-neutral-600">{{ __('bookings.release.help', ['date' => $booking->automaticReleaseAt()->format('d/m/Y H:i')]) }}</p>
                <form method="POST" action="{{ route('bookings.return', $booking) }}" x-data x-on:submit.prevent="$dispatch('confirm-action', { message: @js(__('bookings.release.confirm')), form: $el, confirm: @js(__('bookings.release.button')) })">
                    @csrf
                    <x-button type="submit" variant="secondary" class="px-8">{{ __('bookings.release.button') }}</x-button>
                </form>
            @endif

            @if ($canPay)
                <p class="font-medium text-primary">{{ __('bookings.payment.due', ['date' => $booking->payment_due_at?->min($booking->starts_at)->format('d/m/Y H:i') ?? $booking->starts_at->format('d/m/Y H:i')]) }}</p>
                <a href="{{ route('bookings.pay.confirm', $booking) }}" class="inline-flex h-[47px] items-center justify-center self-start rounded-lg bg-primary px-8 font-body text-lg font-semibold text-neutral-0 hover:bg-primary/90">{{ __('bookings.payment.pay') }}</a>
            @endif

            @if ($canAnswer)
                <p class="text-sm text-neutral-600">{{ __('bookings.answer.help') }}</p>
                <form method="POST" action="{{ route('bookings.accept', $booking) }}">
                    @csrf
                    <x-button type="submit" class="px-8">{{ __('bookings.answer.accept') }}</x-button>
                </form>
                <form method="POST" action="{{ route('bookings.decline', $booking) }}" class="flex flex-col gap-3" x-data x-on:submit.prevent="$dispatch('confirm-action', { message: @js(__('bookings.answer.confirm_decline')), form: $el, confirm: @js(__('bookings.answer.decline')), danger: true })">
                    @csrf
                    <x-field name="reason" :label="__('bookings.answer.decline_reason')" maxlength="200" />
                    <x-button type="submit" variant="tertiary" class="self-start px-6">{{ __('bookings.answer.decline') }}</x-button>
                </form>
            @endif
            @if ($canWithdraw)
                <p class="text-sm text-neutral-600">{{ __('bookings.withdraw_help') }}</p>
                <form method="POST" action="{{ route('bookings.withdraw', $booking) }}" x-data x-on:submit.prevent="$dispatch('confirm-action', { message: @js(__('bookings.confirm_withdraw')), form: $el, confirm: @js(__('bookings.withdraw')), danger: true })">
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

    <x-card id="messages">
        <h2 class="text-xl font-semibold text-ink-surface">{{ __('messages.title') }}</h2>
        <p class="text-sm text-neutral-600">{{ __('messages.hint') }}</p>

        @if ($booking->messages->isEmpty())
            <p class="text-ink">{{ __('messages.none') }}</p>
        @else
            <ol class="flex flex-col gap-3">
                @foreach ($booking->messages as $message)
                    @php($mine = $message->author_id === $user->id)
                    <li @class(['flex flex-col gap-1 rounded-lg px-4 py-3 sm:max-w-[80%]', 'self-end bg-primary-light' => $mine, 'self-start bg-neutral-0' => ! $mine])>
                        <p class="text-xs text-neutral-600">{{ $mine ? __('bookings.you') : $message->author->name }} · {{ $message->created_at->format('d/m/Y H:i') }}</p>
                        <p class="whitespace-pre-line break-words text-ink">{{ $message->body }}</p>
                    </li>
                @endforeach
            </ol>
        @endif

        <form method="POST" action="{{ route('bookings.messages.store', $booking) }}" class="flex flex-col gap-3">
            @csrf
            <x-field type="textarea" name="body" :label="__('messages.body')" :placeholder="__('messages.placeholder')" maxlength="2000" rows="3" required />
            <x-button type="submit" variant="secondary" class="self-end px-6">{{ __('messages.send') }}</x-button>
        </form>
    </x-card>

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

    <a href="{{ route($isHost ? 'bookings.received' : 'bookings.index') }}" class="underline">{{ __('bookings.back_to.'.$role) }}</a>
</x-page>
