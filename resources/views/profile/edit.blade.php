<x-page :title="__('layout.profile')" width="max-w-2xl">
    <x-card>
        @include('profile.partials.update-profile-information-form')
    </x-card>

    <x-card>
        @include('profile.partials.update-password-form')
    </x-card>

    <x-card>
        @include('profile.partials.delete-user-form')
    </x-card>
</x-page>
