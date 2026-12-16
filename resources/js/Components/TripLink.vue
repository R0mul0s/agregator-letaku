<!--
    Odkaz na Kam na nákup (R204) z Mých slev a nákupního seznamu — přihlášený stránku v navigaci
    nemá (spodní lišta je plná).

    @author Roman Hlaváček
    @created 2026-12-16
-->
<script setup>
import { useTranslations } from '@/lib/i18n';
import { Link, usePage } from '@inertiajs/vue3';

const t = useTranslations();
const page = usePage();
</script>

<template>
    <Link :href="page.props.siteFooter.tripUrl" class="trip-link">
        <!-- Obchod s markýzou -->
        <svg class="trip-link__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 4h15L21 9H3zM3 9c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3M5 12v8h14v-8M10 20v-5h4v5" /></svg>
        <span class="trip-link__body">
            <strong>{{ t('trip.link') }}</strong>
            <span class="trip-link__text">{{ t('trip.link_text') }}</span>
        </span>
        <svg class="trip-link__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6" /></svg>
    </Link>
</template>
