{{-- "Central de Ajuda": the common questions of pet owners and hosts, one open at a time per section. --}}
@php
    use App\Support\PolicyText;

    $sections = PolicyText::fill(__('pages.help.sections'));
@endphp

<x-page :title="__('pages.help.title')" width="max-w-3xl">
    <p class="-mt-2 text-lg text-neutral-600">{{ __('pages.help.intro') }}</p>

    @foreach ($sections as $section)
        <x-card class="gap-2" x-data="{ open: null }">
            <h2 class="mb-2 text-xl font-semibold text-ink-surface">{{ $section['title'] }}</h2>

            <ul class="flex flex-col divide-y divide-neutral-200">
                @foreach ($section['questions'] as $index => [$question, $answer])
                    <li>
                        <button type="button" class="flex w-full items-center justify-between gap-4 py-4 text-left font-medium text-ink-surface"
                                x-on:click="open = open === {{ $index }} ? null : {{ $index }}" :aria-expanded="open === {{ $index }}">
                            <span>{{ $question }}</span>
                            <svg class="size-5 shrink-0 transition-transform duration-200" :class="open === {{ $index }} && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </button>
                        <p class="pb-4 text-ink" x-show="open === {{ $index }}" style="display: none"
                           x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0">{{ $answer }}</p>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endforeach

    <x-card class="items-center gap-3 text-center">
        <h2 class="text-xl font-semibold text-ink-surface">{{ __('pages.help.still_need_help') }}</h2>
        <x-button :href="route('pages.report')" class="px-8">{{ __('pages.help.report') }}</x-button>
    </x-card>
</x-page>
