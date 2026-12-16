<?php

/**
 * Import nabídky Kauflandu ze stránky prodejny.kaufland.cz (ZDROJE_DAT.md, Kaufland).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

use App\Enums\Chain;
use App\Enums\LeafletKind;
use App\Enums\LoyaltyProgram;
use App\Enums\OfferType;
use App\Enums\PackageUnit;
use App\Enums\ScrapeStatus;
use App\Models\Leaflet;
use App\Models\Offer;
use App\Models\ScrapeRun;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

const KAUFLAND_OFFERS_URL = 'https://prodejny.kaufland.cz/nabidka/prehled.html*';

/**
 * Nabídka z databáze podle čísla artiklu Kauflandu.
 */
function kauflandOffer(string $klNr): Offer
{
    return Offer::query()->where('chain', Chain::Kaufland)->where('external_id', $klNr)->sole();
}

beforeEach(function (): void {
    $this->travelTo('2026-10-02 10:00:00');
});

it('uloží nabídku a zdroj a stažení zapíše jako úspěšné', function (): void {
    Http::fake([KAUFLAND_OFFERS_URL => Http::response(responseFixture('kaufland/prehled-2026-10-02.html'))]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertSuccessful();

    // 9 položek: duplicitní vejce a položka bez názvu se neuloží
    expect(Offer::query()->count())->toBe(7);

    $leaflet = Leaflet::query()->sole();
    expect($leaflet)
        ->kind->toBe(LeafletKind::Web)
        ->external_id->toBe('nabidka-2026-09-30')
        ->and($leaflet->valid_from->toDateString())->toBe('2026-09-30')
        ->and($leaflet->valid_to->toDateString())->toBe('2026-10-06');

    expect(ScrapeRun::query()->sole())
        ->status->toBe(ScrapeStatus::Succeeded)
        ->offers_count->toBe(7);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->data()['kloffer-week'] === 'current');
});

