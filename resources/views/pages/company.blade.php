{{-- "Informações da empresa": what HospedaPet is, its data and what it stands for. --}}
@php
    use App\Support\PolicyText;

    $page = PolicyText::fill(__('pages.company'));
@endphp

<x-page :title="$page['title']" width="max-w-4xl">
    <div class="flex flex-col items-start gap-6 sm:flex-row sm:items-center">
        <img src="{{ asset('images/brand/hospedapet-icon-text-right-light.png') }}" alt="HospedaPet" class="h-24 w-auto max-w-full shrink-0">
        <p class="text-lg text-ink">{{ $page['intro'] }}</p>
    </div>

    <div class="grid gap-6 md:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
        <x-card>
            <h2 class="text-xl font-semibold text-ink-surface">{{ $page['details_title'] }}</h2>
            <dl class="flex flex-col divide-y divide-neutral-200">
                @foreach ($page['details'] as $label => $value)
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="shrink-0 text-neutral-600">{{ $label }}</dt>
                        {{-- Long values, such as the e-mail, wrap instead of widening the page on small screens (RNF-01). --}}
                        <dd class="min-w-0 text-right font-medium text-ink-surface [overflow-wrap:anywhere]">
                            @if (str_contains($value, '@'))
                                <a href="mailto:{{ $value }}" class="underline">{{ $value }}</a>
                            @else
                                {{ $value }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </x-card>

        <x-card>
            <h2 class="text-xl font-semibold text-ink-surface">{{ $page['mission_title'] }}</h2>
            <p class="text-lg text-ink">{{ $page['mission'] }}</p>
            <a href="{{ route('pages.founders') }}" class="self-start font-semibold text-ink-surface underline">{{ $page['founders_link'] }}</a>
        </x-card>
    </div>

    <h2 class="font-display text-2xl font-bold text-ink-surface">{{ $page['values_title'] }}</h2>
    <ul class="grid gap-6 sm:grid-cols-2">
        @foreach ($page['values'] as [$value, $description])
            <li>
                <x-card class="h-full gap-2">
                    <p class="text-lg font-semibold text-primary">{{ $value }}</p>
                    <p class="text-ink">{{ $description }}</p>
                </x-card>
            </li>
        @endforeach
    </ul>
</x-page>
