@props(['cents'])

<span {{ $attributes }}>R$&nbsp;{{ number_format($cents / 100, 2, ',', '.') }}</span>
