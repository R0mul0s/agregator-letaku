<!--
    Odhlášení z e-mailů bez přihlášení (R51) — z podepsaného odkazu v patičce e-mailu.
    Odhlásí až tlačítko (POST): odkazy v e-mailech otevírají i antivirové skenery.
    U hlídání na e-mail bez hesla (R202) zruší hlídání a smaže adresu.

    @author Roman Hlaváček
    @created 2026-10-03
-->
<script setup>
// Styly jen této stránky — Vite je dá do CSS stránky, ne do společného app.css (R170)
import '../../scss/pages/_legal.scss';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useTranslations } from '@/lib/i18n';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    /** Název e-mailů („souhrn akcí“). */
    list: { type: String, required: true },
    email: { type: String, required: true },
    /** Chodí uživateli tyto e-maily ještě? */
    subscribed: { type: Boolean, required: true },
    /** Podepsaná adresa pro odeslání. */
    submitUrl: { type: String, required: true },
    /** Správa hlídání na e-mail (R202); null = plný účet. */
    manageUrl: { type: String, default: null },
});

const t = useTranslations();

const form = useForm({});

/** Titulek stránky — u hlídání na e-mail jde o zrušení, ne o vypnutí souhrnu. */
const title = computed(() => t(props.manageUrl ? 'unsubscribe.email_only_title' : 'unsubscribe.title'));

/** Odhlásí z e-mailů. */
function unsubscribe() {
    form.post(props.submitUrl);
}
</script>

<template>
    <AppLayout>
        <Head :title="title" />

        <header class="page__header page-hero">
            <h1 class="page__title">{{ title }}</h1>
        </header>

        <section class="card unsubscribe">
            <template v-if="manageUrl">
                <p>{{ t('unsubscribe.email_only_confirm', { email }) }}</p>
                <div class="unsubscribe__actions">
                    <button type="button" class="button button--primary" :disabled="form.processing" @click="unsubscribe">{{ t('unsubscribe.email_only_submit') }}</button>
                    <a :href="manageUrl" class="button button--ghost">{{ t('unsubscribe.email_only_manage') }}</a>
                </div>
            </template>
            <template v-else-if="subscribed">
                <p>{{ t('unsubscribe.confirm', { list, email }) }}</p>
                <div class="unsubscribe__actions">
                    <button type="button" class="button button--primary" :disabled="form.processing" @click="unsubscribe">{{ t('unsubscribe.submit') }}</button>
                </div>
            </template>
            <template v-else>
                <p>{{ t('unsubscribe.done', { list, email }) }}</p>
                <div class="unsubscribe__actions">
                    <Link href="/" class="button button--ghost">{{ t('unsubscribe.home') }}</Link>
                </div>
            </template>
        </section>
    </AppLayout>
</template>
