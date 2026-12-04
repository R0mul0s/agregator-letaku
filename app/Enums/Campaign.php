<?php

/**
 * Odkud návštěvník přišel zpátky do aplikace — parametry UTM odkazů v e-mailovém souhrnu
 * a v upozornění v telefonu (R192). Bez nich GA4 ukáže návrat z poštovní aplikace nebo
 * z upozornění jako přímou návštěvu a nejde poznat, jestli souhrny a upozornění lidi vracejí.
 * Hodnoty jsou data v přehledech GA — změna rozdělí statistiky na dvě.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-04
 */

declare(strict_types=1);

namespace App\Enums;

enum Campaign: string
{
    // E-mailový souhrn nových akcí (R42), kampaň = frekvence souhrnu (instant, daily, weekly)
    case Digest = 'digest';
    // Upozornění v telefonu (R66), kampaň = druh upozornění (new-offers, ending-soon…)
    case Push = 'push';

    /**
     * Zdroj (`utm_source`) — kdo odkaz poslal.
     */
    public function source(): string
    {
        return match ($this) {
            self::Digest => 'digest',
            self::Push => 'notification',
        };
    }

    /**
     * Médium (`utm_medium`) — GA4 podle něj řadí návštěvu do výchozího kanálu
     * („email“ = E-mail, „push“ = Mobile Push Notifications).
     */
    public function medium(): string
    {
        return match ($this) {
            self::Digest => 'email',
            self::Push => 'push',
        };
    }
}
