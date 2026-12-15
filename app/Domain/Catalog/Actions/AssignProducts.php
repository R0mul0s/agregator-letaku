<?php

/**
 * Přiřadí neskončené nabídky k produktům katalogu podle jejich pravidel (R30).
 *
 * Automatická přiřazení se pokaždé spočítají znovu; ruční přiřazení (`is_manual`) a ruční
 * vyřazení (`offer_product_exclusions`) přepočet nemění. Skončené nabídky si přiřazení
 * nechávají jako historii (R10). Spouští se po importu obchodu a po uložení produktu. Skončené
 * nabídky za období historie cen přepočítá denní úklid, ale jen k produktům, kterým se od
 * posledního přepočtu změnila pravidla (R198) — jinak by v historii zůstalo i vyloučené zboží.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Matching\OfferGroups;
use App\Domain\Matching\OfferPrefilter;
use App\Domain\Matching\TextNormalizer;
use App\Domain\Matching\WatchItemMatcher;
use App\Domain\Matching\WatchRule;
use App\Domain\Offers\LocalCalendar;
use App\Domain\Offers\ProductPriceHistory;
use App\Enums\Chain;
use App\Models\Offer;
use App\Models\OfferProduct;
use App\Models\OfferProductExclusion;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class AssignProducts
{
    /** Počet řádků v jednom hromadném zápisu. */
    private const INSERT_CHUNK = 500;

    /** Sloupce nabídky, které párování potřebuje (bez velkého `raw`). */
    private const OFFER_COLUMNS = ['id', 'name', 'brand', 'description', 'variant_note', 'source_category'];

    public function __construct(
        private readonly TextNormalizer $normalizer,
        private readonly WatchItemMatcher $matcher,
        private readonly LocalCalendar $calendar,
        private readonly OfferGroups $groups,
    ) {}

    /**
     * Přepočítá přiřazení neskončených nabídek obchodu ke všem produktům (po importu).
     */
    public function forChain(Chain $chain): void
    {
        $products = Product::query()->get();
        if ($products->isEmpty()) {
            return;
        }

        $this->assign($this->currentOffers()->where('chain', $chain), $products);
    }

    /**
     * Přepočítá přiřazení neskončených nabídek všech obchodů k produktu (po jeho uložení).
     */
    public function forProduct(Product $product): void
    {
        $rule = WatchRule::fromProduct($product, $this->normalizer);
        $offers = $this->currentOffers();
        OfferPrefilter::containingAny($offers, $rule->prefilterTerm());

        $this->assign($offers, new Collection([$product]), $this->currentOffers());
    }

    /**
     * Přepočítá přiřazení skončených a stažených nabídek za období historie cen k produktům, které
     * se od posledního přepočtu změnily (`history_assigned_at`). Vrátí počet přepočítaných produktů.
     */
    public function refreshHistory(): int
    {
        $products = Product::query()
            ->where(fn (Builder $query) => $query->whereNull('history_assigned_at')->orWhereColumn('history_assigned_at', '<', 'updated_at'))
            ->get();
        if ($products->isEmpty()) {
            return 0;
        }

        // Čas před přepočtem — produkt uložený během něj se přepočítá příště znovu
        $startedAt = CarbonImmutable::now();
        foreach (Chain::enabled() as $chain) {
            $this->assign($this->endedOffers()->where('chain', $chain), $products);
        }
        // Bez modelu: zápis by posunul `updated_at` a produkt by se přepočítával každý den
        Product::query()->whereKey($products->modelKeys())->toBase()->update(['history_assigned_at' => $startedAt]);

        return $products->count();
    }

    /**
     * Smaže automatická přiřazení nabídek k produktům a spočítá je znovu.
     *
     * @param  Builder<Offer>  $candidates  Nabídky, které se párují
     * @param  Collection<int, Product>  $products
     * @param  Builder<Offer>|null  $scope  Nabídky, jejichž automatická přiřazení se smažou; null = kandidáti
     */
    private function assign(Builder $candidates, Collection $products, ?Builder $scope = null): void
    {
        // Smazání a nové vložení najednou — pád mezi nimi by nechal produkt bez akcí až do dalšího
        // stažení; uvnitř transakce importu je to jen bod návratu (R170)
        DB::transaction(fn () => $this->reassign($candidates, $products, $scope));
    }

    /**
     * Tělo assign() v transakci.
     *
     * @param  Builder<Offer>  $candidates
     * @param  Collection<int, Product>  $products
     * @param  Builder<Offer>|null  $scope
     */
    private function reassign(Builder $candidates, Collection $products, ?Builder $scope): void
    {
        $productIds = array_map(intval(...), array_values($products->modelKeys()));

        OfferProduct::query()
            ->where('is_manual', false)
            ->whereIn('product_id', $productIds)
            ->whereIn('offer_id', ($scope ?? clone $candidates)->select('id'))
            ->delete();

        $offers = $candidates->get(self::OFFER_COLUMNS);
        $skip = $this->manualPairs($productIds, array_map(intval(...), array_values($offers->modelKeys())));
        $rules = $products->mapWithKeys(fn (Product $product): array => [$product->id => WatchRule::fromProduct($product, $this->normalizer)]);

        $now = CarbonImmutable::now();
        $rows = [];
        foreach ($offers as $offer) {
            $text = $this->matcher->offerText($offer);
            $group = $this->groups->groupOf($offer->source_category, $text);
            foreach ($rules as $productId => $rule) {
                $status = isset($skip[$offer->id.':'.$productId]) ? null : $this->matcher->matchText($rule, $text, $offer->variant_note !== null, $group);
                if ($status !== null) {
                    $rows[] = [
                        'offer_id' => $offer->id,
                        'product_id' => $productId,
                        'status' => $status->value,
                        'is_manual' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        // Souběžné přiřazení stejné dvojice (uložení produktu adminem během importu) nesmí
        // shodit uložení na primárním klíči — dvojice už je přiřazená (R170)
        foreach (array_chunk($rows, self::INSERT_CHUNK) as $chunk) {
            OfferProduct::query()->insertOrIgnore($chunk);
        }
    }

    /**
     * Dvojice nabídka–produkt, které admin opravil ručně (přiřadil nebo vyřadil) — přepočet je nechá být.
     *
     * @param  list<int>  $productIds
     * @param  list<int>  $offerIds
     * @return array<string, true> Klíč „offer_id:product_id“
     */
    private function manualPairs(array $productIds, array $offerIds): array
    {
        if ($offerIds === []) {
            return [];
        }

        $manual = OfferProduct::query()->where('is_manual', true)
            ->whereIn('product_id', $productIds)->whereIn('offer_id', $offerIds)
            ->get(['offer_id', 'product_id']);
        $excluded = OfferProductExclusion::query()
            ->whereIn('product_id', $productIds)->whereIn('offer_id', $offerIds)
            ->get(['offer_id', 'product_id']);

        $pairs = [];
        foreach ([...$manual, ...$excluded] as $pair) {
            $pairs[$pair->offer_id.':'.$pair->product_id] = true;
        }

        return $pairs;
    }

    /**
     * Neskončené nabídky, které obchod nestáhl.
     *
     * @return Builder<Offer>
     */
    private function currentOffers(): Builder
    {
        return Offer::query()->active()->notExpired($this->calendar->today());
    }

    /**
     * Skončené nebo obchodem stažené nabídky za období historie cen.
     *
     * @return Builder<Offer>
     */
    private function endedOffers(): Builder
    {
        $today = $this->calendar->today();

        return Offer::query()
            ->where('valid_to', '>=', ProductPriceHistory::firstWeek($today)->monday()->toDateString())
            ->where(fn (Builder $query) => $query->where('valid_to', '<', $today->toDateString())->orWhereNotNull('withdrawn_at'));
    }
}
