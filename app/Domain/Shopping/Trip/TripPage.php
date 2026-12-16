<?php

/**
 * „Kam na nákup“ (R204) pro stránku: plán pro výběr z adresy, produkty k vybrání a výchozí
 * nákup. Skládá TripOffers (akce položek) a TripPlanner (obchody) a převádí je na data pro Vue.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\Shopping\Trip;

use App\Domain\Account\Onboarding;
use App\Domain\Catalog\CatalogBrowseTree;
use App\Domain\Catalog\CategoryPaths;
use App\Domain\Offers\OfferPages;
use App\Domain\Offers\OfferPresenter;
use App\Enums\Chain;
use App\Models\Product;
use App\Models\User;

final class TripPage
{
    /** Odkud se výběr vzal: z adresy, z hlídaných položek, nebo ukázkový nákup. */
    public const SOURCE_URL = 'url';

    public const SOURCE_WATCHED = 'watched';

    public const SOURCE_SAMPLE = 'sample';

    public function __construct(
        private readonly TripOffers $offers,
        private readonly TripPlanner $planner,
        private readonly OfferPresenter $presenter,
        private readonly OfferPages $pages,
        private readonly Onboarding $onboarding,
        private readonly CategoryPaths $categories,
    ) {}

    /**
     * Položky a plán výběru: bez položek v adrese hlídané položky přihlášeného, jinak běžný nákup
     * z konfigurace — výsledek je vidět hned, ne až po vyplnění.
     *
     * @return array{plan: TripPlan, items: list<TripItem>, watched: list<TripItem>, source: string}
     */
    public function resolve(?User $user, TripSelection $selection): array
    {
        $watched = $user === null ? [] : $this->offers->watched($user);
        $source = self::SOURCE_URL;
        if ($selection->keys === null) {
            $source = $watched === [] ? self::SOURCE_SAMPLE : self::SOURCE_WATCHED;
            $keys = $watched === [] ? $this->sampleKeys() : array_map(fn (TripItem $item): string => $item->key, $watched);
            $selection = $selection->withKeys(array_slice($keys, 0, config()->integer('letaky.shopping_trip.max_items')));
        }
        $items = $this->offers->forSelection($user, $selection, $watched);

        return ['plan' => $this->planner->plan($items, $selection), 'items' => $items, 'watched' => $watched, 'source' => $source];
    }

    /**
     * Plán pro Vue.
     *
     * @param  list<TripItem>  $watched  Hlídané položky — u nich se hlídání nenabízí
     * @return array{stores: list<array<string, mixed>>, stops: list<array<string, mixed>>, seconds: list<array<string, mixed>>, missing: list<array<string, mixed>>}
     */
    public function plan(?User $user, TripPlan $plan, array $watched): array
    {
        $storeCodes = $user?->selectedStoreCodes() ?? [];
        $main = $plan->stops[0] ?? null;
        $watchedKeys = array_map(fn (TripItem $item): string => $item->key, $watched);

        return [
            'stores' => array_map(fn (array $store): array => [
                'chain' => $store['chain']->value,
                'count' => $store['count'],
                'cheapest' => $store['cheapest'],
                'active' => $store['chain'] === $main?->chain,
            ], $plan->stores),
            'stops' => array_map(fn (TripStop $stop): array => $this->stop($stop, $storeCodes), $plan->stops),
            'seconds' => array_map(fn (array $second): array => [
                'chain' => $second['chain']->value,
                'added' => $second['added'],
                'saving' => $second['saving'],
                'active' => $second['chain'] === ($plan->stops[1] ?? null)?->chain,
            ], $plan->seconds),
            'missing' => array_map(fn (TripItem $item): array => [
                'key' => $item->key,
                'name' => $item->name,
                'icon' => $item->icon,
                // Co hlídat, dokud v akci není (WatchOfferButton.vue)
                'watch' => ['productId' => $item->productId, 'name' => $item->name, 'watched' => in_array($item->key, $watchedKeys, true)],
                // Kde jinde v akci je — pořadí obchodů jako všude
                'chains' => array_values(array_map(
                    fn (Chain $chain): string => $chain->value,
                    array_filter(Chain::cases(), $item->isIn(...)),
                )),
            ], $plan->missing),
        ];
    }

    /**
     * Produkty k vybrání: hlídané položky přihlášeného, produkty běžného nákupu po odděleních
     * a celý katalog pro hledání.
     *
     * @param  list<TripItem>  $watched
     * @return array{watched: list<array{key: string, name: string, icon: string, chains: int}>, departments: list<array{department: string, icon: string, keys: list<string>}>, products: list<array{key: string, name: string, categoryName: string|null, icon: string, chains: int}>}
     */
    public function picker(?User $user, array $watched): array
    {
        $chainCounts = $this->offers->chainCounts($user);
        $watchedKeys = array_map(fn (TripItem $item): string => $item->key, $watched);

        return [
            'watched' => array_map(fn (TripItem $item): array => [
                'key' => $item->key,
                'name' => $item->name,
                'icon' => $item->icon,
                'chains' => count($item->offers),
            ], $watched),
            // Co je mezi hlídanými, se v odděleních neopakuje
            'departments' => array_values(array_filter(array_map(fn (array $group): array => [
                'department' => $group['department'],
                'icon' => $group['icon'],
                'keys' => array_values(array_diff(array_map(strval(...), $group['productIds']), $watchedKeys)),
            ], $this->onboarding->featuredProducts()), fn (array $group): bool => $group['keys'] !== [])),
            'products' => array_values(Product::query()->orderBy('name')->get()->map(fn (Product $product): array => [
                'key' => (string) $product->id,
                'name' => $product->name,
                'categoryName' => $this->categories->name($product->category_id),
                'icon' => CatalogBrowseTree::icon($this->categories->department($product->category_id)),
                'chains' => $chainCounts[$product->id] ?? 0,
            ])->all()),
        ];
    }

    /**
     * Zastávka pro Vue.
     *
     * @param  list<string>  $storeCodes
     * @return array<string, mixed>
     */
    private function stop(TripStop $stop, array $storeCodes): array
    {
        return [
            'chain' => $stop->chain->value,
            'genitive' => $stop->chain->genitive(),
            'url' => $this->pages->chainUrl($stop->chain),
            'saving' => $stop->saving(),
            'items' => array_map(fn (array $row): array => [
                'key' => $row['item']->key,
                'name' => $row['item']->name,
                'icon' => $row['item']->icon,
                'saving' => $row['saving'],
                'cheapest' => $row['item']->isCheapest($row['pick']),
                'withCard' => $row['pick']->withCard,
                'offer' => $this->offer($row['pick'], $storeCodes),
                'alternatives' => $this->alternatives($row['item'], $stop->chain, $row['pick']),
            ], $stop->items),
        ];
    }

    /**
     * Akce pro řádek a okno s detailem.
     *
     * @param  list<string>  $storeCodes
     * @return array<string, mixed>
     */
    private function offer(TripOffer $tripOffer, array $storeCodes): array
    {
        // Cena, kterou člověk zaplatí — okno s detailem i cena za jednotku se podle ní řídí (R162)
        return [...$this->presenter->toPage($tripOffer->offer, $storeCodes), 'userPrice' => $tripOffer->price];
    }

    /**
     * Jiné výrobky téže položky v obchodě na výměnu, od nejvýhodnějšího.
     *
     * @return list<array<string, mixed>>
     */
    private function alternatives(TripItem $item, Chain $chain, TripOffer $pick): array
    {
        $others = array_values(array_filter($item->offers[$chain->value], fn (TripOffer $offer): bool => $offer !== $pick));

        return array_map(fn (TripOffer $offer): array => [
            'id' => $offer->offer->id,
            'name' => $offer->offer->name,
            'imageUrl' => $offer->offer->image_url,
            'packageText' => $offer->offer->package_text,
            'quantity' => $offer->offer->quantity,
            'unit' => $offer->offer->unit?->value,
            'price' => $offer->price,
            'unitPrice' => $offer->comparable && $offer->compareBy !== $offer->price ? $offer->compareBy : null,
            'unitPriceUnit' => $offer->offer->unit?->unitPriceKey(),
            'promotionText' => $offer->comparable ? null : $offer->offer->promotion_text,
            'withCard' => $offer->withCard,
        ], array_slice($others, 0, config()->integer('letaky.shopping_trip.max_alternatives')));
    }

    /**
     * Klíče produktů ukázkového nákupu v pořadí konfigurace; produkt, který v katalogu není,
     * se vynechá.
     *
     * @return list<string>
     */
    private function sampleKeys(): array
    {
        $names = config()->array('letaky.shopping_trip.sample_products');
        $ids = Product::query()->whereIn('name', $names)->pluck('id', 'name');

        return array_values(array_filter(array_map(
            fn (mixed $name): ?string => $ids->has($name) ? (string) $ids->get($name) : null,
            $names,
        )));
    }
}
