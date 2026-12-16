<?php

/**
 * Kam na nákup (R204): `/kam-na-nakup` — člověk naťuká, co potřebuje, a stránka řekne, do kterého
 * obchodu (nejvýš do dvou) s tím jet a co v něm koupit. Veřejná a indexovaná na čisté adrese;
 * výběr je v adrese, takže jde poslat dál. Přihlášený uloží nákup do nákupního seznamu.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Shopping\Actions\SaveShoppingTrip;
use App\Domain\Shopping\Trip\TripItem;
use App\Domain\Shopping\Trip\TripOffers;
use App\Domain\Shopping\Trip\TripPage;
use App\Enums\AnalyticsEvent;
use App\Http\Requests\ShoppingTripRequest;
use App\Support\AnalyticsEvents;
use App\Support\Seo\SeoMeta;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ShoppingTripController extends Controller
{
    /** Název routy stránky. */
    public const ROUTE = 'shopping-trip';

    /** Kód stavu pro toast (lang: ui.toast.messages). */
    public const STATUS_SAVED = 'shopping-trip-saved';

    /**
     * Plán nákupu podle výběru v adrese a produkty k vybrání (při změně výběru si stránka
     * načte jen výběr a plán).
     */
    public function show(ShoppingTripRequest $request, TripPage $page, TripOffers $offers, SeoMeta $seo): Response
    {
        $user = $request->user();
        $selection = $request->selection();
        $trip = $page->resolve($user, $selection);

        return Inertia::render('ShoppingTrip', [
            'heading' => fn (): string => $seo->heading($request),
            'picker' => fn (): array => $page->picker($user, $trip['watched']),
            'selection' => [
                'items' => array_map(fn (TripItem $item): array => ['key' => $item->key, 'name' => $item->name, 'icon' => $item->icon], $trip['items']),
                'source' => $trip['source'],
                // Co si člověk zvolil sám; bez volby (null) vybírá plán
                'main' => $selection->main?->value,
                'second' => $selection->singleStore ? ShoppingTripRequest::SINGLE_STORE : $selection->second?->value,
                'picks' => (object) $selection->picks,
            ],
            'plan' => $page->plan($user, $trip['plan'], $trip['watched']),
            'maxItems' => config()->integer('letaky.shopping_trip.max_items'),
            // Přihlášený s vybranými obchody má plán jen z nich, ostatní ze všech
            'ownChains' => fn (): bool => $offers->hasOwnChains($user),
            // „Hlídat“ u položek, které v akci nejsou
            'watchUrls' => fn (): array => WatchItemController::pageUrls($request),
            'urls' => [
                'page' => route(self::ROUTE, absolute: false),
                'share' => route(self::ROUTE),
                'save' => $user === null ? null : route('shopping-trip.save', absolute: false),
                'preferences' => route('preferences', absolute: false),
                'register' => route('register', absolute: false),
            ],
        ]);
    }

    /**
     * Uloží nákup do nákupního seznamu a otevře ho; plán se počítá znovu ze stejného výběru.
     */
    public function save(ShoppingTripRequest $request, TripPage $page, SaveShoppingTrip $save): RedirectResponse
    {
        $trip = $page->resolve($this->user($request), $request->selection());
        if ($trip['items'] === []) {
            return to_route(self::ROUTE);
        }
        if (! $save->handle($this->user($request), $trip['plan'])) {
            return back(fallback: route(self::ROUTE))->withErrors([
                'trip' => __('app.ui.shopping.limit', ['count' => config()->integer('letaky.shopping_list.max_items')]),
            ]);
        }
        AnalyticsEvents::flash($request, AnalyticsEvent::SaveShoppingTrip, [
            'items' => (string) count($trip['items']),
            'stores' => (string) count($trip['plan']->stops),
        ]);

        return to_route('shopping-list.index')->with('status', self::STATUS_SAVED);
    }
}
