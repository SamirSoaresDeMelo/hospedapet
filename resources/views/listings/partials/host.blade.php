@php
    $host = $listing['host'];
@endphp

<section class="flex flex-col gap-[54px]">
    <h2 class="text-2xl font-medium text-ink-surface leading-[normal]">{{ __('listings.meet_your_host') }}</h2>

    <div class="flex flex-col gap-12 lg:flex-row lg:items-start lg:gap-[104px]">
        <div class="flex flex-col items-center gap-10 overflow-clip rounded-xl bg-neutral-50 px-6 py-[31px] shadow-elevation-3 sm:flex-row sm:gap-[100px] sm:self-start sm:pl-20 sm:pr-3">
            <div class="flex w-full max-w-[220px] flex-col items-center gap-3">
                {{-- The placeholder draws its own verified badge, so only an uploaded photo is cut round. --}}
                @if ($host['photo'])
                    <img src="{{ $host['photo'] }}" alt="" class="size-[100px] shrink-0 rounded-full object-cover">
                @else
                    <img src="{{ asset('images/placeholders/avatar-host.svg') }}" alt="" class="size-[100px] shrink-0">
                @endif
                <p class="w-full break-words text-center text-[32px] font-medium leading-tight text-ink-surface">{{ $host['name'] }}</p>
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
            <a href="{{ route('users.show', $host['id']) }}" class="text-base font-medium text-ink-surface underline">{{ __('listings.host_profile') }}</a>
        </div>
    </div>
</section>
