<!--
    Kam na nákup (R204) — člověk naťuká, co potřebuje, a stránka řekne, do kterého obchodu
    (nejvýš do dvou) s tím dnes jet a co v něm koupit. Výsledek je vidět hned: přihlášený má
    předvyplněné, co hlídá, nepřihlášený běžný nákup. Výběr je v adrese — odkaz jde poslat dál;
    po změně se ze serveru načte jen výběr a plán (ShoppingTripController).

    @author Roman Hlaváček
    @created 2026-12-16
-->
<script setup>
// Styly jen této stránky — Vite je dá do CSS stránky, ne do společného app.css (R170)
import '../../scss/pages/_shopping-trip.scss';
import ChainLogo from '@/Components/ChainLogo.vue';
import DepartmentIcon from '@/Components/DepartmentIcon.vue';
import EmptyState from '@/Components/EmptyState.vue';
import TripPicker from '@/Components/TripPicker.vue';
import TripStop from '@/Components/TripStop.vue';
import TripSwapSheet from '@/Components/TripSwapSheet.vue';
import TripVerdict from '@/Components/TripVerdict.vue';
import WatchOfferButton from '@/Components/WatchOfferButton.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { trackEvent } from '@/lib/consent';
import { debounce } from '@/lib/debounce';
import { bumpShoppingList } from '@/lib/feedback';
import { formatPrice } from '@/lib/format';
import { useTranslations } from '@/lib/i18n';
import { canSystemShare, SHARE_CONTENT, shareOrCopy } from '@/lib/share';
import { showToast } from '@/lib/toast';
import { WATCH_PLACEMENT } from '@/lib/watchIntent';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

/** Po změně výběru se načte jen tohle (částečné načtení Inertie). */
const RELOAD = ['selection', 'plan'];

/** Pauza po posledním klepnutí, než se plán přepočítá — rychlá klepnutí jedním požadavkem. */
const RELOAD_DELAY_MS = 300;

/** Parametry adresy a jejich oddělovače — App\Http\Requests\ShoppingTripRequest. */
const PARAMETER = Object.freeze({ ITEMS: 'co', MAIN: 'obchod', SECOND: 'druhy', PICKS: 'misto' });
const SINGLE_STORE = 'zadny';
const SEPARATOR = ',';
const PICK_SEPARATOR = ':';

/** Odkud je předvyplněný výběr — App\Domain\Shopping\Trip\TripPage::SOURCE_…. */
const SOURCE = Object.freeze({ WATCHED: 'watched', SAMPLE: 'sample' });

/** První úprava výběru — kolik lidí stránku opravdu používá, ne jen otevře (R134). */
const PLAN_EVENT = 'shopping_trip_plan';

const props = defineProps({
    /** Nadpis stránky ze SeoMeta (stejný jako pro vyhledávače). */
    heading: { type: String, required: true },
    /** Produkty k vybrání { watched, departments, products }. */
    picker: { type: Object, required: true },
    /** Výběr { items: [{ key, name, icon }], source, main, second, picks }. */
    selection: { type: Object, required: true },
    /** Plán { stores, stops, seconds, missing }. */
    plan: { type: Object, required: true },
    /** Nejvíc položek jednoho nákupu. */
    maxItems: { type: Number, required: true },
    /** Plán je z vlastních obchodů přihlášeného, ne ze všech. */
    ownChains: { type: Boolean, required: true },
    /** Adresy tlačítka „Hlídat“ u položek, které v akci nejsou. */
    watchUrls: { type: Object, required: true },
    /** Adresy { page, share, save, preferences, register }; save je null u nepřihlášeného. */
    urls: { type: Object, required: true },
});

const t = useTranslations();
const page = usePage();
const locale = computed(() => page.props.locale);
const isGuest = computed(() => !page.props.auth.user);

/** Vybrané položky — klepnutí je vidět hned, plán se dopočítá ze serveru. */
const chosen = ref([...props.selection.items]);

/** Zvolené obchody a výrobky; null = vybírá plán. */
const choice = ref(choiceFrom(props.selection));

/** Přepočítává se plán. */
const loading = ref(false);

/** Výběr už člověk změnil (měří se jen první změna). */
let changed = false;

/** Změna čeká na odeslání — odpověď serveru na starší výběr ji nesmí přepsat. */
let waiting = false;

/** Položka, u které se vybírá jiný výrobek. */
const swapItem = ref(null);
const swapOpen = ref(false);

/** Uložení do nákupního seznamu právě běží. */
const saving = ref(false);

/**
 * Zvolené obchody a výrobky z výběru ze serveru.
 *
 * @param {object} selection
 * @returns {{ main: string|null, second: string|null, picks: Record<string, number> }}
 */
function choiceFrom(selection) {
    return { main: selection.main, second: selection.second, picks: { ...selection.picks } };
}

