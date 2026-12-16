<?php

/**
 * Kam na nákup (R204): z položek a jejich dnešních akcí vybere hlavní obchod a — jen když se to
 * vyplatí — druhý. Víc než dvě zastávky neradíme, nikdo kvůli slevám neobjede pět obchodů.
 *
 * Hlavní obchod je ten, kde je v akci nejvíc položek; při shodě kde je jich nejvíc nejlevněji,
 * pak kde jsou ceny za jednotku v průměru nejblíž nejnižším. Druhý obchod přidá položky, které
 * v hlavním v akci nejsou, a ty, které má levněji. Položka navíc se počítá jako úspora
 * `letaky.shopping_trip.min_saving` a obchod se nabídne, jen když dohromady dá aspoň tolik.
 *
 * Úspora je vždy na množství zboží z hlavního obchodu: kilo jablek za 35 Kč a za 15 Kč je 20 Kč,
 * i kdyby je druhý obchod prodával po dvou kilech. Cenu celého nákupu schválně nepočítáme —
 * nevíme, kolik čeho kdo koupí, a položky mimo akci cenu nemají.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\Shopping\Trip;

use App\Enums\Chain;

final class TripPlanner
{
    /**
     * Plán nákupu položek podle výběru obchodů a výrobků.
     *
     * @param  list<TripItem>  $items
     */
    public function plan(array $items, TripSelection $selection): TripPlan
    {
        $stores = $this->stores($items);
        if ($stores === []) {
            return new TripPlan([], [], [], $items);
        }

        $available = array_column($stores, 'chain');
        $main = $selection->main !== null && in_array($selection->main, $available, true) ? $selection->main : $available[0];
        $seconds = $this->seconds($items, $main, $available);
        $second = $this->second($seconds, $selection);

        $atMain = [];
        $atSecond = [];
        $missing = [];
        foreach ($items as $item) {
            if ($second !== null && $this->buyAtSecond($item, $main, $second)) {
                $pick = $this->pick($item, $second, $selection);
                $atMainBest = $item->best($main);
                $atSecond[] = ['item' => $item, 'pick' => $pick, 'saving' => $atMainBest === null ? 0 : $pick->savingAgainst($atMainBest)];
            } elseif ($item->isIn($main)) {
                $atMain[] = ['item' => $item, 'pick' => $this->pick($item, $main, $selection), 'saving' => 0];
            } else {
                $missing[] = $item;
            }
        }

        $stops = [new TripStop($main, $atMain)];
        if ($second !== null) {
            $stops[] = new TripStop($second, $atSecond);
        }

        return new TripPlan($stores, $stops, $seconds, $missing);
    }

    /**
     * Obchody, kde je aspoň jedna položka v akci, od nejvhodnějšího.
     *
     * @param  list<TripItem>  $items
     * @return list<array{chain: Chain, count: int, cheapest: int}>
     */
    private function stores(array $items): array
    {
        $stores = [];
        foreach (Chain::cases() as $order => $chain) {
            $count = 0;
            $cheapest = 0;
            $ratios = [];
            foreach ($items as $item) {
                $best = $item->best($chain);
                if ($best === null) {
                    continue;
                }
                $count++;
                $cheapest += $item->isCheapest($best) ? 1 : 0;
                $lowest = $item->lowest();
                if ($best->comparable && $lowest !== null && $lowest > 0) {
                    $ratios[] = $best->compareBy / $lowest;
                }
            }
            if ($count > 0) {
                $stores[] = [
                    'store' => ['chain' => $chain, 'count' => $count, 'cheapest' => $cheapest],
                    'key' => [-$count, -$cheapest, $ratios === [] ? PHP_FLOAT_MAX : array_sum($ratios) / count($ratios), $order],
                ];
            }
        }
        usort($stores, fn (array $a, array $b): int => $a['key'] <=> $b['key']);

        return array_column($stores, 'store');
    }

    /**
     * Druhé obchody, kvůli kterým se vyplatí zastavit, a co k hlavnímu přidají, od nejpřínosnějšího.
     *
     * @param  list<TripItem>  $items
     * @param  list<Chain>  $available
     * @return list<array{chain: Chain, added: int, saving: int}>
     */
    private function seconds(array $items, Chain $main, array $available): array
    {
        $seconds = [];
        foreach ($available as $chain) {
            if ($chain === $main) {
                continue;
            }
            $added = 0;
            $saving = 0;
            foreach ($items as $item) {
                if (! $this->buyAtSecond($item, $main, $chain)) {
                    continue;
                }
                $atMain = $item->best($main);
                $added += $atMain === null ? 1 : 0;
                $saving += $atMain === null ? 0 : (int) $item->best($chain)?->savingAgainst($atMain);
            }
            $second = ['chain' => $chain, 'added' => $added, 'saving' => $saving];
            if ($this->worth($second) >= $this->minSaving()) {
                $seconds[] = $second;
            }
        }
        // Řazení je stabilní — při shodě zůstane pořadí obchodů podle vhodnosti
        usort($seconds, fn (array $a, array $b): int => $this->worth($b) <=> $this->worth($a));

        return $seconds;
    }

    /**
     * Druhý obchod plánu: zvolený, jinak nejpřínosnější; null, když se žádný nevyplatí.
     *
     * @param  list<array{chain: Chain, added: int, saving: int}>  $seconds
     */
    private function second(array $seconds, TripSelection $selection): ?Chain
    {
        if ($selection->singleStore) {
            return null;
        }
        if ($selection->second !== null && in_array($selection->second, array_column($seconds, 'chain'), true)) {
            return $selection->second;
        }

        return $seconds[0]['chain'] ?? null;
    }

    /**
     * Koupit položku v druhém obchodě? Když v hlavním v akci není, nebo je tu levnější aspoň
     * o `letaky.shopping_trip.min_item_saving` — kvůli haléřům položky nepřehazujeme.
     */
    private function buyAtSecond(TripItem $item, Chain $main, Chain $second): bool
    {
        $atSecond = $item->best($second);
        $atMain = $item->best($main);

        return $atSecond !== null
            && ($atMain === null || $atSecond->savingAgainst($atMain) >= config()->integer('letaky.shopping_trip.min_item_saving'));
    }

    /**
     * Výrobek, který si člověk u položky vybral, jinak nejvýhodnější v obchodě.
     */
    private function pick(TripItem $item, Chain $chain, TripSelection $selection): TripOffer
    {
        $offers = $item->offers[$chain->value];
        $picked = $selection->picks[$item->key] ?? null;

        return array_find($offers, fn (TripOffer $offer): bool => $offer->offer->id === $picked) ?? $offers[0];
    }

    /**
     * Přínos druhého obchodu v haléřích: úspora a za každou položku navíc nejmenší úspora,
     * kvůli které stojí za to jet jinam.
     *
     * @param  array{chain: Chain, added: int, saving: int}  $second
     */
    private function worth(array $second): int
    {
        return $second['added'] * $this->minSaving() + $second['saving'];
    }

    /**
     * Nejmenší úspora, kvůli které se vyplatí zastavit se v druhém obchodě.
     */
    private function minSaving(): int
    {
        return config()->integer('letaky.shopping_trip.min_saving');
    }
}
