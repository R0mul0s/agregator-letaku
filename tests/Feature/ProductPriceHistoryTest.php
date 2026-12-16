<?php

/**
 * Historie cen produktu napříč obchody (R198): nejnižší cena po týdnech, nejníž za období, jak
 * často má produkt v akci který obchod, a přepočet přiřazení skončených akcí po změně pravidel.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-15
 */

declare(strict_types=1);

use App\Domain\Catalog\Actions\AssignProducts;
use App\Domain\Offers\ProductPriceHistory;
use App\Enums\Chain;
use App\Enums\MatchStatus;
use App\Enums\PackageUnit;
use App\Models\Offer;
use App\Models\OfferProduct;
use App\Models\Product;
use App\Models\ScrapeRun;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    // Úterý; období 12 týdnů začíná v pondělí 28. 9.
    $this->travelTo('2026-12-15 10:00:00');
    $this->product = Product::factory()->create(['name' => 'Máslo', 'keywords' => 'máslo']);
    ScrapeRun::factory()->create(['chain' => Chain::Kaufland, 'started_at' => '2026-10-02 06:00:00']);
    ScrapeRun::factory()->create(['chain' => Chain::Albert, 'started_at' => '2026-10-02 06:00:00']);
    ScrapeRun::factory()->create(['chain' => Chain::Norma, 'started_at' => '2026-12-01 06:00:00']);
});

/**
 * Akce na máslo 250 g přiřazená k produktu testu.
 *
 * @param  array<string, mixed>  $attributes
 */
function butterOffer(Chain $chain, int $price, string $from, string $to, array $attributes = []): Offer
{
    $offer = Offer::factory()->create([
        'chain' => $chain, 'name' => 'Máslo', 'price' => $price, 'quantity' => 250, 'unit' => PackageUnit::Gram,
        'valid_from' => $from, 'valid_to' => $to, ...$attributes,
    ]);
    $offer->productAssignments()->create(['product_id' => test()->product->id, 'status' => MatchStatus::Match, 'is_manual' => false]);

    return $offer;
}

/**
 * Pět týdnů akcí: Kaufland 5.–25. 10. za 30 Kč, Albert 26. 10. – 8. 11. za 20 Kč a Kaufland teď za 25 Kč.
 */
function butterHistory(): void
{
    butterOffer(Chain::Kaufland, 3000, '2026-10-05', '2026-10-25');
    butterOffer(Chain::Albert, 2000, '2026-10-26', '2026-11-08', ['name' => 'Máslo Tatra']);
    butterOffer(Chain::Kaufland, 2500, '2026-12-14', '2026-12-20');
}

it('ukáže nejnižší cenu každého týdne, nejníž za období a obchody', function (): void {
    butterHistory();

    $history = app(ProductPriceHistory::class)->for($this->product->id);

    expect($history)->toMatchArray([
        'unitKey' => 'kg',
        'offeredWeeks' => 6,
        'now' => 10000,
        'isLowest' => false,
        'isSteady' => false,
        'lowest' => ['price' => 8000, 'chain' => 'albert', 'name' => 'Máslo Tatra', 'to' => '2026-11-08'],
        'usual' => 11000,
        'highest' => 12000,
        'chains' => [
            ['chain' => 'kaufland', 'timeline' => [false, true, true, true, ...array_fill(0, 7, false), true], 'weeks' => 4, 'trackedWeeks' => 12, 'now' => 10000, 'lowest' => 10000, 'lastTo' => '2026-12-20'],
            ['chain' => 'albert', 'timeline' => [...array_fill(0, 4, false), true, true, ...array_fill(0, 6, false)], 'weeks' => 2, 'trackedWeeks' => 12, 'now' => null, 'lowest' => 8000, 'lastTo' => '2026-11-08'],
        ],
    ])
        ->and($history['weeks'])->toHaveCount(12)
        ->and($history['weeks'][0])->toBe(['from' => '2026-09-28', 'to' => '2026-10-04', 'low' => null])
        ->and($history['weeks'][4]['low'])->toBe(['price' => 8000, 'chain' => 'albert', 'name' => 'Máslo Tatra', 'to' => '2026-11-08'])
        ->and($history['weeks'][11]['low']['price'])->toBe(10000);
});

