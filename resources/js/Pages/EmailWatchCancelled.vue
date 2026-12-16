<!--
    Zrušené hlídání na e-mail (R202) — i po klepnutí na odkaz ze starého e-mailu, když už
    adresu nemáme.

    @author Roman Hlaváček
    @created 2026-12-16
-->
<script setup>
import '../../scss/pages/_email-watch.scss';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useTranslations } from '@/lib/i18n';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    /** Adresa Všech akcí. */
    offersUrl: { type: String, required: true },
});

const t = useTranslations();
</script>

<template>
    <AppLayout>
        <Head :title="t('email_watch.cancelled.title')" />

        <header class="page__header page-hero">
            <h1 class="page__title">{{ t('email_watch.cancelled.title') }}</h1>
        </header>

        <section class="card email-watch-card">
            <img src="/images/brand/mascot-192.webp" width="192" height="192" alt="" class="email-watch-card__mascot" />
            <div class="email-watch-card__body">
                <p>{{ t('email_watch.cancelled.text') }}</p>
                <Link :href="offersUrl" class="button button--primary email-watch-card__submit">{{ t('email_watch.cancelled.offers') }}</Link>
            </div>
        </section>
    </AppLayout>
</template>
