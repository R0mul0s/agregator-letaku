<?php

/**
 * Kam na nákup (R204): výchozí nákup, akce pro hosta a přihlášeného, výběr v adrese, uložení do
 * nákupního seznamu a napojení na vyhledávače. Samotný výběr obchodů je v TripPlannerTest.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

use App\Enums\Chain;
use App\Enums\LoyaltyProgram;
use App\Enums\MatchStatus;
use App\Enums\OfferType;
use App\Enums\PackageUnit;
use App\Enums\StoreFormat;
use App\Http\Controllers\ShoppingTripController;
use App\Models\FollowedChain;
use App\Models\Offer;
use App\Models\OfferProduct;
use App\Models\OfferStore;
use App\Models\Product;
use App\Models\User;
use App\Models\WatchItem;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->travelTo('2026-12-16 10:00:00');
});

/**
 * Produkt katalogu s akcí v každém ze zadaných obchodů (500 g).
 *
 * @param  array<string, int|array<string, mixed>>  $chains  Cena, nebo atributy akce podle obchodu
 */
function tripProduct(string $name, array $chains = []): Product
{
    $product = Product::factory()->create(['name' => $name, 'keywords' => mb_strtolower($name)]);
    foreach ($chains as $chain => $attributes) {
        tripProductOffer($product, ['chain' => Chain::from($chain), ...(is_int($attributes) ? ['price' => $attributes] : $attributes)]);
    }

    return $product;
}

/**
 * Akce přiřazená produktu.
 *
 * @param  array<string, mixed>  $attributes
 */
function tripProductOffer(Product $product, array $attributes, MatchStatus $status = MatchStatus::Match): Offer
{
    $offer = Offer::factory()->create(['name' => "{$product->name} akce", 'original_price' => null, 'discount_percent' => null, ...$attributes]);
    OfferProduct::query()->create(['offer_id' => $offer->id, 'product_id' => $product->id, 'status' => $status, 'is_manual' => false]);

    return $offer;
}

/**
 * Data stránky s výběrem.
 *
 * @param  array<string, string>  $query
 * @return array<string, mixed>
 */
function tripPage(array $query = [], ?User $user = null): array
{
    if ($user !== null) {
        test()->actingAs($user);
    }
    $props = [];
    test()->get(route(ShoppingTripController::ROUTE, $query))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$props): void {
            $page->component('ShoppingTrip');
            $props = $page->toArray()['props'];
        });

    return $props;
}

/**
 * Zastávky jako obchod => položka => výrobek.
 *
 * @param  array<string, mixed>  $props
 * @return array<string, array<string, string>>
 */
function tripPicks(array $props): array
{
    return array_map(
        fn (array $items): array => array_map(fn (array $offer): string => $offer['name'], array_column($items, 'offer', 'name')),
        array_column($props['plan']['stops'], 'items', 'chain'),
    );
}

it('host bez výběru má ukázkový nákup z konfigurace a hned vidí, kam jet', function (): void {
    config(['letaky.shopping_trip.sample_products' => ['Máslo', 'Není v katalogu', 'Vejce']]);
    tripProduct('Vejce', ['lidl' => 5000]);
    tripProduct('Máslo', ['lidl' => 4000, 'penny' => 4500]);
    tripProduct('Pivo', ['tesco' => 1000]);

    $props = tripPage();

    expect($props['selection']['source'])->toBe('sample')
        ->and(array_column($props['selection']['items'], 'name'))->toBe(['Máslo', 'Vejce'])
        ->and(tripPicks($props))->toBe(['lidl' => ['Máslo' => 'Máslo akce', 'Vejce' => 'Vejce akce']])
        ->and($props['urls']['save'])->toBeNull()
        ->and($props['ownChains'])->toBeFalse();
});

it('prázdný výběr v adrese je prázdný košík, ne ukázka', function (): void {
    tripProduct('Máslo', ['lidl' => 4000]);

    $props = tripPage(['co' => '']);

    expect($props['selection']['items'])->toBe([])
        ->and($props['plan']['stops'])->toBe([]);
});

