<?php

/**
 * Skupiny akcí (R50, R189): krmivo, dětská výživa a vůně do domácnosti se ukážou jen u hlídání
 * ze stejné skupiny. Názvy jsou skutečné akce Rohlíku a Košíku z listopadu 2026.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-11-24
 */

declare(strict_types=1);

use App\Domain\Matching\OfferGroups;
use App\Domain\Matching\TextNormalizer;
use App\Domain\Matching\WatchItemMatcher;
use App\Domain\Matching\WatchRule;

it('pozná skupinu akce podle slov v textu a kategorie obchodu', function (string $name, ?string $category, ?string $group): void {
    $text = app(TextNormalizer::class)->normalize($name);

    expect(app(OfferGroups::class)->groupOf($category, $text))->toBe($group);
})->with([
    ['Friskies kapsičky pro kočky hovězí v želé', null, 'pets'],
    ['Applaws Cat konzerva tuňák s krevetami (6×156 g)', 'Zvíře', 'pets'],
    ['HiPP BIO Dýně, brambory a hovězí maso', null, 'baby_food'],
    ["Ella's Kitchen BIO Hruška, hrášek a brokolice", null, 'baby_food'],
    ['HiPP BIO Superovoce hrušky a švestky od uk. 4.–6. měsíce', null, 'baby_food'],
    ['Air Wick Freshmatic náplň do osvěžovače vzduchu maracuja a tropické mango', null, 'home_fragrance'],
    ['Air Wick Vonná svíčka červené jablko a skořice', null, 'home_fragrance'],
    ['Banány volné', 'Ovoce a zelenina', null],
    // Výjimky a dvojznačná slova (R189)
    ['Kinder Happy Hippo Oplatka s mléčnou a lískooříškovou náplní 20,7g', null, null],
    ['HiPP Babysanft Šampon 200ml', null, null],
    ['Aquila První voda neperlivá kojenecká 1,5l', null, null],
    ['Grana Padano DOP 16 měsíců 200g', null, null],
    ['Sanytol Dezinfekční hydratující tekuté Mandlové mýdlo & Mateří kašička - náhradní náplň', null, null],
    ['Mogli BIO Špaldové preclíky s certifikací Demeter', null, null],
    ['Babybel Original', null, null],
]);

it('akci ze skupiny najde jen hlídání ze stejné skupiny', function (string $keywords, string $name, bool $matches): void {
    $normalizer = app(TextNormalizer::class);
    $groups = app(OfferGroups::class);
    $text = $normalizer->normalize($name);
    $rule = WatchRule::fromText($keywords, null, null, $normalizer);

    expect(app(WatchItemMatcher::class)->matchText($rule, $text, false, $groups->groupOf(null, $text)) !== null)->toBe($matches);
})->with([
    'banány v příkrmu' => ['banány', 'HiPP BIO Jablka s banány a broskvemi', false],
    'hovězí v příkrmu' => ['hovězí', 'Babybio BIO Mrkev a sušené švestky s hovězím masem', false],
    'dětská výživa' => ['příkrm|hipp|gerber', 'HiPP BIO Jablka s banány a broskvemi', true],
    'ovocná kapsička' => ['kapsička|kapsičky', 'HiPP BIO Kapsička broskev, banán, mango a jogurt', true],
    'mango v osvěžovači' => ['mango|ananas', 'Air Wick Freshmatic náplň do osvěžovače vzduchu maracuja a tropické mango', false],
    'osvěžovač' => ['osvěžovač|glade|wick|ambi', 'Air Wick Freshmatic náplň do osvěžovače vzduchu maracuja a tropické mango', true],
    'skořice ve svíčce' => ['skořice', 'Air Wick Vonná svíčka červené jablko a skořice', false],
    'svíčka' => ['svíčk|svíčka', 'Air Wick Vonná svíčka červené jablko a skořice', true],
    'hovězí v krmivu' => ['hovězí', 'Friskies kapsičky pro kočky hovězí v želé', false],
    'banány mimo skupiny' => ['banány', 'Banány volné', true],
    'čistič WC Ambi Pur' => ['wc|toalet', 'Ambi Pur WC Active gel máta a jasmín', true],
    'halloweenská svíčka' => ['halloween', 'Tesco Halloween Witch vonná svíčka 95g', true],
]);
