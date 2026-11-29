<x-page :title="__('pets.title')">
    <x-slot name="actions">
        <a href="{{ route('pets.create') }}" class="rounded-lg bg-primary px-5 py-2.5 font-semibold text-neutral-0">{{ __('pets.new') }}</a>
    </x-slot>

    @if (session('success'))
        <p role="status" class="rounded-lg border border-secondary bg-neutral-0 px-4 py-3 text-secondary">{{ session('success') }}</p>
    @endif

    @forelse ($pets as $pet)
        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-4">
                    @if ($pet->photoUrl())
                        <img src="{{ $pet->photoUrl() }}" alt="{{ __('pets.photo_of', ['name' => $pet->name]) }}" class="size-16 shrink-0 rounded-full object-cover">
                    @else
                        <span class="size-16 shrink-0 rounded-full bg-neutral-200" aria-hidden="true"></span>
                    @endif

                    <div class="min-w-0">
                        <h2 class="break-words text-xl font-semibold text-ink-surface">{{ $pet->name }}</h2>
                        <p class="text-sm text-neutral-600">
                            {{ collect([
                                $pet->species->label(),
                                $pet->size->label(),
                                $pet->breed,
                                $pet->age_years === null ? null : trans_choice('pets.years', $pet->age_years),
                            ])->filter()->join(' · ') }}
                        </p>
                        @if ($pet->special_needs)
                            <p class="whitespace-pre-line break-words text-sm">{{ $pet->special_needs }}</p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('pets.edit', $pet) }}" class="underline">{{ __('pets.edit_action') }}</a>
                    <form method="POST" action="{{ route('pets.archive', $pet) }}" onsubmit="return confirm(@js(__('pets.confirm_archive')))">
                        @csrf
                        <button type="submit" class="text-red-700 underline">{{ __('pets.archive') }}</button>
                    </form>
                </div>
            </div>
        </x-card>
    @empty
        <p>{{ __('pets.none') }}</p>
    @endforelse
</x-page>
