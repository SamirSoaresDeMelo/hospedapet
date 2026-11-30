<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center rounded-lg border border-ink bg-transparent px-5 py-2.5 font-body text-base font-semibold text-ink transition hover:bg-ink/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
