<x-page :title="__('pets.edit')" width="max-w-xl">
    <x-card>
        <form method="POST" action="{{ route('pets.update', $pet) }}" enctype="multipart/form-data" class="flex flex-col gap-4">
            @csrf
            @method('PUT')

            @include('pets.partials.fields')

            <div class="flex items-center justify-end gap-4">
                <a href="{{ route('pets.index') }}" class="underline">{{ __('pets.back') }}</a>
                <x-button type="submit" class="px-8">{{ __('pets.save') }}</x-button>
            </div>
        </form>
    </x-card>
</x-page>
