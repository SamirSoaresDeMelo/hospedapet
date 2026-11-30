{{--
    A form of the listing editor, sent in the background (resources/js/listing-editor.js). With
    $confirm it asks the site confirmation first; with $dialog, that dialog closes when it is saved.
--}}
@props(['action', 'method' => 'POST', 'dialog' => null, 'confirm' => null, 'confirmLabel' => null, 'danger' => false])

<form method="POST" action="{{ $action }}" @if ($dialog) data-dialog="{{ $dialog }}" @endif
      @if ($confirm)
          x-on:submit.prevent="$dispatch('confirm-action', { message: @js($confirm), confirm: @js($confirmLabel), danger: @js($danger), then: () => $dispatch('ajax-submit', { form: $el }) })"
      @else
          x-on:submit.prevent="$dispatch('ajax-submit', { form: $el, submitter: $event.submitter })"
      @endif
      {{ $attributes }}>
    @csrf
    @unless (in_array(strtoupper($method), ['GET', 'POST'], true))
        @method($method)
    @endunless
    {{ $slot }}
</form>
