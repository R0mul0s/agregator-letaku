<?php

/**
 * Množství v balení z textu obchodu („4x0,33 l plech“, „20 kusů“, „cena za 1 kg“, „Mléko 1,5% 1l“).
 *
 * Nejednoznačné údaje („250 ml/500 ml“, „5 g-30 g“) vrací null — cena za jednotku
 * by z nich byla zavádějící.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

namespace App\Domain\Offers\Parsing;

use App\Domain\Offers\Data\PackageSize;
use App\Enums\PackageUnit;

final class PackageParser
{
    /**
     * Volitelný násobek („4x“, „3 ×“), množství s desetinnou čárkou a jednotka, za kterou
     * nenásleduje písmeno („l elopak“ ano, „lahev“ ne). Delší jednotky dřív než kratší.
     */
    private const SIZE_PATTERN = '/(?:(\d+)\s*[x×]\s*)?(\d+(?:[.,]\d+)?)\s*(kusů|kusy|kus|kg|ks|ml|g|l)(?!\p{L})/iu';

    /** Údaje, ve kterých obchod uvádí víc variant balení nebo rozsah („5 g-30 g“, „5-30 g“). */
    private const AMBIGUOUS_PATTERN = '/\/|\d\s*\p{L}*\s*-\s*\d/u';

    /** Úvod údaje o ceně za jednotku u zboží na váhu („cena za 1 kg“). */
    private const PRICE_PER_PREFIX = '/^cena\s+za\s+/iu';

    /** O kolik haléřů se může zaokrouhlená cena za jednotku lišit od skutečné. */
    private const ROUNDING_ERROR = 0.5;

    /** Dárek přibalený ke zboží za „ + “ („… 8 x 0,5l (4l) + krýgl 0,5 l“) — začíná slovem, ne číslem. */
    private const GIFT_SEPARATOR_PATTERN = '/\s\+\s+(?=\p{L})/u';

    /**
     * Nejvíc kusů, které obchod prodává jako jedno balení. Vyšší číslo v názvu („20x450g CEE“) je
     * přepravní karton a cena platí za jeden kus.
     */
    private const MAX_MULTIPACK_PIECES = 12;

    /** Samotné „kus“ bez počtu (Lidl u ovoce a zeleniny) = 1 kus. */
    private const SINGLE_PIECE_PATTERN = '/^(kus|ks)$/iu';

    /**
     * Jednotka textu => [jednotka balení, násobek na základní jednotku].
     *
     * @var array<string, array{PackageUnit, int}>
     */
    private const UNITS = [
        'g' => [PackageUnit::Gram, 1],
        'kg' => [PackageUnit::Gram, 1000],
        'ml' => [PackageUnit::Milliliter, 1],
        'l' => [PackageUnit::Milliliter, 1000],
        'ks' => [PackageUnit::Piece, 1],
        'kus' => [PackageUnit::Piece, 1],
        'kusy' => [PackageUnit::Piece, 1],
        'kusů' => [PackageUnit::Piece, 1],
    ];

    /**
     * Balení z údaje, který obsahuje jen balení (Kaufland `unit`): množství musí být na začátku.
     */
    public function parse(?string $text): ?PackageSize
    {
        $text = trim(preg_replace(self::PRICE_PER_PREFIX, '', trim((string) $text)) ?? '');

        if ($text === '' || preg_match(self::AMBIGUOUS_PATTERN, $text) === 1) {
            return null;
        }

        if (preg_match(self::SINGLE_PIECE_PATTERN, $text) === 1) {
            return new PackageSize(1, PackageUnit::Piece);
        }

        if (preg_match(self::SIZE_PATTERN, $text, $matches, PREG_OFFSET_CAPTURE) !== 1 || $matches[0][1] !== 0) {
            return null;
        }

        return $this->toSize($matches[1][0], $matches[2][0], $matches[3][0]);
    }

    /**
     * Balení uvedené v názvu produktu (Tesco `title`) — bere poslední výskyt, balení bývá na konci.
     * Velikost přibaleného dárku („+ sklenice 0,3 l“) se nebere, když má balení i zboží před ním (R196).
     */
    public function findInText(string $text): ?PackageSize
    {
        $product = (preg_split(self::GIFT_SEPARATOR_PATTERN, $text, 2) ?: [$text])[0];

        return $this->lastSize($product) ?? $this->lastSize($text);
    }

    /**
     * Celé balení, když obchod udává jen velikost jednoho kusu („0,33 l“) a počet je v názvu
     * („Pilsner Urquell 6x0,33l sklo“) — vrátí „6x0,33l“, jinak text beze změny (R196).
     */
    public function withPiecesFromName(?string $packageText, string $name): ?string
    {
        $piece = $this->parse($packageText);
        if ($piece === null) {
            return $packageText;
        }

        preg_match_all(self::SIZE_PATTERN, $name, $matches, PREG_SET_ORDER);
        foreach ($matches as [$multipack, $pieces, $amount, $unit]) {
            $size = $this->toSize('', $amount, $unit);
            if ((int) $pieces > 1 && (int) $pieces <= self::MAX_MULTIPACK_PIECES
                && $size?->unit === $piece->unit && $size->quantity === $piece->quantity) {
                return $multipack;
            }
        }

        return $packageText;
    }

    /**
     * Hmotnost nebo objem z názvu, který má stejné číslo jako chybně uvedený počet kusů
     * („105 ks“ a „PRÉSIDENT Camembert Linea 105g“ → „105g“); null, když v názvu není (R197).
     */
    public function measureFromName(PackageSize $pieces, string $name): ?string
    {
        preg_match_all(self::SIZE_PATTERN, $name, $matches, PREG_SET_ORDER);
        foreach ($matches as [$text, $multiplier, $amount, $unit]) {
            $size = $this->toSize($multiplier, $amount, $unit);
            if ($size !== null && $size->unit !== PackageUnit::Piece && $size->quantity === $pieces->quantity) {
                return $text;
            }
        }

        return null;
    }

    /**
     * Jednotka ceny za jednotku („kg“, „l“, „kus“) jako balení o jedné jednotce — zboží na váhu.
     */
    public function fromUnitLabel(string $label): ?PackageSize
    {
        $unit = self::UNITS[mb_strtolower(trim($label))] ?? null;

        return $unit === null ? null : new PackageSize($unit[1], $unit[0]);
    }

    /**
     * Balení dopočítané z ceny a ceny za jednotku („29,90 Kč“ a „299 Kč/kg“ = 100 g).
     *
     * Cena za jednotku je zaokrouhlená na haléře. U levných kusů jí proto odpovídá víc počtů
     * (189,90 Kč a 1,06 Kč/ks = 179 i 180 ks) — takové balení je nejednoznačné a vrací null.
     *
     * @param  PackageSize  $unit  Balení o jedné jednotce (z fromUnitLabel())
     * @param  int  $price  Haléře
     * @param  int  $unitPrice  Haléře za jednotku
     */
    public function fromUnitPrice(PackageSize $unit, int $price, int $unitPrice): ?PackageSize
    {
        if ($price <= 0 || $unitPrice <= 0) {
            return null;
        }

        $quantity = round($unit->quantity * $price / $unitPrice);
        $fewest = (int) ceil($price / ($unitPrice + self::ROUNDING_ERROR));
        $most = (int) floor($price / ($unitPrice - self::ROUNDING_ERROR));

        return $quantity < 1 || ($unit->unit === PackageUnit::Piece && $fewest !== $most)
            ? null
            : new PackageSize($quantity, $unit->unit);
    }

    /**
     * Poslední balení v textu.
     */
    private function lastSize(string $text): ?PackageSize
    {
        preg_match_all(self::SIZE_PATTERN, $text, $matches, PREG_SET_ORDER);
        $last = array_pop($matches);

        return $last === null ? null : $this->toSize($last[1], $last[2], $last[3]);
    }

    /**
     * Složí balení z částí regulárního výrazu.
     */
    private function toSize(string $multiplier, string $amount, string $unitText): ?PackageSize
    {
        $unit = self::UNITS[mb_strtolower($unitText)] ?? null;
        $quantity = (float) str_replace(',', '.', $amount) * ($multiplier === '' ? 1 : (int) $multiplier);

        if ($unit === null || $quantity <= 0) {
            return null;
        }

        return new PackageSize($quantity * $unit[1], $unit[0]);
    }
}
