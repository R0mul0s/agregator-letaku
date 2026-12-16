<!--
    Výběr, jak často posílat e-mail hlídání na e-mail (R202) — v okně u produktu i ve správě
    hlídání. Vzhled voleb souhrnu z Mého účtu (`account-choice`).

    @author Roman Hlaváček
    @created 2026-12-16
-->
<script setup>
import { useTranslations } from '@/lib/i18n';

defineProps({
    /** Nabízené četnosti [{ value, label }]. */
    options: { type: Array, required: true },
    /** Nadpis výběru. */
    legend: { type: String, required: true },
    /** Nadpis jen pro čtečky — když ho nese karta kolem. */
    legendHidden: { type: Boolean, default: false },
});

const emit = defineEmits(['change']);

const frequency = defineModel({ type: String, required: true });

const t = useTranslations();
</script>

<template>
    <fieldset class="account-choice">
        <legend :class="legendHidden ? 'visually-hidden' : 'account-choice__legend'">{{ legend }}</legend>
        <label
            v-for="option in options"
            :key="option.value"
            class="account-choice__option"
            :class="{ 'account-choice__option--selected': frequency === option.value }"
        >
            <input v-model="frequency" type="radio" name="email_watch_frequency" :value="option.value" class="form-checkbox__input" @change="emit('change')" />
            <span>
                <span class="account-choice__label">{{ option.label }}</span>
                <span class="account-choice__hint">{{ t(`email_watch.sheet.frequency_hints.${option.value}`) }}</span>
            </span>
        </label>
    </fieldset>
</template>
