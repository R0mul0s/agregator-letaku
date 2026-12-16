{{--
    Historie cen produktu v obsahu pro roboty (R198, seo/content.blade.php) — stejné věty jako
    ProductPriceHistory.vue a řádek za každý obchod. Data z ProductPriceHistory::for.

    @author Roman Hlaváček
    @created 2026-12-15
--}}
@php
    $prices = app(\App\Support\PriceFormatter::class);
    $price = fn (int $halers): string => $history['unitKey'] === null
        ? $prices->format($halers)
        : __('app.seo.content.unit_price', ['price' => $prices->format($halers), 'unit' => __('app.ui.unit_price_units.'.$history['unitKey'])]);
    $date = fn (string $date): string => \Carbon\CarbonImmutable::parse($date)->format('j. n.');
    $chainName = fn (string $chain): string => \App\Enums\Chain::from($chain)->label();
    $weeks = count($history['weeks']);
    $lowest = $history['lowest'];
@endphp
<h2>{{ __('app.ui.offers.product_history.title', ['name' => $name]) }}</h2>
<p>
    @if ($history['isSteady'])
        {{ __('app.ui.offers.product_history.steady', ['weeks' => $weeks]) }}
    @elseif ($history['isLowest'])
        {{ __('app.ui.offers.product_history.lowest_now', ['weeks' => $weeks]) }}
    @else
        {{ __('app.ui.offers.product_history.lowest_before', ['weeks' => $weeks, 'price' => $price($lowest['price']), 'chain' => $chainName($lowest['chain']), 'date' => $date($lowest['to']), 'offer' => mb_strtolower($lowest['name']) === mb_strtolower($name) ? '' : __('app.ui.offers.product_history.lowest_offer', ['offer' => $lowest['name']])]) }}
    @endif
    {{ __('app.ui.offers.product_history.usual', ['price' => $price($history['usual'])]) }}
    {{ __('app.ui.offers.product_history.offered', ['count' => $history['offeredWeeks'], 'weeks' => $weeks]) }}
</p>
<h3>{{ __('app.ui.offers.product_history.chains_title') }}</h3>
<ul>
    @foreach ($history['chains'] as $row)
        <li>{{ __('app.ui.offers.product_history.chain_line', [
            'chain' => $chainName($row['chain']),
            'weeks' => $row['weeks'],
            'of' => $row['trackedWeeks'],
            'price' => $price($row['lowest']),
            'last' => $row['now'] !== null ? __('app.ui.offers.product_history.chain_line_now', ['price' => $price($row['now'])]) : __('app.ui.offers.product_history.chain_line_last', ['date' => $date($row['lastTo'])]),
        ]) }}</li>
    @endforeach
</ul>
<p>{{ __('app.ui.offers.product_history.note') }}</p>
