<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center rounded-lg bg-red-700 px-5 py-2.5 font-body text-base font-semibold text-neutral-0 transition hover:bg-red-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-700 focus-visible:ring-offset-2']) }}>
    {{ $slot }}
</button>
