{{--
    An on/off switch in the style of iOS, built on a real checkbox so it is sent with the form,
    toggled by the label and reachable by keyboard. Other attributes (x-model...) go to the input.
--}}
@props(['name', 'value' => '1', 'checked' => false, 'label', 'size' => 'md'])

@php
    $track = $size === 'sm' ? 'h-6 w-10 peer-checked:[&>span]:translate-x-4' : 'h-[31px] w-[51px] peer-checked:[&>span]:translate-x-5';
    $knob = $size === 'sm' ? 'size-5' : 'size-[27px]';
@endphp

<label class="inline-flex cursor-pointer select-none items-center gap-3">
    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked($checked) {{ $attributes->merge(['class' => 'peer sr-only']) }}>
    <span @class([
        'relative shrink-0 rounded-full bg-neutral-300 transition-colors duration-200 ease-out peer-checked:bg-secondary peer-focus-visible:ring-2 peer-focus-visible:ring-primary peer-focus-visible:ring-offset-2',
        $track,
    ]) aria-hidden="true">
        <span @class(['absolute left-0.5 top-0.5 rounded-full bg-neutral-0 shadow-[0_3px_8px_rgba(0,0,0,0.15),0_3px_1px_rgba(0,0,0,0.06)] transition-transform duration-200 ease-out', $knob])></span>
    </span>
    <span @class(['text-ink', 'text-sm' => $size === 'sm', 'font-medium' => $size !== 'sm'])>{{ $label }}</span>
</label>
