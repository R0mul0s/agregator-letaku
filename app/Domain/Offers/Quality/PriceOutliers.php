<?php

/**
 * Akce s cenou za jednotku, která se výrazně liší od ostatních akcí téhož produktu katalogu
 * (R196) — pro admina na `/kvalita-dat`. Bývá za tím špatně přečtená cena nebo balení (párky
 * Billy s cenou za 100 g místo za kilo), nebo cizí zboží v produktu (sáček koření u krkovice);
 * někdy je cena v pořádku (šafrán mezi kořením), proto jen přehled a žádné upozornění.
 *
 * Porovnávají se akce se stejnou jednotkou (UnitPrice::comparisonGroup). Odchylka se měří
 * násobkem mediánu a musí přesáhnout i obvyklý rozptyl cen produktu: granule a konzervy pro psy
 * se běžně liší čtyřikrát, máslo ne. Rozptyl je medián odchylek od mediánu (MAD) v logaritmech,
 * takže ho samotné chybné ceny nezvětší a „třikrát levnější“ váží stejně jako „třikrát dražší“.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-15
 */

declare(strict_types=1);

namespace App\Domain\Offers\Quality;

use App\Domain\Offers\LocalCalendar;
use App\Domain\Offers\UnitPrice;
use App\Enums\Chain;
use App\Enums\PackageUnit;
use App\Models\Offer;
use Illuminate\Support\Collection;
use stdClass;

final class PriceOutliers
{
    /** Převod mediánu odchylek (MAD) na směrodatnou odchylku normálního rozdělení. */
    private const MAD_TO_DEVIATION = 1.4826;

    public function __construct(private readonly LocalCalendar $calendar) {}

    /**
     * Podezřelé akce, platné i budoucí, od největší odchylky. Akce ve víc produktech je tu jednou
     * (u produktu, kde se liší nejvíc) a stejně drahé varianty zboží jsou jeden řádek.
     *
     * @return list<PriceOutlier>
     */
    public function find(): array
    {
        $outliers = [];
        foreach ($this->pricedOffers()->groupBy(fn (stdClass $row): string => $row->product_id.'|'.$row->group) as $rows) {
            array_push($outliers, ...$this->outliersOf($rows));
        }
        usort($outliers, fn (PriceOutlier $a, PriceOutlier $b): int => [$b->ratio(), $a->offerId] <=> [$a->ratio(), $b->offerId]);

        return $this->mergeVariants(collect($outliers)->unique(fn (PriceOutlier $outlier): int => $outlier->offerId));
    }

    /**
     * Akce přiřazené k produktům katalogu, u kterých jde spočítat cenu za jednotku. Bez modelů —
     * přiřazení jsou desetitisíce.
     *
     * @return Collection<int, stdClass>
     */
    private function pricedOffers(): Collection
    {
        return Offer::query()
            ->active()
            ->notExpired($this->calendar->today())
            ->join('offer_product', 'offer_product.offer_id', '=', 'offers.id')
            ->join('products', 'products.id', '=', 'offer_product.product_id')
            ->whereNotNull('offers.unit')
            ->toBase()
            ->selectRaw(
                'offers.id, offers.name, offers.chain, offers.source_url, offers.quantity, offers.unit, '
                .Offer::PUBLIC_PRICE_SQL.' AS public_price, offer_product.product_id, products.name AS product_name',
            )
            ->orderBy('offers.id')
            ->get()
            ->each(function (stdClass $row): void {
                $row->package_unit = PackageUnit::from($row->unit);
                $row->unit_price = UnitPrice::of($row->public_price === null ? null : (int) $row->public_price, (float) $row->quantity, $row->package_unit);
                $row->group = UnitPrice::comparisonGroup((float) $row->quantity, $row->package_unit);
            })
            ->filter(fn (stdClass $row): bool => $row->unit_price > 0);
    }

    /**
     * Podezřelé akce jedné skupiny (produkt a jednotka); malá skupina se neposuzuje.
     *
     * @param  Collection<int, stdClass>  $rows
     * @return list<PriceOutlier>
     */
    private function outliersOf(Collection $rows): array
    {
        if ($rows->count() < config()->integer('letaky.data_quality.price_outliers.min_offers')) {
            return [];
        }

        $usual = (float) $rows->median('unit_price');
        $deviation = fn (stdClass $row): float => abs(log($row->unit_price / $usual));
        $spread = self::MAD_TO_DEVIATION * (float) $rows->map($deviation)->median();
        $limit = max(
            log(config()->float('letaky.data_quality.price_outliers.min_ratio')),
            config()->float('letaky.data_quality.price_outliers.spread_factor') * $spread,
        );

        return array_values($rows
            ->filter(fn (stdClass $row): bool => $deviation($row) > $limit)
            ->map(fn (stdClass $row): PriceOutlier => new PriceOutlier(
                offerId: (int) $row->id,
                offerName: $row->name,
                chain: Chain::from($row->chain),
                sourceUrl: $row->source_url,
                productId: (int) $row->product_id,
                productName: $row->product_name,
                quantity: (float) $row->quantity,
                unit: $row->package_unit,
                price: (int) $row->public_price,
                unitPrice: $row->unit_price,
                usualUnitPrice: (int) round($usual),
            ))
            ->all());
    }

    /**
     * Varianty téhož zboží (příchutě, barvy: stejný obchod, produkt, cena i balení) jako jeden řádek.
     *
     * @param  Collection<int, PriceOutlier>  $outliers
     * @return list<PriceOutlier>
     */
    private function mergeVariants(Collection $outliers): array
    {
        return array_values($outliers
            ->groupBy(fn (PriceOutlier $outlier): string => implode('|', [
                $outlier->chain->value, $outlier->productId, $outlier->price, $outlier->quantity, $outlier->unit->value,
            ]))
            ->map(function (Collection $variants): PriceOutlier {
                /** @var PriceOutlier $first */
                $first = $variants->first();

                return new PriceOutlier(...[...get_object_vars($first), 'similar' => $variants->count() - 1]);
            })
            ->all());
    }
}
