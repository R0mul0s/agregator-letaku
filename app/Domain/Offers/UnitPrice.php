<?php

/**
 * Cena za jednotku (Kč/kg, Kč/l, Kč/ks) z ceny balení a množství — pro porovnání různých balení.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

namespace App\Domain\Offers;

use App\Enums\PackageUnit;

final class UnitPrice
{
    /** Skupina zboží na jeden kus — s balením po víc kusech se neporovnává. */
    public const SINGLE_PIECE_GROUP = 'single-piece';

    /** Skupina zboží bez balení — cenu za jednotku nemá. */
    public const NO_PACKAGE_GROUP = '';

    /**
     * Cena za jednotku v haléřích; null, když chybí cena nebo množství.
     */
    public static function of(?int $price, ?float $quantity, ?PackageUnit $unit): ?int
    {
        if ($price === null || $quantity === null || $quantity <= 0 || $unit === null) {
            return null;
        }

        return (int) round($price * $unit->unitPriceBase() / $quantity);
    }

    /**
     * Skupina zboží, ve které jde porovnat cenu za jednotku: jednotka balení, jeden kus zvlášť
     * (dílek stavebnice za 1 Kč se s jednou hračkou neporovnává, R195).
     */
    public static function comparisonGroup(?float $quantity, ?PackageUnit $unit): string
    {
        return match (true) {
            $unit === null || $quantity === null || $quantity <= 0 => self::NO_PACKAGE_GROUP,
            $unit === PackageUnit::Piece && $quantity === 1.0 => self::SINGLE_PIECE_GROUP,
            default => $unit->value,
        };
    }
}
