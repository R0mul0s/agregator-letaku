<?php

/**
 * Obvyklá cena za jednotku skupiny akcí a hranice, za kterou je cena podezřelá (R196): aspoň
 * `min_ratio`× jiná než medián a zároveň dál než `spread_factor` obvyklých rozptylů skupiny.
 * Odchylky se měří v logaritmech — třikrát levnější je stejně daleko jako třikrát dražší.
 * Používá ho přehled podezřelých cen i historie cen produktu (R198).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-15
 */

declare(strict_types=1);

namespace App\Domain\Offers\Quality;

use Illuminate\Support\Collection;

final readonly class PriceSpread
{
    /** Převod mediánu odchylek (MAD) na směrodatnou odchylku normálního rozdělení. */
    private const MAD_TO_DEVIATION = 1.4826;

    private function __construct(
        /** Medián cen za jednotku v haléřích. */
        public float $usual,
        /** Obvyklý rozptyl jako násobek mediánu: 1,5 = ceny běžně od dvou třetin do jeden a půl násobku. */
        public float $ratio,
        /** Největší běžná odchylka od mediánu (v logaritmu). */
        private float $limit,
    ) {}

    /**
     * Rozptyl skupiny cen; null, když je jich málo na posouzení (`min_offers`).
     *
     * @param  Collection<int, int>  $unitPrices  Kladné ceny za jednotku v haléřích
     */
    public static function of(Collection $unitPrices): ?self
    {
        if ($unitPrices->count() < config()->integer('letaky.data_quality.price_outliers.min_offers')) {
            return null;
        }

        $usual = (float) $unitPrices->median();
        $spread = self::MAD_TO_DEVIATION * (float) $unitPrices->map(fn (int $price): float => abs(log($price / $usual)))->median();

        return new self($usual, exp($spread), max(
            log(config()->float('letaky.data_quality.price_outliers.min_ratio')),
            config()->float('letaky.data_quality.price_outliers.spread_factor') * $spread,
        ));
    }

    /**
     * Liší se cena od obvyklé podezřele moc?
     */
    public function isOutlier(int $unitPrice): bool
    {
        return abs(log($unitPrice / $this->usual)) > $this->limit;
    }
}
