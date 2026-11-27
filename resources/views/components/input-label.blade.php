@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-sm font-medium text-ink-surface']) }}>
    {{ $value ?? $slot }}
</label>
