<?php

/**
 * Shrnutí akcí produktu katalogu pro jeho stránku `/akce/camembert` (R158): kolik akcí
 * dnes platí a nejvýhodnější z nich podle ceny za kilo, litr nebo kus. Používá ho červený pruh
 * stránky i titulek a popis pro vyhledávače (SeoMeta), proto jen veřejná cena bez uživatele
 * a všechny obchody. Akce, které ještě nezačaly (R76), se nepočítají.
 *
 * „Od“ v titulku je cena nejvýhodnější akce za jednotku, ne nejnižší cena za kus (R195) — tu má
 * obvykle nejmenší balení. Porovnávají se jen akce s jednotkou, kterou má většina akcí produktu:
 * cena za kus a za litr se srovnat nedá a nejlevnější by vyšel vždycky kus. Jeden kus a balení po
 * víc kusech jsou také dvě skupiny: dílek stavebnice za 1 Kč se s jednou hračkou neporovnává.
 *
 * Výsledek se pamatuje v atributech požadavku — SeoMeta se volá několikrát (šablona, sdílený
 * seoTitle) a pruh stránky chce totéž.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-25
 */

declare(strict_types=1);

namespace App\Domain\Offers;

use App\Enums\Chain;
use App\Enums\OfferType;
use App\Enums\PackageUnit;
use App\Models\Offer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class ProductOfferSummary
{
    /** Skupina akcí na jeden kus, která se neporovnává s balením po víc kusech. */
    private const SINGLE_PIECE_GROUP = 'single-piece';

    /** Skupina akcí bez balení — ceny za jednotku nemají. */
    private const NO_PACKAGE_GROUP = '';

    /** Atribut požadavku se spočítaným shrnutím (+ ID produktu). */
    private const REQUEST_ATTRIBUTE = 'product-offer-summary.';

    public function __construct(
        private readonly OfferSearch $search,
        private readonly LocalCalendar $calendar,
    ) {}

    /**
     * Shrnutí dnes platných akcí produktu; null, když žádná neplatí.
     *
     * @return array{count: int, chains: list<Chain>, from: array{price: int, unitKey: string|null}, best: array{chain: Chain, price: int, unitPrice: int|null, unitKey: string|null, validTo: CarbonImmutable}}|null
     */
    public function for(int $productId): ?array
    {
        $attributes = request()->attributes;
        $key = self::REQUEST_ATTRIBUTE.$productId;
        if (! $attributes->has($key)) {
            $attributes->set($key, $this->build($productId));
        }

        /** @var array{count: int, chains: list<Chain>, from: array{price: int, unitKey: string|null}, best: array{chain: Chain, price: int, unitPrice: int|null, unitKey: string|null, validTo: CarbonImmutable}}|null */
        return $attributes->get($key);
    }

    /**
     * Spočítá shrnutí z akcí v pořadí výpisu produktu (od nejnižší ceny za jednotku).
     *
     * @return array{count: int, chains: list<Chain>, from: array{price: int, unitKey: string|null}, best: array{chain: Chain, price: int, unitPrice: int|null, unitKey: string|null, validTo: CarbonImmutable}}|null
     */
    private function build(int $productId): ?array
    {
        $offers = $this->search->query(null, new OfferFilters(productId: $productId))
            ->where('valid_from', '<=', $this->calendar->today()->toDateString())
            ->get()
            ->filter(fn (Offer $offer): bool => self::publicPrice($offer) !== null)
            ->values();

        $best = self::best($offers);
        if ($best === null) {
            return null;
        }

        $present = array_unique(array_map(fn (Offer $offer): string => $offer->chain->value, $offers->all()));
        $bestPrice = (int) self::publicPrice($best);
        $perUnit = UnitPrice::of($bestPrice, $best->quantity, $best->unit);
        // Akce na více kusů má běžnou cenu kusu — cena za jednotku by mátla (jako na kartě);
        // když je stejná jako cena (balení 1 ks, 1 kg), jen by se opakovala
        $unitPrice = $best->offer_type === OfferType::Multibuy || $perUnit === $bestPrice ? null : $perUnit;
        // „Od 69,90 Kč/kg“ i u balení 1 kg, jen u jednoho kusu by „/ks“ nic neřeklo
        $isSinglePiece = self::comparisonGroup($best) === self::SINGLE_PIECE_GROUP;

        return [
            'count' => $offers->count(),
            'chains' => array_values(array_filter(Chain::cases(), fn (Chain $chain): bool => in_array($chain->value, $present, true))),
            'from' => [
                'price' => $perUnit ?? $bestPrice,
                'unitKey' => $perUnit === null || $isSinglePiece ? null : $best->unit?->unitPriceKey(),
            ],
            'best' => [
                'chain' => $best->chain,
                'price' => $bestPrice,
                'unitPrice' => $unitPrice,
                'unitKey' => $unitPrice === null ? null : $best->unit?->unitPriceKey(),
                'validTo' => $best->valid_to,
            ],
        ];
    }

    /**
     * Nejvýhodnější akce: nejnižší cena za jednotku mezi akcemi s nejčastější jednotkou produktu.
     * Když většina akcí balení nemá, nejnižší cena.
     *
     * @param  Collection<int, Offer>  $offers  V pořadí výpisu produktu — od nejnižší ceny za jednotku, bez balení na konci
     */
    private static function best(Collection $offers): ?Offer
    {
        // Řazení je stabilní — při shodě počtu zůstane první jednotka výpisu
        $group = $offers
            ->groupBy(fn (Offer $offer): string => self::comparisonGroup($offer))
            ->sortByDesc(fn (Collection $group): int => $group->count())
            ->first();
        $best = $group?->first();

        return $best === null || self::comparisonGroup($best) !== self::NO_PACKAGE_GROUP
            ? $best
            : $offers->sortBy(fn (Offer $offer): ?int => self::publicPrice($offer))->first();
    }

    /**
     * Skupina akcí, ve které jde porovnat cenu za jednotku: jednotka balení, jeden kus zvlášť.
     */
    private static function comparisonGroup(Offer $offer): string
    {
        return match (true) {
            $offer->unit === null || $offer->quantity <= 0 => self::NO_PACKAGE_GROUP,
            $offer->unit === PackageUnit::Piece && (float) $offer->quantity === 1.0 => self::SINGLE_PIECE_GROUP,
            default => $offer->unit->value,
        };
    }

    /**
     * Cena bez uživatele jako Offer::PUBLIC_PRICE_SQL — akce jen s kartou svou cenou s kartou.
     */
    private static function publicPrice(Offer $offer): ?int
    {
        return $offer->price ?? $offer->loyalty_price;
    }
}
