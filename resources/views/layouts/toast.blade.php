{{--
    Short messages of the actions done without reloading the page. Any element sends one with
    $dispatch('toast', { message: '…', error: false }).
--}}
<div x-data="{ items: [], counter: 0, show(detail) { const id = ++this.counter; this.items.push({ id, ...detail }); setTimeout(() => this.items = this.items.filter((item) => item.id !== id), 4000); } }"
     x-on:toast.window="show($event.detail)"
     class="pointer-events-none fixed inset-x-0 bottom-6 z-[70] flex flex-col items-center gap-2 px-4" aria-live="polite">
    <template x-for="item in items" :key="item.id">
        <p x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-3" x-transition:enter-end="opacity-100 translate-y-0"
           class="pointer-events-auto max-w-md animate-fade-in-up rounded-xl px-5 py-3 text-sm font-medium shadow-elevation-3"
           :class="item.error ? 'bg-red-700 text-neutral-0' : 'bg-ink-surface text-neutral-50'"
           :role="item.error ? 'alert' : 'status'"
           x-text="item.message"></p>
    </template>
</div>
