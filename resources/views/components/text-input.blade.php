@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border-neutral-300 bg-neutral-0 text-ink shadow-sm focus:border-primary focus:ring-primary']) }}>
