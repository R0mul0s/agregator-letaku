<!--
    Pole „Co chcete hlídat?“ v Hlídám — našeptává produkty katalogu (R31) a poslední volbou
    nabídne hlídání vlastními slovy (R18). Combobox podle WAI-ARIA: šipky vybírají,
    Enter potvrdí, Escape zavře. Katalog má stránka celý, návrhy se filtrují v prohlížeči.

    R71: shoda od začátku slova v názvu (kategorie až když název nic nenajde), řazení podle
    toho, kolik akcí produkt teď má; u produktu ikona oddělení, kategorie a „12 akcí · od
    24,90 Kč“ — hned je vidět, jestli se hlídání vyplatí. Vlastní slova s živým náhledem,
    kolik akcí by našla. Překlep („pyzza“) nabídne nejpodobnější produkty.

    Totéž pole vybírá položky v Kam na nákup (R204) — jen z katalogu (`with-own` false), s vlastními
    popisky a souhrnem u produktu.

    @author Roman Hlaváček
    @created 2026-10-02
-->
<script setup>
import DepartmentIcon from '@/Components/DepartmentIcon.vue';
import HighlightText from '@/Components/HighlightText.vue';
import SearchField from '@/Components/SearchField.vue';
import { formatPrice } from '@/lib/format';
import { useTranslations } from '@/lib/i18n';
import { useListbox } from '@/lib/listbox';
import { useRotatingPlaceholder } from '@/lib/placeholder';
import { editDistance, normalizeSearch, searchWords, startsWord } from '@/lib/search';
import { emptyPreviewTexts, useWatchPreview } from '@/lib/watchPreview';
import { usePage } from '@inertiajs/vue3';
import { computed, ref, useId } from 'vue';

/** Kolik produktů katalogu našeptávač ukáže najednou. */
const MAX_SUGGESTIONS = 8;

/** Kolik podobných produktů nabídnout při překlepu. */
const MAX_TYPO_SUGGESTIONS = 3;

/** Od kolika znaků hledat překlep; do kolika znaků slova stačí 1 změna, delší 2 (jako server). */
const TYPO_MIN_LENGTH = 3;
const TYPO_SHORT_WORD_LENGTH = 3;

/** Kratší text se hledá jen jako začátek názvu produktu. */
const MIN_WORD_MATCH_LENGTH = 2;

/** Parametr náhledu: text nenašel produkt katalogu — server započítá hledání bez výsledků (WatchItemController::MISS_FIELD, R171). */
const NO_PRODUCT_FIELD = 'no_product';

const props = defineProps({
    /** Produkty katalogu [{ id, name, categoryName, icon, watched, offersCount, lowestPrice }]. */
    products: { type: Array, required: true },
    /** Adresa náhledu vlastních slov (WatchItemController::preview). */
    previewUrl: { type: String, default: null },
    /** Nabídnout i hlídání vlastními slovy. */
    withOwn: { type: Boolean, default: true },
    /** Popisek pole, text tlačítka a štítek už vybraného produktu; bez nich texty hlídání. */
    label: { type: String, default: null },
    submitLabel: { type: String, default: null },
    chosenLabel: { type: String, default: null },
    /** Text, když katalog nic nenašel (bez vlastních slov). */
    emptyText: { type: String, default: null },
    /** Souhrn u produktu místo počtu akcí: (product) => text. */
    summary: { type: Function, default: null },
});

const emit = defineEmits(['product', 'own']);

const t = useTranslations();
const page = usePage();
const id = useId();
const listId = `${id}-suggestions`;

const text = ref('');
const open = ref(false);
const focused = ref(false);

const query = computed(() => text.value.trim());

/** Produkty s normalizovaným názvem a kategorií — normalizace jednou, ne při každém písmenu. */
const searchable = computed(() =>
    props.products.map((product) => ({ product, name: normalizeSearch(product.name), category: normalizeSearch(product.categoryName ?? '') })),
);

/**
 * Pořadí shody: 0 = název začíná celým textem, 1 = všechna slova začínají slova názvu,
 * 2 = slova jsou v názvu nebo kategorii; null = neodpovídá.
 */
function rank(item, words, normalizedQuery) {
    if (item.name.startsWith(normalizedQuery)) {
        return 0;
    }
    // Jedno písmeno jen jako začátek názvu — jinak najde každé „a“ v „Aperol a Campari“
    if (normalizedQuery.length < MIN_WORD_MATCH_LENGTH) {
        return null;
    }
    if (words.every((word) => startsWord(item.name, word))) {
        return 1;
    }

    return words.every((word) => startsWord(item.name, word) || startsWord(item.category, word)) ? 2 : null;
}

