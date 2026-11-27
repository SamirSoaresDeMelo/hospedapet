@php
    $columns = [
        ['title' => 'layout.footer.support', 'width' => 'sm:w-[199px]', 'links' => ['layout.footer.help_center', 'layout.footer.cancellation_options', 'layout.footer.report_problem']],
        ['title' => 'layout.footer.hosting', 'width' => 'sm:w-[289px]', 'links' => ['layout.footer.list_your_space', 'layout.footer.host_resources']],
        ['title' => 'layout.footer.company', 'width' => 'sm:w-[289px]', 'links' => ['layout.footer.founders']],
    ];
    $legalLinks = [
        'layout.footer.privacy' => route('legal.privacy'),
        'layout.footer.terms' => route('legal.terms'),
        'layout.footer.company_info' => '#',
    ];
@endphp

<footer class="flex flex-col gap-8 bg-ink px-4 pb-5 pt-8 sm:gap-[65px] sm:px-10 sm:pb-6 sm:pt-16 lg:px-20">
    <div class="grid grid-cols-2 items-start gap-x-4 gap-y-6 sm:flex sm:flex-wrap sm:gap-x-6 sm:gap-y-10">
        @foreach ($columns as $column)
            <div class="flex flex-col items-start gap-2 sm:gap-4 {{ $column['width'] }}">
                <h2 class="text-sm font-semibold text-primary leading-[normal] sm:text-lg sm:leading-[normal]">{{ __($column['title']) }}</h2>
                @foreach ($column['links'] as $link)
                    <a href="#" class="text-sm text-primary-light hover:underline leading-[normal] sm:text-base sm:leading-[normal]">{{ __($link) }}</a>
                @endforeach
            </div>
        @endforeach
    </div>

    <div class="flex flex-col gap-4 sm:gap-6">
        <x-divider variant="primary" />

        <div class="flex flex-col gap-4 font-inter text-xs leading-5 text-primary sm:gap-6 sm:text-sm md:flex-row md:items-center md:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <span>{{ __('layout.footer.copyright', ['year' => now()->year]) }}</span>
                @foreach ($legalLinks as $link => $url)
                    <img src="{{ asset('images/icons/dot-sm-primary.svg') }}" alt="" class="size-0.5">
                    <a href="{{ $url }}" class="hover:underline">{{ __($link) }}</a>
                @endforeach
            </div>

            <div class="flex items-start gap-10">
                <button type="button" class="flex items-center gap-1 font-medium underline">
                    <img src="{{ asset('images/icons/globe-primary.svg') }}" alt="">
                    {{ __('layout.footer.current_language') }}
                </button>

                <div class="flex items-start gap-4" aria-label="{{ __('layout.footer.social_media') }}">
                    @foreach (['social-1', 'social-2', 'social-3'] as $icon)
                        <a href="#">
                            <img src="{{ asset("images/icons/{$icon}.svg") }}" alt="" class="size-6">
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</footer>