it('neplatné části adresy tiše vynechá', function (): void {
    $butter = tripProduct('Máslo', ['lidl' => 4000]);

    $props = tripPage(['co' => "x,0,{$butter->id},{$butter->id},999999,h1,-5", 'obchod' => 'neznamy', 'druhy' => 'zzz', 'misto' => "{$butter->id}:abc,nic"]);

    expect(array_column($props['selection']['items'], 'key'))->toBe([(string) $butter->id])
        ->and($props['selection']['main'])->toBeNull()
        ->and(tripPicks($props))->toBe(['lidl' => ['Máslo' => 'Máslo akce']]);
    // Pole místo textu stránku neshodí
    $this->get('/kam-na-nakup?co[]=1&obchod[]=lidl&misto[]=1:2')->assertOk();
});

it('výběr má nejvýš tolik položek, kolik dovolí konfigurace', function (): void {
    config(['letaky.shopping_trip.max_items' => 2]);
    $keys = array_map(fn (string $name): int => tripProduct($name)->id, ['Máslo', 'Vejce', 'Pivo']);

    expect(tripPage(['co' => implode(',', $keys)])['selection']['items'])->toHaveCount(2);
});

it('hostovi počítá jen dnešní jisté akce platné ve všech kamenných prodejnách', function (): void {
    $butter = tripProduct('Máslo', ['lidl' => 4000]);
    tripProductOffer($butter, ['chain' => Chain::Penny, 'valid_from' => '2026-12-18']);
    tripProductOffer($butter, ['chain' => Chain::Billa, 'valid_from' => '2026-12-01', 'valid_to' => '2026-12-15']);
    tripProductOffer($butter, ['chain' => Chain::Tesco, 'online_only' => true]);
    tripProductOffer($butter, ['chain' => Chain::Albert], MatchStatus::Maybe);
    tripProductOffer($butter, ['chain' => Chain::Norma, 'withdrawn_at' => now()]);
    $local = tripProductOffer($butter, ['chain' => Chain::Kaufland]);
    OfferStore::query()->create(['offer_id' => $local->id, 'store_code' => 'CZ1']);

    $props = tripPage(['co' => (string) $butter->id]);

    expect(array_column($props['plan']['stores'], 'chain'))->toBe(['lidl'])
        // Dlaždice ukazuje totéž číslo
        ->and(collect($props['picker']['products'])->firstWhere('name', 'Máslo')['chains'])->toBe(1);
});

it('hostovi počítá i cenu s kartou a řekne to, přihlášenému jen s kartou, kterou má', function (): void {
    $butter = tripProduct('Máslo', [
        'lidl' => ['price' => 5000, 'loyalty_price' => 3000, 'loyalty_program' => LoyaltyProgram::LidlPlus],
        'penny' => 4000,
        'tesco' => ['price' => 2000, 'offer_type' => OfferType::LoyaltyOnly, 'loyalty_price' => 2000, 'loyalty_program' => LoyaltyProgram::Clubcard],
    ]);
    $query = ['co' => (string) $butter->id, 'obchod' => 'lidl', 'druhy' => 'zadny'];

    $item = tripPage($query)['plan']['stops'][0]['items'][0];
    expect($item['offer']['userPrice'])->toBe(3000)
        ->and($item['withCard'])->toBeTrue();

    $props = tripPage($query, User::factory()->create());
    expect($props['plan']['stops'][0]['items'][0]['offer']['userPrice'])->toBe(5000)
        ->and($props['plan']['stops'][0]['items'][0]['withCard'])->toBeFalse()
        // Akce jen s kartou, kterou nemá, se nepočítá
        ->and(array_column($props['plan']['stores'], 'chain'))->toBe(['penny', 'lidl']);
});

