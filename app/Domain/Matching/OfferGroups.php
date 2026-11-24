<?php

/**
 * Skupiny akcí, které se ukážou jen u hlídání ze stejné skupiny (R50, R189): krmivo pro zvířata,
 * dětská výživa a vůně do domácnosti. Hlídané „hovězí maso“ by jinak našlo „Friskies hovězí
 * v želé“ i „HiPP BIO Dýně, brambory a hovězí maso“ a „Exotické ovoce“ osvěžovač Air Wick
 * „maracuja a tropické mango“. Akce patří do první skupiny, jejíž kategorie obchodu nebo slovo
 * v textu sedí a žádné slovo výjimky ne (HiPP Babysanft šampon není dětská výživa); hlídání patří
 * do skupiny, když některé jeho hledané slovo začíná slovem skupiny.
 * Pravidla jsou v konfiguraci `letaky.offer_groups`.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-11-24
 */

declare(strict_types=1);

namespace App\Domain\Matching;

final class OfferGroups
{
    /**
     * Skupina akce (klíč `letaky.offer_groups`), nebo null, když do žádné nepatří.
     *
     * @param  string  $normalizedText  Text akce z TextNormalizer (mezera na začátku i na konci)
     */
    public function groupOf(?string $sourceCategory, string $normalizedText): ?string
    {
        foreach ($this->groups() as $group => $config) {
            if ($this->containsAny($normalizedText, $this->strings($config, 'except_words'))) {
                continue;
            }
            if ($sourceCategory !== null && in_array($sourceCategory, $this->strings($config, 'categories'), true)) {
                return $group;
            }

            if ($this->containsAny($normalizedText, $this->strings($config, 'offer_words'))) {
                return $group;
            }
        }

        return null;
    }

    /**
     * Začíná v textu některé slovo některým ze slov (mezera na konci slova = celé slovo)?
     *
     * @param  list<string>  $words
     */
    private function containsAny(string $normalizedText, array $words): bool
    {
        return array_any($words, fn (string $word): bool => str_contains($normalizedText, ' '.$word));
    }

    /**
     * Smí hlídání najít akci ze skupiny? Akce mimo skupiny ano vždy, akce ze skupiny jen
     * hlídání, jehož některé hledané slovo (nebo alternativa) začíná slovem skupiny.
     */
    public function allows(WatchRule $rule, ?string $offerGroup): bool
    {
        if ($offerGroup === null) {
            return true;
        }

        $prefixes = $this->strings($this->groups()[$offerGroup] ?? [], 'rule_words');
        foreach ($rule->keywords as $alternatives) {
            foreach ($alternatives as $alternative) {
                foreach ($prefixes as $prefix) {
                    if (str_starts_with($alternative, $prefix)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Skupiny z konfigurace v pořadí, v jakém se zkoušejí.
     *
     * @return array<string, array<mixed>>
     */
    private function groups(): array
    {
        return array_filter(config()->array('letaky.offer_groups'), is_array(...));
    }

    /**
     * Seznam textů z nastavení skupiny.
     *
     * @param  array<mixed>  $config
     * @return list<string>
     */
    private function strings(array $config, string $key): array
    {
        $values = $config[$key] ?? [];

        return is_array($values) ? array_values(array_filter($values, is_string(...))) : [];
    }
}