it('dnešní nejnižší cenu za období pozná, i když stejně levně už bylo', function (): void {
    butterHistory();
    butterOffer(Chain::Norma, 2000, '2026-12-14', '2026-12-20');

    $history = app(ProductPriceHistory::class)->for($this->product->id);

    expect($history['isLowest'])->toBeTrue()
        // Norma se sleduje od 1. 12. — týdny před tím se jí nepočítají
        ->and(collect($history['chains'])->firstWhere('chain', 'norma'))->toMatchArray(['timeline' => [...array_fill(0, 9, null), false, false, true], 'weeks' => 1, 'trackedWeeks' => 3]);
});

it('levnější akce skončená tento týden zůstane v týdnu, ale ne v dnešní ceně obchodu', function (): void {
    butterOffer(Chain::Kaufland, 3000, '2026-10-05', '2026-11-08');
    butterOffer(Chain::Kaufland, 2000, '2026-12-09', '2026-12-14');
    butterOffer(Chain::Kaufland, 4000, '2026-12-15', '2026-12-20');

    $history = app(ProductPriceHistory::class)->for($this->product->id);

    expect($history['now'])->toBe(16000)
        ->and($history['weeks'][11]['low'])->toMatchArray(['price' => 8000, 'to' => '2026-12-14'])
        // Nejvýš je dnešek, i když minima týdnů jsou nižší
        ->and($history['highest'])->toBe(16000)
        ->and($history['chains'][0])->toMatchArray(['now' => 16000, 'lowest' => 8000]);
});

it('cena beze změny za celé období není „nejlevněji“', function (): void {
    butterOffer(Chain::Kaufland, 3000, '2026-10-05', '2026-12-20');

    expect(app(ProductPriceHistory::class)->for($this->product->id))->toMatchArray(['isLowest' => false, 'isSteady' => true, 'usual' => 12000, 'highest' => 12000]);
    $this->get('/akce/maslo')->assertSee('Cena v akci se za 12 týdnů nezměnila.');
});

it('skončený doprodej v jediné prodejně se nepočítá, akce ve více prodejnách ano', function (): void {
    butterHistory();
    butterOffer(Chain::Globus, 500, '2026-11-16', '2026-11-16')->stores()->create(['store_code' => '4001']);
    $regional = butterOffer(Chain::Kaufland, 1900, '2026-11-23', '2026-11-29');
    foreach (range(1, config()->integer('letaky.price_history.min_stores')) as $code) {
        $regional->stores()->create(['store_code' => "CZ{$code}"]);
    }

    $history = app(ProductPriceHistory::class)->for($this->product->id);

    expect($history['weeks'][7]['low'])->toBeNull()
        ->and($history['lowest'])->toMatchArray(['price' => 7600, 'chain' => 'kaufland']);
});

it('akci staženou obchodem počítá jen do stažení a podezřelou cenu skončené akce vynechá', function (): void {
    butterHistory();
    // Stažená 3. 11., měla platit do 30. 11.
    butterOffer(Chain::Kaufland, 1900, '2026-11-02', '2026-11-30', ['withdrawn_at' => '2026-11-03 09:00:00']);
    // Stažená dřív, než začala platit
    butterOffer(Chain::Kaufland, 1500, '2026-11-16', '2026-11-22', ['withdrawn_at' => '2026-11-12 09:00:00']);
    // Desetkrát nižší cena — špatně přečtené balení
    butterOffer(Chain::Kaufland, 250, '2026-11-16', '2026-11-22');

    $history = app(ProductPriceHistory::class)->for($this->product->id);

    expect($history['lowest'])->toMatchArray(['price' => 7600, 'to' => '2026-11-03'])
        ->and($history['weeks'][6]['low'])->toBeNull()
        ->and($history['weeks'][7]['low'])->toBeNull();
});

