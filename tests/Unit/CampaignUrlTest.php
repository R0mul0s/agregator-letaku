<?php

/**
 * Parametry UTM v odkazech ze souhrnu a upozornění v telefonu (R192).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-04
 */

declare(strict_types=1);

use App\Enums\Campaign;
use App\Support\CampaignUrl;

it('přidá UTM k adrese bez parametrů', function (): void {
    expect(CampaignUrl::tag('/upozorneni', Campaign::Push, 'new-offers'))
        ->toBe('/upozorneni?utm_source=notification&utm_medium=push&utm_campaign=new-offers');
});

it('zachová dosavadní parametry a kotvu nechá na konci', function (): void {
    expect(CampaignUrl::tag('https://slevohlidka.cz/ucet?x=1#souhrn', Campaign::Digest, 'weekly'))
        ->toBe('https://slevohlidka.cz/ucet?x=1&utm_source=digest&utm_medium=email&utm_campaign=weekly#souhrn');
});
