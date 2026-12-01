{{-- "Opções de cancelamento": RN-11 to RN-18 told to the people, with the values of config/hospedapet.php. --}}
@php
    use App\Support\PolicyText;

    $page = PolicyText::fill(__('pages.cancellation'));
    $rich = fn (string $text): string => preg_replace('/\*\*(.+?)\*\*/', '<strong class="font-semibold text-ink-surface">$1</strong>', e($text));
@endphp

<x-page :title="$page['title']" width="max-w-3xl">
    <p class="-mt-2 text-lg text-neutral-600">{{ $page['intro'] }}</p>

    <x-card>
        <h2 class="text-xl font-semibold text-ink-surface">{{ $page['before_payment_title'] }}</h2>
        <ul class="flex list-disc flex-col gap-2 pl-5 text-ink marker:text-primary">
            @foreach ($page['before_payment'] as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>
    </x-card>

    <x-card>
        <h2 class="text-xl font-semibold text-ink-surface">{{ $page['after_payment_title'] }}</h2>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[32rem] text-left text-ink">
                <thead class="text-sm text-neutral-600">
                    <tr>
                        <th scope="col" class="pb-3 pr-4 font-medium">{{ $page['table']['who'] }}</th>
                        <th scope="col" class="pb-3 pr-4 font-medium">{{ $page['table']['when'] }}</th>
                        <th scope="col" class="pb-3 font-medium">{{ $page['table']['refund'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($page['rows'] as [$who, $when, $refund])
                        <tr class="border-t border-neutral-200 align-top">
                            <td class="py-3 pr-4 font-semibold text-ink-surface">{{ $who }}</td>
                            <td class="py-3 pr-4">{{ $when }}</td>
                            <td class="py-3">{{ $refund }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>

    <x-card>
        <h2 class="text-xl font-semibold text-ink-surface">{{ $page['during_title'] }}</h2>
        <ul class="flex list-disc flex-col gap-2 pl-5 text-ink marker:text-primary">
            @foreach ($page['during'] as $item)
                <li>{!! $rich($item) !!}</li>
            @endforeach
        </ul>
    </x-card>

    <x-card>
        <h2 class="text-xl font-semibold text-ink-surface">{{ $page['release_title'] }}</h2>
        <p class="text-ink">{{ $page['release'] }}</p>
    </x-card>
</x-page>
