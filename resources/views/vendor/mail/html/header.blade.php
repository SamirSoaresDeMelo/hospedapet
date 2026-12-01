{{-- The header of every e-mail (RF-30): the HospedaPet logo, linking to the site. --}}
@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ asset('images/brand/hospedapet-icon-text-right-light.png') }}" class="logo" alt="{{ config('app.name', 'HospedaPet') }}" width="154" height="90">
</a>
</td>
</tr>
