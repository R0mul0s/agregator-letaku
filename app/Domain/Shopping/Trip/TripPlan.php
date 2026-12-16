<?php

/**
 * Plán nákupu „Kam na nákup“ (R204): nejvýš dvě zastávky, co v akci není, a obchody, mezi
 * kterými jde přepnout. Sestavuje ho TripPlanner.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\Shopping\Trip;

use App\Enums\Chain;

final readonly class TripPlan
{
    /**
     * @param  list<array{chain: Chain, count: int, cheapest: int}>  $stores  Obchody od nejvhodnějšího: kolik položek tam je v akci
     *                                                                        a kolik z nich nejlevněji
     * @param  list<TripStop>  $stops  Hlavní obchod a případně druhý; bez akcí prázdné
     * @param  list<array{chain: Chain, added: int, saving: int}>  $seconds  Druhé obchody, které k hlavnímu něco přidají:
     *                                                                       položky navíc a úspora v haléřích
     * @param  list<TripItem>  $missing  Položky, které ve zvolených obchodech v akci nejsou
     */
    public function __construct(
        public array $stores,
        public array $stops,
        public array $seconds,
        public array $missing,
    ) {}
}
