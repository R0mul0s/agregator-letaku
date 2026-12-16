<?php

/**
 * Položka nákupu v plánu „Kam na nákup“ (R204): produkt katalogu, nebo hlídaná položka
 * s vlastními slovy, a její dnešní akce po obchodech od nejvýhodnější.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\Shopping\Trip;

use App\Enums\Chain;

final readonly class TripItem
{
    /**
     * @param  array<string, non-empty-list<TripOffer>>  $offers  Akce podle hodnoty obchodu, v obchodě od nejvýhodnější
     */
    public function __construct(
        /** Klíč položky v adrese (TripSelection): ID produktu, nebo `h` + ID hlídané položky. */
        public string $key,
        public string $name,
        public string $icon,
        public ?int $productId,
        public array $offers,
    ) {}

    /**
     * Nejvýhodnější akce položky v obchodě; null, když tam v akci není.
     */
    public function best(Chain $chain): ?TripOffer
    {
        return $this->offers[$chain->value][0] ?? null;
    }

    /**
     * Je položka v akci v obchodě?
     */
    public function isIn(Chain $chain): bool
    {
        return isset($this->offers[$chain->value]);
    }

    /**
     * Nejnižší porovnatelná cena za jednotku ze všech obchodů; null, když porovnat nejde nic.
     */
    public function lowest(): ?int
    {
        $values = [];
        foreach ($this->offers as $offers) {
            if ($offers[0]->comparable) {
                $values[] = $offers[0]->compareBy;
            }
        }

        return $values === [] ? null : min($values);
    }

    /**
     * Je akce nejlevnější ze všech obchodů? Akce, která se porovnat nedá, ne.
     */
    public function isCheapest(TripOffer $offer): bool
    {
        return $offer->comparable && $offer->compareBy === $this->lowest();
    }
}
