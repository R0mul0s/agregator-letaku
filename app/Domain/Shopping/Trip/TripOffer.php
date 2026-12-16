<?php

/**
 * Akce jedné položky nákupu v plánu „Kam na nákup“ (R204) s cenou, kterou za ni člověk zaplatí,
 * a cenou za jednotku, podle které se obchody porovnávají.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\Shopping\Trip;

use App\Models\Offer;

final readonly class TripOffer
{
    public function __construct(
        public Offer $offer,
        /** Zaplacená cena v haléřích; null jen u akce na více kusů bez běžné ceny. */
        public ?int $price,
        /** Hodnota k porovnání v haléřích: cena za jednotku, u zboží bez balení cena (jen k řazení). */
        public int $compareBy,
        /**
         * Jde cenu porovnat s ostatními akcemi položky? Ne u akce na více kusů (cena kusu platí
         * jen při koupi víc kusů), bez známého balení a u balení v jiné jednotce, než má většina akcí položky.
         */
        public bool $comparable,
        /** Platí cena jen s kartou nebo aplikací obchodu? */
        public bool $withCard,
    ) {}

    /**
     * Klíč řazení: porovnatelné od nejlevnější za jednotku, pak ostatní.
     *
     * @return array{bool, int, int, int}
     */
    public function sortKey(): array
    {
        return [! $this->comparable, $this->compareBy, $this->price ?? PHP_INT_MAX, $this->offer->id];
    }

    /**
     * O kolik haléřů je tahle akce výhodnější než jiná, na množství zboží v balení té druhé;
     * 0, když se ceny porovnat nedají nebo výhodnější není.
     */
    public function savingAgainst(self $other): int
    {
        if (! $this->comparable || ! $other->comparable || $other->price === null || $other->compareBy <= 0) {
            return 0;
        }

        return max(0, (int) round($other->price * (1 - $this->compareBy / $other->compareBy)));
    }
}
