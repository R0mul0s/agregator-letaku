<!--
    Kam na nákup (R204) — odpověď: do kterého obchodu jet a jestli ještě do druhého. Ulička
    s obchody, ke kterým dojede košík Slevohlídky, shrnutí a přepnutí na jiný hlavní nebo druhý
    obchod. Pod tím slot s tlačítky (uložit, poslat).

    @author Roman Hlaváček
    @created 2026-12-16
-->
<script setup>
import ChainLogo from '@/Components/ChainLogo.vue';
import ScrollRow from '@/Components/ScrollRow.vue';
import { formatRoundedPrice } from '@/lib/format';
import { useTranslations } from '@/lib/i18n';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    /** Plán { stores, stops, seconds, missing } z TripPage::plan; aspoň jedna zastávka. */
    plan: { type: Object, required: true },
    /** Kolik položek chce člověk koupit. */
    total: { type: Number, required: true },
});

const emit = defineEmits(['main', 'second', 'single']);

const t = useTranslations();
const page = usePage();

const main = computed(() => props.plan.stops[0]);
const second = computed(() => props.plan.stops[1] ?? null);

/** „Jeďte do Penny“, „Jeďte do Penny a pak do Hrušky“. */
const title = computed(() =>
    second.value ? t('trip.result_two', { first: main.value.genitive, second: second.value.genitive }) : t('trip.result_one', { chain: main.value.genitive }),
);

/** Kolik položek se koupí v akci. */
const covered = computed(() => props.plan.stops.reduce((sum, stop) => sum + stop.items.length, 0));

const coverage = computed(() => (covered.value === props.total ? t('trip.coverage_all') : t('trip.coverage', { count: covered.value, total: props.total })));

/** Obchody znovu naskočí a košík k nim dojede jen při změně obchodů, ne každé položky. */
const streetKey = computed(() => props.plan.stops.map((stop) => stop.chain).join('-'));

/**
 * Co druhý obchod přidá: „+1 položka · −25 Kč“.
 *
 * @param {{ added: number, saving: number }} entry
 * @returns {string}
 */
function secondLabel(entry) {
    return [
        entry.added ? t('trip.second_added', { count: entry.added }) : null,
        entry.saving ? t('trip.second_saving', { price: formatRoundedPrice(entry.saving, page.props.locale) }) : null,
    ]
        .filter(Boolean)
        .join(' · ');
}
</script>

<template>
    <section class="card trip-verdict">
        <div class="trip-verdict__text" role="status">
            <p class="trip-verdict__eyebrow">{{ t('trip.result_eyebrow') }}</p>
            <h2 class="trip-verdict__title">{{ title }}</h2>
            <p class="trip-verdict__coverage">{{ coverage }}</p>
        </div>

        <!-- Ulička s obchody — ozdoba, totéž říká nadpis a přepínače -->
        <div :key="streetKey" class="trip-street" :class="{ 'trip-street--two': second }" aria-hidden="true">
            <div v-for="stop in plan.stops" :key="stop.chain" class="trip-street__shop">
                <span class="trip-street__awning"></span>
                <span class="trip-street__front"><ChainLogo :chain="stop.chain" large /></span>
            </div>
            <span class="trip-street__road"></span>
            <img src="/images/brand/logo-mark-128.webp" width="128" height="128" alt="" class="trip-street__cart" />
        </div>

        <div v-if="plan.stores.length > 1" class="trip-switch">
            <h3 class="trip-switch__label">{{ t('trip.main_label') }}</h3>
            <ScrollRow class="trip-switch__row" role="group" :aria-label="t('trip.main_label')">
                <button
                    v-for="store in plan.stores"
                    :key="store.chain"
                    type="button"
                    class="trip-switch__item"
                    :aria-pressed="store.active ? 'true' : 'false'"
                    @click="emit('main', store.chain)"
                >
                    <ChainLogo :chain="store.chain" />
                    <span class="trip-switch__value">{{ t('trip.main_count', { count: store.count, total }) }}</span>
                </button>
            </ScrollRow>
        </div>

        <div v-if="plan.seconds.length" class="trip-switch">
            <h3 class="trip-switch__label">{{ t('trip.second_label') }}</h3>
            <ScrollRow class="trip-switch__row" role="group" :aria-label="t('trip.second_label')">
                <button type="button" class="trip-switch__item" :aria-pressed="second ? 'false' : 'true'" @click="emit('single')">{{ t('trip.second_none') }}</button>
                <button
                    v-for="entry in plan.seconds"
                    :key="entry.chain"
                    type="button"
                    class="trip-switch__item"
                    :aria-pressed="entry.active ? 'true' : 'false'"
                    @click="emit('second', entry.chain)"
                >
                    <ChainLogo :chain="entry.chain" />
                    <span class="trip-switch__value">{{ secondLabel(entry) }}</span>
                </button>
            </ScrollRow>
            <p class="trip-switch__hint">{{ t('trip.saving_hint') }}</p>
        </div>

        <slot />
    </section>
</template>
