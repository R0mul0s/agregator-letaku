-- Slevohlídka — vyloučená slova dalších 6 produktů katalogu podle přehledu podezřelých cen (R197)
--
-- Přehled na /kvalita-dat ukázal cizí zboží: slipové vložky v Dámských vložkách, instantní čaj v Čaji,
-- pudinkové dezerty v Pudinku, elektrické kartáčky v Zubním kartáčku, perníkové těsto v Perníku a plátky
-- ementálského typu v Parmazánu a tvrdém sýru.
-- Skript nastaví vyloučená slova podle jedinečného názvu produktu (ruční úpravy vyloučených slov těchto
-- produktů v /katalog přepíše). Přiřazení akcí dopočítá aplikace při dalším stažení akcí každého obchodu.
--
-- Skript je OPAKOVATELNÝ. Pustit až PO skriptu data-2026-12-15-katalog-podezrele-ceny.sql
-- (oba nastavují Perník).
--
-- Pravidla vygenerovaná z database/seeders/data/catalog-products.php.
--
-- @author Roman Hlaváček
-- @created 2026-12-15

SET NAMES utf8mb4;

UPDATE `products` SET `exclude_keywords` = 'slipov', `updated_at` = NOW() WHERE `name` = 'Dámské vložky';
UPDATE `products` SET `exclude_keywords` = 'ledový ice fuzetea nestea limonád čajov šampon sprch mýdl krém zubní nápoj bonbón bonbóny zmrzlin toaletní dort ricola halls balíček prosecco aquila mytea drwitt sítko tesco.home f&f instantní', `updated_at` = NOW() WHERE `name` = 'Čaj';
UPDATE `products` SET `exclude_keywords` = 'zmrzlin šáteč závitek mřížka zákusek croissant vafle dezert', `updated_at` = NOW() WHERE `name` = 'Pudink';
UPDATE `products` SET `exclude_keywords` = 'elektrick sonick', `updated_at` = NOW() WHERE `name` = 'Zubní kartáček';
UPDATE `products` SET `exclude_keywords` = 'směs kypřicí koření kořeni mouka monin kotányi těsto', `updated_at` = NOW() WHERE `name` = 'Perník';
UPDATE `products` SET `exclude_keywords` = 'omáčk chips těstoviny noky gnocchi krekr tyčink pizz pesto chléb bageta salát snack příchu povrch tvaroh čistič tavený kráva salám donut masomlýnek cabernet víno smetana colline vitana palačink sušenk perline carpaccio podmáslí kefír cool.gurmán ementálského.typu typu.emmentaler', `updated_at` = NOW() WHERE `name` = 'Parmazán a tvrdý sýr';
