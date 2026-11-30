<x-page :title="__('legal.privacy_title')" width="max-w-3xl">
    <x-legal-document
        :document="__('legal.privacy_document')"
        :version="config('hospedapet.consent_versions.privacy')"
        :intro="__('legal.privacy_intro')"
        :clauses="__('legal.privacy')"
    />
</x-page>
