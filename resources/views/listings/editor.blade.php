@php
    use App\Support\ListingChecklist;
    use App\Support\ListingEditorResponse;

    $exists = $listing->exists;
    $checklist = ListingChecklist::of($listing);
    $menu = [
        'data' => ['icon' => 'M4 6h16M4 12h16M4 18h10', 'done' => ['data', 'photos']],
        'address' => ['icon' => 'M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z', 'done' => ['address']],
        'pets' => ['icon' => 'M8 13a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm8 0a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM4 20c0-2.5 1.8-4 4-4s4 1.5 4 4m0 0c0-2.5 1.8-4 4-4s4 1.5 4 4', 'done' => ['pets']],
        'pricing' => ['icon' => 'M12 3v18m4-14H10a3 3 0 0 0 0 6h4a3 3 0 0 1 0 6H7', 'done' => ['prices']],
        'availability' => ['icon' => 'M4 7h16M4 7v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7M8 3v4m8-4v4', 'done' => []],
        'publish' => ['icon' => 'M5 12l5 5L20 7', 'done' => null],
    ];
    $statusClasses = [
        'draft' => 'border border-neutral-300 bg-neutral-0 text-ink',
        'published' => 'bg-secondary text-neutral-0',
        'paused' => 'bg-honey-light text-ink',
        'archived' => 'border border-neutral-500 bg-neutral-50 text-ink',
    ];
@endphp

<x-site-layout :title="$exists ? $listing->title : __('listings.manage.new')">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 py-8"
         x-data="listingEditor(@js([
             'listing' => $exists ? [...ListingEditorResponse::summary($listing), 'checklist' => $checklist->items] : null,
             'sectionUrl' => $exists ? route('listings.section', [$listing, '__section__']) : null,
             'active' => $section,
             'checklist' => $checklist->items,
             'messages' => ['failed' => __('listings.editor.failed')],
         ]))"
         x-on:ajax-submit.window="send($event.detail)"
         x-on:open-section.window="open($event.detail)">

        {{-- The listing and its status, always in sight (as the titles of the other pages). --}}
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 flex-col gap-2">
                <a href="{{ route('listings.index') }}" class="text-sm font-medium text-neutral-600 hover:underline">← {{ __('listings.manage.title') }}</a>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="break-words font-display text-3xl font-bold text-ink-surface" x-text="listing ? listing.title : @js(__('listings.manage.new'))">{{ $exists ? $listing->title : __('listings.manage.new') }}</h1>
                    <span x-show="listing" x-transition.opacity @unless ($exists) style="display: none" @endunless
                          class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold transition-colors duration-300"
                          :class="listing && @js($statusClasses)[listing.status]" x-text="listing?.status_label">{{ $exists ? __("listings.statuses.{$listing->status->value}") : '' }}</span>
                </div>
            </div>
            <a x-show="listing?.status === 'published'" x-transition.opacity :href="listing ? @js(url('/listings')).concat('/', listing.id) : '#'" style="display: none" class="font-semibold text-ink-surface underline">{{ __('listings.manage.view_action') }}</a>
        </header>

        <div class="grid gap-8 lg:grid-cols-[15rem_1fr] lg:items-start">
            {{-- The steps. Until the listing is saved, only the first one opens. --}}
            <nav aria-label="{{ __('listings.editor.steps') }}" class="flex gap-2 overflow-x-auto pb-2 lg:sticky lg:top-6 lg:flex-col lg:overflow-visible lg:pb-0">
                @foreach ($menu as $key => $item)
                    @php
                        $done = $item['done'] === null ? "listing?.status === 'published'" : ($item['done'] === [] ? 'listing !== null' : collect($item['done'])->map(fn ($check) => "checklist.{$check}")->join(' && '));
                    @endphp
                    <button type="button" x-on:click="open(@js($key))" :disabled="! isEnabled(@js($key))" :aria-current="active === @js($key) ? 'step' : null"
                            class="group flex shrink-0 items-center gap-3 rounded-2xl px-4 py-3 text-left transition-all duration-200 disabled:cursor-not-allowed disabled:opacity-40"
                            :class="active === @js($key) ? 'bg-neutral-50 shadow-elevation-3 text-ink-surface' : 'text-ink hover:bg-neutral-50/70'"
                            @if (! $exists && $key !== 'data') title="{{ __('listings.editor.save_first') }}" @endif>
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full transition-colors duration-300"
                              :class="{{ $done }} ? 'bg-secondary text-neutral-0' : (active === @js($key) ? 'bg-primary text-neutral-0' : 'bg-neutral-200 text-ink')">
                            <svg x-show="! ({{ $done }})" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="{{ $item['icon'] }}" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            <svg x-show="{{ $done }}" style="display: none" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5 9-10" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </span>
                        <span class="flex flex-col">
                            <span class="whitespace-nowrap font-semibold">{{ __("listings.editor.sections.{$key}") }}</span>
                            <span class="hidden text-xs text-neutral-600 lg:block">{{ __("listings.editor.hints.{$key}") }}</span>
                        </span>
                    </button>
                @endforeach
            </nav>

            <div class="relative min-w-0">
                @foreach (ListingEditorResponse::SECTIONS as $key)
                    <section x-ref="section-{{ $key }}" x-show="active === @js($key)" @if ($key !== $section) style="display: none" @endif aria-label="{{ __("listings.editor.sections.{$key}") }}"
                             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-4" x-transition:enter-end="opacity-100 translate-x-0">
                        @if ($key === $section)
                            @include("listings.editor.{$key}", ['listing' => $exists ? $listing->load(['photos', 'rates', 'food.compatibilities', 'unavailablePeriods']) : $listing, 'checklist' => $checklist])
                        @endif
                    </section>
                @endforeach

                {{-- Only while a step loads for the first time. --}}
                <div x-show="loading" style="display: none" x-transition.opacity class="absolute inset-0 flex items-start justify-center rounded-xl bg-neutral-100/60 pt-24" aria-hidden="true">
                    <span class="size-8 animate-spin rounded-full border-2 border-neutral-300 border-t-primary"></span>
                </div>
            </div>
        </div>
    </div>
</x-site-layout>
