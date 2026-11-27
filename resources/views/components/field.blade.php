@props(['name', 'label', 'type' => 'text', 'value' => null, 'options' => null, 'placeholder' => null])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', str_replace('.', '_', $key));
    $current = $type === 'password' || $type === 'file' ? null : old($key, $value);
    $control = 'w-full rounded-lg border-neutral-300 bg-neutral-0 text-ink focus:border-primary focus:ring-primary';
@endphp

<div class="flex min-w-0 flex-col gap-1">
    <label for="{{ $id }}" class="text-sm font-medium text-ink-surface">{{ $label }}</label>

    @if ($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('id')->merge(['class' => $control]) }}>
            @if ($placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('id')->merge(['class' => $control, 'rows' => 4]) }}>{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" @if ($placeholder) placeholder="{{ $placeholder }}" @endif {{ $attributes->except('id')->merge(['class' => $control]) }}>
    @endif

    @error($key)
        <p class="text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
