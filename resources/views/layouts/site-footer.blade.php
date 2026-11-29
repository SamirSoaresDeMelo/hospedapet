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

<footer class="flex flex-col gap-[65px] bg-ink px-4 pb-6 pt-16 sm:px-10 lg:px-20">
    <div class="flex flex-wrap items-start gap-x-6 gap-y-10">
        @foreach ($columns as $column)
            <div class="flex w-full flex-col items-start gap-4 {{ $column['width'] }}">
                <h2 class="text-lg font-semibold text-primary leading-[normal]">{{ __($column['title']) }}</h2>
                @foreach ($column['links'] as $link)
                    <a href="#" class="text-base text-primary-light hover:underline leading-[normal]">{{ __($link) }}</a>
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