it('skončenou akci za zlomek ceny stejného zboží v obchodě nepočítá, skutečnou slevu ano (R201)', function (int $price, bool $counted): void {
    butterOffer(Chain::Kaufland, 4000, '2026-10-05', '2026-10-25');
    butterOffer(Chain::Kaufland, 4000, '2026-11-16', '2026-11-29');
    butterOffer(Chain::Kaufland, 4000, '2026-12-14', '2026-12-20');
    butterOffer(Chain::Kaufland, $price, '2026-11-02', '2026-11-08');

    $history = app(ProductPriceHistory::class)->for($this->product->id);

    expect($history['lowest']['price'])->toBe($counted ? $price * 4 : 16000)
        ->and($history['weeks'][5]['low'] !== null)->toBe($counted);
})->with([
    'pod 40 % obvyklé akce' => [1590, false],
    'přesně 40 %' => [1600, true],
    'polovina' => [2000, true],
]);

it('zlomek ceny počítá, když platí dnes, je to jiné balení, nebo se nemá s čím porovnat (R201)', function (): void {
    butterOffer(Chain::Kaufland, 4000, '2026-10-05', '2026-11-08');
    butterOffer(Chain::Kaufland, 4000, '2026-11-16', '2026-11-29');
    $cheap = butterOffer(Chain::Kaufland, 1500, '2026-12-14', '2026-12-20');
    $lowest = fn (): int => app(ProductPriceHistory::class)->for($this->product->id)['lowest']['price'];

    // Dnes platná je vidět ve výpisu
    expect($lowest())->toBe(6000);

    // Skončená včera: vyřadí se, ale ne v jiném balení
    $cheap->update(['valid_to' => '2026-12-14']);
    expect($lowest())->toBe(16000);
    $cheap->update(['quantity' => 200]);
    expect($lowest())->toBe(7500);

    // Jen dvě akce stejného zboží
    $cheap->update(['quantity' => 250]);
    Offer::query()->where('valid_from', '2026-11-16')->delete();
    expect($lowest())->toBe(6000);
});

it('bez dnes platné akce historii ukáže, jen bez dnešní ceny', function (): void {
    butterOffer(Chain::Kaufland, 3000, '2026-10-05', '2026-11-08');

    expect(app(ProductPriceHistory::class)->for($this->product->id))->toMatchArray(['now' => null, 'isLowest' => false, 'offeredWeeks' => 5]);
});

it('historii nemá produkt s málo týdny, bez balení a se směsí zboží po kusech', function (array $attributes, array $prices): void {
    foreach ($prices as $index => $price) {
        $monday = CarbonImmutable::parse('2026-10-05')->addWeeks($index);
        butterOffer(Chain::Kaufland, $price, $monday->toDateString(), $monday->addDays(6)->toDateString(), $attributes);
    }

    expect(app(ProductPriceHistory::class)->for($this->product->id))->toBeNull();
})->with([
    'jen tři týdny' => [[], [2000, 2100, 2200]],
    'bez balení' => [['quantity' => null, 'unit' => null], [2000, 2100, 2200, 2300, 2400]],
    'nářadí po kusech' => [['quantity' => 1, 'unit' => PackageUnit::Piece], [2000, 9900, 29900, 4900, 99900]],
]);

