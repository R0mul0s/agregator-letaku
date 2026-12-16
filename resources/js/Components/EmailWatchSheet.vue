<!--
    Hlídání produktu na e-mail bez hesla (R202) — okno po klepnutí na „Hlídat“ u nepřihlášeného.
    Po odeslání ukáže, že odkaz k potvrzení čeká v e-mailu; adresa potvrzená v tomhle prohlížeči
    už se nepotvrzuje, produkt přibude rovnou a okno se zavře s toastem.

    @author Roman Hlaváček
    @created 2026-12-16
-->
<script setup>
import BottomSheet from '@/Components/BottomSheet.vue';
import FrequencyChoice from '@/Components/FrequencyChoice.vue';
import TextField from '@/Components/TextField.vue';
import { closeEmailWatch, emailWatchState } from '@/lib/emailWatch';
import { useTranslations } from '@/lib/i18n';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';

/** Co se po odeslání načte znovu — výpis akcí i s „Načíst další“ zůstane, jak je. */
const RELOADED_PROPS = ['status', 'watchUrls', 'analyticsEvents'];

const t = useTranslations();
const page = usePage();

/** Adresa, na kterou odešel odkaz k potvrzení; null = ukazuje se formulář. */
const sentTo = ref(null);
const sentHeading = ref(null);

const form = useForm({ email: '', frequency: '', product_id: null });

/** Ochrana proti robotům a odkazy ze serveru (EmailWatchForm). */
const settings = computed(() => emailWatchState.form);

const open = computed({
    get: () => emailWatchState.open,
    set: (value) => {
        if (!value) {
            closeEmailWatch();
        }
    },
});

/** Skryté pole pro roboty — člověk ho nevidí. */
const trap = ref('');

/** Nové otevření začíná formulářem; napsaná adresa zůstane, dokud se stránka nenačte znovu. */
watch(
    () => emailWatchState.open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }
        sentTo.value = null;
        trap.value = '';
        form.clearErrors();
        form.email ||= settings.value.email;
        form.frequency ||= settings.value.frequency;
        form.product_id = emailWatchState.productId;
    },
    { immediate: true },
);

/** Odešle žádost; přidání bez potvrzování okno zavře, jinak ukáže, že čeká e-mail. */
function submit() {
    const { guard, submitUrl } = settings.value;
    form.transform((data) => ({ ...data, [guard.tokenField]: guard.token, [guard.trapField]: trap.value })).post(submitUrl, {
        preserveScroll: true,
        preserveState: true,
        only: RELOADED_PROPS,
        onSuccess: async () => {
            // Zpráva ze serveru jde do toastu — přidáno bez potvrzování, moc pokusů, vypršelá relace.
            // Odeslaný e-mail zprávu nemá, ten oznámí okno
            if (page.props.status) {
                closeEmailWatch();

                return;
            }
            sentTo.value = form.email;
            // Tlačítko, které mělo fokus, zmizelo — čtečka má přečíst výsledek
            await nextTick();
            sentHeading.value?.focus();
        },
    });
}
</script>

<template>
    <BottomSheet v-model:open="open" :title="t('email_watch.sheet.title', { name: emailWatchState.name })">
        <div v-if="sentTo" class="email-watch-sent">
            <img src="/images/brand/mascot-192.webp" width="192" height="192" alt="" class="email-watch-sent__mascot" />
            <h3 ref="sentHeading" class="email-watch-sent__title" tabindex="-1">{{ t('email_watch.sheet.sent_title') }}</h3>
            <p>{{ t('email_watch.sheet.sent', { email: sentTo }) }}</p>
            <p class="email-watch__note">{{ t('email_watch.sheet.sent_hint') }}</p>
            <button type="button" class="button button--primary" @click="closeEmailWatch">{{ t('email_watch.sheet.close') }}</button>
        </div>

        <form v-else-if="settings" class="form email-watch" novalidate @submit.prevent="submit">
            <p class="email-watch__lead">{{ t('email_watch.sheet.lead', { name: emailWatchState.name }) }}</p>
            <TextField
                id="email_watch_email"
                v-model="form.email"
                :label="t('email_watch.sheet.email')"
                type="email"
                autocomplete="email"
                required
                :error="form.errors.email ?? form.errors.watch"
            />
            <FrequencyChoice v-model="form.frequency" :options="settings.frequencies" :legend="t('email_watch.sheet.frequency')" />

            <!-- Skryté pole: člověk ho nevidí ani do něj neskočí tabulátorem, robot ho vyplní (R53) -->
            <div class="form__trap" aria-hidden="true">
                <label :for="`email_watch_${settings.guard.trapField}`">{{ t('auth.register.trap') }}</label>
                <input :id="`email_watch_${settings.guard.trapField}`" v-model="trap" :name="settings.guard.trapField" type="text" tabindex="-1" autocomplete="off" />
            </div>

            <button type="submit" class="button button--primary email-watch__submit" :disabled="form.processing">{{ t('email_watch.sheet.submit') }}</button>
            <p v-if="form.errors[settings.guard.tokenField]" class="form-field__error" role="alert">{{ form.errors[settings.guard.tokenField] }}</p>
            <p class="email-watch__note">
                {{ t('email_watch.sheet.note') }}
                <a :href="settings.privacyUrl" class="link" target="_blank" rel="noopener">{{ t('email_watch.sheet.privacy_link') }}</a>.
            </p>
            <p class="email-watch__account">
                {{ t('email_watch.sheet.account') }}
                <Link :href="emailWatchState.registerHref" class="link">{{ t('email_watch.sheet.account_link') }}</Link>
            </p>
        </form>
    </BottomSheet>
</template>
