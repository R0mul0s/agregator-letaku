<?php

/**
 * Počet rolí toaletního papíru a kuchyňských utěrek („8 rolí“, „8x19,3 m“) — obchody ho píšou
 * místo balení, proto u nich chyběla cena za kus (R205).
 *
 * Jen u papíru na roli: „2x3 m“ je jinde rozměr (koberec, plachta) a „1x20 m“ alobalu jedna role,
 * u které rozhoduje délka.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\Offers\Parsing;

use App\Domain\Offers\Data\PackageSize;
use App\Enums\PackageUnit;

final class PaperRolls
{
    /** Zboží, které se prodává po rolích. */
    private const GOODS_PATTERN = '/toaletní\w*\s+papír|utěrk|kuchyňsk\w*\s+rol/iu';

    /** „8 rolí“, „2 role“, „2 rolky“, „8+2 role“ (dvě zdarma); ne za lomítkem, pomlčkou nebo čárkou („8/16 rolí“). */
    private const ROLLS_PATTERN = '/(?<![\d\/,.–-])(?:(\d{1,2})\s*\+\s*)?(\d{1,2})\s*rol(?:e|í|i|ka|ky|ek)(?!\p{L})/iu';

    /** Dvě velikosti balení („8/16 rolí“, „8 - 16 rolí“) — počet není jistý. */
    private const AMBIGUOUS_PATTERN = '/\d\s*[\/–-]\s*\d+\s*rol/iu';

    /** Počet rolí krát návin v metrech („8x19,3 m“, „8 × 19 m“, „8x16 m=128 metrů“). */
    private const LENGTH_PATTERN = '/^(\d{1,2})\s*[x×]\s*\d+(?:[.,]\d+)?\s*m(?!\p{L})/iu';

    /**
     * Balení v rolích z údaje o balení, jinak z názvu; null, když to není papír na roli nebo počet
     * není jistý.
     */
    public function find(string $name, ?string $packageText, ?string $description): ?PackageSize
    {
        if (preg_match(self::GOODS_PATTERN, "$name $description") !== 1) {
            return null;
        }

        foreach ([trim((string) $packageText), $name] as $text) {
            if (preg_match(self::AMBIGUOUS_PATTERN, $text) === 1) {
                return null;
            }
            if (preg_match(self::ROLLS_PATTERN, $text, $matches) === 1) {
                return $this->rolls((int) $matches[1] + (int) $matches[2]);
            }
            if (preg_match(self::LENGTH_PATTERN, $text, $matches) === 1) {
                return $this->rolls((int) $matches[1]);
            }
        }

        return null;
    }

    /**
     * Balení o daném počtu rolí; nula není balení.
     */
    private function rolls(int $count): ?PackageSize
    {
        return $count === 0 ? null : new PackageSize($count, PackageUnit::Piece);
    }
}
