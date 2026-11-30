<x-page :title="__('listings.manage.title')" width="max-w-6xl">
    @if ($listings->isNotEmpty())
        <x-slot name="actions">
            <a href="{{ route('listings.create') }}" class="rounded-lg bg-primary px-5 py-2.5 font-semibold text-neutral-0 hover:bg-primary/90">{{ __('listings.manage.new') }}</a>
        </x-slot>
    @endif

    @if (session('success'))
        <p role="status" class="rounded-lg border border-secondary bg-neutral-0 px-4 py-3 text-secondary">{{ session('success') }}</p>
    @endif

    @if ($listings->isEmpty())
        <x-card class="items-center py-12 text-center">
            <h2 class="text-xl font-semibold text-ink-surface">{{ __('listings.manage.none') }}</h2>
            <p class="max-w-md text-neutral-600">{{ __('listings.manage.none_hint') }}</p>
            <a href="{{ route('listings.create') }}" class="rounded-lg bg-primary px-6 py-3 font-semibold text-neutral-0 hover:bg-primary/90">{{ __('listings.manage.new') }}</a>
        </x-card>
    @else
        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($listings as $listing)
                @php($cover = $listing->photos->first())

                <li @class(['flex flex-col overflow-hidden rounded-xl bg-neutral-50 shadow-elevation-3', 'opacity-75' => $listing->archived_at !== null])>
                    <div class="relative aspect-[4/3] bg-neutral-200">
                        @if ($cover)
                            <img src="{{ $cover->url() }}" alt="{{ __('listings.manage.cover_of', ['title' => $listing->title]) }}" class="size-full object-cover">
                        @else
                            <div class="flex size-full items-center justify-center text-sm text-neutral-600">
                                {{ __('listings.manage.no_photos') }}
                            </div>
                        @endif

                        <x-listing-status-badge :status="$listing->status" class="absolute left-3 top-3" />
                    </div>

                    <div class="flex flex-1 flex-col gap-1 p-4">
                        <h2 class="break-words text-lg font-semibold text-ink-surface">{{ $listing->title }}</h2>
                        <p class="text-sm text-neutral-600">{{ $listing->city ? "{$listing->neighborhood}, {$listing->city}, {$listing->state}" : __('listings.manage.no_address') }}</p>
                        <p class="text-sm text-neutral-600">
                            {{ trans_choice('listings.manage.capacity', $listing->capacity) }}
                            · {{ trans_choice('listings.manage.photo_count', $listing->photos->count()) }}
                        </p>

                        <div class="mt-auto flex flex-wrap gap-4 pt-3">
                            @can('manage', $listing)
                                <a href="{{ route('listings.edit', $listing) }}" class="font-semibold text-ink-surface underline">{{ __('listings.manage.edit_action') }}</a>
                            @endcan
                            <a href="{{ route('listings.show', $listing) }}" class="font-semibold text-ink-surface underline">{{ __('listings.manage.view_action') }}</a>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-page>
