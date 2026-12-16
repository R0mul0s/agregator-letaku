<!--
    Kam na nákup (R204) — zastávka: obchod a co v něm koupit, u položky výrobek z akce s cenou,
    proč je právě tady (nejlevněji, o kolik levněji než v hlavním obchodě) a výměna za jiný výrobek.

    @author Roman Hlaváček
    @created 2026-12-16
-->
<script setup>
import ChainLogo from '@/Components/ChainLogo.vue';
import DepartmentIcon from '@/Components/DepartmentIcon.vue';
import { formatPrice, formatRoundedPrice } from '@/lib/format';
import { useTranslations } from '@/lib/i18n';
import { OFFER_TYPE, offerUnitPriceLabel, packageLabel } from '@/lib/offer';
import { showOfferDetail } from '@/lib/offerDetail';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    /** Zastávka { chain, genitive, url, saving, items } z TripPage::plan. */
    stop: { type: Object, required: true },
    /** Pořadí zastávky; null = jediná. */
    number: { type: Number, default: null },
});

const emit = defineEmits(['swap']);

const t = useTranslations();
const page = usePage();
const locale = computed(() => page.props.locale);

/** Kolik položek tu je nejlevněji ze všech obchodů. */
const cheapestCount = computed(() => props.stop.items.filter((item) => item.cheapest).length);

/** „8 položek v akci · 4 nejlevněji ze všech obchodů“, u druhé zastávky i úspora. */
const summary = computed(() =>
    [
        t('trip.stop_count', { count: props.stop.items.length }),
        cheapestCount.value ? t('trip.stop_cheapest', { count: cheapestCount.value }) : null,
        props.stop.saving ? t('trip.stop_saving', { price: formatRoundedPrice(props.stop.saving, locale.value) }) : null,
    ]
        .filter(Boolean)
        .join(' · '),
);

/** Typ prodejny, kde nákup platí (Albert, Tesco); null = kterákoli. Server míchá jen jeden typ. */
const storeFormat = computed(() => props.stop.items.find((item) => item.offer.storeFormatName)?.offer.storeFormatName ?? null);

/** Řádky s popisky připravenými jednou (balení, cena za jednotku, text akce na více kusů). */
const rows = computed(() =>
    props.stop.items.map((item) => ({
        ...item,
        meta: [packageLabel(item.offer, locale.value, t), offerUnitPriceLabel(item.offer, locale.value, t)].filter(Boolean),
        promotion: item.offer.offerType === OFFER_TYPE.MULTIBUY ? item.offer.promotionText : null,
    })),
);
</script>

<template>
    <section class="card trip-stop">
        <header class="trip-stop__header">
            <span v-if="number" class="trip-stop__number" aria-hidden="true">{{ number }}</span>
            <h2 class="trip-stop__title"><ChainLogo :chain="stop.chain" large /></h2>
            <span v-if="storeFormat" class="tag tag--warning">{{ storeFormat }}</span>
            <p class="trip-stop__summary">{{ summary }}</p>
        </header>

        <TransitionGroup tag="ul" name="trip-item" class="trip-stop__items" appear>
            <li v-for="item in rows" :key="item.key" class="trip-item">
                <!-- Fotka je jen další cesta k detailu, čtečce a klávesnici stačí název -->
                <button type="button" class="trip-item__image" tabindex="-1" aria-hidden="true" @click="showOfferDetail(item.offer)">
                    <img v-if="item.offer.imageUrl" v-fade-in :src="item.offer.imageUrl" alt="" loading="lazy" referrerpolicy="no-referrer" />
                    <DepartmentIcon v-else :name="item.icon" />
                </button>
                <div class="trip-item__body">
                    <p class="trip-item__label">
                        {{ item.name }}
                        <span v-if="item.cheapest" class="tag tag--success">{{ t('trip.cheapest') }}</span>
                        <span v-if="item.saving" class="tag tag--success">{{ t('trip.item_saving', { price: formatRoundedPrice(item.saving, locale) }) }}</span>
                    </p>
                    <button type="button" class="trip-item__name" @click="showOfferDetail(item.offer)">{{ item.offer.name }}</button>
                    <p class="trip-item__meta">
                        <span v-for="text in item.meta" :key="text">{{ text }}</span>
                    </p>
                    <button v-if="item.alternatives.length" type="button" class="link-button trip-item__swap" :aria-label="t('trip.swap_label', { name: item.name })" @click="emit('swap', item)">
                        {{ t('trip.swap') }}
                    </button>
                </div>
                <div class="trip-item__prices">
                    <span v-if="item.promotion" class="trip-item__promotion">{{ item.promotion }}</span>
                    <span v-else class="trip-item__price">{{ formatPrice(item.offer.userPrice, locale) }}</span>
                    <span v-if="item.withCard" class="trip-item__card">{{ t('trip.with_card') }}</span>
                </div>
            </li>
        </TransitionGroup>

        <Link :href="stop.url" class="link trip-stop__more">{{ t('trip.stop_offers', { chain: stop.genitive }) }} →</Link>
    </section>
</template>
