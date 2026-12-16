<!--
    Historie cen produktu napříč obchody (R198) na stránce produktu. Nahoře dnešní cena s nakloněnou
    cenovkou („Nejlevněji!“) a stupnice od nejnižší po nejvyšší cenu období, po které maskot
    s košíkem dojede na dnešní cenu. Vedle sloupce týdnů od nuly: najetí, klepnutí i klávesnice
    ukáže v bublině obchod, cenu a zboží. Po rozbalení u každého obchodu pásek týdnů, kdy měl
    produkt v akci. Každá část se rozhýbe, až se ukáže na obrazovce (useInView), a jen jednou; při
    omezeném pohybu je vše hned v konečném stavu. HTML a CSS, bez knihovny.

    @author Roman Hlaváček
    @created 2026-12-15
-->
<script setup>
import ChainLogo from '@/Components/ChainLogo.vue';
import { MEDIA_FROM_MD } from '@/lib/breakpoints';
import { useCountUp } from '@/lib/countUp';
import { formatPrice, formatShortDate } from '@/lib/format';
import { useTranslations } from '@/lib/i18n';
import { useInView } from '@/lib/inView';
import { unitPriceLabel } from '@/lib/offer';
import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const PERCENT = 100;
const NO_BREAK_SPACE = '\u00a0';

const props = defineProps({
    /** Název produktu do nadpisu. */
    name: { type: String, required: true },
    /** ProductPriceHistory::for — { unitKey, weeks, offeredWeeks, now, isLowest, isSteady, lowest, usual, highest, chains }. */
    history: { type: Object, required: true },
    /** Výpis pod kartou má jen sledované obchody přihlášeného — karta počítá všechny a řekne to. */
    onlyFollowedList: { type: Boolean, default: false },
});

const t = useTranslations();
const page = usePage();
const locale = computed(() => page.props.locale);

/** Části karty — na telefonu jsou pod sebou, každá se rozhýbe, až na ni dojde. */
const summary = ref(null);
const figure = ref(null);
const chains = ref(null);
const summaryVisible = useInView(summary);
const figureVisible = useInView(figure);
const chainsVisible = useInView(chains);

/** Dnešní cena se napočítá od nuly. */
const nowElement = ref(null);
const counted = useCountUp(nowElement, () => [props.history.now ?? 0]);

/** Obchody jsou na širším displeji rovnou rozbalené, na telefonu až po klepnutí. */
const chainsOpen = window.matchMedia(MEDIA_FROM_MD).matches;

/** Cena za jednotku („79,60 Kč / kg“), u zboží po kusech jen cena. */
function price(halers) {
    return props.history.unitKey === null ? formatPrice(halers, locale.value) : unitPriceLabel(halers, props.history.unitKey, locale.value, t);
}

/** Název obchodu podle klíče. */
function chainName(chain) {
    return page.props.chainInfo?.[chain]?.name ?? chain;
}

/** Krátké datum s pevnou mezerou — v úzké bublině se týden zalomí jen mezi daty. */
function weekDate(date) {
    return formatShortDate(date, locale.value).replaceAll(' ', NO_BREAK_SPACE);
}

/** Nejvyšší z týdenních minim — plná výška grafu. */
const highestWeek = computed(() => Math.max(...props.history.weeks.map((week) => week.low?.price ?? 0)));

/** Cenovka: kde je dnešní cena proti nejnižší a obvyklé; null bez dnes platné akce. */
const sticker = computed(() => {
    const { now, isLowest, usual } = props.history;
    if (now === null) {
        return null;
    }
    // Cena beze změny (isSteady) má isLowest false a rovná se obvyklé
    if (isLowest) {
        return 'lowest';
    }
    if (now === usual) {
        return 'usual';
    }

    return now < usual ? 'good' : 'high';
});

/** O kolik procent je teď víc než nejníž; null, když je nejníž nebo v akci není. */
const percentAbove = computed(() => {
    const { now, lowest } = props.history;

    return now === null || now <= lowest.price ? null : Math.round((now / lowest.price - 1) * PERCENT);
});

/** Verdikt: cena beze změny, teď nejlevněji, nebo kdy a kde bylo nejníž (se jménem akce, když je jiné než produkt). */
const verdict = computed(() => {
    const { isLowest, isSteady, lowest, weeks } = props.history;
    if (isSteady) {
        return t('offers.product_history.steady', { weeks: weeks.length });
    }
    if (isLowest) {
        return t('offers.product_history.lowest_now', { weeks: weeks.length });
    }
    const isSameName = lowest.name.toLocaleLowerCase(locale.value) === props.name.toLocaleLowerCase(locale.value);

    return t('offers.product_history.lowest_before', {
        weeks: weeks.length,
        price: price(lowest.price),
        chain: chainName(lowest.chain),
        date: formatShortDate(lowest.to, locale.value),
        offer: isSameName ? '' : t('offers.product_history.lowest_offer', { offer: lowest.name }),
    });
});

