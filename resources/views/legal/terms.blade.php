<x-page :title="__('legal.terms_title')" width="max-w-3xl">
    <x-legal-document
        :document="__('legal.terms_document')"
        :version="config('hospedapet.consent_versions.terms')"
        :intro="__('legal.terms_intro')"
        :clauses="__('legal.terms')"
        :definitions="__('legal.definitions')"
    />
</x-page>