it('porovnává cenu za kilo, ne cenu balení, a nabídne ostatní výrobky na výměnu', function (): void {
    $butter = tripProduct('Máslo');
    $small = tripProductOffer($butter, ['chain' => Chain::Lidl, 'name' => 'Malé máslo', 'price' => 2000, 'quantity' => 100]);
    tripProductOffer($butter, ['chain' => Chain::Lidl, 'name' => 'Velké máslo', 'price' => 5000, 'quantity' => 500]);

    $item = tripPage(['co' => (string) $butter->id])['plan']['stops'][0]['items'][0];
    expect($item['offer']['name'])->toBe('Velké máslo')
        ->and($item['cheapest'])->toBeTrue()
        ->and(array_column($item['alternatives'], 'name'))->toBe(['Malé máslo']);

    $swapped = tripPage(['co' => (string) $butter->id, 'misto' => "{$butter->id}:{$small->id}"])['plan']['stops'][0]['items'][0];
    expect($swapped['offer']['name'])->toBe('Malé máslo')
        ->and($swapped['cheapest'])->toBeFalse()
        ->and(array_column($swapped['alternatives'], 'name'))->toBe(['Velké máslo']);
});

it('podezřele levná akce a akce na více kusů srovnání nevyhrají', function (): void {
    $butter = tripProduct('Máslo', [
        'lidl' => 5000, 'penny' => 5100, 'billa' => 5200, 'albert' => 5300, 'globus' => 5400,
        // Špatně přečtené balení
        'tesco' => 300,
        'norma' => ['price' => 1000, 'offer_type' => OfferType::Multibuy, 'promotion_text' => '3 za 2'],
    ]);

    $stores = tripPage(['co' => (string) $butter->id])['plan']['stores'];

    expect($stores[0])->toMatchArray(['chain' => 'lidl', 'cheapest' => 1])
        ->and(array_column($stores, 'chain'))->not->toContain('tesco')
        ->and(collect($stores)->firstWhere('chain', 'norma')['cheapest'])->toBe(0);
});

it('bez známého balení ceny neporovnává: v akci je, ale bez „nejlevněji“ a úspory (R205)', function (): void {
    $unknown = ['quantity' => null, 'unit' => null];
    $detergent = tripProduct('Prací prostředek', [
        'lidl' => ['price' => 9900, ...$unknown],
        'penny' => ['price' => 3900, ...$unknown],
        'billa' => ['price' => 19900, ...$unknown],
    ]);

    $plan = tripPage(['co' => (string) $detergent->id, 'obchod' => 'lidl'])['plan'];
    expect(array_column($plan['stores'], 'count', 'chain'))->toBe(['lidl' => 1, 'penny' => 1, 'billa' => 1])
        ->and(array_sum(array_column($plan['stores'], 'cheapest')))->toBe(0)
        ->and($plan['seconds'])->toBe([])
        ->and($plan['stops'][0]['items'][0]['cheapest'])->toBeFalse();

    // Dvě akce se známým balením stačí, i když jich bez balení je víc
    tripProductOffer($detergent, ['chain' => Chain::Tesco, 'price' => 20000, 'quantity' => 1000]);
    tripProductOffer($detergent, ['chain' => Chain::Albert, 'price' => 15000, 'quantity' => 500]);
    expect(array_column(tripPage(['co' => (string) $detergent->id])['plan']['stores'], 'cheapest', 'chain'))
        ->toBe(['tesco' => 1, 'albert' => 0, 'lidl' => 0, 'penny' => 0, 'billa' => 0]);
});

it('po jednom kusu porovnává jen podobné zboží (R205)', function (): void {
    $piece = fn (int $price): array => ['price' => $price, 'quantity' => 1, 'unit' => PackageUnit::Piece];
    $avocado = tripProduct('Avokádo', ['lidl' => $piece(1990), 'penny' => $piece(2190), 'billa' => $piece(2490), 'tesco' => $piece(2290), 'albert' => $piece(2090)]);
    $toys = tripProduct('Hračky', ['lidl' => $piece(4990), 'penny' => $piece(19900), 'billa' => $piece(99900), 'tesco' => $piece(1990), 'albert' => $piece(49900)]);
    $cheapest = fn (Product $product): array => array_keys(array_filter(array_column(tripPage(['co' => (string) $product->id])['plan']['stores'], 'cheapest', 'chain')));

    expect($cheapest($avocado))->toBe(['lidl'])
        ->and($cheapest($toys))->toBe([]);
});

