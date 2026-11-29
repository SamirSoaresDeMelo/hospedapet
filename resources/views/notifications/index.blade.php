<x-page :title="__('notifications.title')" width="max-w-2xl">
    <x-card>
        @if ($notifications->isEmpty())
            <p class="text-ink">{{ __('notifications.none') }}</p>
        @else
            <ul class="flex flex-col divide-y divide-neutral-200">
                @foreach ($notifications as $notification)
                    <li class="flex gap-3 py-3">
                        <span @class(['mt-2 size-2 shrink-0 rounded-full', 'bg-primary' => $notification->read_at === null, 'bg-transparent' => $notification->read_at !== null]) aria-hidden="true"></span>
                        <div class="flex min-w-0 flex-col gap-1">
                            <a href="{{ route('bookings.show', $notification->data['booking_id']) }}" @class(['break-words hover:underline', 'font-semibold text-ink-surface' => $notification->read_at === null, 'text-ink' => $notification->read_at !== null])>
                                {{ $notification->data['message'] }}
                            </a>
                            <time class="text-xs text-neutral-600" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('d/m/Y H:i') }}</time>
                        </div>
                    </li>
                @endforeach
            </ul>

            {{ $notifications->links() }}
        @endif
    </x-card>
</x-page>
