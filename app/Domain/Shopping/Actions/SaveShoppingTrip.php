<?php

/**
 * Uloží nákup z „Kam na nákup“ (R204) do nákupního seznamu: akce zvolených obchodů a položky,
 * které v akci nejsou, jako vlastní položky kdekoli. Co už v seznamu je, se podruhé nepřidá;
 * když by se seznam nevešel do limitu, neuloží nic — půlka nákupu by byla horší než žádný.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\Shopping\Actions;

use App\Domain\Shopping\Trip\TripItem;
use App\Domain\Shopping\Trip\TripPlan;
use App\Domain\Shopping\Trip\TripStop;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SaveShoppingTrip
{
    /**
     * Přidá nákup do seznamu uživatele.
     *
     * @return bool false = nevešel se do limitu, seznam se nezměnil
     */
    public function handle(User $user, TripPlan $plan): bool
    {
        return DB::transaction(function () use ($user, $plan): bool {
            $items = $user->shoppingListItems();
            $offerIds = array_merge(...array_map(
                fn (TripStop $stop): array => array_map(fn (array $row): int => $row['pick']->offer->id, $stop->items),
                $plan->stops,
            ));
            $names = array_map(fn (TripItem $item): string => $item->name, $plan->missing);

            // Tatáž akce může patřit ke dvěma položkám (Coca-Cola a Cola Zero)
            $newOffers = array_diff(array_unique($offerIds), (clone $items)->whereIn('offer_id', $offerIds)->pluck('offer_id')->all());
            $newNames = array_diff(array_unique($names), (clone $items)
                ->whereNull('offer_id')
                ->whereNull('checked_at')
                ->whereIn('custom_name', $names)
                ->pluck('custom_name')
                ->all());
            if ((clone $items)->count() + count($newOffers) + count($newNames) > config()->integer('letaky.shopping_list.max_items')) {
                return false;
            }

            foreach ($newOffers as $offerId) {
                $items->createOrFirst(['offer_id' => $offerId]);
            }
            foreach ($newNames as $name) {
                $items->create(['custom_name' => $name]);
            }

            return true;
        });
    }
}
