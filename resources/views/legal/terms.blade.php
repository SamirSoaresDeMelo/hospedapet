<x-page :title="__('legal.terms_title')" width="max-w-2xl">
    <x-card>
        <p class="text-sm text-neutral-600">{{ __('legal.version', ['version' => config('hospedapet.consent_versions.terms')]) }}</p>
        @foreach (__('legal.terms') as $paragraph)
            <p>{{ $paragraph }}</p>
        @endforeach
    </x-card>
</x-page>
