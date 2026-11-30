{{-- One list of the bookings panel (RF-23), loaded with the page or alone when its tab is opened. Expects $role, $bookings and $status. --}}
@php
    $tabs = ['pet_owner' => 'bookings.index', 'host' => 'bookings.received'];
    $other = $role === 'host' ? 'pet_owner' : 'host';
@endphp

<p class="text-neutral-600">{{ __('bookings.lists.'.$role.'.intro') }}</p>

{{-- RF-23: filter by status. --}}
<nav aria-label="{{ __('bookings.filter_label') }}" class="flex flex-wrap gap-2">
    @foreach ([null, ...\App\Enums\BookingStatus::cases()] as $option)
        <a href="{{ route($tabs[$role], array_filter(['status' => $option?->value])) }}"
           @if ($option === $status) aria-current="true" @endif
           @class([
               'rounded-full border px-3 py-1 text-sm',
               'border-ink bg-ink text-neutral-0' => $option === $status,
               'border-neutral-300 text-ink hover:border-ink' => $option !== $status,
           ])>
            {{ $option?->label() ?? __('bookings.all_statuses') }}
        </a>
    @endforeach
</nav>

@forelse ($bookings as $booking)
    @php
        $pending = $booking->hasPendingInterruption();
        $deadline = $booking->deadlineFor(auth()->user());
    @endphp
    <a href="{{ route('bookings.show', $booking) }}" class="block rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-ink">
        <x-card class="transition hover:ring-1 hover:ring-neutral-300">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm text-neutral-600">{{ __('bookings.number', ['number' => $booking->id]) }}</p>
                    <h2 class="break-words text-lg font-semibold text-ink-surface">{{ $booking->listing->title }}</h2>
                    <p class="text-sm">{{ $booking->starts_at->format('d/m/Y H:i') }} – {{ $booking->ends_at->format('d/m/Y H:i') }}</p>
                    <p class="text-sm text-neutral-600">{{ __('bookings.pets') }}: {{ $booking->pets->pluck('name')->join(', ') }}</p>
                </div>
                @include('bookings.partials.status', ['status' => $booking->status])
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-neutral-200 pt-4">
                @include('bookings.partials.person', [
                    'person' => $role === 'host' ? $booking->petOwner : $booking->host,
                    'role' => $other,
                    'isYou' => false,
                    'link' => false,
                ])

                @if ($deadline)
                    <span class="rounded-lg bg-primary px-3 py-1 text-sm font-semibold text-neutral-0">
                        {{ __('bookings.deadlines.'.$deadline['action'], ['date' => $deadline['due']->format('d/m/Y H:i')]) }}
                    </span>
                @endif

                @if ($pending)
                    <span class="rounded-lg bg-primary-light px-3 py-1 text-sm font-semibold text-ink">
                        {{ $role === 'host' ? __('bookings.waiting_pet_owner') : __('bookings.to_answer') }}
                    </span>
                @endif
            </div>
        </x-card>
    </a>
@empty
    <x-card class="items-start">
        <p>{{ __('bookings.lists.'.$role.'.empty') }}</p>
        @if ($role === 'pet_owner')
            <a href="{{ route('listings.search') }}" class="rounded-lg bg-primary px-5 py-2.5 font-semibold text-neutral-0">{{ __('bookings.search_action') }}</a>
        @endif
    </x-card>
@endforelse

{{ $bookings->links() }}
