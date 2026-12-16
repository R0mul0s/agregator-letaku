<?php

/**
 * Počet rolí toaletního papíru a utěrek (R205) — texty ze skutečných akcí obchodů.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

use App\Domain\Offers\Parsing\PaperRolls;
use App\Enums\PackageUnit;

it('přečte počet rolí', function (string $name, ?string $package, ?string $description, float $rolls): void {
    $size = (new PaperRolls)->find($name, $package, $description);

    expect($size?->quantity)->toBe($rolls)
        ->and($size?->unit)->toBe(PackageUnit::Piece);
})->with([
    'Albert' => ['Zewa Toaletní papír', '8 rolí', '3vrstvý • 8 rolí • 1 role = 7,49 Kč • vybrané druhy', 8.0],
    'Billa, balení v metrech' => ['Zewa Deluxe Delicate Care toaletní papír 3 vrstvý 8 rolí', '154,4 m', null, 8.0],
    'Billa bez mezery' => ['Linteo toaletní papír SATIN 3-vrstvý bílý 8rolí', '120 m', null, 8.0],
    'Billa utěrky' => ['Linteo Kuchyňské utěrky extra long 2-vrstvé, 1 role 60m', '60 m', null, 1.0],
    'COOP' => ['Velvet toaletní papír', '8 × 19 m', 'třívrstvý, vybrané druhy', 8.0],
    'Globus, zboží v popisu' => ['Velvet', '9 rolí', 'toaletní papír, 4vrstvý', 9.0],
    'Globus, kuchyňské role' => ['Tento Strong', '2 role', 'kuchyňské role, 3vrstvé', 2.0],
    'Kaufland' => ['Zewa Toaletní papír', '8x19,3 m', 'Zewa 3vrstvý různé druhy', 8.0],
    'Kaufland se součtem' => ['Linteo Toaletní papír', '8x16 m=128 metrů', null, 8.0],
    'Tesco' => ['Tento Classic toaletní papír 3 vrstvy 16 rolí', null, null, 16.0],
    'Tesco rolky' => ['Tento Kitchen Papírové utěrky 3-vrstvé 2 rolky', null, null, 2.0],
    'role zdarma' => ['Toaletní papír 3vrstvý 8+2 role', null, null, 10.0],
]);

it('jiné zboží a nejistý počet nechá být', function (string $name, ?string $package): void {
    expect((new PaperRolls)->find($name, $package, null))->toBeNull();
})->with([
    'alobal' => ['Fino Alobal', '1x20 m'],
    'plachta' => ['Kryt na keře WINTERTEX plachta 1,6x5m', null],
    'balicí papír' => ['BALICÍ PAPÍR 2 x 1x0,7m, různé motivy', null],
    'dvě balení' => ['Toaletní papír', '8/16 rolí'],
    'rozsah' => ['Toaletní papír', '8 - 16 rolí'],
    'jen vrstvy' => ['Toaletní papír 3vrstvý', null],
]);
