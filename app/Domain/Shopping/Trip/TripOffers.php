<?php

/**
 * Položky nákupu s dnešními akcemi po obchodech pro „Kam na nákup“ (R204) — podklad plánu.
 *
 * Přihlášený má jen svoje obchody a prodejny (Moje obchody), svoje karty a bez akcí, které
 * u hlídané položky skryl („Tohle ne“); jeho minimální sleva se tu nepoužije, jde o to, kde je
 * zboží levněji. Nepřihlášený (a kdo si obchody ještě nevybral) má všechny obchody, jen akce,
 * které platí ve všech prodejnách, a počítáme mu i ceny s kartou — karty jsou zdarma a stránka
 * u ceny řekne, že s kartou je.
 *
 * Jen akce, které dnes platí v prodejnách (bez e-shopů), a jistá shoda — „možná“ (R9) nemusí
 * být hledané zboží. Porovnává se cena za jednotku, a jen mezi akcemi s jednotkou, kterou má
 * většina akcí položky (jako stránka produktu, R195). Akce bez známého balení se nesrovnává —
 * nevíme, kolik zboží za tu cenu je (R205) — a po jednom kusu jen podobné zboží. Podezřele levná akce (špatně přečtené
 * balení, cizí zboží) se vynechá, jinak by vyhrála každé srovnání.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\Shopping\Trip;

use App\Domain\Catalog\CatalogBrowseTree;
use App\Domain\Catalog\CategoryPaths;
use App\Domain\Chains\ShoppingPreferencesScope;
use App\Domain\Matching\MyOffers;
use App\Domain\Offers\LocalCalendar;
use App\Domain\Offers\Quality\PriceSpread;
use App\Domain\Offers\UnitPrice;
use App\Domain\Offers\UserPricing;
use App\Enums\LoyaltyProgram;
use App\Enums\MatchStatus;
use App\Enums\OfferType;
use App\Enums\StoreFormat;
use App\Models\FollowedChain;
use App\Models\Offer;
use App\Models\OfferProduct;
use App\Models\Product;
use App\Models\User;
use App\Models\WatchItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

final class TripOffers
{
    public function __construct(
        private readonly MyOffers $myOffers,
        private readonly UserPricing $pricing,
        private readonly ShoppingPreferencesScope $preferences,
        private readonly LocalCalendar $calendar,
        private readonly CategoryPaths $categories,
    ) {}

    /**
     * Hlídané položky uživatele s akcemi — výchozí nákup přihlášeného; položky v akci první.
     * Bez vybraných obchodů jen položky z katalogu (vlastní slova se hledají jen v nich).
     *
     * @return list<TripItem>
     */
    public function watched(User $user): array
    {
        $items = $this->hasOwnChains($user)
            ? array_map(fn (array $group): TripItem => $this->watchedItem($user, $group), $this->groups($user))
            : $this->products($user, array_values($user->watchItems()->whereNotNull('product_id')->pluck('product_id')->all()));
        // Řazení je stabilní — v obou polovinách zůstane abeceda
        usort($items, fn (TripItem $a, TripItem $b): int => ($a->offers === []) <=> ($b->offers === []));

        return $items;
    }

    /**
     * Vybrané položky v pořadí výběru; neznámý produkt nebo cizí hlídaná položka chybí.
     *
     * @param  list<TripItem>  $watched  Výsledek watched() přihlášeného, jinak prázdné
     * @return list<TripItem>
     */
    public function forSelection(?User $user, TripSelection $selection, array $watched): array
    {
        /** @var array<array-key, TripItem> $items */
        $items = [];
        foreach ($watched as $item) {
            $items[$item->key] = $item;
        }

        $missing = array_values(array_filter($selection->productIds(), fn (int $id): bool => ! isset($items[$id])));
        foreach ($this->products($user, $missing) as $item) {
            $items[$item->key] = $item;
        }

        return self::inOneFormat(array_values(array_filter(array_map(fn (string $key): ?TripItem => $items[$key] ?? null, $selection->keys ?? []))));
    }

    /**
     * V kolika obchodech je dnes který produkt katalogu v akci — dlaždice a hledání při výběru.
     *
     * @return array<int, int> Klíč je ID produktu; produkt bez akce chybí
     */
    public function chainCounts(?User $user): array
    {
        $offers = new Offer()->getTable();
        $assignments = new OfferProduct()->getTable();

        return $this->assignments($user)
            ->join($offers, "{$offers}.id", '=', "{$assignments}.offer_id")
            ->groupBy("{$assignments}.product_id")
            ->toBase()
            ->select("{$assignments}.product_id")
            ->selectRaw('count(distinct chain) as chains')
            ->pluck('chains', 'product_id')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();
    }

    /**
     * Má uživatel vybrané obchody, ze kterých se plán sestaví? Jinak se počítá se všemi.
     */
    public function hasOwnChains(?User $user): bool
    {
        return $user !== null && $user->followedChains()->exists();
    }

    /**
     * Skupiny Mých slev bez minimální slevy uživatele.
     *
     * @return list<array{watchItem: WatchItem, offers: list<array{offer: Offer, status: MatchStatus}>}>
     */
    private function groups(User $user): array
    {
        // Jen v paměti pro tenhle výpočet, neukládá se
        $shopper = clone $user;
        $shopper->min_discount_percent = null;

        return $this->myOffers->forUser($shopper, withMentions: false);
    }

    /**
     * Položka nákupu z hlídané položky.
     *
     * @param  array{watchItem: WatchItem, offers: list<array{offer: Offer, status: MatchStatus}>}  $group
     */
    private function watchedItem(User $user, array $group): TripItem
    {
        $watchItem = $group['watchItem'];
        $product = $watchItem->product;
        $matches = array_values(array_filter($group['offers'], fn (array $match): bool => $match['status'] === MatchStatus::Match));

        return new TripItem(
            $product === null ? TripSelection::watchItemKey($watchItem->id) : (string) $product->id,
            $watchItem->name,
            CatalogBrowseTree::icon($this->categories->department($product?->category_id)),
            $product?->id,
            $this->byChain($user, array_column($matches, 'offer')),
        );
    }

    /**
     * Položky nákupu z produktů katalogu.
     *
     * @param  list<int>  $productIds
     * @return list<TripItem>
     */
    private function products(?User $user, array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $assignments = $this->assignments($user)
            ->whereIn('product_id', $productIds)
            ->with(['offer' => fn ($query) => $query->withoutRaw(), 'offer.stores'])
            ->get()
            ->groupBy('product_id');
        $shopper = $user ?? self::anyCardHolder();

        return array_values(Product::query()->whereKey($productIds)->orderBy('name')->get()->map(function (Product $product) use ($assignments, $shopper): TripItem {
            /** @var Collection<int, OfferProduct> $own */
            $own = $assignments->get($product->id, new Collection);

            return new TripItem(
                (string) $product->id,
                $product->name,
                CatalogBrowseTree::icon($this->categories->department($product->category_id)),
                $product->id,
                $this->byChain($shopper, array_values($own->map(fn (OfferProduct $assignment): Offer => $assignment->offer)->all())),
            );
        })->all());
    }

    /**
     * Jistá přiřazení produktů k akcím, které dnes platí v prodejnách — v obchodech uživatele podle
     * jeho nastavení, jinak ve všech obchodech jen akce platné všude.
     *
     * @return Builder<OfferProduct>
     */
    private function assignments(?User $user): Builder
    {
        $today = $this->calendar->today();
        $followed = $user?->followedChains()->get() ?? new Collection;

        return OfferProduct::query()
            ->where('status', MatchStatus::Match)
            ->whereHas('offer', function (Builder $query) use ($user, $today, $followed): void {
                $query->active()
                    ->notExpired($today)
                    ->where('valid_from', '<=', $today->toDateString())
                    ->where('online_only', false);
                if ($user !== null) {
                    $this->preferences->whereAvailableTo($query, $user);
                }
                if ($followed->isEmpty()) {
                    $query->whereDoesntHave('stores');

                    return;
                }
                $query->where(function (Builder $query) use ($followed): void {
                    foreach ($followed as $chain) {
                        /** @var FollowedChain $chain */
                        $query->orWhere(fn (Builder $query) => $this->preferences->whereFollowed($query, $chain));
                    }
                });
            });
    }

    /**
     * Akce položky po obchodech od nejvýhodnější.
     *
     * @param  list<Offer>  $offers
     * @return array<string, non-empty-list<TripOffer>>
     */
    private function byChain(User $shopper, array $offers): array
    {
        $available = array_values(array_filter($offers, fn (Offer $offer): bool => ! $offer->online_only
            && $this->pricing->isAvailableTo($shopper, $offer)
            && ($this->pricing->price($shopper, $offer) !== null || $offer->offer_type === OfferType::Multibuy)));
        $group = self::dominantGroup($available);
        $tripOffers = $this->tripOffers($shopper, $available, $group);
        $spread = self::spread($tripOffers);
        // Po jednom kusu jen podobné zboží jako v historii cen (R198): avokádo ano, „Hračky“ ne
        if ($group === UnitPrice::SINGLE_PIECE_GROUP && $spread !== null && $spread->ratio > config()->float('letaky.price_history.single_piece_max_spread')) {
            $tripOffers = $this->tripOffers($shopper, $available, UnitPrice::NO_PACKAGE_GROUP);
            $spread = null;
        }

        $byChain = [];
        foreach ($tripOffers as $offer) {
            $isSuspicious = $spread !== null && $offer->comparable && $offer->compareBy < $spread->usual && $spread->isOutlier($offer->compareBy);
            if (! $isSuspicious) {
                $byChain[$offer->offer->chain->value][] = $offer;
            }
        }

        return array_map(function (array $chainOffers): array {
            usort($chainOffers, fn (TripOffer $a, TripOffer $b): int => $a->sortKey() <=> $b->sortKey());

            return $chainOffers;
        }, $byChain);
    }

    /**
     * Akce položky s cenami uživatele; porovnat jde jen ty ze skupiny jednotek `$group`.
     *
     * @param  list<Offer>  $offers
     * @return list<TripOffer>
     */
    private function tripOffers(User $shopper, array $offers, string $group): array
    {
        return array_map(fn (Offer $offer): TripOffer => $this->tripOffer($shopper, $offer, $group), $offers);
    }

    /**
     * Rozptyl porovnatelných cen položky; null, když je jich málo na posouzení.
     *
     * @param  list<TripOffer>  $offers
     */
    private static function spread(array $offers): ?PriceSpread
    {
        return PriceSpread::of(collect($offers)->filter(fn (TripOffer $offer): bool => $offer->comparable)->map(fn (TripOffer $offer): int => $offer->compareBy)->values());
    }

    /**
     * Akce s cenou uživatele a údajem, jestli ji jde porovnat s ostatními.
     */
    private function tripOffer(User $shopper, Offer $offer, string $group): TripOffer
    {
        $price = $this->pricing->price($shopper, $offer);
        $compareBy = UnitPrice::of($price, $offer->quantity === null ? null : (float) $offer->quantity, $offer->unit) ?? $price ?? PHP_INT_MAX;

        return new TripOffer(
            $offer,
            $price,
            $compareBy,
            $price !== null && $price > 0 && $offer->offer_type !== OfferType::Multibuy
                && $group !== UnitPrice::NO_PACKAGE_GROUP && self::comparisonGroup($offer) === $group,
            $price !== null && $price === $offer->loyalty_price && $price !== $offer->price,
        );
    }

    /**
     * Akce jen pro hypermarket a jen pro supermarket téhož obchodu (Albert, Tesco) v jedné prodejně
     * nekoupíte — u každého obchodu zůstane typ prodejny, kde je v akci víc položek nákupu (při
     * shodě hypermarket), a akce platné všude. Kdo má typ prodejny v Mých obchodech, má už jen ten.
     *
     * @param  list<TripItem>  $items
     * @return list<TripItem>
     */
    private static function inOneFormat(array $items): array
    {
        /** @var array<string, array<string, int>> $counts Počet položek podle obchodu a typu prodejny */
        $counts = [];
        foreach ($items as $item) {
            foreach ($item->offers as $chain => $offers) {
                foreach (StoreFormat::cases() as $format) {
                    $counts[$chain][$format->value] = ($counts[$chain][$format->value] ?? 0) + (self::inFormat($offers, $format) === [] ? 0 : 1);
                }
            }
        }
        // Řazení je stabilní — při shodě zůstane pořadí výčtu
        $formats = array_map(function (array $chainCounts): StoreFormat {
            arsort($chainCounts);

            return StoreFormat::from((string) array_key_first($chainCounts));
        }, $counts);

        return array_map(function (TripItem $item) use ($formats): TripItem {
            $offers = [];
            foreach ($item->offers as $chain => $chainOffers) {
                $available = self::inFormat($chainOffers, $formats[$chain]);
                if ($available !== []) {
                    $offers[$chain] = $available;
                }
            }

            return new TripItem($item->key, $item->name, $item->icon, $item->productId, $offers);
        }, $items);
    }

    /**
     * Akce, které platí v typu prodejny — jen v něm, nebo ve všech.
     *
     * @param  list<TripOffer>  $offers
     * @return list<TripOffer>
     */
    private static function inFormat(array $offers, StoreFormat $format): array
    {
        return array_values(array_filter($offers, fn (TripOffer $offer): bool => $offer->offer->store_format === null || $offer->offer->store_format === $format));
    }

    /**
     * Skupina jednotek, kterou má většina akcí položky se známým balením (UnitPrice::comparisonGroup)
     * — cena za kus a za kilo se srovnat nedá. Bez jediného balení NO_PACKAGE_GROUP.
     *
     * @param  list<Offer>  $offers
     */
    private static function dominantGroup(array $offers): string
    {
        $counts = array_count_values(array_map(self::comparisonGroup(...), $offers));
        unset($counts[UnitPrice::NO_PACKAGE_GROUP]);
        arsort($counts);

        return (string) (array_key_first($counts) ?? UnitPrice::NO_PACKAGE_GROUP);
    }

    /**
     * Skupina, ve které jde porovnat cenu akce za jednotku.
     */
    private static function comparisonGroup(Offer $offer): string
    {
        return UnitPrice::comparisonGroup($offer->quantity === null ? null : (float) $offer->quantity, $offer->unit);
    }

    /**
     * Člověk se všemi kartami — pro nepřihlášeného, jen v paměti.
     */
    private static function anyCardHolder(): User
    {
        $user = new User;
        /** @var SupportCollection<int, LoyaltyProgram> $programs */
        $programs = new SupportCollection(LoyaltyProgram::cases());
        $user->loyalty_programs = $programs;

        return $user;
    }
}