/** Produkty odpovídající textu: nejlepší shoda, pak víc akcí, pak abeceda (pořadí ze serveru). */
const matches = computed(() => {
    const words = searchWords(query.value);
    if (!words.length) {
        return [];
    }
    const normalizedQuery = words.join(' ');

    return searchable.value
        .map((item) => ({ item, rank: rank(item, words, normalizedQuery) }))
        .filter((entry) => entry.rank !== null)
        .sort((a, b) => a.rank - b.rank || b.item.product.offersCount - a.item.product.offersCount)
        .slice(0, MAX_SUGGESTIONS)
        .map((entry) => entry.item.product);
});

/** Při překlepu (nic neodpovídá) nejpodobnější produkty podle slov názvu. */
const typoMatches = computed(() => {
    const words = searchWords(query.value);
    if (matches.value.length || !words.length || query.value.length < TYPO_MIN_LENGTH) {
        return [];
    }

    return searchable.value
        .map((item) => {
            const nameWords = item.name.split(/[^a-z0-9]+/).filter(Boolean);
            const distance = words.reduce((sum, word) => {
                const limit = word.length <= TYPO_SHORT_WORD_LENGTH ? 1 : 2;
                // Překlep málokdy změní první písmeno — jiné první písmeno je změna navíc („pyza“ → Pizza, ne Rýže)
                const best = Math.min(
                    ...nameWords.map((nameWord) => editDistance(word, nameWord.slice(0, word.length + limit)) + (nameWord[0] === word[0] ? 0 : 1)),
                );

                return best <= limit ? sum + best : Infinity;
            }, 0);

            return { product: item.product, distance };
        })
        .filter((entry) => Number.isFinite(entry.distance))
        .sort((a, b) => a.distance - b.distance || b.product.offersCount - a.product.offersCount)
        .slice(0, MAX_TYPO_SUGGESTIONS)
        .map((entry) => entry.product);
});

/** Volby seznamu: produkty (nebo podobné při překlepu), pak vždy hlídání vlastními slovy. */
const options = computed(() => [
    ...(matches.value.length ? matches.value : typoMatches.value).map((product) => ({ type: 'product', product })),
    ...(query.value && props.withOwn ? [{ type: 'own' }] : []),
]);

/** Katalog nic nenašel a vlastní slova se nenabízejí — místo návrhů se ukáže `emptyText`. */
const isEmpty = computed(() => Boolean(props.emptyText && query.value && !options.value.length));

const { activeIndex, activeId, activeOption, moveByArrow } = useListbox(options, listId);

const placeholder = useRotatingPlaceholder(
    () => page.props.translations?.watch?.examples ?? [],
    computed(() => focused.value || query.value !== ''),
    (example) => t('search.try', { example }),
);

// Kolik akcí by našla vlastní slova — náhled u poslední volby (R71). Bez produktu katalogu (ani
// podobného) náhled ohlásí, že katalog nic nenašel — nenajde-li nic ani v akcích, započítá se (R171)
const preview = useWatchPreview(props.previewUrl, () => ({
    keywords: query.value.toLocaleLowerCase(page.props.locale),
    ...(matches.value.length || typoMatches.value.length ? {} : { [NO_PRODUCT_FIELD]: '1' }),
}));

/** Po změně textu otevře seznam od začátku. */
function onInput() {
    activeIndex.value = -1;
    open.value = options.value.length > 0 || isEmpty.value;
}

/** Zavře seznam. */
function close() {
    open.value = false;
    activeIndex.value = -1;
}

/**
 * Potvrdí volbu: produkt začne hlídat, vlastní slova otevřou formulář s napsaným textem.
 *
 * @param {{ type: string, product?: object }} option
 */
function choose(option) {
    if (option.type === 'product') {
        if (option.product.watched) {
            return;
        }
        emit('product', option.product);
    } else {
        emit('own', query.value);
    }
    text.value = '';
    close();
}

/** Pole hledání (SearchField) — tlačítko „Hlídat“ bez textu do něj vrátí fokus. */
const field = ref(null);

/**
 * Enter nebo tlačítko „Hlídat“ (R147): vybraná volba, jinak první produkt, který ještě není
 * hlídaný, jinak vlastní slova; bez textu jen zaměří pole.
 */
function submit() {
    const firstAvailable = options.value.find((option) => option.type === 'own' || !option.product.watched);
    if (!activeOption.value && !firstAvailable) {
        field.value?.focus();

        return;
    }
    choose(activeOption.value ?? firstAvailable);
}

/**
 * Ovládání klávesnicí. Enter bez vybrané volby vezme první produkt, jinak vlastní slova.
 *
 * @param {KeyboardEvent} event
 */
function onKeydown(event) {
    if (moveByArrow(event)) {
        open.value = true;
    } else if (event.key === 'Enter' && options.value.length) {
        event.preventDefault();
        submit();
    } else if (event.key === 'Escape') {
        // Prohlížeč by pole typu search Escapem vymazal — Escape jen zavírá
        event.preventDefault();
        close();
    }
}

