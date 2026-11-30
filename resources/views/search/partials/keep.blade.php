{{-- Hidden copies of the current filters, except those the form edits. Expects $except. --}}
@foreach (request()->except([...$except, 'page']) as $name => $value)
    @if (is_scalar($value) && $value !== '')
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endif
@endforeach
