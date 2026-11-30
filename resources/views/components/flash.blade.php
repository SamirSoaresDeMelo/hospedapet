@php
    // $errors only exists in requests that went through the web middleware.
    $messages = isset($errors) ? $errors->all() : [];
@endphp

@if (session('success'))
    <p role="status" class="animate-fade-in-up rounded-lg border border-secondary bg-neutral-0 px-4 py-3 text-secondary">{{ session('success') }}</p>
@endif

@if ($messages)
    <div role="alert" class="animate-fade-in-up rounded-lg border border-red-700 bg-neutral-0 px-4 py-3 text-red-700">
        <ul class="list-inside list-disc">
            @foreach ($messages as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
