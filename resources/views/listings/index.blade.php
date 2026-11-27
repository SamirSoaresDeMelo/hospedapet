<x-page :title="__('listings.manage.title')">
    <x-slot name="actions">
        <a href="{{ route('listings.create') }}" class="rounded-lg bg-primary px-5 py-2.5 font-semibold text-neutral-0">{{ __('listings.manage.new') }}</a>
    </x-slot>

    @if (session('success'))
        <p role="status" class="rounded-lg border border-secondary bg-neutral-0 px-4 py-3 text-secondary">{{ session('success') }}</p>
    @endif

    @forelse ($listings as $listing)
        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="break-words text-xl font-semibold text-ink-surface">{{ $listing->title }}</h2>
                        <x-listing-status-badge :status="$listing->status" />
                    </div>
                    <p class="text-sm text-neutral-600">
                        {{ collect([
                            "{$listing->neighborhood}, {$listing->city}, {$listing->state}",
                            trans_choice('listings.manage.capacity', $listing->capacity),
                            trans_choice('listings.manage.photo_count', $listing->photos->count()),
                        ])->join(' · ') }}
                    </p>
                </div>

                @can('manage', $listing)
                    <a href="{{ route('listings.edit', $listing) }}" class="underline">{{ __('listings.manage.edit_action') }}</a>
                @endcan
            </div>
        </x-card>
    @empty
        <p>{{ __('listings.manage.none') }}</p>
    @endforelse
</x-page>