it('akce pro hypermarket a pro supermarket téhož obchodu nemíchá', function (): void {
    $items = [
        tripProduct('Máslo', ['albert' => ['store_format' => StoreFormat::Supermarket]]),
        tripProduct('Vejce', ['albert' => ['store_format' => StoreFormat::Supermarket]]),
        tripProduct('Pivo', ['albert' => ['store_format' => StoreFormat::Hypermarket]]),
        tripProduct('Chléb', ['albert' => 3000]),
    ];

    $props = tripPage(['co' => collect($items)->pluck('id')->implode(',')]);

    expect(array_keys(tripPicks($props)['albert']))->toBe(['Máslo', 'Vejce', 'Chléb'])
        ->and(array_column($props['plan']['missing'], 'name'))->toBe(['Pivo']);
});

it('u položky mimo akci řekne, kde jinde v akci je', function (): void {
    $butter = tripProduct('Máslo', ['lidl' => 4000]);
    $beer = tripProduct('Pivo', ['tesco' => 1000]);
    $bread = tripProduct('Chléb');

    $missing = tripPage(['co' => "{$butter->id},{$beer->id},{$bread->id}", 'obchod' => 'lidl', 'druhy' => 'zadny'])['plan']['missing'];

    expect(array_column($missing, 'chains', 'name'))->toBe(['Pivo' => ['tesco'], 'Chléb' => []])
        ->and($missing[1]['watch'])->toBe(['productId' => $bread->id, 'name' => 'Chléb', 'watched' => false]);
});

it('přihlášenému předvyplní hlídané položky včetně vlastních slov a počítá jen s jeho obchody', function (): void {
    $user = User::factory()->create(['min_discount_percent' => 50]);
    FollowedChain::query()->create(['user_id' => $user->id, 'chain' => Chain::Penny, 'include_online_only' => true]);
    $butter = tripProduct('Máslo', ['lidl' => 3000, 'penny' => 4000]);
    $bread = tripProduct('Chléb');
    WatchItem::factory()->for($user)->create(['name' => 'Chléb', 'product_id' => $bread->id, 'keywords' => null]);
    WatchItem::factory()->for($user)->create(['name' => 'Máslo', 'product_id' => $butter->id, 'keywords' => null]);
    $own = WatchItem::factory()->for($user)->create(['name' => 'Kimchi', 'keywords' => 'kimchi']);
    Offer::factory()->create(['chain' => Chain::Penny, 'name' => 'Kimchi ostré']);

    $props = tripPage(user: $user);

    // Co v akci není, je nakonec; minimální sleva z účtu se nepoužije
    expect($props['selection']['source'])->toBe('watched')
        ->and(array_column($props['selection']['items'], 'key'))->toBe(["h{$own->id}", (string) $butter->id, (string) $bread->id])
        ->and(tripPicks($props))->toBe(['penny' => ['Kimchi' => 'Kimchi ostré', 'Máslo' => 'Máslo akce']])
        ->and($props['plan']['missing'][0]['watch']['watched'])->toBeTrue()
        ->and($props['ownChains'])->toBeTrue()
        ->and($user->refresh()->min_discount_percent)->toBe(50);
});

it('cizí hlídaná položka v adrese se neukáže', function (): void {
    $foreign = WatchItem::factory()->create(['name' => 'Cizí', 'keywords' => null]);

    expect(tripPage(['co' => "h{$foreign->id}"])['selection']['items'])->toBe([])
        ->and(tripPage(['co' => "h{$foreign->id}"], User::factory()->create())['selection']['items'])->toBe([]);
});

