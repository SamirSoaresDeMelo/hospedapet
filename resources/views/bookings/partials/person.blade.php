{{-- One party of a booking. Expects $person (User), $role ('pet_owner' or 'host') and $isYou; $link adds the public profile. --}}
@php
    $photo = $person->photoUrl();
    $link = ($link ?? true) && ! $isYou && $person->anonymized_at === null;
@endphp

<div class="flex min-w-0 items-center gap-3">
    @if ($photo)
        <img src="{{ $photo }}" alt="" class="size-12 shrink-0 rounded-full object-cover">
    @else
        <img src="{{ asset('images/placeholders/avatar-56.svg') }}" alt="" class="size-12 shrink-0">
    @endif

    <div class="min-w-0">
        <p class="text-xs font-semibold uppercase tracking-wide text-neutral-600">{{ __('bookings.roles.'.$role) }}</p>
        <p class="break-words font-semibold text-ink-surface">
            {{ $person->name }}
            @if ($isYou)
                <span class="font-normal text-neutral-600">({{ __('bookings.you') }})</span>
            @endif
        </p>
        @if ($link)
            <a href="{{ route('users.show', $person) }}" class="text-sm text-primary underline">{{ __('bookings.view_profile') }}</a>
        @endif
    </div>
</div>
