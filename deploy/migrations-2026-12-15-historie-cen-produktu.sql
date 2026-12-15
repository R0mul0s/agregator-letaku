-- Slevohlídka — historie cen produktu napříč obchody (R198): products.history_assigned_at, čas posledního
-- přepočtu přiřazení skončených akcí k produktu. Prázdný = denní úklid (/cron/prune-sessions) produkt
-- přepočítá; po prvním běhu se přepočítají jen produkty se změněnými pravidly.
-- Opakovatelný (IF NOT EXISTS). Pustit PŘED nahráním kódu, stará verze kódu s ním běží dál.
--
-- @author Roman Hlaváček
-- @created 2026-12-15

ALTER TABLE `products`
    ADD COLUMN IF NOT EXISTS `history_assigned_at` TIMESTAMP NULL DEFAULT NULL
        COMMENT 'UTC; poslední přepočet přiřazení skončených nabídek (R198), null nebo starší než updated_at = přepočítat';

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_15_100000_add_history_assigned_at_to_products', 22 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_15_100000_add_history_assigned_at_to_products');
