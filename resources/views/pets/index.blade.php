@php
    // Opened by the button, by /pets/create, or again after a refused attempt, with what was typed.
    $sentForm = old('_pet_form');
    $openNew = request()->boolean('new') || $sentForm === 'create';
@endphp

<x-page :title="__('pets.title')">
    <x-slot name="actions">
        <x-button class="px-5" x-data x-on:click="$dispatch('open-dialog', 'new-pet')">{{ __('pets.new') }}</x-button>
    </x-slot>

    @if (session('success'))
        <p role="status" class="animate-fade-in-up rounded-lg border border-secondary bg-neutral-0 px-4 py-3 text-secondary">{{ session('success') }}</p>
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
                    <button type="button" x-data x-on:click="$dispatch('open-dialog', 'edit-pet-{{ $pet->id }}')" class="font-semibold text-ink-surface underline">{{ __('pets.edit_action') }}</button>
                    <form method="POST" action="{{ route('pets.destroy', $pet) }}"
                          x-data x-on:submit.prevent="$dispatch('confirm-action', { title: @js(__('pets.confirm_delete_title', ['name' => $pet->name])), message: @js(__('pets.confirm_delete')), confirm: @js(__('pets.delete')), danger: true, form: $el })">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="font-semibold text-red-700 underline">{{ __('pets.delete') }}</button>
                    </form>
                </div>
            </div>
        </x-card>

        @php($formKey = "edit-{$pet->id}")
        <x-dialog :name="'edit-pet-'.$pet->id" :title="__('pets.edit_title', ['name' => $pet->name])" :show="(int) request()->query('edit') === $pet->id || $sentForm === $formKey">
            <form method="POST" action="{{ route('pets.update', $pet) }}" enctype="multipart/form-data" class="flex flex-col gap-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_pet_form" value="{{ $formKey }}">

                @include('pets.partials.fields', ['prefix' => "pet_{$pet->id}_", 'fresh' => $sentForm !== $formKey])

                <div class="flex items-center justify-end gap-4">
                    <button type="button" x-on:click="open = false" class="underline">{{ __('pets.cancel') }}</button>
                    <x-button type="submit" class="px-8">{{ __('pets.save') }}</x-button>
                </div>
            </form>
        </x-dialog>
    @empty
        <p>{{ __('pets.none') }}</p>
    @endforelse

    {{-- RF-06: the new pet, in a modal over the list. --}}
    <x-dialog name="new-pet" :title="__('pets.new')" :show="$openNew">
        <form method="POST" action="{{ route('pets.store') }}" enctype="multipart/form-data" class="flex flex-col gap-4">
            @csrf
            <input type="hidden" name="_pet_form" value="create">

            @include('pets.partials.fields', ['pet' => new \App\Models\Pet, 'prefix' => 'new_pet_', 'fresh' => $sentForm !== 'create'])

            <div class="flex items-center justify-end gap-4">
                <button type="button" x-on:click="open = false" class="underline">{{ __('pets.cancel') }}</button>
                <x-button type="submit" class="px-8">{{ __('pets.save') }}</x-button>
            </div>
        </form>
    </x-dialog>
</x-page>
