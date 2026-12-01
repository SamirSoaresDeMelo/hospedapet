{{-- "Recursos para anfitriões": a guide from the first listing to the payment. --}}
@php
    use App\Support\PolicyText;

    $page = PolicyText::fill(__('pages.host_resources'));
@endphp

<x-page :title="$page['title']" width="max-w-4xl">
    <x-slot:actions>
        <x-button :href="route('listings.create')" class="px-8">{{ $page['cta'] }}</x-button>
    </x-slot:actions>

    <p class="-mt-2 text-lg text-neutral-600">{{ $page['intro'] }}</p>

    <div class="grid gap-6 md:grid-cols-2">
        @foreach ($page['sections'] as $section)
            <x-card>
                <div class="flex items-center gap-3">
                    <span class="flex size-9 items-center justify-center rounded-full bg-primary-light font-display text-lg font-bold text-primary">{{ $loop->iteration }}</span>
                    <h2 class="text-xl font-semibold text-ink-surface">{{ $section['title'] }}</h2>
                </div>
                <ul class="flex list-disc flex-col gap-2 pl-5 text-ink marker:text-primary">
                    @foreach ($section['items'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </x-card>
        @endforeach
    </div>

    <p class="text-neutral-600">
        <a href="{{ route('pages.cancellation') }}" class="font-semibold text-ink-surface underline">{{ __('pages.cancellation.title') }}</a>
        · <a href="{{ route('pages.help') }}" class="font-semibold text-ink-surface underline">{{ __('pages.help.title') }}</a>
    </p>
</x-page>
