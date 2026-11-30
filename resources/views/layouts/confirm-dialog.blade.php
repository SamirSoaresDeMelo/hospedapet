{{--
    The confirmation of the site, in place of the browser one. A form asks for it with
    x-on:submit.prevent="$dispatch('confirm-action', { message: '…', form: $el })" and is sent only
    when the person confirms. Optional: title, confirm (button text) and danger (red button).
--}}
<div x-data="{
         open: false,
         title: '',
         message: '',
         confirmLabel: '',
         danger: false,
         form: null,
         ask(detail) {
             this.title = detail.title ?? @js(__('layout.confirm.title'));
             this.message = detail.message ?? '';
             this.confirmLabel = detail.confirm ?? @js(__('layout.confirm.yes'));
             this.danger = Boolean(detail.danger);
             this.form = detail.form ?? null;
             this.open = true;
             this.$nextTick(() => document.getElementById('confirm-dialog-accept')?.focus());
         },
         accept() {
             this.open = false;
             this.form?.submit();
         },
     }"
     x-on:confirm-action.window="ask($event.detail)"
     x-on:keydown.escape.window="open = false"
     x-effect="pageScroll.set('confirm-dialog', open)">
    <template x-teleport="body">
        <div x-show="open" style="display: none" x-transition.opacity.duration.200ms
             class="fixed inset-0 z-[60] overflow-y-auto overscroll-contain bg-ink/40 px-4 py-10" role="alertdialog" aria-modal="true" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-message"
             x-on:click.self="open = false">
            <div class="flex min-h-full items-center justify-center" x-on:click.self="open = false">
                <section class="flex w-full max-w-md animate-pop-in flex-col gap-4 rounded-[30px] bg-neutral-50 px-6 py-6 shadow-elevation-3 sm:px-8">
                    <h2 id="confirm-dialog-title" class="font-display text-2xl font-bold text-ink-surface" x-text="title"></h2>
                    <p id="confirm-dialog-message" class="text-ink" x-text="message"></p>
                    <div class="mt-2 flex flex-wrap justify-end gap-3">
                        <x-button variant="tertiary" class="h-[47px] px-6" x-on:click="open = false">{{ __('layout.confirm.cancel') }}</x-button>
                        <button type="button" id="confirm-dialog-accept" x-on:click="accept()" x-text="confirmLabel"
                                class="inline-flex h-[47px] items-center justify-center rounded-lg px-6 font-body text-lg font-semibold text-neutral-0 transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2"
                                :class="danger ? 'bg-red-700 hover:bg-red-800' : 'bg-primary hover:bg-primary/90'"></button>
                    </div>
                </section>
            </div>
        </div>
    </template>
</div>