/** Místo ceny na stupnici (0 % = nejníž, 100 % = nejvýš) pro vlastní vlastnost CSS. */
function scalePosition(halers) {
    const { lowest, highest } = props.history;
    const share = (halers - lowest.price) / (highest - lowest.price);

    return `${Math.min(1, Math.max(0, share)) * PERCENT}%`;
}

/** Nejlevnější akce tohoto týdne, která už skončila (dnes je dráž nebo nic) — „skončilo 15. 12.“ */
function endedOn(week, isCurrent) {
    const { now } = props.history;

    return isCurrent && week.low && (now === null || week.low.price < now) ? weekDate(week.low.to) : null;
}

/** Popis týdne pro čtečku. */
function weekText(week, range, ended) {
    if (!week.low) {
        return t('offers.product_history.chart_week_none', { range });
    }
    const text = t('offers.product_history.chart_week', { range, price: price(week.low.price), chain: chainName(week.low.chain), offer: week.low.name });

    return ended ? t('offers.product_history.chart_week_ended', { week: text, date: ended }) : text;
}

/** Sloupce týdnů od nejstaršího po tento. */
const columns = computed(() =>
    props.history.weeks.map((week, index) => {
        const isCurrent = index === props.history.weeks.length - 1;
        const range = `${weekDate(week.from)}${NO_BREAK_SPACE}– ${weekDate(week.to)}`;
        const ended = endedOn(week, isCurrent);

        return {
            key: week.from,
            when: ended ? t('offers.product_history.chart_ended', { date: ended }) : range,
            start: formatShortDate(week.from, locale.value),
            low: week.low,
            current: isCurrent,
            lowest: week.low?.price === props.history.lowest.price,
            // Výška v procentech grafu — přes vlastní vlastnost, ne inline styl
            height: week.low ? `${(week.low.price / highestWeek.value) * PERCENT}%` : null,
            text: weekText(week, range, ended),
        };
    }),
);

/** Vybraný týden (najetí, fokus, klepnutí); na začátku tento. */
const selected = ref(props.history.weeks.length - 1);
const selectedColumn = computed(() => columns.value[selected.value]);

/** Šipka bubliny nad středem vybraného sloupce (% šířky grafu). */
const pointer = computed(() => `${((selected.value + 0.5) / columns.value.length) * PERCENT}%`);
</script>

