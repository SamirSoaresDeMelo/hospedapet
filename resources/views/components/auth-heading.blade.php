{{-- Title of an account screen, optionally with the brand logo above it (Figma "Login/Register"). --}}
@props(['title', 'subtitle' => null, 'logo' => false])

<header class="flex flex-col items-center gap-3 text-center">
    @if ($logo)
        <img src="{{ asset('images/brand/hospedapet-icon-text-below-light.png') }}" alt="" class="h-[120px] w-auto">
    @endif
    <h1 id="auth-title" class="font-display text-[28px] font-bold leading-tight text-ink-surface">{{ $title }}</h1>
    @if ($subtitle)
        <p class="max-w-md text-base text-ink">{{ $subtitle }}</p>
    @endif
</header>
