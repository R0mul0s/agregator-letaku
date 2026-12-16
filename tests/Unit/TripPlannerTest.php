<?php

/**
 * Plán „Kam na nákup“ (R204): výběr hlavního a druhého obchodu, úspora na stejném množství
 * zboží, rozdělení položek a výměna výrobku.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

use App\Domain\Shopping\Trip\TripItem;
use App\Domain\Shopping\Trip\TripOffer;
use App\Domain\Shopping\Trip\TripPlan;
use App\Domain\Shopping\Trip\TripPlanner;
use App\Domain\Shopping\Trip\TripSelection;
use App\Domain\Shopping\Trip\TripStop;
use App\Enums\Chain;
use App\Models\Offer;

/**
 * Akce s cenou a cenou za jednotku v haléřích.
 */
function tripOffer(Chain $chain, int $id, int $price, ?int $unitPrice = null, bool $comparable = true): TripOffer
{
    $offer = new Offer(['chain' => $chain]);
    $offer->id = $id;

    return new TripOffer($offer, $price, $unitPrice ?? $price, $comparable, false);
}

/**
 * Položka nákupu; v obchodě jedna akce za cenu, nebo seznam akcí.
 *
 * @param  array<string, int|list<TripOffer>>  $chains
 */
function tripItem(string $key, array $chains): TripItem
{
    $offers = [];
    foreach ($chains as $chain => $price) {
        $offers[$chain] = is_int($price) ? [tripOffer(Chain::from($chain), (int) $key * 100 + count($offers), $price)] : $price;
    }

    return new TripItem($key, "Položka $key", 'basket', (int) $key, $offers);
}

/**
 * Plán jako obchody s klíči položek.
 *
 * @return array<string, list<string>>
 */
function tripStops(TripPlan $plan): array
{
    return array_combine(
        array_map(fn (TripStop $stop): string => $stop->chain->value, $plan->stops),
        array_map(fn (TripStop $stop): array => array_map(fn (array $row): string => $row['item']->key, $stop->items), $plan->stops),
    );
}

/**
 * Naplánuje nákup.
 *
 * @param  list<TripItem>  $items
 */
function planTrip(array $items, TripSelection $selection = new TripSelection): TripPlan
{
    return app(TripPlanner::class)->plan($items, $selection);
}

it('hlavní obchod je ten, kde je v akci nejvíc položek, i když jiný je levnější', function (): void {
    $plan = planTrip([
        tripItem('1', ['lidl' => 3000, 'penny' => 2950]),
        tripItem('2', ['lidl' => 3000, 'penny' => 2950]),
        tripItem('3', ['lidl' => 3000]),
    ]);

    expect(tripStops($plan))->toBe(['lidl' => ['1', '2', '3']])
        ->and($plan->stores[0])->toBe(['chain' => Chain::Lidl, 'count' => 3, 'cheapest' => 1])
        ->and($plan->stores[1])->toBe(['chain' => Chain::Penny, 'count' => 2, 'cheapest' => 2]);
});

it('při stejném počtu položek rozhodne, kde je jich víc nejlevněji, pak průměrná cena', function (): void {
    expect(planTrip([
        tripItem('1', ['lidl' => 3000, 'penny' => 2900]),
        tripItem('2', ['lidl' => 3000, 'penny' => 2900]),
        tripItem('3', ['lidl' => 2900, 'penny' => 3000]),
    ])->stops[0]->chain)->toBe(Chain::Penny)
        // Oba mají nejlevněji jednu, Penny je u druhé mnohem dražší
        ->and(planTrip([
            tripItem('1', ['penny' => 2900, 'lidl' => 3000]),
            tripItem('2', ['penny' => 9000, 'lidl' => 3000]),
        ])->stops[0]->chain)->toBe(Chain::Lidl);
});

it('druhý obchod doporučí kvůli položce, která v hlavním v akci není', function (): void {
    $plan = planTrip([
        tripItem('1', ['lidl' => 3000]),
        tripItem('2', ['lidl' => 3000]),
        tripItem('3', ['penny' => 5000]),
        tripItem('4', []),
    ]);

    expect(tripStops($plan))->toBe(['lidl' => ['1', '2'], 'penny' => ['3']])
        ->and($plan->seconds)->toBe([['chain' => Chain::Penny, 'added' => 1, 'saving' => 0]])
        ->and(array_column($plan->missing, 'key'))->toBe(['4']);
});

