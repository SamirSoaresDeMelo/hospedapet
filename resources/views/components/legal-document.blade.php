{{--
    Renders a legal document from lang/pt_BR/legal.php: numbered clauses with items,
    lettered lists and tables. Text is escaped first; only **bold** markers become HTML.
--}}
@props(['document', 'version', 'intro' => [], 'clauses' => [], 'definitions' => []])

@php
    $rich = fn (string $text): string => preg_replace('/\*\*(.+?)\*\*/', '<strong class="font-semibold text-ink-surface">$1</strong>', e($text));
@endphp

<x-card class="gap-8 font-body text-sm leading-relaxed text-ink sm:p-10">
    <header class="flex flex-col gap-1 border-b border-neutral-200 pb-6">
        <p class="font-display text-xl font-bold text-ink-surface">{{ $document }}</p>
        <p class="text-xs text-neutral-600">{{ __('legal.version', ['version' => $version]) }} · {{ __('legal.updated_at') }}</p>
    </header>

    @foreach ($intro as $paragraph)
        <p class="sm:text-justify">{!! $rich($paragraph) !!}</p>
    @endforeach

    <nav aria-labelledby="legal-contents" class="rounded-lg bg-neutral-100/60 p-5">
        <p id="legal-contents" class="mb-3 font-display text-base font-bold text-ink-surface">{{ __('legal.contents') }}</p>
        <ol class="grid gap-x-6 gap-y-1 sm:grid-cols-2">
            @foreach ($clauses as $clause)
                <li>
                    <a href="#clausula-{{ $loop->iteration }}" class="hover:underline">{{ $loop->iteration }}. {{ $clause['title'] }}</a>
                </li>
            @endforeach
            @if ($definitions)
                <li><a href="#definicoes" class="hover:underline">{{ __('legal.definitions_title') }}</a></li>
            @endif
        </ol>
    </nav>

    @foreach ($clauses as $clause)
        <section id="clausula-{{ $loop->iteration }}" aria-labelledby="clausula-{{ $loop->iteration }}-titulo" class="flex scroll-mt-6 flex-col gap-3">
            <h2 id="clausula-{{ $loop->iteration }}-titulo" class="flex gap-3 rounded-md bg-ink px-4 py-2 font-display text-base font-bold uppercase tracking-wide text-neutral-0">
                <span class="w-8 shrink-0">{{ $loop->iteration }}.</span>
                <span>{{ $clause['title'] }}</span>
            </h2>

            @foreach ($clause['blocks'] as $block)
                @if (isset($block['list']))
                    <ol class="flex flex-col gap-2 pl-6 sm:pl-12">
                        @foreach ($block['list'] as $item)
                            <li class="flex gap-3 sm:text-justify">
                                <span class="w-5 shrink-0">{{ chr(96 + $loop->iteration) }})</span>
                                <span>{!! $rich($item) !!}</span>
                            </li>
                        @endforeach
                    </ol>
                @elseif (isset($block['rows']))
                    <div class="overflow-x-auto rounded-md border border-neutral-200">
                        <table class="w-full min-w-[32rem] text-left text-xs">
                            <thead class="bg-ink text-neutral-0">
                                <tr>
                                    @foreach ($block['head'] as $heading)
                                        <th scope="col" class="px-3 py-2 font-semibold">{{ $heading }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($block['rows'] as $row)
                                    <tr class="border-t border-neutral-200 even:bg-neutral-100/50">
                                        @foreach ($row as $cell)
                                            @if ($loop->first)
                                                <th scope="row" class="px-3 py-2 align-top font-semibold text-secondary">{{ $cell }}</th>
                                            @else
                                                <td class="px-3 py-2 align-top">{{ $cell }}</td>
                                            @endif
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p @class(['flex gap-3 sm:text-justify', 'pl-6 sm:pl-12' => $block['sub'] ?? false, 'font-semibold text-ink-surface' => $block['strong'] ?? false])>
                        <span @class(['shrink-0', 'w-14' => $block['sub'] ?? false, 'w-9' => ! ($block['sub'] ?? false)])>{{ $block['n'] }}</span>
                        <span class="min-w-0 break-words">{!! $rich($block['text']) !!}</span>
                    </p>
                @endif
            @endforeach
        </section>
    @endforeach

    @if ($definitions)
        <section id="definicoes" aria-labelledby="definicoes-titulo" class="flex scroll-mt-6 flex-col gap-3 border-t border-neutral-200 pt-6">
            <h2 id="definicoes-titulo" class="font-display text-lg font-bold text-ink-surface">{{ __('legal.definitions_title') }}</h2>
            <p>{{ __('legal.definitions_intro') }}</p>
            <dl class="flex flex-col gap-2">
                @foreach ($definitions as $term => $meaning)
                    <div class="sm:text-justify">
                        <dt class="inline font-semibold text-ink-surface">“{{ $term }}”</dt>
                        <dd class="inline">{{ $meaning }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif
</x-card>
