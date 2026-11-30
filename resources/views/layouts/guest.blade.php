<x-site-layout :title="$title">
    @include('home.content')

    <x-auth-dialog :close-href="route('home')" :back-href="$back">
        {{ $slot }}
    </x-auth-dialog>
</x-site-layout>
