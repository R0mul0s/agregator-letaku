<?php

/**
 * Zastávka plánu „Kam na nákup“ (R204): obchod a co v něm koupit.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\Shopping\Trip;

use App\Enums\Chain;

final readonly class TripStop
{
    /**
     * @param  list<array{item: TripItem, pick: TripOffer, saving: int}>  $items  Položky s vybranou akcí; `saving` je úspora
     *                                                                            v haléřích proti hlavnímu obchodu (jen v druhém)
     */
    public function __construct(
        public Chain $chain,
        public array $items,
    ) {}

    /**
     * Kolik se v obchodě ušetří proti hlavnímu obchodu, v haléřích.
     */
    public function saving(): int
    {
        return array_sum(array_column($this->items, 'saving'));
    }
}
