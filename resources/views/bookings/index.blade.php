@php
    $tabs = ['pet_owner' => route('bookings.index'), 'host' => route('bookings.received')];
    $titles = collect(array_keys($tabs))->mapWithKeys(fn ($tab) => [$tab => __('bookings.lists.'.$tab.'.title')])->all();
@endphp

<x-page :title="__('bookings.panel_title')">
    <div class="flex flex-col gap-6"
         x-data="{
             tab: @js($role),
             loaded: { [@js($role)]: true },
             loading: false,
             urls: @js($tabs),
             titles: @js($titles),
             async show(tab) {
                 if (tab === this.tab) {
                     return;
                 }

                 this.tab = tab;
                 history.pushState({ tab }, '', this.urls[tab]);
                 document.title = document.title.replace(/^[^·]*·/, this.titles[tab] + ' ·');

                 if (! this.loaded[tab]) {
                     this.loading = true;
                     const response = await fetch(this.urls[tab], { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                     this.$refs[tab].innerHTML = await response.text();
                     this.loaded[tab] = true;
                     this.loading = false;
                 }
             },
         }"
         x-on:popstate.window="$event.state?.tab && show($event.state.tab)">
        <x-flash />

        <nav aria-label="{{ __('bookings.lists_label') }}" class="flex flex-wrap gap-2 border-b border-neutral-200" role="tablist">
            @foreach ($tabs as $tab => $url)
                <a href="{{ $url }}" role="tab" x-on:click.prevent="show(@js($tab))" :aria-selected="tab === @js($tab)"
                   class="-mb-px flex items-center gap-2 border-b-2 px-3 py-2 font-semibold transition-colors duration-200"
                   :class="tab === @js($tab) ? 'border-primary text-ink-surface' : 'border-transparent text-neutral-600 hover:text-ink'">
                    {{ __('layout.'.($tab === 'host' ? 'as_host' : 'as_pet_owner')) }}:
                    {{ $titles[$tab] }}
                    <span class="rounded-full bg-neutral-200 px-2 text-sm">{{ $counts[$tab] }}</span>
                </a>
            @endforeach
        </nav>

        @foreach (array_keys($tabs) as $tab)
            <div role="tabpanel" x-ref="{{ $tab }}" class="flex flex-col gap-6"
                 x-show="tab === @js($tab) && loaded[@js($tab)]" @if ($tab !== $role) style="display: none" @endif
                 x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
                @if ($tab === $role)
                    @include('bookings.partials.list')
                @endif
            </div>
        @endforeach

        {{-- Only while a list loads for the first time. --}}
        <div x-show="loading" style="display: none" x-transition.opacity class="flex flex-col gap-4" aria-hidden="true">
            @foreach (range(1, 3) as $placeholder)
                <div class="h-36 animate-pulse rounded-xl bg-neutral-200/70"></div>
            @endforeach
        </div>
    </div>
</x-page>
