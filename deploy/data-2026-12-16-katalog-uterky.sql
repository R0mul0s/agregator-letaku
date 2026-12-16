-- Slevohlídka — vyloučená slova Kuchyňských utěrek podle historie cen produktu (R206)
--
-- Nejnižší cenu papírových kuchyňských utěrek určovaly prachovky (COOP) a utěrky z mikrovlákna (Penny),
-- takže stránka produktu psala „Dráž než obvykle“.
-- Skript nastaví vyloučená slova podle jedinečného názvu produktu (ruční úpravu vyloučených slov tohoto
-- produktu v /katalog přepíše). Přiřazení platných akcí dopočítá aplikace při dalším stažení akcí každého
-- obchodu, skončených akcí úklid /cron/prune-sessions (podle `updated_at`).
--
-- Skript je OPAKOVATELNÝ, na nahraném kódu nezávisí.
--
-- Pravidla vygenerovaná z database/seeders/data/catalog-products.php.
--
-- @author Roman Hlaváček
-- @created 2026-12-16

SET NAMES utf8mb4;

UPDATE `products` SET `exclude_keywords` = 'kosmetick houbov víceúčel dezinfek f&f tesco.home go.cook interiér ostřikova mikrovlák prachov vlhčen vaflov zamlžení huggies mop', `updated_at` = NOW() WHERE `name` = 'Kuchyňské utěrky';
