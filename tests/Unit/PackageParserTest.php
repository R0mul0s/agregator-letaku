<?php

/**
 * Množství v balení z textů obchodů — podklad pro cenu za jednotku.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

use App\Domain\Offers\Data\PackageSize;
use App\Domain\Offers\Parsing\PackageParser;
use App\Enums\PackageUnit;

it('přečte balení z údaje Kauflandu', function (string $text, float $quantity, PackageUnit $unit): void {
    $package = (new PackageParser)->parse($text);

    expect($package?->quantity)->toBe($quantity)
        ->and($package?->unit)->toBe($unit);
})->with([
    'gramy' => ['500 g', 500.0, PackageUnit::Gram],
    'gramy s popisem obalu' => ['500 g balení', 500.0, PackageUnit::Gram],
    'kilogram' => ['1 kg', 1000.0, PackageUnit::Gram],
    'desetinné gramy' => ['62,5 g', 62.5, PackageUnit::Gram],
    'litr s obalem' => ['1 l elopak', 1000.0, PackageUnit::Milliliter],
    'multipack' => ['4x0,33 l plech', 1320.0, PackageUnit::Milliliter],
    'kusy' => ['20 kusů', 20.0, PackageUnit::Piece],
    'kus' => ['1 kus', 1.0, PackageUnit::Piece],
    'cena za kilogram' => ['cena za 1 kg', 1000.0, PackageUnit::Gram],
    'kus bez počtu (Lidl)' => ['kus', 1.0, PackageUnit::Piece],
]);

it('nejednoznačné balení nepřečte', function (?string $text): void {
    expect((new PackageParser)->parse($text))->toBeNull();
})->with([
    'dvě balení' => ['250 ml/500 ml'],
    'rozsah' => ['5 g-30 g'],
    'bez jednotky' => ['1 svazek'],
    'prázdné' => [''],
    'chybí' => [null],
]);

it('najde balení v názvu produktu Tesco', function (string $title, ?float $quantity, ?PackageUnit $unit): void {
    $package = (new PackageParser)->findInText($title);

    expect($package?->quantity)->toBe($quantity)
        ->and($package?->unit)->toBe($unit);
})->with([
    'procento tuku před balením' => ['Tesco Mléko UHT polotučné 1,5% 1l', 1000.0, PackageUnit::Milliliter],
    'násobek s mezerami' => ['Coca-Cola Zero 4 x 330ml', 1320.0, PackageUnit::Milliliter],
    'poslední údaj' => ['Persil Deep Clean Active Gel 66 praní 2,97l', 2970.0, PackageUnit::Milliliter],
    'kusy' => ['Tesco Čerstvá vejce M 10 ks', 10.0, PackageUnit::Piece],
    'zboží na váhu' => ['Mandarinky', null, null],
    'přibalená sklenice (R196)' => ['Pilsner Urquell Pivo ležák světlý 6 x 0,33l (1,98l) + sklenice 0,3 l', 1980.0, PackageUnit::Milliliter],
    'dárek bez velikosti' => ['Horal Pivo ležák světlé 1000ml + sklenice', 1000.0, PackageUnit::Milliliter],
    'plus v názvu zboží' => ['Galbani Mozzarella + Protein 220g', 220.0, PackageUnit::Gram],
    'součet kusů' => ['Trefl puzzle 1000 + 2000 ks', 2000.0, PackageUnit::Piece],
]);

it('k velikosti jednoho kusu doplní počet z názvu (R196)', function (?string $packageText, string $name, ?string $expected): void {
    expect((new PackageParser)->withPiecesFromName($packageText, $name))->toBe($expected);
})->with([
    'multipack Globusu' => ['0,33 l', 'Pilsner Urquell 6x0,33l sklo', '6x0,33l'],
    'jiný zápis jednotky (Billa)' => ['0,5 l', 'Krušovice Bohém pivo ležák světlý 8 x 500ml + půllitr', '8 x 500ml'],
    'celé balení už v údaji' => ['1,98 l', 'Pivo 6 x 0,33l (1,98l)', '1,98 l'],
    'jiná velikost v názvu' => ['0,75 l', 'Víno 2x0,2l', '0,75 l'],
    'přepravní karton, cena za kus' => ['450 g', 'Aviko Original 20x450g CEE', '450 g'],
    'bez násobku' => ['500 g', 'Mouka 500 g', '500 g'],
    'bez balení' => [null, 'Pivo 6x0,33l', null],
]);

it('velikost se stejným číslem jako počet kusů najde v názvu (R197)', function (float $pieces, string $name, ?string $expected): void {
    expect((new PackageParser)->measureFromName(new PackageSize($pieces, PackageUnit::Piece), $name))->toBe($expected);
})->with([
    'gramy' => [105.0, 'PRÉSIDENT Camembert Linea 105g', '105g'],
    'mililitry uprostřed názvu' => [300.0, 'Pantene Maska na Vlasy 300 ml, Suché a Poškozené', '300 ml'],
    'kusy jsou kusy' => [20.0, 'Always Ultra Normal 20 ks', null],
    'jiné číslo' => [10.0, 'Vejce M 10 ks, 530 g', null],
]);

it('z jednotky ceny udělá balení o jedné jednotce', function (string $label, ?float $quantity, ?PackageUnit $unit): void {
    $package = (new PackageParser)->fromUnitLabel($label);

    expect($package?->quantity)->toBe($quantity)
        ->and($package?->unit)->toBe($unit);
})->with([
    ['kg', 1000.0, PackageUnit::Gram],
    ['l', 1000.0, PackageUnit::Milliliter],
    ['kus', 1.0, PackageUnit::Piece],
    ['balení', null, null],
]);
