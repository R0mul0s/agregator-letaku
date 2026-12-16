-- Slevohlídka — hlídání na e-mail bez hesla (R202): users.is_email_only. Dosavadní účty zůstávají
-- plné (výchozí 0). Opakovatelný (IF NOT EXISTS). Pustit PŘED nahráním kódu; stará verze kódu
-- s ním běží dál.
--
-- @author Roman Hlaváček
-- @created 2026-12-16

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `is_email_only` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Hlídání na e-mail bez hesla — účet bez přihlášení' AFTER `password`;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_16_100000_add_is_email_only_to_users', 23 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_16_100000_add_is_email_only_to_users');