watch(
    () => props.selection,
    (selection) => {
        if (!waiting) {
            chosen.value = [...selection.items];
            choice.value = choiceFrom(selection);
        }
    },
);

/**
 * Parametry adresy výběru. Položky vždy, i prázdné — bez nich by server dal výchozí nákup.
 *
 * @returns {Record<string, string>}
 */
function parameters() {
    const { main, second, picks } = choice.value;
    const keys = chosen.value.map((item) => item.key);
    const picked = Object.entries(picks).filter(([key]) => keys.includes(key));

    return Object.fromEntries(
        Object.entries({
            [PARAMETER.ITEMS]: keys.join(SEPARATOR),
            [PARAMETER.MAIN]: main,
            [PARAMETER.SECOND]: second,
            [PARAMETER.PICKS]: picked.map((entry) => entry.join(PICK_SEPARATOR)).join(SEPARATOR) || null,
        }).filter(([, value]) => value !== null),
    );
}

const reload = debounce(() => {
    waiting = false;
    router.get(props.urls.page, parameters(), {
        only: RELOAD,
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => (loading.value = true),
        onFinish: (visit) => {
            // Zrušený požadavek nahradil novější, ten ještě běží
            if (!visit.cancelled) {
                loading.value = false;
            }
        },
    });
}, RELOAD_DELAY_MS);

onBeforeUnmount(() => reload.cancel());

/** Výběr se změnil: první změnu změří a plán přepočítá. */
function update() {
    if (!changed) {
        changed = true;
        trackEvent(PLAN_EVENT, { source: props.selection.source });
    }
    waiting = true;
    reload();
}

/**
 * Přidá položku, nebo ji odebere.
 *
 * @param {{ key: string, name: string }} item
 */
function toggle(item) {
    if (chosen.value.some((other) => other.key === item.key)) {
        chosen.value = chosen.value.filter((other) => other.key !== item.key);
    } else if (chosen.value.length >= props.maxItems) {
        showToast(t('trip.limit', { count: props.maxItems }));

        return;
    } else {
        chosen.value = [...chosen.value, { key: item.key, name: item.name }];
    }
    update();
}

/** Vyprázdní výběr i zvolené obchody. */
function clear() {
    chosen.value = [];
    choice.value = { main: null, second: null, picks: {} };
    update();
}

/**
 * Jiný hlavní obchod; druhý k němu vybere plán znovu, jen „stačí mi jeden“ zůstane.
 *
 * @param {string} chain
 */
function chooseMain(chain) {
    choice.value = { ...choice.value, main: chain, second: choice.value.second === SINGLE_STORE ? SINGLE_STORE : null };
    update();
}

/**
 * Druhý obchod, nebo SINGLE_STORE. Hlavní se přitom zafixuje, ať zůstane, jak ho člověk vidí.
 *
 * @param {string} chain
 */
function chooseSecond(chain) {
    choice.value = { ...choice.value, main: props.plan.stops[0]?.chain ?? null, second: chain };
    update();
}

/**
 * Otevře okno s jinými výrobky položky.
 *
 * @param {object} item
 */
function openSwap(item) {
    swapItem.value = item;
    swapOpen.value = true;
}

/**
 * Vymění výrobek u položky.
 *
 * @param {number} offerId
 */
function pick(offerId) {
    choice.value = { ...choice.value, picks: { ...choice.value.picks, [swapItem.value.key]: offerId } };
    swapOpen.value = false;
    update();
}

/** Věta nad výběrem: předvyplněný nákup, dokud ho člověk neupraví. */
const note = computed(() => {
    if (props.selection.source === SOURCE.SAMPLE) {
        return t('trip.sample_note');
    }

    return props.selection.source === SOURCE.WATCHED ? t('trip.watched_note') : null;
});

/** Na dotykovém zařízení se posílá sdílením systému, na počítači se kopíruje (R146). */
const shareLabel = computed(() => (canSystemShare() ? t('trip.share') : t('trip.share_copy')));

/** Uloží nákup do nákupního seznamu; server plán spočítá znovu ze stejného výběru. */
function save() {
    router.post(props.urls.save, parameters(), {
        preserveScroll: 'errors',
        preserveState: 'errors',
        onStart: () => (saving.value = true),
        onFinish: () => (saving.value = false),
        onSuccess: bumpShoppingList,
        onError: (errors) => showToast(Object.values(errors)[0]),
    });
}

/**
 * Řádek nákupu do zprávy: „– Máslo: Madeta Jihočeské máslo, 34,90 Kč“.
 *
 * @param {{ name: string, offer: object }} item
 * @returns {string}
 */
function shareLine({ name, offer }) {
    return t('trip.share_line', { item: name, offer: offer.name, price: offer.userPrice === null ? offer.promotionText : formatPrice(offer.userPrice, locale.value) });
}

/**
 * Nákup jako text do zprávy: po obchodech s výrobkem a cenou, na konci co v akci není.
 *
 * @returns {string}
 */
