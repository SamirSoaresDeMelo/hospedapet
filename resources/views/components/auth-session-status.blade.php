@props(['status'])

@if ($status)
    <p role="status" {{ $attributes->merge(['class' => 'animate-fade-in-up rounded-lg border border-secondary bg-neutral-0 px-4 py-3 text-center text-secondary']) }}>
        {{ $status }}
    </p>
@endif