<template>
    <section class="card product-history" aria-labelledby="product-history-title">
        <div ref="summary" class="product-history__summary" :class="{ 'product-history__summary--visible': summaryVisible }">
            <p class="product-history__eyebrow">{{ t('offers.product_history.eyebrow', { weeks: history.weeks.length }) }}</p>
            <h2 id="product-history-title" class="card__title product-history__title">{{ t('offers.product_history.title', { name }) }}</h2>

            <div class="product-history__now">
                <p v-if="history.now !== null" class="product-history__price">
                    <span class="product-history__price-label">{{ t('offers.product_history.now_label') }}</span>
                    <!-- Čtečka dostane konečnou cenu, napočítávání je jen pro oči -->
                    <span class="visually-hidden">{{ price(history.now) }}</span>
                    <strong ref="nowElement" class="product-history__price-value" aria-hidden="true">{{ price(counted[0]) }}</strong>
                    <span v-if="percentAbove !== null" class="product-history__above">{{ t('offers.product_history.above_lowest', { percent: percentAbove }) }}</span>
                </p>
                <p v-else class="product-history__none">{{ t('offers.product_history.not_now') }}</p>
                <span v-if="sticker" class="product-history__sticker" :class="`product-history__sticker--${sticker}`">{{ t(`offers.product_history.sticker_${sticker}`) }}</span>
            </div>

            <!-- Stupnice nejníž → nejvýš; maskot dojede na dnešní cenu, kosočtverec je obvyklá -->
            <div v-if="!history.isSteady" class="product-history__scale">
                <div class="product-history__road" aria-hidden="true">
                    <span class="product-history__usual-mark" :style="{ '--product-history-position': scalePosition(history.usual) }"></span>
                    <span v-if="history.now !== null" class="product-history__cart" :style="{ '--product-history-position': scalePosition(history.now) }">
                        <img src="/images/brand/mascot-192.webp" width="192" height="192" alt="" class="product-history__mascot" />
                    </span>
                </div>
                <dl class="product-history__stats">
                    <div class="product-history__stat product-history__stat--lowest">
                        <dt>{{ t('offers.product_history.scale_lowest') }}</dt>
                        <dd>{{ formatPrice(history.lowest.price, locale) }}</dd>
                    </div>
                    <div class="product-history__stat product-history__stat--usual">
                        <dt>{{ t('offers.product_history.scale_usual') }}</dt>
                        <dd>{{ formatPrice(history.usual, locale) }}</dd>
                    </div>
                    <div class="product-history__stat product-history__stat--highest">
                        <dt>{{ t('offers.product_history.scale_highest') }}</dt>
                        <dd>{{ formatPrice(history.highest, locale) }}</dd>
                    </div>
                </dl>
            </div>
            <p class="product-history__text">{{ verdict }}</p>
            <p v-if="onlyFollowedList" class="product-history__scope">{{ t('offers.product_history.all_chains') }}</p>
        </div>

        <figure ref="figure" class="product-history__figure" :class="{ 'product-history__figure--visible': figureVisible }">
            <figcaption class="product-history__caption">{{ t('offers.product_history.chart_label') }}</figcaption>
            <!-- Bublina vybraného týdne; čtečka má totéž v popisku sloupce -->
            <div class="product-history__bubble" aria-hidden="true" :style="{ '--product-history-pointer': pointer }">
                <div :key="selectedColumn.key" class="product-history__bubble-body">
                    <ChainLogo v-if="selectedColumn.low" :chain="selectedColumn.low.chain" />
                    <span class="product-history__bubble-text">
                        <strong>{{ selectedColumn.low ? price(selectedColumn.low.price) : t('offers.product_history.chart_none') }}</strong>
                        <span v-if="selectedColumn.low" class="product-history__bubble-offer">{{ selectedColumn.low.name }}</span>
                    </span>
                    <span class="product-history__bubble-range">{{ selectedColumn.when }}</span>
                </div>
            </div>
            <ol class="product-history__chart">
                <li v-for="(column, index) in columns" :key="column.key" class="product-history__column" :style="{ '--product-history-index': index }">
                    <button
                        type="button"
                        class="product-history__week"
                        :class="{
                            'product-history__week--lowest': column.lowest,
                            'product-history__week--current': column.current,
                            'product-history__week--selected': index === selected,
                        }"
                        :aria-label="column.text"
                        @click="selected = index"
                        @focus="selected = index"
                        @mouseenter="selected = index"
                    >
                        <span v-if="column.height" class="product-history__bar" :style="{ '--product-history-bar': column.height }"></span>
                        <span v-else class="product-history__empty"></span>
                    </button>
                    <span class="product-history__date" aria-hidden="true">{{ column.current ? t('offers.product_history.chart_now') : column.start }}</span>
                </li>
            </ol>
        </figure>

        <details class="product-history__details" :open="chainsOpen">
            <summary class="product-history__toggle">{{ t('offers.product_history.chains_toggle') }}</summary>
            <div ref="chains" class="product-history__chains" :class="{ 'product-history__chains--visible': chainsVisible }">
                <table class="product-history__table">
                    <thead class="product-history__head">
                        <tr>
                            <th scope="col">{{ t('offers.product_history.column_chain') }}</th>
                            <th scope="col">{{ t('offers.product_history.column_weeks') }}</th>
                            <th scope="col" class="product-history__chain-price">{{ t('offers.product_history.column_now') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, rowIndex) in history.chains" :key="row.chain" :style="{ '--product-history-row': rowIndex }">
                            <th scope="row" class="product-history__chain"><ChainLogo :chain="row.chain" /></th>
                            <td>
                                <div class="product-history__offered">
                                    <span class="product-history__strip" aria-hidden="true">
                                        <span
                                            v-for="(offered, index) in row.timeline"
                                            :key="index"
                                            class="product-history__dot"
                                            :class="{ 'product-history__dot--on': offered, 'product-history__dot--unknown': offered === null }"
                                            :style="{ '--product-history-index': index }"
                                        ></span>
                                    </span>
                                    <span class="product-history__weeks">{{ t('offers.product_history.weeks_of', { weeks: row.weeks, of: row.trackedWeeks }) }}</span>
                                </div>
                            </td>
                            <td class="product-history__chain-price">
                                <strong v-if="row.now !== null" class="product-history__chain-now">{{ price(row.now) }}</strong>
                                <span v-else class="product-history__chain-none">{{ t('offers.product_history.chain_none') }}</span>
                                <span class="product-history__chain-lowest">{{ t('offers.product_history.chain_lowest', { price: formatPrice(row.lowest, locale) }) }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p class="product-history__note">{{ t('offers.product_history.note') }}</p>
            </div>
        </details>
    </section>
</template>