function shareText() {
    const stops = props.plan.stops.map((stop) => [`${page.props.chainInfo[stop.chain]?.name ?? stop.chain}:`, ...stop.items.map(shareLine)]);
    const missing = [t('trip.share_missing'), ...props.plan.missing.map((item) => t('shopping.share_line_custom', { name: item.name }))];

    return [...stops, ...(props.plan.missing.length ? [missing] : [])].map((lines) => lines.join('\n')).join('\n\n');
}

/** Pošle nákup i s odkazem, na kterém jde upravit. */
async function share() {
    const url = `${props.urls.share}?${new URLSearchParams(parameters())}`;
    await shareOrCopy({ title: props.heading, text: shareText(), url }, t('trip.share_copied'), t('trip.share_failed'), SHARE_CONTENT.SHOPPING_TRIP);
}
</script>

<template>
    <AppLayout>
        <Head :title="page.props.seoTitle" />

        <header class="page__header page-hero trip-hero">
            <h1 class="page__title">{{ heading }}</h1>
            <p class="page__subtitle">{{ t('trip.intro') }}</p>
            <ul class="page-hero__pills">
                <li class="page-hero__pill">{{ t('trip.pill_stores') }}</li>
                <li class="page-hero__pill">{{ t('trip.pill_unit_price') }}</li>
            </ul>
        </header>

        <div class="trip">
            <TripPicker class="trip__picker" :picker="picker" :chosen="chosen" :note="note" @toggle="toggle" @clear="clear" />

            <div class="trip__result" :class="{ 'trip__result--loading': loading }" :aria-busy="loading ? 'true' : 'false'">
                <div v-if="!selection.items.length" class="card"><EmptyState :text="t('trip.empty')" /></div>
                <div v-else-if="!plan.stops.length" class="card"><EmptyState :text="t('trip.none')" /></div>

                <template v-else>
                    <TripVerdict :plan="plan" :total="selection.items.length" @main="chooseMain" @second="chooseSecond" @single="chooseSecond(SINGLE_STORE)">
                        <div class="trip-actions">
                            <button v-if="urls.save" type="button" class="button button--primary" :disabled="saving || loading" @click="save">{{ t('trip.save') }}</button>
                            <button type="button" class="button" :class="urls.save ? 'button--soft' : 'button--primary'" @click="share">{{ shareLabel }}</button>
                        </div>
                        <p class="trip-scope">
                            {{ ownChains ? t('trip.scope_own') : t('trip.scope_all') }}
                            <Link v-if="!isGuest" :href="urls.preferences" class="link">{{ ownChains ? t('trip.scope_change') : t('trip.scope_choose') }}</Link>
                        </p>
                    </TripVerdict>

                    <TripStop v-for="(stop, index) in plan.stops" :key="stop.chain" :stop="stop" :number="plan.stops.length > 1 ? index + 1 : null" @swap="openSwap" />
                </template>

                <!-- Co ve zvolených obchodech v akci není: kde jinde je, nebo si to nechat hlídat -->
                <section v-if="plan.missing.length" class="card trip-missing">
                    <h2 class="trip-missing__title">{{ t('trip.missing_title') }}</h2>
                    <p class="trip-missing__text">{{ t('trip.missing_text') }}</p>
                    <ul class="trip-missing__items">
                        <li v-for="item in plan.missing" :key="item.key" class="trip-missing__item">
                            <span class="trip-missing__icon"><DepartmentIcon :name="item.icon" /></span>
                            <span class="trip-missing__name">{{ item.name }}</span>
                            <span v-if="item.chains.length" class="trip-missing__elsewhere">
                                {{ t('trip.missing_elsewhere') }}
                                <ChainLogo v-for="chain in item.chains" :key="chain" :chain="chain" />
                            </span>
                            <WatchOfferButton v-else-if="item.watch.productId && !item.watch.watched" :target="item.watch" :urls="watchUrls" :placement="WATCH_PLACEMENT.TRIP" />
                        </li>
                    </ul>
                </section>

                <aside v-if="isGuest" class="trip-guest">
                    <p class="trip-guest__text">{{ t('trip.guest_note') }}</p>
                    <Link :href="urls.register" class="button button--primary">{{ t('trip.guest_register') }}</Link>
                </aside>
            </div>
        </div>

        <section class="trip-how">
            <h2 class="trip-how__title">{{ t('trip.how_title') }}</h2>
            <ul class="trip-how__items">
                <li v-for="(item, index) in page.props.translations.trip.how" :key="index" class="trip-how__item">
                    <h3 class="trip-how__item-title">{{ item.title }}</h3>
                    <p class="trip-how__item-text">{{ item.text }}</p>
                </li>
            </ul>
            <p class="trip-how__note">{{ t('trip.how_note') }}</p>
        </section>

        <TripSwapSheet v-model:open="swapOpen" :item="swapItem" @pick="pick" />
    </AppLayout>
</template>
