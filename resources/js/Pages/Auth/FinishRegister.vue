<!--
    Dokončení účtu z hlídání na e-mail (R202) — z odkazu poslaného na adresu: jméno, heslo
    a souhlasy. Adresa je potvrzená odkazem a nemění se. Vzhled jako registrace (R56).

    @author Roman Hlaváček
    @created 2026-12-16
-->
<script setup>
import AuthShowcase from '@/Components/AuthShowcase.vue';
import CheckboxField from '@/Components/CheckboxField.vue';
import TextField from '@/Components/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useTranslations } from '@/lib/i18n';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    email: { type: String, required: true },
    /** Nejmenší délka hesla (letaky.auth.password.min_length) — nápověda u pole. */
    passwordMinLength: { type: Number, required: true },
    /** Adresy { submit, terms, privacy }; submit je podepsaná. */
    urls: { type: Object, required: true },
    /** Data panelu vedle formuláře (AuthShowcase.vue, R56). */
    showcase: { type: Object, required: true },
});

const t = useTranslations();

const form = useForm({ name: '', password: '', terms: false, marketing: false });

/** Dokončí účet; heslo se po odeslání vždy vymaže. */
function submit() {
    form.post(props.urls.submit, { onFinish: () => form.reset('password') });
}
</script>

<template>
    <AppLayout>
        <Head :title="t('auth.finish.title')" />

        <AuthShowcase :showcase="showcase">
            <section class="auth-card">
                <h1 class="auth-card__title auth-card__title--tight">{{ t('auth.finish.heading') }}</h1>
                <p class="auth-card__intro">{{ t('auth.finish.intro') }}</p>

                <form class="form" novalidate @submit.prevent="submit">
                    <TextField id="name" v-model="form.name" :label="t('auth.name')" autocomplete="name" required autofocus :error="form.errors.name" />
                    <TextField id="email" :model-value="email" :label="t('auth.email')" :hint="t('auth.finish.email_hint')" type="email" autocomplete="username" readonly />
                    <TextField
                        id="password"
                        v-model="form.password"
                        :label="t('auth.password')"
                        :hint="t('auth.register.password_hint', { min: passwordMinLength })"
                        type="password"
                        autocomplete="new-password"
                        required
                        revealable
                        :error="form.errors.password"
                    />

                    <CheckboxField id="terms" v-model="form.terms" :error="form.errors.terms">
                        {{ t('auth.register.terms_before') }}
                        <a :href="urls.terms" class="link" target="_blank" rel="noopener">{{ t('auth.register.terms_link') }}</a>.
                        {{ t('auth.register.privacy_before') }}
                        <a :href="urls.privacy" class="link" target="_blank" rel="noopener">{{ t('auth.register.privacy_link') }}</a>.
                    </CheckboxField>
                    <CheckboxField id="marketing" v-model="form.marketing" :label="t('auth.register.marketing')" :error="form.errors.marketing" />

                    <button type="submit" class="button button--primary auth-card__submit" :disabled="form.processing">
                        {{ t('auth.finish.submit') }} <span aria-hidden="true">→</span>
                    </button>
                </form>
            </section>
        </AuthShowcase>
    </AppLayout>
</template>
