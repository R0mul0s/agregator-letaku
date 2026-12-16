<!--
    Potvrzení hlídání na e-mail (R202) z odkazu v e-mailu. Hlídat začne až tlačítko (POST):
    odkazy v e-mailech otevírají i antivirové skenery. Propadlý odkaz nabídne začít znovu.

    @author Roman Hlaváček
    @created 2026-12-16
-->
<script setup>
// Styly jen stránek hlídání na e-mail — Vite je dá do CSS stránky, ne do společného app.css (R170)
import '../../scss/pages/_email-watch.scss';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useTranslations } from '@/lib/i18n';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    /** Co se začne hlídat { email, productName, frequency }; null = odkaz propadl. */
    watch: { type: Object, default: null },
    /** Adresy { submit, offers, terms, privacy }. */
    urls: { type: Object, required: true },
});

const t = useTranslations();

const form = useForm({});

/** Potvrdí hlídání. */
function confirm() {
    form.post(props.urls.submit);
}
</script>

<template>
    <AppLayout>
        <Head :title="t('email_watch.confirm.title')" />

        <header class="page__header page-hero">
            <h1 class="page__title">{{ t('email_watch.confirm.title') }}</h1>
        </header>

        <section class="card email-watch-card">
            <img src="/images/brand/mascot-192.webp" width="192" height="192" alt="" class="email-watch-card__mascot" />
            <div v-if="watch" class="email-watch-card__body">
                <h2 class="email-watch-card__title">{{ t('email_watch.confirm.heading', { name: watch.productName }) }}</h2>
                <p>{{ t('email_watch.confirm.text', { email: watch.email, frequency: watch.frequency }) }}</p>
                <button type="button" class="button button--primary email-watch-card__submit" :disabled="form.processing" @click="confirm">
                    {{ t('email_watch.confirm.submit') }}
                </button>
                <p v-if="form.errors.watch" class="form-field__error" role="alert">{{ form.errors.watch }}</p>
                <p class="email-watch-card__note">
                    {{ t('email_watch.confirm.consent_before') }}
                    <a :href="urls.terms" class="link" target="_blank" rel="noopener">{{ t('email_watch.confirm.consent_terms') }}</a>.
                    {{ t('email_watch.confirm.consent_after') }}
                    <a :href="urls.privacy" class="link" target="_blank" rel="noopener">{{ t('email_watch.confirm.consent_privacy') }}</a>.
                </p>
            </div>
            <div v-else class="email-watch-card__body">
                <h2 class="email-watch-card__title">{{ t('email_watch.confirm.expired_title') }}</h2>
                <p>{{ t('email_watch.confirm.expired') }}</p>
                <Link :href="urls.offers" class="button button--primary email-watch-card__submit">{{ t('email_watch.confirm.expired_link') }}</Link>
            </div>
        </section>
    </AppLayout>
</template>
