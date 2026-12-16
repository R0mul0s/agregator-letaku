-- Slevohlídka — vyloučená slova Camembertu a Rumu podle historie cen produktu (R200)
--
-- Nejnižší cenu Camembertu určoval tavený sýr s camembertem a nejnižší cenu Rumu míchané nápoje
-- (Heffron Panama 6 %, Amundsen, Captain Morgan v plechovce) a svařené víno s rumem.
-- Skript nastaví vyloučená slova podle jedinečného názvu produktu (ruční úpravy vyloučených slov těchto
-- produktů v /katalog přepíše). Přiřazení platných akcí dopočítá aplikace při dalším stažení akcí každého
-- obchodu, skončených akcí úklid /cron/prune-sessions.
--
-- Skript je OPAKOVATELNÝ. Pustit až PO skriptu data-2026-12-16-katalog-historie-cen.sql (oba nastavují Rum).
--
-- Pravidla vygenerovaná z database/seeders/data/catalog-products.php.
--
-- @author Roman Hlaváček
-- @created 2026-12-16

SET NAMES utf8mb4;

UPDATE `products` SET `exclude_keywords` = 'příchu salát pomazánk tavený bageta degustační', `updated_at` = NOW() WHERE `name` = 'Camembert';
UPDATE `products` SET `exclude_keywords` = 'rump rummo rumov rumcajs rumba pralin bonbon kuličk mojito colada libre tai nealko cola protein náplň špička sirup aroma tyčink míchan svařen panama.coco panama.mama', `updated_at` = NOW() WHERE `name` = 'Rum';
