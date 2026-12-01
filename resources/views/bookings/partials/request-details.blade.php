{{-- What the pet owner asked for (RF-14), as both parties see it. Expects $booking. --}}
@php
    use App\Enums\BookingStatus;

    $listing = $booking->listing;
@endphp

<x-card>
    <h2 class="text-xl font-semibold text-ink-surface">{{ __('bookings.details') }}</h2>
    <p class="break-words text-lg font-semibold">
        <a href="{{ route('listings.show', $listing) }}" class="hover:underline">{{ $listing->title }}</a>
    </p>

    {{-- RN-22: the full address only after the payment, while the stay is ahead or under way. --}}
    @if ($booking->isHost(auth()->user()) || $booking->revealsAddress())
        <p>{{ __('bookings.address') }}: {{ $listing->street }}, {{ $listing->street_number }} – {{ $listing->neighborhood }}, {{ $listing->city }}/{{ $listing->state }}, CEP {{ substr($listing->zip_code, 0, 5) }}-{{ substr($listing->zip_code, 5) }}</p>
    @else
        <p>{{ $listing->neighborhood }}, {{ $listing->city }}/{{ $listing->state }}</p>
        <p class="text-sm text-neutral-600">{{ __('bookings.address_after_payment') }}</p>
    @endif

    {{-- RNF-03: the contact data of the other party, only between the two and once the stay is paid. --}}
    @php
        $viewerIsHost = $booking->isHost(auth()->user());
        $other = $viewerIsHost ? $booking->petOwner : $booking->host;
    @endphp
    <div class="flex flex-col gap-1 rounded-lg bg-neutral-100/70 p-3">
        <p class="text-sm font-semibold text-ink-surface">{{ __($viewerIsHost ? 'bookings.contact.pet_owner' : 'bookings.contact.host') }}: {{ $other->name }}</p>
        @if (! $booking->revealsContact())
            <p class="text-sm text-neutral-600">{{ __('bookings.contact.after_payment') }}</p>
        @elseif ($other->anonymized_at === null)
            <p class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                @if ($other->phone)
                    <a href="tel:+55{{ $other->phone }}" class="underline">{{ $other->formattedPhone() }}</a>
                @endif
                <a href="mailto:{{ $other->email }}" class="break-all underline">{{ $other->email }}</a>
            </p>
        @endif
    </div>

    <p>
        {{ __('bookings.period') }}: {{ $booking->starts_at->format('d/m/Y H:i') }} – {{ $booking->ends_at->format('d/m/Y H:i') }}
        @if ($booking->nights)
            · {{ trans_choice('bookings.request.nights', $booking->nights) }}
        @endif
    </p>

    @if ($booking->status === BookingStatus::Requested && $booking->response_due_at)
        <p class="font-medium text-primary">{{ __('bookings.response_due', ['date' => $booking->response_due_at->format('d/m/Y H:i')]) }}</p>
    @endif

    <h3 class="font-semibold text-ink-surface">{{ __('bookings.pets') }}</h3>
    <ul class="flex flex-col gap-3">
        @foreach ($booking->pets as $pet)
            @php($details = $pet->pivot)
            <li class="rounded-lg border border-neutral-200 bg-neutral-0 p-3">
                <p class="font-semibold text-ink-surface">
                    {{ $pet->name }}
                    <span class="font-normal text-neutral-600">· {{ ($details->species ?? $pet->species)->label() }} · {{ ($details->size ?? $pet->size)->label() }}</span>
                </p>
                @if ($details->daily_rate_cents !== null)
                    <p class="text-sm">
                        {{ $details->uses_host_food ? __('bookings.uses_host_food', ['description' => $details->food_description ?? '']) : __('bookings.brings_own_food') }}
                    </p>
                @endif
                @if ($details->medication_instructions)
                    <p class="whitespace-pre-line break-words text-sm"><span class="font-medium">{{ __('bookings.medication') }}:</span> {{ $details->medication_instructions }}</p>
                @endif
            </li>
        @endforeach
    </ul>

    @if ($booking->petShop)
        @php($petShop = $booking->petShop)
        <h3 class="font-semibold text-ink-surface">{{ __('bookings.pet_shop.title_short') }}</h3>
        <p class="break-words text-sm">
            {{ $petShop->name }} · {{ $petShop->service }} · {{ $petShop->scheduled_at->format('d/m/Y H:i') }}<br>
            {{ $petShop->address }}<br>
            {{ $petShop->payment_method->label() }}
        </p>
    @endif
</x-card>
