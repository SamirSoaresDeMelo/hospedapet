@php
    use App\Enums\ListingStatus;

    $status = $listing->status;
    $hasPhotos = $listing->photos->isNotEmpty();
    $hasRates = $listing->rates->isNotEmpty();

    // RF-11: only the changes allowed from the current status are offered. Pausing and archiving
    // ask for confirmation first (RNF-02); archiving cannot be undone.
    $actions = collect([
        ['target' => ListingStatus::Published, 'route' => 'listings.publish', 'label' => $status === ListingStatus::Paused ? 'resume' : 'publish', 'confirm' => null],
        ['target' => ListingStatus::Paused, 'route' => 'listings.pause', 'label' => 'pause', 'confirm' => 'pause'],
        ['target' => ListingStatus::Archived, 'route' => 'listings.archive', 'label' => 'archive', 'confirm' => 'archive'],
    ])->filter(fn (array $action): bool => $status->canTransitionTo($action['target']));
@endphp

<x-card>
    <section class="flex flex-col gap-4" aria-labelledby="status-title">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h2 id="status-title" class="text-lg font-semibold text-ink-surface">{{ __('listings.status_actions.title') }}</h2>
                <x-listing-status-badge :status="$status" />
            </div>
            <p class="text-sm text-neutral-600">{{ __("listings.status_actions.explain_{$status->value}") }}</p>
        </div>

        @error('status')
            <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
        @enderror

        <div class="flex flex-wrap items-center gap-4">
            @foreach ($actions as $action)
                @php
                    $variant = $action['target'] === ListingStatus::Archived ? 'tertiary' : 'primary';
                    $publishing = $action['target'] === ListingStatus::Published;
                    $missing = collect([
                        'photo_required_to_publish' => $publishing && ! $hasPhotos,
                        'rate_required_to_publish' => $publishing && ! $hasRates,
                    ])->filter()->keys();
                @endphp

                @if ($action['confirm'] === null)
                    <form method="POST" action="{{ route($action['route'], $listing) }}">
                        @csrf
                        <x-button type="submit" :variant="$variant" class="px-8 disabled:cursor-not-allowed disabled:opacity-50" :disabled="$missing->isNotEmpty()">
                            {{ __("listings.status_actions.{$action['label']}") }}
                        </x-button>
                    </form>

                    @foreach ($missing as $requirement)
                        <p class="text-sm text-neutral-600">{{ __("listings.{$requirement}") }}</p>
                    @endforeach
                @else
                    <x-button :variant="$variant" class="px-8" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-listing-{{ $action['confirm'] }}')">
                        {{ __("listings.status_actions.{$action['label']}") }}
                    </x-button>

                    <x-modal name="confirm-listing-{{ $action['confirm'] }}" max-width="lg" focusable>
                        <form method="POST" action="{{ route($action['route'], $listing) }}" class="flex flex-col gap-4 bg-neutral-50 p-6">
                            @csrf
                            <h2 class="text-lg font-semibold text-ink-surface">{{ __("listings.status_actions.confirm_{$action['confirm']}_title") }}</h2>
                            <p class="text-ink">{{ __("listings.status_actions.confirm_{$action['confirm']}") }}</p>

                            <div class="flex flex-wrap justify-end gap-3">
                                <x-button variant="tertiary" class="px-6" x-on:click="$dispatch('close')">{{ __('listings.status_actions.cancel') }}</x-button>
                                <x-button type="submit" :variant="$variant === 'tertiary' ? 'secondary' : 'primary'" class="px-6">
                                    {{ __("listings.status_actions.confirm_{$action['confirm']}_button") }}
                                </x-button>
                            </div>
                        </form>
                    </x-modal>
                @endif
            @endforeach
        </div>
    </section>
</x-card>
