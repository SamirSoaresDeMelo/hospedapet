@props(['title', 'width' => 'max-w-4xl'])

<x-site-layout :title="$title">
    <div {{ $attributes->merge(['class' => "mx-auto flex w-full {$width} flex-col gap-6 px-4 py-8"]) }}>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="font-display text-3xl font-bold text-ink-surface">{{ $title }}</h1>
            {{ $actions ?? '' }}
        </div>

        {{ $slot }}
    </div>
</x-site-layout>
