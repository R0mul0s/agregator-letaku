<!--
    Správa hlídání na e-mail (R202) z podepsaného odkazu v patičce e-mailu: co se hlídá, jak často
    chodí e-mail, dokončení účtu a zrušení hlídání. Bez přihlášení — oprávnění nese podpis adresy.

    @author Roman Hlaváček
    @created 2026-12-16
-->
<script setup>
import '../../scss/pages/_email-watch.scss';
import FrequencyChoice from '@/Components/FrequencyChoice.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { confirmDialog } from '@/lib/confirm';
import { useTranslations } from '@/lib/i18n';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    email: { type: String, required: true },
    /** Zvolená četnost (App\Enums\DigestFrequency). */
    frequency: { type: String, required: true },
    /** Nabízené četnosti [{ value, label }]. */
    frequencies: { type: Array, required: true },
    /** Hlídané položky [{ id, name, url, removeUrl }]. */
    items: { type: Array, required: true },
    /** Podepsané adresy { manage, accountLink } a Všechny akce { offers }. */
    urls: { type: Object, required: true },
});

const t = useTranslations();

const frequencyForm = useForm({ frequency: props.frequency });
const accountForm = useForm({});
/** Probíhá odebrání nebo zrušení — další klepnutí počká. */
const removing = ref(false);

/** Uloží četnost hned po výběru. */
function saveFrequency() {
    frequencyForm.put(props.urls.manage, { preserveScroll: true });
}

/** Pošle na adresu odkaz k dokončení účtu. */
function sendAccountLink() {
    accountForm.post(props.urls.accountLink, { preserveScroll: true });
}

/**
 * Smaže položku nebo celé hlídání.
 *
 * @param {string} url
 */
function remove(url) {
    router.delete(url, {
        preserveScroll: true,
        onStart: () => (removing.value = true),
        onFinish: () => (removing.value = false),
    });
}

/**
 * Přestane hlídat položku; s poslední končí hlídání celé, na to se zeptá.
 *
 * @param {{ name: string, removeUrl: string }} item
 */
async function removeItem(item) {
    const last = props.items.length === 1;
    if (last && !(await askCancel(t('email_watch.manage.last_confirm', { name: item.name, email: props.email })))) {
        return;
    }
    remove(item.removeUrl);
}

/** Zruší hlídání i s adresou. */
async function cancelAll() {
    if (await askCancel(t('email_watch.manage.cancel_confirm', { email: props.email }))) {
        remove(props.urls.manage);
    }
}

/**
 * Potvrzení zrušení hlídání.
 *
 * @param {string} message
 * @returns {Promise<boolean>}
 */
function askCancel(message) {
    return confirmDialog({ title: t('email_watch.manage.cancel_title'), message, confirmLabel: t('email_watch.manage.cancel_submit') });
}
</script>

<template>
    <AppLayout>
        <Head :title="t('email_watch.manage.title')" />

        <header class="page__header page-hero">
            <h1 class="page__title">{{ t('email_watch.manage.title') }}</h1>
            <p class="page__subtitle">{{ t('email_watch.manage.lead', { email }) }}</p>
        </header>

        <div class="email-watch-manage">
            <section class="card email-watch-manage__card" aria-labelledby="email-watch-items">
                <h2 id="email-watch-items" class="email-watch-card__title">{{ t('email_watch.manage.items_title') }}</h2>
                <ul class="email-watch-items">
                    <li v-for="item in items" :key="item.id" class="email-watch-items__item">
                        <Link v-if="item.url" :href="item.url" class="link email-watch-items__name">{{ item.name }}</Link>
                        <span v-else class="email-watch-items__name">{{ item.name }}</span>
                        <button type="button" class="button button--ghost" :aria-label="t('email_watch.manage.remove', { name: item.name })" :disabled="removing" @click="removeItem(item)">
                            {{ t('email_watch.manage.remove_short') }}
                        </button>
                    </li>
                </ul>
                <Link :href="urls.offers" class="button button--primary email-watch-card__submit">{{ t('email_watch.manage.add') }}</Link>
                <p class="email-watch-card__note">{{ t('email_watch.manage.add_hint') }}</p>
            </section>

            <section class="card email-watch-manage__card">
                <h2 class="email-watch-card__title">{{ t('email_watch.manage.frequency_title') }}</h2>
                <FrequencyChoice v-model="frequencyForm.frequency" :options="frequencies" :legend="t('email_watch.manage.frequency_title')" legend-hidden @change="saveFrequency" />
                <p v-if="frequencyForm.errors.frequency" class="form-field__error" role="alert">{{ frequencyForm.errors.frequency }}</p>
            </section>

            <section class="card email-watch-manage__card">
                <h2 class="email-watch-card__title">{{ t('email_watch.manage.account_title') }}</h2>
                <p>{{ t('email_watch.manage.account_text') }}</p>
                <button type="button" class="button button--soft email-watch-card__submit" :disabled="accountForm.processing" @click="sendAccountLink">
                    {{ t('email_watch.manage.account_submit') }}
                </button>
                <p v-if="accountForm.errors.email" class="form-field__error" role="alert">{{ accountForm.errors.email }}</p>
            </section>

            <section class="card email-watch-manage__card">
                <h2 class="email-watch-card__title">{{ t('email_watch.manage.cancel_title') }}</h2>
                <p>{{ t('email_watch.manage.cancel_text') }}</p>
                <button type="button" class="button button--ghost email-watch-card__submit" :disabled="removing" @click="cancelAll">{{ t('email_watch.manage.cancel_submit') }}</button>
            </section>
        </div>
    </AppLayout>
</template>
