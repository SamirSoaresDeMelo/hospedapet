@php
    $host = $listing['host'];
@endphp

<section class="flex flex-col gap-[54px]">
    <h2 class="text-2xl font-medium text-ink-surface leading-[normal]">{{ __('listings.meet_your_host') }}</h2>

    <div class="flex flex-col gap-12 lg:flex-row lg:items-start lg:gap-[104px]">
        <div class="flex flex-col items-center gap-10 overflow-clip rounded-xl bg-neutral-50 px-6 py-[31px] shadow-elevation-3 sm:flex-row sm:gap-[100px] sm:self-start sm:pl-20 sm:pr-3">
            <div class="flex w-[126px] flex-col items-center">
                <img src="{{ $host['photo'] ?? asset('images/placeholders/avatar-host.svg') }}" alt="" class="size-[100px] rounded-full object-cover">
                <div class="flex w-full flex-col items-center gap-1">
                    <p class="w-full text-center text-[40px] font-medium text-ink-surface leading-[normal]">{{ $host['name'] }}</p>
                    @if ($host['is_superhost'] ?? false)
                        <p class="flex w-full items-center gap-[7px] text-xl font-medium text-neutral-500 leading-[normal]">
                            <img src="{{ asset('images/icons/award.svg') }}" alt="" class="size-4">
                            {{ __('listings.superhost') }}
                        </p>
                    @endif
                </div>
            </div>

            <dl class="flex w-[190px] flex-col gap-3">
                <div class="flex flex-col-reverse gap-1">
                    <dt class="text-lg text-ink leading-[normal]">{{ __('listings.reviews_label') }}</dt>
                    <dd class="text-[28px] font-medium text-ink-surface leading-[normal]">{{ $host['reviews_count'] }}</dd>
                </div>
                <x-divider variant="light" />
                <div class="flex flex-col-reverse gap-1">
                    <dt class="text-lg text-ink leading-[normal]">{{ __('listings.stars_label') }}</dt>
                    <dd class="flex items-center gap-1 text-[28px] font-medium text-ink-surface leading-[normal]">
                        {{ $host['reviews_count'] > 0 ? number_format($host['rating'], 1, ',', '') : __('listings.new') }}
                        <span class="flex size-5 justify-center">
                            <img src="{{ asset('images/icons/star-md.svg') }}" alt="">
                        </span>
                    </dd>
                </div>
                <x-divider variant="light" />
                <div class="flex flex-col-reverse gap-1">
                    <dt class="text-lg text-ink leading-[normal]">{{ __('listings.months_hosting') }}</dt>
                    <dd class="text-[28px] font-medium text-ink-surface leading-[normal]">{{ $host['months_hosting'] }}</dd>
                </div>
            </dl>
        </div>

        <div class="flex flex-col items-start gap-[41px] lg:w-[628px]">
            @if ($host['is_superhost'] ?? false)
                <div class="flex flex-col gap-3.5">
                    <h3 class="text-lg font-medium text-ink-surface leading-[normal]">{{ __('listings.is_superhost', ['name' => $host['name']]) }}</h3>
                    <p class="text-base text-ink leading-[normal]">{{ __('listings.superhost_description') }}</p>
                </div>
            @endif

            @isset($host['response_rate'])
                <div class="flex flex-col gap-3.5">
                    <h3 class="text-lg font-medium text-ink-surface leading-[normal]">{{ __('listings.host_info') }}</h3>
                    <div class="flex flex-col gap-1 text-base text-ink leading-[normal]">
                        <p>{{ __('listings.response_rate', ['rate' => $host['response_rate']]) }}</p>
                        <p>{{ __('listings.response_time', ['time' => $host['response_time']]) }}</p>
                    </div>
                </div>
            @endisset

            @isset($host['id'])
                <a href="{{ route('users.show', $host['id']) }}" class="text-base font-medium text-ink-surface underline">{{ __('listings.host_profile') }}</a>
            @endisset
        </div>
    </div>
</section>
