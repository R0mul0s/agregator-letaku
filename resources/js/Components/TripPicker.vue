<!--
    Kam na nákup (R204) — co koupit: hledání v katalogu (WatchAdd bez vlastních slov), vybrané
    položky jako čipy a nabídka běžného nákupu po odděleních (přihlášený má první, co hlídá).
    Výběr drží stránka, tady se jen přidává a odebírá.

    @author Roman Hlaváček
    @created 2026-12-16
-->
<script setup>
import DepartmentIcon from '@/Components/DepartmentIcon.vue';
import WatchAdd from '@/Components/WatchAdd.vue';
import { useTranslations } from '@/lib/i18n';
import { computed, ref, useId } from 'vue';

const props = defineProps({
    /** Produkty k vybrání { watched, departments, products } z TripPage::picker. */
    picker: { type: Object, required: true },
    /** Vybrané položky [{ key, name }] v pořadí výběru. */
    chosen: { type: Array, required: true },
    /** Věta nad čipy — odkud se výběr vzal; null = vybral si ho člověk sám. */
    note: { type: String, default: null },
});

const emit = defineEmits(['toggle', 'clear']);

const t = useTranslations();
const browseId = useId();

/** Rozbalená nabídka běžného nákupu. */
const browsing = ref(false);

const chosenKeys = computed(() => new Set(props.chosen.map((item) => item.key)));

/** Katalog pro hledání — vybrané produkty jsou označené a podruhé přidat nejdou. */
const searchProducts = computed(() =>
    props.picker.products.map((product) => ({
        id: product.key,
        name: product.name,
        categoryName: product.categoryName,
        icon: product.icon,
        offersCount: product.chains,
        watched: chosenKeys.value.has(product.key),
    })),
);

/** Skupiny dlaždic: hlídané položky, pak oddělení běžného nákupu. */
const groups = computed(() => {
    const byKey = new Map(props.picker.products.map((product) => [product.key, product]));
    const departments = props.picker.departments.map((group) => ({
        id: group.department,
        title: group.department,
        icon: group.icon,
        items: group.keys.map((key) => byKey.get(key)).filter(Boolean),
    }));

    return props.picker.watched.length
        ? [{ id: 'watched', title: t('trip.watched_group'), icon: null, items: props.picker.watched }, ...departments]
        : departments;
});

/**
 * V kolika obchodech je položka dnes v akci.
 *
 * @param {number} count
 * @returns {string}
 */
function storesLabel(count) {
    return count ? t('trip.in_stores', { count }) : t('trip.not_in_stores');
}
</script>

<template>
    <section class="card trip-picker">
        <WatchAdd
            :products="searchProducts"
            :with-own="false"
            :label="t('trip.add_label')"
            :submit-label="t('trip.add_submit')"
            :chosen-label="t('trip.add_chosen')"
            :empty-text="t('trip.add_empty')"
            :summary="(product) => storesLabel(product.offersCount)"
            @product="(product) => emit('toggle', { key: product.id, name: product.name })"
        />

        <p v-if="note" class="trip-picker__note">{{ note }}</p>

        <TransitionGroup v-if="chosen.length" tag="ul" name="pick-chip" class="pick-chips" :aria-label="t('trip.picked_label')">
            <li v-for="item in chosen" :key="item.key" class="pick-chip">
                {{ item.name }}
                <button type="button" class="pick-chip__remove" :aria-label="t('trip.remove', { name: item.name })" @click="emit('toggle', item)">
                    <svg class="pick-chip__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg>
                </button>
            </li>
        </TransitionGroup>

        <div class="trip-picker__actions">
            <button type="button" class="button button--soft" :aria-expanded="browsing ? 'true' : 'false'" :aria-controls="browseId" @click="browsing = !browsing">
                {{ browsing ? t('trip.browse_close') : t('trip.browse_open') }}
            </button>
            <button v-if="chosen.length" type="button" class="link-button" @click="emit('clear')">{{ t('trip.clear') }}</button>
        </div>

        <div v-show="browsing" :id="browseId" class="trip-picker__browse">
            <section v-for="group in groups" :key="group.id" class="trip-picker__group">
                <h2 class="trip-picker__group-title">
                    <span v-if="group.icon" class="trip-picker__group-icon"><DepartmentIcon :name="group.icon" /></span>
                    {{ group.title }}
                </h2>
                <ul class="trip-picker__tiles">
                    <li v-for="item in group.items" :key="item.key">
                        <button type="button" class="pick-tile" :aria-pressed="chosenKeys.has(item.key) ? 'true' : 'false'" @click="emit('toggle', item)">
                            <span class="pick-tile__check" aria-hidden="true">
                                <svg v-if="chosenKeys.has(item.key)" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10" /></svg>
                            </span>
                            <span class="pick-tile__name">{{ item.name }}</span>
                            <span class="pick-tile__offers" :class="{ 'pick-tile__offers--none': !item.chains }">{{ storesLabel(item.chains) }}</span>
                        </button>
                    </li>
                </ul>
            </section>
        </div>
    </section>
</template>