it('zboží po jednom kusu s podobnými cenami historii má, bez jednotky', function (): void {
    foreach ([2000, 2100, 1900, 2300, 2400] as $index => $price) {
        $monday = CarbonImmutable::parse('2026-10-05')->addWeeks($index);
        butterOffer(Chain::Kaufland, $price, $monday->toDateString(), $monday->addDays(6)->toDateString(), ['quantity' => 1, 'unit' => PackageUnit::Piece]);
    }

    expect(app(ProductPriceHistory::class)->for($this->product->id))->toMatchArray(['unitKey' => null, 'lowest' => [
        'price' => 1900, 'chain' => 'kaufland', 'name' => 'Máslo', 'to' => '2026-10-25',
    ]]);
});

it('stránka produktu historii posílá i robotům, filtrovaný výpis ne', function (): void {
    butterHistory();

    $this->get('/akce/maslo')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('productHistory.lowest.price', 8000)->has('productHistory.weeks', 12))
        ->assertSee('Vývoj cen: Máslo')
        ->assertSee('Albert do 8. 11. (Máslo Tatra).')
        ->assertSee('Albert: v akci 2 z 12 týdnů');
    $this->get('/akce/maslo?q=tatra')->assertInertia(fn (Assert $page) => $page->where('productHistory', null));
    $this->get(route('offers'))->assertInertia(fn (Assert $page) => $page->where('productHistory', null));
});

it('přihlášenému ukáže historii všech obchodů, i když sleduje jen některé', function (): void {
    butterHistory();
    $user = User::factory()->create();
    $user->followedChains()->create(['chain' => Chain::Lidl]);

    $this->actingAs($user)->get('/akce/maslo')->assertInertia(fn (Assert $page) => $page
        ->where('productHistory.lowest.chain', 'albert')
        ->where('onlyFollowedChains', true));
    $this->get('/akce/maslo?chain=kaufland')->assertInertia(fn (Assert $page) => $page
        ->where('productHistory', null)
        ->where('onlyFollowedChains', false));
});

it('kdo sleduje všechny zapnuté obchody, má výpis bez omezení', function (): void {
    butterHistory();
    $user = User::factory()->create();
    foreach (Chain::enabled() as $chain) {
        $user->followedChains()->create(['chain' => $chain]);
    }

    $this->actingAs($user)->get('/akce/maslo')->assertInertia(fn (Assert $page) => $page
        ->where('onlyFollowedChains', false)
        ->has('productSummary'));
});

it('denní úklid přepočítá skončené akce jen produktům se změněnými pravidly', function (): void {
    $salad = butterOffer(Chain::Kaufland, 3000, '2026-10-05', '2026-10-25', ['name' => 'Salát s máslem']);
    $manual = butterOffer(Chain::Kaufland, 3000, '2026-10-05', '2026-10-25', ['name' => 'Salát ručně']);
    OfferProduct::query()->where('offer_id', $manual->id)->update(['is_manual' => true]);
    $ended = Offer::factory()->create(['chain' => Chain::Albert, 'name' => 'Máslo', 'valid_from' => '2026-11-02', 'valid_to' => '2026-11-08']);
    $old = Offer::factory()->create(['name' => 'Máslo', 'valid_from' => '2026-09-01', 'valid_to' => '2026-09-07']);
    $assigned = fn (): array => OfferProduct::query()->where('product_id', $this->product->id)->orderBy('offer_id')->pluck('offer_id')->all();
    $updatedAt = $this->product->updated_at;
    $refresh = fn (): int => app(AssignProducts::class)->refreshHistory();

    expect($refresh())->toBe(1)
        // Salát pravidlům neodpovídá, ruční přiřazení zůstává, akce před obdobím se nepočítá
        ->and($assigned())->toBe([$manual->id, $ended->id])
        ->and($this->product->fresh()->updated_at->equalTo($updatedAt))->toBeTrue()
        ->and($refresh())->toBe(0);

    $this->travel(1)->minutes();
    $this->product->update(['keywords' => 'salát']);

    expect($refresh())->toBe(1)->and($assigned())->toBe([$salad->id, $manual->id])
        ->and($old->productAssignments()->count())->toBe(0);
});
