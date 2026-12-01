{{-- "Dos nossos fundadores": a letter from the LifeTech team and who they are. --}}
@php
    $initials = fn (string $name): string => collect(explode(' ', $name))->filter()->pipe(fn ($parts) => mb_substr($parts->first(), 0, 1).mb_substr($parts->last(), 0, 1));
@endphp

<x-page :title="__('pages.founders.title')" width="max-w-4xl">
    <x-card class="gap-4 sm:p-10">
        @foreach (__('pages.founders.letter') as $paragraph)
            <p class="text-lg leading-relaxed text-ink">{{ $paragraph }}</p>
        @endforeach
        <p class="font-display text-lg font-bold text-ink-surface">{{ __('pages.founders.signature') }}</p>
    </x-card>

    <h2 class="font-display text-2xl font-bold text-ink-surface">{{ __('pages.founders.team_title') }}</h2>

    <ul class="grid gap-6 md:grid-cols-3">
        @foreach (__('pages.founders.team') as $member)
            <li>
                <x-card class="h-full items-center text-center">
                    <span class="flex size-20 items-center justify-center rounded-full bg-primary-light font-display text-2xl font-bold text-primary" aria-hidden="true">{{ $initials($member['name']) }}</span>
                    <div class="flex flex-col gap-1">
                        <p class="text-lg font-semibold text-ink-surface">{{ $member['name'] }}</p>
                        <p class="text-sm font-medium text-primary">{{ $member['role'] }}</p>
                    </div>
                    <p class="text-ink">{{ $member['bio'] }}</p>
                </x-card>
            </li>
        @endforeach
    </ul>
</x-page>
