<!--
    Podezřelé ceny na přehledu kvality dat (R196) — akce, jejichž cena za jednotku se výrazně liší
    od ostatních akcí téhož produktu: zvlášť levné a drahé, od největšího rozdílu. Název akce vede
    ke zdroji u obchodu, produkt do katalogu, kde se upravují jeho pravidla.

    @author Roman Hlaváček
    @created 2026-12-15
-->
<script setup>
import ChainLogo from '@/Components/ChainLogo.vue';
import { formatNumber, formatPackage, formatPrice } from '@/lib/format';
import { useTranslations } from '@/lib/i18n';
import { unitPriceLabel } from '@/lib/offer';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    /** Skupiny [{ kind: cheap | expensive, total, items: [{ id, name, chain, url, product, productUrl, quantity, unit, price, unitPrice, usualUnitPrice, unitPriceUnit, ratio, similar }] }]. */
    groups: { type: Array, required: true },
});

const t = useTranslations();
const page = usePage();
const locale = computed(() => page.props.locale);

/** Skupiny, ve kterých něco je. */
const filledGroups = computed(() => props.groups.filter((group) => group.items.length));

/**
 * Balení akce: „za 500 g“.
 *
 * @param {{ quantity: number, unit: string }} item
 * @returns {string}
 */
function packageLabel(item) {
    return t('data_quality.outliers.package', { package: formatPackage(item.quantity, item.unit, locale.value, (unit) => t(`package_units.${unit}`)) });
}
</script>

<template>
    <section class="quality-outliers" aria-labelledby="quality-outliers-title">
        <h2 id="quality-outliers-title" class="quality-outliers__title">{{ t('data_quality.outliers.title') }}</h2>
        <p class="quality-outliers__text">{{ t('data_quality.outliers.intro') }}</p>
        <p v-if="!filledGroups.length" class="page__empty">{{ t('data_quality.outliers.empty') }}</p>

        <details v-for="group in filledGroups" :key="group.kind" class="quality-outliers__group">
            <summary class="quality-outliers__summary">{{ t(`data_quality.outliers.kinds.${group.kind}`, { count: formatNumber(group.total, locale) }) }}</summary>
            <p v-if="group.items.length < group.total" class="quality-outliers__text">{{ t('data_quality.outliers.shown', { shown: group.items.length }) }}</p>
            <div class="data-table">
                <table class="data-table__table">
                    <thead>
                        <tr>
                            <th scope="col">{{ t('data_quality.outliers.columns.offer') }}</th>
                            <th scope="col">{{ t('data_quality.outliers.columns.product') }}</th>
                            <th scope="col" class="data-table__number">{{ t('data_quality.outliers.columns.price') }}</th>
                            <th scope="col" class="data-table__number">{{ t('data_quality.outliers.columns.unit_price') }}</th>
                            <th scope="col" class="data-table__number">{{ t('data_quality.outliers.columns.usual') }}</th>
                            <th scope="col" class="data-table__number">{{ t('data_quality.outliers.columns.ratio') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in group.items" :key="item.id">
                            <td>
                                <ChainLogo :chain="item.chain" with-name />
                                <a v-if="item.url" :href="item.url" class="link quality-outliers__offer" target="_blank" rel="noopener">{{ item.name }}</a>
                                <span v-else class="quality-outliers__offer">{{ item.name }}</span>
                                <span v-if="item.similar" class="data-table__muted quality-row__counts">{{ t('data_quality.outliers.similar', { count: item.similar }) }}</span>
                            </td>
                            <td>
                                <Link :href="item.productUrl" class="link">{{ item.product }}</Link>
                            </td>
                            <td class="data-table__number">
                                {{ formatPrice(item.price, locale) }}
                                <span class="data-table__muted quality-row__counts">{{ packageLabel(item) }}</span>
                            </td>
                            <td class="data-table__number">{{ unitPriceLabel(item.unitPrice, item.unitPriceUnit, locale, t) }}</td>
                            <td class="data-table__number">{{ unitPriceLabel(item.usualUnitPrice, item.unitPriceUnit, locale, t) }}</td>
                            <td class="data-table__number">{{ t(`data_quality.outliers.ratio.${group.kind}`, { ratio: formatNumber(item.ratio, locale) }) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </details>
    </section>
</template>
