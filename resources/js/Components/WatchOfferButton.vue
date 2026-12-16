<!--
    „Hlídat“ u karty akce ve Všech akcích (R60). Akce přiřazená k produktu katalogu ho začne
    hlídat jedním klepnutím a stránka zůstane, kde byla; akce bez produktu otevře Hlídám
    s jejím názvem jako vlastními slovy. Nepřihlášenému u produktu otevře okno hlídání na e-mail
    bez hesla (R202); bez produktu, nebo když je hlídání na e-mail vypnuté, vede na registraci —
    produkt se pak začne hlídat hned po ní. Klepnutí měří událost `watch_intent` s místem
    tlačítka (R192).

    @author Roman Hlaváček
    @created 2026-10-04
-->
<script setup>
import { showEmailWatch } from '@/lib/emailWatch';
import { vibrateTap } from '@/lib/feedback';
import { useTranslations } from '@/lib/i18n';
import { showToast } from '@/lib/toast';
import { trackWatchIntent, WATCH_PLACEMENT } from '@/lib/watchIntent';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    /** Co hlídat { productId, name, watched } (App\Domain\Catalog\WatchTargets). */
    target: { type: Object, required: true },
    /** Adresy a názvy parametrů { store, index, register, prefillParameter, watchParameter, stayField, emailWatch }. */
    urls: { type: Object, required: true },
    /** Velké žluté tlačítko v červeném pruhu stránky produktu (R158) místo malého na kartě. */
    hero: { type: Boolean, default: false },
    /** Kde tlačítko je (WATCH_PLACEMENT) — parametr události `watch_intent` nepřihlášeného (R192). */
    placement: { type: String, default: WATCH_PLACEMENT.CARD },
});

const t = useTranslations();
const page = usePage();
const processing = ref(false);
/** Hlídání právě začalo — potvrzení „✓ Hlídáte“ naskočí s poskočením (R182). */
const justWatched = ref(false);

const isGuest = computed(() => !page.props.auth.user);

/** Nepřihlášený může produkt hlídat na e-mail (R202). */
const canWatchByEmail = computed(() => isGuest.value && Boolean(props.target.productId && props.urls.emailWatch));

/** Vzhled tlačítka: na kartě jemné, v pruhu produktu žluté (jen na červeném pruhu, R137). */
const buttonClass = computed(() => (props.hero ? 'button button--highlight watch-offer watch-offer--hero' : 'button button--soft watch-offer'));

/** Registrace s produktem k hlídání po ní. */
const registerHref = computed(() =>
    props.target.productId ? `${props.urls.register}?${new URLSearchParams({ [props.urls.watchParameter]: props.target.productId })}` : props.urls.register,
);

/** Hlídám s formulářem vlastních slov předvyplněným názvem akce. */
const prefillHref = computed(() => `${props.urls.index}?${new URLSearchParams({ [props.urls.prefillParameter]: props.target.name })}`);

/** Otevře okno hlídání na e-mail. */
function openEmailWatch() {
    trackWatchIntent(props.placement);
    showEmailWatch({
        productId: props.target.productId,
        name: props.target.name,
        form: props.urls.emailWatch,
        registerHref: registerHref.value,
    });
}

/** Začne hlídat produkt katalogu; chybu (limit položek) ukáže toastem. */
function watchProduct() {
    router.post(
        props.urls.store,
        { product_id: props.target.productId, name: props.target.name, [props.urls.stayField]: true },
        {
            preserveScroll: true,
            onStart: () => (processing.value = true),
            onFinish: () => (processing.value = false),
            onSuccess: () => {
                justWatched.value = true;
                vibrateTap();
            },
            onError: (errors) => showToast(Object.values(errors)[0]),
        },
    );
}
</script>

<template>
    <span v-if="target.watched" class="watch-offer watch-offer--done" :class="{ 'watch-offer--hero': hero, 'watch-offer--pop': justWatched }">{{ t('offers.watch.watched', { name: target.name }) }}</span>
    <button v-else-if="canWatchByEmail" type="button" :class="buttonClass" @click="openEmailWatch">{{ t('offers.watch.product', { name: target.name }) }}</button>
    <Link v-else-if="isGuest" :href="registerHref" :class="buttonClass" @click="trackWatchIntent(placement)">
        {{ target.productId ? t('offers.watch.product', { name: target.name }) : t('offers.watch.own') }}
    </Link>
    <button v-else-if="target.productId" type="button" :class="buttonClass" :disabled="processing" @click="watchProduct">
        {{ t('offers.watch.product', { name: target.name }) }}
    </button>
    <Link v-else :href="prefillHref" :class="buttonClass">{{ t('offers.watch.own') }}</Link>
</template>
