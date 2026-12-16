<?php

/**
 * Události pro Google Analytics, které ohlásí server po úspěšném uložení (R134). Hodnota
 * je název události v GA4 — změna názvu rozdělí statistiky na dvě a klíčovou událost
 * je potřeba v GA označit znovu. Sdílení měří prohlížeč (`lib/share.js`, událost `share`).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-11
 */

declare(strict_types=1);

namespace App\Enums;

enum AnalyticsEvent: string
{
    // Doporučená událost GA4, parametr `method` (email, google, seznam, facebook)
    case SignUp = 'sign_up';
    // Parametr `item_type` (product = z katalogu, keywords = vlastní slova)
    case AddWatchItem = 'add_watch_item';
    // Parametr `item_type` (offer = akce, custom = vlastní položka) a `chain` (obchod, je-li)
    case AddToShoppingList = 'add_to_shopping_list';
    // Hlídání na e-mail bez hesla (R202), parametr `frequency` (weekly, daily): odeslaná žádost
    // a potvrzení odkazem z e-mailu — rozdíl je odpad mezi formulářem a e-mailem
    case EmailWatchRequest = 'email_watch_request';
    case EmailWatchConfirm = 'email_watch_confirm';
    // Průvodce prvním nastavením (R153), parametr `result` (finished = dokončený, dismissed = karta
    // „Dokončete nastavení“ zavřená)
    case CompleteOnboarding = 'onboarding_complete';
    // Nákup z „Kam na nákup“ uložený do nákupního seznamu (R204), parametry `items` (kolik položek)
    // a `stores` (kolik obchodů); první úpravu výběru měří prohlížeč (`shopping_trip_plan`)
    case SaveShoppingTrip = 'shopping_trip_save';
}