/**
 * „12 akcí · od 24,90 Kč“, nebo „teď bez akce“.
 *
 * @param {{ offersCount: number, lowestPrice: number|null }} product
 * @returns {string}
 */
function offersSummary(product) {
    if (props.summary) {
        return props.summary(product);
    }
    if (!product.offersCount) {
        return t('watch.no_offers_now');
    }
    const count = t('watch.offers_count', { count: product.offersCount });

    return product.lowestPrice === null ? count : `${count} · ${t('watch.lowest_price', { price: formatPrice(product.lowestPrice, page.props.locale) })}`;
}
</script>

<template>
    <div class="watch-add">
        <label :for="id" class="watch-add__label">{{ label ?? t('watch.add_label') }}</label>
        <div class="search-suggest" :class="{ 'search-suggest--focused': focused }">
            <!-- Sdílené pole ve tvaru pilulky (R147) — stejné jako ve Všech akcích -->
            <SearchField
                :id="id"
                ref="field"
                v-model="text"
                :submit-label="submitLabel ?? t('watch.add_submit')"
                enterkeyhint="go"
                :placeholder="placeholder"
                role="combobox"
                autocomplete="off"
                aria-autocomplete="list"
                :aria-expanded="open ? 'true' : 'false'"
                :aria-controls="listId"
                :aria-activedescendant="activeId"
                :aria-describedby="withOwn ? `${id}-hint` : undefined"
                @input="onInput"
                @focus="
                    focused = true;
                    onInput();
                "
                @keydown="onKeydown"
                @blur="
                    focused = false;
                    close();
                "
                @submit="submit"
            />
            <!-- Počet návrhů pro čtečky (R99) -->
            <p class="visually-hidden" role="status">{{ open ? t('search.status', { count: options.length }) : '' }}</p>
            <div v-show="open" class="search-panel">
                <p v-if="isEmpty" class="search-panel__notice">{{ emptyText }}</p>
                <p v-else-if="!matches.length && options.length > (withOwn ? 1 : 0)" class="search-panel__notice">{{ t('watch.did_you_mean') }}</p>
                <ul :id="listId" class="search-panel__list" role="listbox" :aria-label="label ?? t('watch.add_label')">
                    <!-- mousedown místo click — click by přišel až po blur pole, který seznam zavře -->
                    <li
                        v-for="(option, index) in options"
                        :id="`${listId}-${index}`"
                        :key="option.type === 'product' ? option.product.id : 'own'"
                        class="search-panel__option"
                        :class="{
                            'search-panel__option--active': index === activeIndex,
                            'search-panel__option--disabled': option.type === 'product' && option.product.watched,
                            'search-panel__option--own': option.type === 'own',
                        }"
                        role="option"
                        :aria-selected="index === activeIndex ? 'true' : 'false'"
                        :aria-disabled="option.type === 'product' && option.product.watched ? 'true' : undefined"
                        @mousedown.prevent="choose(option)"
                        @mousemove="activeIndex = index"
                    >
                        <template v-if="option.type === 'product'">
                            <span class="search-panel__badge"><DepartmentIcon :name="option.product.icon" /></span>
                            <span class="search-panel__main">
                                <span class="search-panel__name"><HighlightText :text="option.product.name" :query="query" /></span>
                                <span class="search-panel__meta">
                                    <template v-if="option.product.categoryName">{{ option.product.categoryName }} · </template>
                                    <span :class="{ 'search-panel__hot': option.product.offersCount > 0 }">{{ offersSummary(option.product) }}</span>
                                </span>
                            </span>
                            <span v-if="option.product.watched" class="tag tag--accent">✓ {{ chosenLabel ?? t('watch.watching') }}</span>
                        </template>
                        <template v-else>
                            <span class="search-panel__badge search-panel__badge--accent" aria-hidden="true">+</span>
                            <span class="search-panel__main">
                                <span class="search-panel__name">{{ t('watch.own_option', { text: query }) }}</span>
                                <span class="search-panel__meta">
                                    <template v-if="preview.loading">{{ t('watch.preview_loading') }}</template>
                                    <template v-else-if="preview.count === 0">{{ emptyPreviewTexts(preview, page.props.locale, t).short }}</template>
                                    <span v-else-if="preview.count !== null" class="search-panel__hot">{{ t('watch.preview_count', { count: preview.count }) }}</span>
                                    <template v-else>{{ t('watch.own_meta') }}</template>
                                </span>
                            </span>
                        </template>
                    </li>
                </ul>
            </div>
        </div>
        <p v-if="withOwn" :id="`${id}-hint`" class="form-field__hint">
            {{ t('watch.add_hint') }}
            <button type="button" class="link-button" @click="emit('own', query)">{{ t('watch.own_link') }}</button>
        </p>
    </div>
</template>
