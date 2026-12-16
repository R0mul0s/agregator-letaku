/**
 * Klepnutí nepřihlášeného na „Hlídat“, které otevře hlídání na e-mail (R202) nebo vede na
 * registraci (R192). Dokončenou registraci měří `sign_up` (R134) a hlídání na e-mail
 * `email_watch_request` a `email_watch_confirm` ze serveru, tahle událost ukáže, kolik lidí o hlídání stálo a odkud
 * — rozdíl je odpad v registraci. Jen se souhlasem (`trackEvent`), bez názvu produktu.
 *
 * @author Roman Hlaváček
 * @created 2026-12-04
 */
import { trackEvent } from '@/lib/consent';

/** Název události v GA4 — změna rozdělí statistiky na dvě. */
const WATCH_INTENT_EVENT = 'watch_intent';

/** Kde tlačítko bylo — parametr `placement` (vlastní dimenze v GA). */
export const WATCH_PLACEMENT = Object.freeze({
    /** Žluté tlačítko v pruhu stránky produktu (R158). */
    HERO: 'hero',
    /** Karta akce ve výpisu. */
    CARD: 'card',
    /** Okno s detailem akce (R159). */
    DETAIL: 'detail',
    /** Produkt v našeptávači hledání. */
    SUGGEST: 'suggest',
    /** Hledání bez výsledku — hlídat hledaná slova (R171). */
    SEARCH: 'search',
    /** Kam na nákup — položka, která dnes v akci není (R204). */
    TRIP: 'trip',
});

/**
 * Změří klepnutí na „Hlídat“ nepřihlášeného.
 *
 * @param {string} placement Hodnota z WATCH_PLACEMENT
 */
export function trackWatchIntent(placement) {
    trackEvent(WATCH_INTENT_EVENT, { placement });
}
