<!--
    Kam na nákup (R204) — výměna výrobku: ostatní dnešní akce téže položky ve stejném obchodě,
    od nejlevnější za kilo, litr nebo kus. Klepnutí výrobek vymění a okno zavře.

    @author Roman Hlaváček
    @created 2026-12-16
-->
<script setup>
import BottomSheet from '@/Components/BottomSheet.vue';
import { formatPrice } from '@/lib/format';
import { useTranslations } from '@/lib/i18n';
import { packageLabel, unitPriceLabel } from '@/lib/offer';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    /** Položka { key, name, alternatives } z TripPage::plan, nebo null. */
    item: { type: Object, default: null },
});

const emit = defineEmits(['pick']);

const open = defineModel('open', { type: Boolean, default: false });

const t = useTranslations();
const page = usePage();

/** Výrobky s popisem balení a ceny za jednotku. */
const offers = computed(() =>
    (props.item?.alternatives ?? []).map((offer) => ({
        ...offer,
        meta: [
            packageLabel(offer, page.props.locale, t),
            offer.unitPrice ? unitPriceLabel(offer.unitPrice, offer.unitPriceUnit, page.props.locale, t) : null,
        ].filter(Boolean),
    })),
);
</script>

<template>
    <BottomSheet v-model:open="open" :title="item ? t('trip.swap_title', { name: item.name }) : ''">
        <p class="trip-swap__hint">{{ t('trip.swap_hint') }}</p>
        <ul class="trip-swap">
            <li v-for="offer in offers" :key="offer.id">
                <button type="button" class="trip-swap__option" @click="emit('pick', offer.id)">
                    <span class="trip-swap__image">
                        <img v-if="offer.imageUrl" :src="offer.imageUrl" alt="" loading="lazy" referrerpolicy="no-referrer" />
                    </span>
                    <span class="trip-swap__body">
                        <span class="trip-swap__name">{{ offer.name }}</span>
                        <span class="trip-swap__meta">
                            <span v-for="text in offer.meta" :key="text">{{ text }}</span>
                        </span>
                    </span>
                    <span class="trip-swap__price">
                        {{ offer.promotionText ?? formatPrice(offer.price, page.props.locale) }}
                        <small v-if="offer.withCard" class="trip-swap__card">{{ t('trip.with_card') }}</small>
                    </span>
                </button>
            </li>
        </ul>
    </BottomSheet>
</template>
