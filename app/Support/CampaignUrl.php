<?php

/**
 * Doplní do adresy parametry UTM (R192), aby GA4 poznalo návrat ze souhrnu nebo
 * z upozornění v telefonu. Jen odkazy, které vedou do obsahu aplikace — odhlášení
 * a jiné podepsané adresy se neoznačují (podpis by parametry neprošel).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-04
 */

declare(strict_types=1);

namespace App\Support;

use App\Enums\Campaign;

final class CampaignUrl
{
    /**
     * Adresa s `utm_source`, `utm_medium` a `utm_campaign`; dosavadní parametry
     * i kotva (`#souhrn`) zůstanou, kotva na konci.
     *
     * @param  string  $name  Název kampaně (frekvence souhrnu, druh upozornění)
     */
    public static function tag(string $url, Campaign $campaign, string $name): string
    {
        $fragment = '';
        $hash = strpos($url, '#');
        if ($hash !== false) {
            $fragment = substr($url, $hash);
            $url = substr($url, 0, $hash);
        }

        $query = http_build_query([
            'utm_source' => $campaign->source(),
            'utm_medium' => $campaign->medium(),
            'utm_campaign' => $name,
        ]);

        return $url.(str_contains($url, '?') ? '&' : '?').$query.$fragment;
    }
}
