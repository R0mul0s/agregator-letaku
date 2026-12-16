<?php

/**
 * Startovní sada katalogu (R33) — produkty se založí, opakované spuštění je nezdvojí
 * a kategorie se najdou podle cesty ve stromu Tesca.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

use App\Domain\Matching\TextNormalizer;
use App\Domain\Matching\WatchItemMatcher;
use App\Domain\Matching\WatchRule;
use App\Models\Offer;
use App\Models\OfferProduct;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    $this->travelTo('2026-10-02 10:00:00');
});

it('založí startovní produkty s kategorií a přiřadí k nim akce', function (): void {
    // Fixture stromu má větve mléčných výrobků, vajec a kolových nápojů
    Http::fake(['https://xapi.tesco.com/*' => Http::response(responseFixture('tesco/taxonomy-2026-10-02.json'))]);
    $this->artisan('letaky:import-categories');
    Offer::factory()->create(['name' => 'Čerstvá vejce M']);

    $this->seed(CatalogSeeder::class);
    $count = Product::query()->count();
    $this->seed(CatalogSeeder::class);

    expect(Product::query()->count())->toBe($count)
        ->and($count)->toBeGreaterThan(50)
        ->and(Product::query()->where('name', 'Vejce')->sole()->category?->name)->toBe('Vejce')
        ->and(Product::query()->where('name', 'Coca-Cola Zero')->sole()->category?->name)->toBe('Kolové nápoje bez cukru')
        ->and(Product::query()->where('name', 'Rýže')->sole()->category_id)->toBeNull()
        ->and(OfferProduct::query()->whereHas('product', fn ($query) => $query->where('name', 'Vejce'))->count())->toBe(1);
});

it('každý produkt katalogu má slovo dost dlouhé pro předvýběr (R54)', function (): void {
    $normalizer = app(TextNormalizer::class);
    $min = config()->integer('letaky.watch.min_search_word_length');

    $tooShort = array_filter(
        require database_path('seeders/data/catalog-products.php'),
        fn (array $product): bool => WatchRule::fromText($product['keywords'], null, null, $normalizer)->prefilterLength() < $min,
    );

    expect(array_column($tooShort, 'name'))->toBe([]);
});

it('pravidla produktů nechytají slova se stejným začátkem z drogerie a domácnosti', function (string $product, string $name, bool $matches): void {
    $normalizer = app(TextNormalizer::class);
    $data = collect(require database_path('seeders/data/catalog-products.php'))->firstWhere('name', $product);
    $rule = WatchRule::fromText($data['keywords'], $data['variant_keywords'], $data['exclude_keywords'], $normalizer);

    expect(app(WatchItemMatcher::class)->matchText($rule, $normalizer->normalize($name), false) !== null)->toBe($matches);
})->with([
    'Red Bull' => ['Energetický nápoj', 'Red Bull Energy Drink 250 ml', true],
    'Red Bull bez slova energy' => ['Energetický nápoj', 'Red Bull Sugarfree 250ml plech', true],
    'Monster' => ['Energetický nápoj', 'Monster Energy Ultra Fantasy Ruby Red 500ml', true],
    // Párování hledá začátek slova — „bull“ našlo vibrátor z Košíku (8. 11. 2026)
    'vibrátor bullet' => ['Energetický nápoj', 'Durex Vibrátor Mini Delight bullet', false],
    'Bull Dog' => ['Energetický nápoj', 'Bull Dog Original solný sprej pro styling vlasů 150ml', false],
    'Bulldog' => ['Energetický nápoj', 'Bulldog Skincare Sensitive hydratační krém 100ml', false],
    'krém Energy' => ['Energetický nápoj', 'Nivea Q10 Pleťový krém Energy', false],
    'Energy Snack' => ['Energetický nápoj', 'Energy Snack', false],
    'Monster Munch' => ['Energetický nápoj', 'Lorenz Monster munch Bramborový snack', false],
    'pěna do koupele' => ['Energetický nápoj', 'Naturalis Pěnivá koupel Ginseng Energy', false],
    'Fanta' => ['Fanta', 'Fanta Zero pomeranč 500ml', true],
    'Coca-Cola/Fanta' => ['Fanta', 'Coca-Cola/Fanta', true],
    // „fanta“ našlo „Pure fantasy“, jogurty Fantasia, krmivo Felix Fantastic i Monster Ultra Fantasy
    'vibrátor fantasy' => ['Fanta', 'Durex Vibrátor Pure fantasy', false],
    'Fantasia' => ['Fanta', 'Danone Fantasia Jogurt', false],
    'Felix Fantastic' => ['Fanta', 'Felix Fantastic kapsičky pro kočky hovězí, kuře v želé 4 x 85g', false],
    'Monster Fantasy' => ['Fanta', 'Monster Energy Ultra Fantasy Ruby Red 500ml', false],
    'Fantaisie' => ['Fanta', 'Custo Fantaisie kryt volantu', false],
    // Rohlík a Košík (R189): drogerie a domácnost u potravin
    'Varta Energy' => ['Energetický nápoj', 'Varta Energy AA Alkaline baterie', false],
    'Pesca' => ['Krmivo pro psy', 'San Pellegrino Pesca Clementina zero plech (broskev a mandarinka)', false],
    'Pedigree' => ['Krmivo pro psy', 'Pedigree Denta Stix pro psy', true],
    'vatové polštářky' => ['Cereálie', 'Bel Vatové polštářky', false],
    'mýdlo s vůní hrušky' => ['Hrušky', 'ATTITUDE Super Leaves Kids Dětské pěnivé mýdlo na ruce s vůní vanilky a hrušky', false],
    'čistič s vůní maliny' => ['Maliny, borůvky a jahody', 'Jelen Octový čistič s vůní maliny', false],
    'Rohlik.cz vývar' => ['Rohlíky', 'Rohlik.cz Hovězí vývar', false],
    'rohlík' => ['Rohlíky', 'Rohlík tukový 43 g', true],
    'tělové máslo' => ['Máslo', 'Weleda Tělové máslo proti striím', false],
    'veselá limetka' => ['Tavený sýr', 'Weleda 2 v 1 sprchový krém a šampon veselá limetka', false],
    'Veselá kráva' => ['Tavený sýr', 'Veselá kráva Lahodná Tavený sýr (8 ks)', true],
    'na fleky' => ['Těstoviny', 'Jelen Na fleky odstraňovač skvrn', false],
    // Kontrola kvality dat 25. 11. 2026 (R190)
    'omalovánky Veselá pastelka' => ['Tavený sýr', 'Veselá pastelka Omalovánky Hudební nástroje', false],
    'ledový salát' => ['Ledový čaj', 'Ledový salát 1 ks', false],
    'ledový čaj' => ['Ledový čaj', 'Lipton Ledový čaj citron 1,5 l', true],
    'hranolky s omáčkou' => ['Hranolky', 'MCENNEDY Hranolky s omáčkou', true],
    'omáčka na hranolky' => ['Hranolky', 'Heinz Omáčka na hranolky', false],
    'Cordón Negro' => ['Obalované polotovary', 'Freixenet Cava Cordón Negro brut', false],
    'Ginseng' => ['Gin', 'Naturalis Pěnivá koupel Ginseng Energy', false],
    'Medicube' => ['Med', 'Medicube Triple Collagen Toner 4.0 pleťové tonikum', false],
    'Caprice' => ['Džus', 'Caprice Plněné trubičky Xmas pack 2x115g', false],
    'Rohlíkův nanuk' => ['Rohlíky', 'Rohlíkův ovocný nanuk Jahoda', false],
    'Vanilka Bourbon' => ['Whisky', 'Kotányi Vanilka Bourbon celý lusk', false],
    'likér s náplní' => ['Likér', 'After Eight Hořká čokoláda s peprmintovou náplní', false],
    'vaječný likér' => ['Likér', 'Vaječný sen čokoláda 15% 0,5l', true],
    'dort s ořechy' => ['Ořechy', 'Marlenka Medový dort s vlašskými ořechy 800g', false],
    // Historie cen papírových utěrek (R206): hadříky určovaly nejnižší cenu
    'papírové utěrky' => ['Kuchyňské utěrky', 'Tento Finest Papírová utěrka 3-vrstvá 1 rolka', true],
    'kuchyňské utěrky' => ['Kuchyňské utěrky', 'KUCHYŇSKÉ UTĚRKY WIPPY 2vrstvé', true],
    'prachová utěrka' => ['Kuchyňské utěrky', 'Doma Prachová utěrka', false],
    'utěrky z mikrovlákna' => ['Kuchyňské utěrky', 'UTĚRKY Z MIKROVLÁKNA SPONTEX', false],
    'utěrka na okna' => ['Kuchyňské utěrky', 'UTĚRKA NA OKNA proti zamlžení skel, 34 x 31cm', false],
    'vaflová utěrka' => ['Kuchyňské utěrky', 'PREGO HOME KUCHYŇSKÁ UTĚRKA VAFLOVÁ 3KS', false],
    'vlhčené utěrky' => ['Kuchyňské utěrky', 'Vlhčené utěrky', false],
    'dětské utěrky' => ['Kuchyňské utěrky', 'Huggies All Over Clean dětské utěrky 56 ks', false],
    'mop s utěrkou' => ['Kuchyňské utěrky', 'Spontex Easy System Max+ mop + utěrka MF Window', false],
    'kytice lízátek' => ['Kytice a květiny', 'Chupa Chups Kytice lízátek (19 kusů)', false],
]);