it('kvůli malé úspoře do druhého obchodu neposílá, kvůli větší ano', function (): void {
    $items = fn (int $pennyPrice): array => [
        tripItem('1', ['lidl' => 10000, 'penny' => $pennyPrice]),
        tripItem('2', ['lidl' => 3000]),
    ];

    expect(planTrip($items(8100))->seconds)->toBe([])
        ->and(tripStops(planTrip($items(8100))))->toBe(['lidl' => ['1', '2']])
        ->and(tripStops(planTrip($items(8000))))->toBe(['lidl' => ['2'], 'penny' => ['1']])
        ->and(planTrip($items(8000))->stops[1]->saving())->toBe(2000);
});

it('položku o pár haléřů levnější v druhém obchodě nepřehazuje', function (): void {
    $plan = planTrip([
        tripItem('1', ['lidl' => 3000, 'penny' => 2950]),
        tripItem('2', ['lidl' => 3000]),
        tripItem('3', ['penny' => 3000]),
    ], new TripSelection(main: Chain::Lidl));

    expect(tripStops($plan))->toBe(['lidl' => ['1', '2'], 'penny' => ['3']]);
});

it('úsporu počítá na balení z hlavního obchodu, ne jako rozdíl cen různě velkých balení', function (): void {
    // Lidl 1 kg za 100 Kč, Penny 500 g za 35 Kč (70 Kč/kg): na kilu 30 Kč, ne 65 Kč
    $plan = planTrip([
        tripItem('1', ['lidl' => [tripOffer(Chain::Lidl, 1, 10000)], 'penny' => [tripOffer(Chain::Penny, 2, 3500, 7000)]]),
        tripItem('2', ['lidl' => 3000]),
    ]);

    expect($plan->seconds)->toBe([['chain' => Chain::Penny, 'added' => 0, 'saving' => 3000]]);
});

it('cenu, která se porovnat nedá, nebere jako úsporu ani jako nejlevnější', function (): void {
    $plan = planTrip([
        tripItem('1', ['lidl' => 10000, 'penny' => [tripOffer(Chain::Penny, 2, 10, comparable: false)]]),
        tripItem('2', ['lidl' => 3000]),
    ]);

    expect($plan->seconds)->toBe([])
        ->and($plan->stores[1])->toBe(['chain' => Chain::Penny, 'count' => 1, 'cheapest' => 0]);
});

it('nikdy nepošle do víc než dvou obchodů', function (): void {
    $plan = planTrip(array_map(
        fn (Chain $chain, int $index): TripItem => tripItem((string) ($index + 1), [$chain->value => 3000]),
        Chain::cases(),
        array_keys(Chain::cases()),
    ));

    expect($plan->stops)->toHaveCount(2)
        ->and($plan->missing)->toHaveCount(count(Chain::cases()) - 2);
});

it('respektuje zvolený hlavní a druhý obchod i „stačí mi jeden“', function (): void {
    $items = [
        tripItem('1', ['lidl' => 3000, 'penny' => 3000, 'billa' => 3000]),
        tripItem('2', ['lidl' => 3000]),
        tripItem('3', ['billa' => 3000]),
        tripItem('4', ['tesco' => 3000]),
    ];

    expect(tripStops(planTrip($items, new TripSelection(main: Chain::Penny, second: Chain::Tesco))))->toBe(['penny' => ['1'], 'tesco' => ['4']])
        ->and(planTrip($items, new TripSelection(main: Chain::Penny, singleStore: true))->stops)->toHaveCount(1)
        // I bez druhé zastávky je vidět, kdo by co přidal
        ->and(planTrip($items, new TripSelection(main: Chain::Penny, singleStore: true))->seconds)->toHaveCount(3);
});

it('zvolený obchod, kde nic není, nahradí nejvhodnějším', function (): void {
    $plan = planTrip(
        [tripItem('1', ['lidl' => 3000]), tripItem('2', ['lidl' => 3000, 'penny' => 3000])],
        new TripSelection(main: Chain::Globus, second: Chain::Globus),
    );

    expect(tripStops($plan))->toBe(['lidl' => ['1', '2']]);
});

it('vybraný výrobek nahradí nejvýhodnější, cizí nebo skončený ne', function (): void {
    $items = [tripItem('1', ['lidl' => [tripOffer(Chain::Lidl, 11, 1000), tripOffer(Chain::Lidl, 12, 2000)]])];
    $picked = fn (int $offerId): int => planTrip($items, new TripSelection(picks: ['1' => $offerId]))->stops[0]->items[0]['pick']->offer->id;

    expect($picked(12))->toBe(12)
        ->and($picked(99))->toBe(11);
});

it('bez jediné akce nikam neposílá a vše je mimo akci', function (): void {
    $plan = planTrip([tripItem('1', []), tripItem('2', [])]);

    expect($plan->stops)->toBe([])
        ->and($plan->stores)->toBe([])
        ->and($plan->missing)->toHaveCount(2);
});
