@php
    use App\Enums\ListingStatus;

    $status = $listing->status;
    $hasPhotos = $listing->photos->isNotEmpty();

    // RF-11: only the changes allowed from the current status are offered.
    $actions = collect([
        ['target' => ListingStatus::Published, 'route' => 'listings.publish', 'label' => $status === ListingStatus::Paused ? 'resume' : 'publish'],
        ['target' => ListingStatus::Paused, 'route' => 'listings.pause', 'label' => 'pause'],
        ['target' => ListingStatus::Archived, 'route' => 'listings.archive', 'label' => 'archive'],
    ])->filter(fn (array $action): bool => $status->canTransitionTo($action['target']));
@endphp

<x-card>
    <section class="flex flex-col gap-4" aria-labelledby="status-title">
        <div>
            <h2 id="status-title" class="text-lg font-semibold text-ink-surface">{{ __('listings.status_actions.title') }}</h2>
            <p class="text-sm text-neutral-600">{{ __('listings.status_actions.current', ['status' => __("listings.statuses.{$status->value}")]) }}</p>
            <p class="text-sm text-neutral-600">{{ __("listings.status_actions.explain_{$status->value}") }}</p>
        </div>

        @error('status')
            <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
        @enderror

        <div class="flex flex-wrap items-center gap-4">
            @foreach ($actions as $action)
                @php
                    $isArchive = $action['target'] === ListingStatus::Archived;
                    $needsPhoto = $action['target'] === ListingStatus::Published && ! $hasPhotos;
                @endphp

                <form method="POST" action="{{ route($action['route'], $listing) }}" @if ($isArchive) onsubmit="return confirm(@js(__('listings.status_actions.confirm_archive')))" @endif>
                    @csrf
                    <x-button type="submit" :variant="$isArchive ? 'tertiary' : 'primary'" class="px-8 disabled:cursor-not-allowed disabled:opacity-50" :disabled="$needsPhoto">
                        {{ __("listings.status_actions.{$action['label']}") }}
                    </x-button>
                </form>

                @if ($needsPhoto)
                    <p class="text-sm text-neutral-600">{{ __('listings.photo_required_to_publish') }}</p>
                @endif
            @endforeach
        </div>
    </section>
</x-card>
