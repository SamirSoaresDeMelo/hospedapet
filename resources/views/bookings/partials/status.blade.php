{{-- Status of a booking. The label is always written; the color only groups similar states. --}}
@php
    use App\Enums\BookingStatus;

    $tone = match ($status) {
        BookingStatus::Requested, BookingStatus::Accepted => 'border-honey bg-honey-light/50 text-ink',
        BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed => 'border-secondary bg-secondary/10 text-secondary',
        BookingStatus::Interrupted => 'border-primary bg-primary-light text-ink',
        default => 'border-neutral-300 bg-neutral-100 text-neutral-600',
    };
@endphp

<span class="inline-flex shrink-0 items-center whitespace-nowrap rounded-full border px-3 py-1 text-sm font-semibold {{ $tone }}">{{ $status->label() }}</span>
