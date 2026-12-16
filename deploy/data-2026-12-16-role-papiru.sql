-- Slevohlídka — počet rolí toaletního papíru a kuchyňských utěrek u uložených akcí (R205)
--
-- Obchody píšou „8 rolí“ nebo „8x19,3 m“ místo balení, takže u nich chyběla cena za kus. Nové akce
-- doplní aplikace při stažení (App\Domain\Offers\Parsing\PaperRolls), tenhle skript doplní i skončené —
-- bez nich by historie cen produktu (R198) porovnávala jen nové akce.
--
-- Jen akce bez známého balení, jen papír na roli, ne dvě velikosti („8/16 rolí“). Stejná pravidla jako
-- PaperRolls: role z údaje o balení, délka role z údaje o balení, role z názvu; „8+2 role“ je 10.
--
-- Skript je OPAKOVATELNÝ. Pustit až PO nahrání kódu — starší verze by platným akcím počet při stažení smazala.
--
-- @author Roman Hlaváček
-- @created 2026-12-16

SET NAMES utf8mb4;

UPDATE `offers` AS `o`
INNER JOIN (
    SELECT `id`,
        CAST(REGEXP_SUBSTR(`text`, '^\\d+') AS UNSIGNED)
            + IF(`text` LIKE '%+%', CAST(REGEXP_SUBSTR(SUBSTRING_INDEX(`text`, '+', -1), '\\d+') AS UNSIGNED), 0) AS `pocet`
    FROM (
        SELECT `id`,
            COALESCE(
                NULLIF(REGEXP_SUBSTR(TRIM(COALESCE(`package_text`, '')), '(?i)(?<![\\d/,.–-])(?:\\d{1,2}\\s*\\+\\s*)?\\d{1,2}\\s*rol(?:e|í|i|ka|ky|ek)(?!\\p{L})'), ''),
                NULLIF(REGEXP_SUBSTR(TRIM(COALESCE(`package_text`, '')), '(?i)^\\d{1,2}\\s*[x×]\\s*\\d+(?:[.,]\\d+)?\\s*m(?!\\p{L})'), ''),
                NULLIF(REGEXP_SUBSTR(`name`, '(?i)(?<![\\d/,.–-])(?:\\d{1,2}\\s*\\+\\s*)?\\d{1,2}\\s*rol(?:e|í|i|ka|ky|ek)(?!\\p{L})'), '')
            ) AS `text`
        FROM `offers`
        WHERE `quantity` IS NULL
            AND CONCAT_WS(' ', `name`, `description`) REGEXP '(?i)toaletní\\w*\\s+papír|utěrk|kuchyňsk\\w*\\s+rol'
            AND COALESCE(`package_text`, '') NOT REGEXP '(?i)\\d\\s*[/–-]\\s*\\d+\\s*rol'
            AND `name` NOT REGEXP '(?i)\\d\\s*[/–-]\\s*\\d+\\s*rol'
    ) AS `texty`
    WHERE `text` IS NOT NULL
) AS `role` ON `role`.`id` = `o`.`id`
SET `o`.`quantity` = `role`.`pocet`, `o`.`unit` = 'ks'
WHERE `role`.`pocet` > 0;
