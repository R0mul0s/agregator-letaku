<?php

/**
 * Akce, jejíž cena za jednotku je proti ostatním akcím téhož produktu katalogu podezřele nízká
 * nebo vysoká (R196). Najde ji PriceOutliers.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-15
 */

declare(strict_types=1);

namespace App\Domain\Offers\Quality;

use App\Enums\Chain;
use App\Enums\PackageUnit;

final readonly class PriceOutlier
{
    /**
     * @param  int  $price  Veřejná cena balení v haléřích
     * @param  int  $unitPrice  Cena za jednotku v haléřích
     * @param  int  $usualUnitPrice  Obvyklá (medián) cena za jednotku u akcí produktu
     * @param  int  $similar  Kolik dalších akcí obchodu má u produktu stejnou cenu i balení (příchutě, barvy)
     */
    public function __construct(
        public int $offerId,
        public string $offerName,
        public Chain $chain,
        public ?string $sourceUrl,
        public int $productId,
        public string $productName,
        public float $quantity,
        public PackageUnit $unit,
        public int $price,
        public int $unitPrice,
        public int $usualUnitPrice,
        public int $similar = 0,
    ) {}

    /**
     * Je cena podezřele nízká? Jinak je podezřele vysoká.
     */
    public function isCheap(): bool
    {
        return $this->unitPrice < $this->usualUnitPrice;
    }

    /**
     * Kolikrát je cena nižší, nebo vyšší než obvyklá (vždy aspoň 1).
     */
    public function ratio(): float
    {
        return max($this->unitPrice, $this->usualUnitPrice) / max(1, min($this->unitPrice, $this->usualUnitPrice));
    }
}