it('toaletní papír v metrech uloží jako počet rolí, ostatní zboží nechá být (R205)', function (): void {
    $html = str_replace(
        ['Čerstvá vejce M20', '20 kusů'],
        ['Zewa Toaletní papír', '8x19,3 m'],
        responseFixture('kaufland/prehled-2026-10-02.html'),
    );
    Http::fake([KAUFLAND_OFFERS_URL => Http::response($html)]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertSuccessful();

    expect(kauflandOffer('00153062'))
        ->package_text->toBe('8x19,3 m')
        ->quantity->toBe(8.0)
        ->unit->toBe(PackageUnit::Piece);
});

it('slevu s původní cenou uloží jako slevu a duplicitu z kampaně vynechá', function (): void {
    Http::fake([KAUFLAND_OFFERS_URL => Http::response(responseFixture('kaufland/prehled-2026-10-02.html'))]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']]);

    expect(kauflandOffer('00153062'))
        ->name->toBe('Čerstvá vejce M20 podestýlková')
        ->offer_type->toBe(OfferType::Discount)
        ->price->toBe(5990)
        ->original_price->toBe(9990)
        ->discount_percent->toBe(40)
        ->quantity->toBe(20.0)
        ->unit->toBe(PackageUnit::Piece)
        ->source_category->toBe('Mléčné výrobky, tuky, vejce');
});

it('odkaz akce vede na její kategorii s otevřeným detailem akce (R109)', function (): void {
    Http::fake([KAUFLAND_OFFERS_URL => Http::response(responseFixture('kaufland/prehled-2026-10-02.html'))]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']]);

    expect(kauflandOffer('00153062')->source_url)
        ->toBe('https://prodejny.kaufland.cz/nabidka/prehled.html?kloffer-week=current&kloffer-category='.urlencode('03_Mléčné_výrobky__tuky__vejce').'&kloffer-articleID=00153062');
});

it('„AKCE! pouze“ bez původní ceny uloží jako akční cenu, ne slevu (R8)', function (): void {
    Http::fake([KAUFLAND_OFFERS_URL => Http::response(responseFixture('kaufland/prehled-2026-10-02.html'))]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']]);

    expect(kauflandOffer('00017018'))
        ->name->toBe('Kunín Trvanlivé mléko tuk 1,5 %')
        ->description->toBe('Kunín polotučné tuk 1,5 %')
        ->offer_type->toBe(OfferType::PromoPrice)
        ->price->toBe(890)
        ->original_price->toBeNull()
        ->discount_percent->toBeNull()
        ->quantity->toBe(1000.0)
        ->unit->toBe(PackageUnit::Milliliter);

    expect(kauflandOffer('20026119'))
        ->name->toBe('Coca-Cola Limonáda')
        ->variant_note->toBe('různé druhy')
        ->offer_type->toBe(OfferType::PromoPrice);
});

it('cenu s Kaufland Card uloží vedle běžné ceny', function (): void {
    Http::fake([KAUFLAND_OFFERS_URL => Http::response(responseFixture('kaufland/prehled-2026-10-02.html'))]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']]);

    expect(kauflandOffer('00131761'))
        ->offer_type->toBe(OfferType::Discount)
        ->price->toBe(2990)
        ->original_price->toBe(4290)
        ->loyalty_price->toBe(2490)
        ->loyalty_program->toBe(LoyaltyProgram::KauflandCard)
        // „250 ml/500 ml“ — cena za jednotku by byla zavádějící
        ->package_text->toBe('250 ml/500 ml')
        ->quantity->toBeNull();
});

it('akci jen s kartou uloží s běžnou cenou z loyaltyFormattedOldPrice', function (): void {
    Http::fake([KAUFLAND_OFFERS_URL => Http::response(responseFixture('kaufland/prehled-2026-10-02.html'))]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']]);

    expect(kauflandOffer('00074941'))
        ->name->toBe('Tatra Máslo')
        ->offer_type->toBe(OfferType::LoyaltyOnly)
        ->price->toBe(5290)
        ->loyalty_price->toBe(2990)
        ->loyalty_program->toBe(LoyaltyProgram::KauflandCard);
});

it('bez title použije detailTitle a platnost bere z položky, ne z kategorie', function (): void {
    Http::fake([KAUFLAND_OFFERS_URL => Http::response(responseFixture('kaufland/prehled-2026-10-02.html'))]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']]);

    expect(kauflandOffer('20809649'))
        ->name->toBe('Rostlinná')
        ->description->toBe('Rama různé druhy')
        ->variant_note->toBe('různé druhy');

    $blueberries = kauflandOffer('00135885');
    expect($blueberries->valid_from->toDateString())->toBe('2026-10-05')
        ->and($blueberries->valid_to->toDateString())->toBe('2026-10-06');
});

it('stáhne i příští týden, když ho stránka ohlásí', function (): void {
    $current = str_replace('"nextWeekDates":[]', '"nextWeekDates":["2026-10-07"]', responseFixture('kaufland/prehled-2026-10-02.html'));
    Http::fake([KAUFLAND_OFFERS_URL => Http::response($current)]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertSuccessful();

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request->data()['kloffer-week'] === 'next');
});

it('stránku s oběma týdny rozdělí po týdnech a příští týden zvlášť nestahuje', function (): void {
    $this->travelTo('2026-10-06 10:00:00');
    Http::fake([KAUFLAND_OFFERS_URL => Http::response(responseFixture('kaufland/prehled-2026-10-06.html'))]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertSuccessful();

    Http::assertSentCount(1);
    $current = kauflandOffer('00022696');
    $next = kauflandOffer('00021062');
    expect($current->leaflet?->external_id)->toBe('nabidka-2026-09-30')
        ->and($current->source_url)->toContain('kloffer-week=current')
        ->and($next->leaflet?->external_id)->toBe('nabidka-2026-10-07')
        ->and($next->leaflet?->valid_to->toDateString())->toBe('2026-10-13')
        ->and($next->leaflet?->source_url)->toEndWith('kloffer-week=next')
        ->and($next->source_url)->toContain('kloffer-week=next&kloffer-category=03_');
});

it('balení delší než sloupec zkrátí a stažení neshodí (20. 10. 2026)', function (): void {
    // Skutečné balení Persilu z 20. 10. 2026 — všechny varianty v jednom textu, 129 znaků
    $unit = '3,96 l=88 pracích dávek/ 3,6 l=80 pracích dávek/ 4,4 kg=80 pracích dávekJVP/ 60 ks=60 pracích dávekJVP/ 3,905 kg=71 pracích dávek';
    $page = str_replace('"unit":"300 g balení"', '"unit":"'.$unit.'"', responseFixture('kaufland/prehled-2026-10-02.html'));
    Http::fake([KAUFLAND_OFFERS_URL => Http::response($page)]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertSuccessful();

    $packageText = kauflandOffer('00135885')->package_text;
    expect(mb_strlen((string) $packageText))->toBe(100)
        ->and($packageText)->toStartWith('3,96 l=88 pracích dávek/')->toEndWith('…');
});

it('hmotnost zboží na váhu opraví podle ceny za kilogram (R196)', function (string $unit, string $basePrice, string $packageText, float $quantity): void {
    // Borůvky z ukázky stojí 84,90 Kč
    $page = str_replace('"basePrice":"(=1 kg 283,00)","unit":"300 g balení"', '"basePrice":"'.$basePrice.'","unit":"'.$unit.'"', responseFixture('kaufland/prehled-2026-10-02.html'));
    Http::fake([KAUFLAND_OFFERS_URL => Http::response($page)]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertSuccessful();

    expect(kauflandOffer('00135885'))
        ->package_text->toBe($packageText)
        ->quantity->toBe($quantity)
        ->unit->toBe(PackageUnit::Gram);
})->with([
    'steak za cenu kilogramu' => ['cena za 100 g', '(=1 kg 84,90)', '1 kg', 1000.0],
    'mražená krůta za cenu kusu' => ['cena za 1 kg', '(=1 kg 24,97)', '3,4 kg', 3400.0],
    'salám opravdu za 100 g' => ['cena za 100 g', '(=1 kg 849,00)', 'cena za 100 g', 100.0],
    'cena za jinou jednotku' => ['cena za 100 g', '(=100 g 84,90)', 'cena za 100 g', 100.0],
]);

it('drahé zboží „za 100 g“ bez ceny za kilogram nemá balení (R197)', function (string $price, string $unit, ?string $packageText): void {
    // Borůvky z ukázky, jen s jinou cenou a údajem o balení
    $page = str_replace(
        ['"basePrice":"(=1 kg 283,00)","unit":"300 g balení"', '"formattedPrice":"84,90"'],
        ['"basePrice":"","unit":"'.$unit.'"', '"formattedPrice":"'.$price.'"'],
        responseFixture('kaufland/prehled-2026-10-02.html'),
    );
    Http::fake([KAUFLAND_OFFERS_URL => Http::response($page)]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertSuccessful();

    expect(kauflandOffer('00135885'))
        ->package_text->toBe($packageText)
        ->quantity->toBe($packageText === null ? null : 100.0);
})->with([
    'steak, nejspíš cena za kilogram' => ['499,00', 'cena za 100 g', null],
    'slanina z pultu' => ['29,90', 'cena za 100 g', 'cena za 100 g'],
    'drahé zboží v balení' => ['499,00', '100 g balení', '100 g balení'],
]);

it('opakovaný import nabídky nezdvojí, jen aktualizuje', function (): void {
    Http::fake([KAUFLAND_OFFERS_URL => Http::response(responseFixture('kaufland/prehled-2026-10-02.html'))]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']]);
    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']]);

    expect(Offer::query()->count())->toBe(7)
        ->and(Leaflet::query()->count())->toBe(1)
        ->and(ScrapeRun::query()->count())->toBe(2);
});

it('nabídku, která v novém stažení chybí, označí jako staženou obchodem a vrátí, když se objeví (R16)', function (): void {
    $full = responseFixture('kaufland/prehled-2026-10-02.html');
    $withoutEggs = str_replace('"klNr":"00153062"', '"klNr":"99999999"', $full);
    Http::fakeSequence(KAUFLAND_OFFERS_URL)
        ->push($full)
        ->push($withoutEggs)
        ->push($full);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']]);
    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']]);

    expect(kauflandOffer('00153062')->withdrawn_at)->not->toBeNull()
        ->and(ScrapeRun::query()->latest('id')->first()?->withdrawn_count)->toBe(1);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']]);

    expect(kauflandOffer('00153062')->withdrawn_at)->toBeNull();
});

it('když v novém stažení chybí podezřele mnoho akcí, žádnou neoznačí jako staženou (R54)', function (): void {
    // 1 z 8 neskončených akcí je nad touto hranicí
    config(['letaky.import.max_withdrawn_share' => 0.1]);
    $full = responseFixture('kaufland/prehled-2026-10-02.html');
    Http::fakeSequence(KAUFLAND_OFFERS_URL)
        ->push($full)
        ->push(str_replace('"klNr":"00153062"', '"klNr":"99999999"', $full));

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']]);
    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertSuccessful();

    expect(kauflandOffer('00153062')->withdrawn_at)->toBeNull()
        ->and(kauflandOffer('99999999')->exists)->toBeTrue()
        ->and(ScrapeRun::query()->latest('id')->first())
        ->status->toBe(ScrapeStatus::Partial)
        ->withdrawn_count->toBe(0)
        ->error->toContain('chybí 1 z 8 neskončených akcí');
});

it('neočekávanou odpověď zapíše jako neúspěšné stažení a skončí chybou', function (): void {
    Http::fake([KAUFLAND_OFFERS_URL => Http::response('<html><body>Údržba</body></html>')]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertFailed();

    expect(ScrapeRun::query()->sole())
        ->status->toBe(ScrapeStatus::Failed)
        ->error->toContain('OfferTemplate')
        ->and(Offer::query()->count())->toBe(0);
});

it('chybovou odpověď obchodu zapíše jako neúspěšné stažení', function (): void {
    config(['letaky.http.retries' => 1]);
    Http::fake([KAUFLAND_OFFERS_URL => Http::response('', 503)]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertFailed();

    expect(ScrapeRun::query()->sole()->status)->toBe(ScrapeStatus::Failed);
});

it('odmítne neznámý obchod', function (): void {
    $this->artisan('letaky:import-offers', ['chain' => ['makro']])->assertExitCode(2);

    expect(ScrapeRun::query()->count())->toBe(0);
});

it('souběžné stažení stejného obchodu nespustí (R57)', function (): void {
    Http::fake([KAUFLAND_OFFERS_URL => Http::response(responseFixture('kaufland/prehled-2026-10-02.html'))]);
    $running = Cache::lock('import-offers:kaufland', 600);
    $running->get();

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertFailed();

    expect(ScrapeRun::query()->count())->toBe(0);
    Http::assertNothingSent();

    $running->release();
    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertSuccessful();
});

it('stahování tak dlouhé, že by zápis nestihl doběhnout před vypršením zámku, nic neuloží (R170)', function (): void {
    Http::fake([KAUFLAND_OFFERS_URL => function () {
        // Čekání na síť se do časového limitu PHP nepočítá — stránka přijde až po 9 minutách
        $this->travel(9)->minutes();

        return Http::response(responseFixture('kaufland/prehled-2026-10-02.html'));
    }]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertFailed();

    expect(ScrapeRun::query()->sole())
        ->status->toBe(ScrapeStatus::Failed)
        ->error->toContain('zápis by nestihl doběhnout')
        ->and(Offer::query()->count())->toBe(0);
});

it('stažení, které zůstalo „běží“ déle než zámek, označí jako neúspěšné (R57)', function (): void {
    Http::fake([KAUFLAND_OFFERS_URL => Http::response(responseFixture('kaufland/prehled-2026-10-02.html'))]);
    $stuck = ScrapeRun::query()->create(['chain' => Chain::Kaufland, 'status' => ScrapeStatus::Running, 'started_at' => now()->subHour()]);
    $other = ScrapeRun::query()->create(['chain' => Chain::Tesco, 'status' => ScrapeStatus::Running, 'started_at' => now()->subHour()]);

    $this->artisan('letaky:import-offers', ['chain' => ['kaufland']])->assertSuccessful();

    expect($stuck->fresh())
        ->status->toBe(ScrapeStatus::Failed)
        ->error->toContain('nedoběhlo')
        ->finished_at->not->toBeNull()
        ->and($other->fresh()?->status)->toBe(ScrapeStatus::Running);
});

it('dlouhou chybu (zpráva databáze s celým dotazem) uloží zkrácenou a stažení ukončí', function (): void {
    $run = ScrapeRun::start(Chain::Kaufland);

    $run->fail(new RuntimeException(str_repeat('insert into `offers` values (…), ', 5000)));

    expect($run->fresh())
        ->status->toBe(ScrapeStatus::Failed)
        ->error->toStartWith('RuntimeException: insert into')
        ->and(mb_strlen((string) $run->fresh()?->error))->toBeLessThanOrEqual(2003);
});
