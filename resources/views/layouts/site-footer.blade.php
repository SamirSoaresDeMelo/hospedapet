@php
    $columns = [
        ['title' => 'layout.footer.support', 'width' => 'sm:w-[199px]', 'links' => [
            'layout.footer.help_center' => route('pages.help'),
            'layout.footer.cancellation_options' => route('pages.cancellation'),
            'layout.footer.report_problem' => route('pages.report'),
        ]],
        ['title' => 'layout.footer.hosting', 'width' => 'sm:w-[289px]', 'links' => [
            'layout.footer.list_your_space' => route('listings.create'),
            'layout.footer.host_resources' => route('pages.host-resources'),
        ]],
        ['title' => 'layout.footer.company', 'width' => 'sm:w-[289px]', 'links' => [
            'layout.footer.founders' => route('pages.founders'),
        ]],
    ];
    $legalLinks = [
        'layout.footer.privacy' => route('legal.privacy'),
        'layout.footer.terms' => route('legal.terms'),
        'layout.footer.company_info' => route('pages.company'),
    ];
    // The profiles of HospedaPet on each network.
    $socialLinks = [
        'social-1' => ['Facebook', 'https://www.facebook.com/hospedapet'],
        'social-2' => ['X (Twitter)', 'https://x.com/hospedapet'],
        'social-3' => ['Instagram', 'https://www.instagram.com/hospedapet'],
    ];
@endphp

<footer class="flex flex-col gap-[65px] bg-ink px-4 pb-6 pt-16 sm:px-10 lg:px-20">
    <div class="flex flex-wrap items-start gap-x-6 gap-y-10">
        <a href="{{ route('home') }}" class="w-full shrink-0 sm:w-[199px]" aria-label="{{ __('layout.home') }}">
            <img src="{{ asset('images/brand/hospedapet-icon-text-right-dark.png') }}" alt="" class="h-16 w-auto rounded-xl">
        </a>

        @foreach ($columns as $column)
            <div class="flex w-full flex-col items-start gap-4 {{ $column['width'] }}">
                <h2 class="text-lg font-semibold text-primary leading-[normal]">{{ __($column['title']) }}</h2>
                @foreach ($column['links'] as $link => $url)
                    <a href="{{ $url }}" class="text-base text-primary-light hover:underline leading-[normal]">{{ __($link) }}</a>
                @endforeach
            </div>
        @endforeach
    </div>

    <div class="flex flex-col gap-6">
        <x-divider variant="primary" />

        <div class="flex flex-col gap-6 font-inter text-sm leading-5 text-primary md:flex-row md:items-center md:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <span>{{ __('layout.footer.copyright', ['year' => now()->year]) }}</span>
                @foreach ($legalLinks as $link => $url)
                    <img src="{{ asset('images/icons/dot-sm-primary.svg') }}" alt="" class="size-0.5">
                    <a href="{{ $url }}" class="hover:underline">{{ __($link) }}</a>
                @endforeach
            </div>

            <nav class="flex items-start gap-4" aria-label="{{ __('layout.footer.social_media') }}">
                @foreach ($socialLinks as $icon => [$network, $url])
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="transition-opacity duration-150 hover:opacity-80" aria-label="{{ __('layout.footer.social_profile', ['network' => $network]) }}">
                        <img src="{{ asset("images/icons/{$icon}.svg") }}" alt="" class="size-6">
                    </a>
                @endforeach
            </nav>
        </div>
    </div>
</footer>
