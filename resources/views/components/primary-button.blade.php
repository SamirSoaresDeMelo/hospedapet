<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center rounded-lg bg-primary px-5 py-2.5 font-body text-base font-semibold text-neutral-0 transition hover:bg-primary/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
