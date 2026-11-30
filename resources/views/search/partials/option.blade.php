{{-- One option of a list filter: a link to the same search with the value changed. Expects $field, $value, $label and $current. --}}
@php
    $query = array_filter([...request()->except([$field, 'page']), $field => $value], fn ($item) => $item !== null && $item !== '');
    $selected = (string) $current === (string) $value;
@endphp

<a href="{{ route('listings.search', $query) }}"
   @class([
       'flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-base transition-colors duration-150',
       'bg-neutral-100 font-semibold text-ink-surface' => $selected,
       'text-ink hover:bg-neutral-100' => ! $selected,
   ])
   @if ($selected) aria-current="true" @endif>
    {{ $label }}
    @if ($selected)
        <svg class="size-5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5 9-10" stroke-linecap="round" stroke-linejoin="round" /></svg>
    @endif
</a>
