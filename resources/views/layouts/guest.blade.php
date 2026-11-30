<x-site-layout :title="$title">
    @include('home.content')

    <x-slot:overlay>
        <x-auth-dialog :close-href="route('home')" :back-href="$back">
            {{ $slot }}
        </x-auth-dialog>
    </x-slot:overlay>
</x-site-layout>
