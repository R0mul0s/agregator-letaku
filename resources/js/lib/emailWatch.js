/**
 * Okno hlídání na e-mail bez hesla (R202) — jedno pro celou aplikaci (EmailWatchSheet.vue
 * v AppLayout). Otevírá ho „Hlídat“ u produktu katalogu nepřihlášenému (WatchOfferButton.vue).
 *
 * @author Roman Hlaváček
 * @created 2026-12-16
 */
import { reactive } from 'vue';

/** Otevřené okno: produkt, data formuláře (App\Domain\EmailWatch\EmailWatchForm) a adresa registrace. */
export const emailWatchState = reactive({
    open: false,
    productId: null,
    name: '',
    form: null,
    registerHref: '',
});

/**
 * Otevře okno pro produkt.
 *
 * @param {{ productId: number, name: string, form: object, registerHref: string }} options
 */
export function showEmailWatch({ productId, name, form, registerHref }) {
    Object.assign(emailWatchState, { open: true, productId, name, form, registerHref });
}

/** Zavře okno. */
export function closeEmailWatch() {
    emailWatchState.open = false;
}
