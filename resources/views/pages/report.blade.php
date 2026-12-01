{{-- "Reporte um problema": open to everyone; the report goes to the log (ReportProblemController). Expects $page. --}}
<x-page :title="__('pages.report.title')" width="max-w-2xl">
    <p class="-mt-2 text-lg text-neutral-600">{{ __('pages.report.intro') }}</p>

    <x-flash />

    <x-card>
        <form method="POST" action="{{ route('pages.report.store') }}" class="flex flex-col gap-4">
            @csrf

            <x-select-field name="category" :label="__('pages.report.category')" :options="__('pages.report.categories')" :placeholder="__('pages.report.choose')" />
            <x-field name="page" :label="__('pages.report.page')" :value="$page" :placeholder="__('pages.report.page_placeholder')" maxlength="255" />
            <x-field type="textarea" name="feedback" :label="__('pages.report.feedback')" :placeholder="__('pages.report.feedback_placeholder')" maxlength="2000" rows="5" required />
            <x-field type="email" name="email" :label="__('pages.report.email')" :value="auth()->user()?->email" :placeholder="__('pages.report.email_placeholder')" maxlength="255" />

            <x-button type="submit" class="self-end px-8">{{ __('pages.report.send') }}</x-button>
        </form>
    </x-card>
</x-page>
