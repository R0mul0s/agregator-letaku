{{--
    E-mailový souhrn nových akcí hlídaných položek (R42) — App\Mail\DigestMail.
    Akce jsou karty jako na webu (třídy v tématu vendor/mail/html/themes/slevohlidka.css).
    HTML bloky bez odsazení a prázdných řádků — jinak je Markdown vezme jako kód nebo text.

    @author Roman Hlaváček
    @created 2026-10-02
--}}
<x-mail::message>
# {{ $greeting }}

{{ $intro }}

@foreach ($items as $item)
<h2>@if ($item['url'])<a href="{{ $item['url'] }}" class="offer-heading-link">{{ $item['name'] }}</a>@else{{ $item['name'] }}@endif <span class="count">{{ trans_choice($countKey, $item['total'], ['count' => $item['total']]) }}</span></h2>
<table class="offers" width="100%" cellpadding="0" cellspacing="0" role="presentation">
@foreach ($item['offers'] as $offer)
<tr><td class="offer">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
<td><span class="offer-name">{{ $offer['name'] }}</span><br><span class="offer-meta">{{ $offer['chain'] }} · {{ $offer['validity'] }}</span>@if ($offer['cardNote'])<br><span class="offer-meta">{{ $offer['cardNote'] }}</span>@endif</td>
<td class="offer-price-cell">@if ($offer['discountPercent'])<span class="offer-discount">−{{ $offer['discountPercent'] }}&nbsp;%</span><br>@endif<span class="offer-price">{{ $offer['price'] ?? __('app.digest.no_price') }}</span></td>
</tr></table>
</td></tr>
<tr><td class="offer-gap">&nbsp;</td></tr>
@endforeach
</table>
@if ($item['more'] > 0)
<p class="offer-more">{{ trans_choice($item['url'] ? 'app.digest.more_email' : 'app.digest.more', $item['more'], ['count' => $item['more']]) }}</p>
@endif
@endforeach

<x-mail::button :url="$button['url']">
{{ $button['label'] }}
</x-mail::button>

{{ $footer['text'] }}

[{{ $footer['unsubscribeLabel'] }}]({{ $unsubscribeUrl }}) · [{{ $footer['settingsLabel'] }}]({{ $footer['settingsUrl'] }})
</x-mail::message>