it('přihlášený bez vybraných obchodů má plán ze všech obchodů', function (): void {
    $user = User::factory()->create();
    $butter = tripProduct('Máslo', ['lidl' => 3000]);
    WatchItem::factory()->for($user)->create(['name' => 'Máslo', 'product_id' => $butter->id, 'keywords' => null]);

    $props = tripPage(user: $user);

    expect($props['ownChains'])->toBeFalse()
        ->and(tripPicks($props))->toBe(['lidl' => ['Máslo' => 'Máslo akce']]);
});

it('uloží nákup do seznamu: akce obchodů a položky mimo akci, podruhé nic nepřidá', function (): void {
    $user = User::factory()->create();
    $butter = tripProduct('Máslo', ['lidl' => 4000]);
    $bread = tripProduct('Chléb');
    $selection = ['co' => "{$butter->id},{$bread->id}"];

    $this->actingAs($user)->post(route('shopping-trip.save'), $selection)
        ->assertRedirect(route('shopping-list.index'))
        ->assertSessionHas('status', ShoppingTripController::STATUS_SAVED);
    $this->post(route('shopping-trip.save'), $selection);

    expect($user->shoppingListItems()->pluck('offer_id')->filter()->values()->all())->toBe([Offer::query()->sole()->id])
        ->and($user->shoppingListItems()->whereNull('offer_id')->pluck('custom_name')->all())->toBe(['Chléb']);
});

it('když se nákup nevejde do limitu seznamu, neuloží nic a řekne to', function (): void {
    config(['letaky.shopping_list.max_items' => 1]);
    $user = User::factory()->create();
    $selection = ['co' => tripProduct('Máslo', ['lidl' => 4000])->id.','.tripProduct('Chléb')->id];

    $this->actingAs($user)->post(route('shopping-trip.save'), $selection)->assertSessionHasErrors('trip');

    expect($user->shoppingListItems()->count())->toBe(0);
});

it('prázdný nákup neuloží a host ukládat nesmí', function (): void {
    $this->post(route('shopping-trip.save'), ['co' => '1'])->assertRedirect(route('login'));

    $user = User::factory()->create();
    $this->actingAs($user)->post(route('shopping-trip.save'), ['co' => ''])->assertRedirect(route(ShoppingTripController::ROUTE));
    expect($user->shoppingListItems()->count())->toBe(0);
});

it('vyhledávače: čistá adresa indexovaná, s výběrem noindex, v sitemapě a llms.txt', function (): void {
    config(['letaky.shopping_trip.sample_products' => ['Máslo']]);
    tripProduct('Máslo', ['lidl' => 4000]);
    $url = route(ShoppingTripController::ROUTE);

    $html = $this->get($url)->assertSee('<h3>Cena za kilo, litr a kus</h3>', false)->assertSee('Máslo akce')->getContent();
    expect(metaContent($html, 'robots'))->toBe('index, follow')
        ->and($html)->toContain('<link rel="canonical" href="'.$url.'"');

    $html = $this->get("$url?co=1")->getContent();
    expect(metaContent($html, 'robots'))->toBe('noindex, follow')
        ->and($html)->toContain('<link rel="canonical" href="'.$url.'?co=1"');

    $this->get('/sitemap.xml')->assertSee("<loc>$url</loc>", false);
    $this->get('/llms.txt')->assertSee("]($url)", false);
});

it('odkaz na stránku má navigace hosta a patička přihlášeného', function (): void {
    $this->get(route('offers'))->assertInertia(fn (Assert $page) => $page
        ->where('navigation', fn ($items): bool => collect($items)->contains('url', '/kam-na-nakup')));

    $this->actingAs(User::factory()->create())->get(route('offers'))->assertInertia(fn (Assert $page) => $page
        ->where('siteFooter.tripUrl', '/kam-na-nakup')
        ->where('navigation', fn ($items): bool => ! collect($items)->contains('url', '/kam-na-nakup')));
});
