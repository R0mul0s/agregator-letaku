-- Slevohlídka — vyloučená slova 8 produktů katalogu podle přehledu podezřelých cen (R196)
--
-- Přehled na /kvalita-dat ukázal u produktů cizí zboží: prací prášek Lenor v Aviváži, šalotku v Cibuli,
-- batáty v Bramborách, nakládaný celer v Celeru, tekuté koření Maggi v Koření, koření Medový perník
-- v Perníku, šampaňské a ovocné víno v Bílém víně a sady s parfémem ve Sprchovém gelu.
-- Skript nastaví vyloučená slova podle jedinečného názvu produktu (ruční úpravy vyloučených slov těchto
-- produktů v /katalog přepíše). Přiřazení akcí dopočítá aplikace při dalším stažení akcí každého obchodu.
--
-- Skript je OPAKOVATELNÝ, pustit kdykoli.
--
-- Pravidla vygenerovaná z database/seeders/data/catalog-products.php.
--
-- @author Roman Hlaváček
-- @created 2026-12-15

SET NAMES utf8mb4;

UPDATE `products` SET `exclude_keywords` = 'gel kapsle toaletní eau vložk intimk neparfém deodor sprch svíčk glade parfemac prací.prostředek lego dámsk pánsk prášek', `updated_at` = NOW() WHERE `name` = 'Aviváž';
UPDATE `products` SET `exclude_keywords` = 'modré modrý noir růžové rosé rosato klaret cabernet ocet dýně ořech klobás hroznové vermouth cinzano martini vitana champagne šampaňsk ovocné.víno', `updated_at` = NOW() WHERE `name` = 'Bílé víno';
UPDATE `products` SET `exclude_keywords` = 'hami příkrm kotányi maggi mražen americk hranolky knedlík chips chipsy kaše placky salát krokety lupínky zapečen vitana omáčk šťouchadlo cordon řízek tesco.home menu.inspirace sladké batát', `updated_at` = NOW() WHERE `name` = 'Brambory';
UPDATE `products` SET `exclude_keywords` = 'polévk příkrm hami hipp salát mix řezan nálev', `updated_at` = NOW() WHERE `name` = 'Celer';
UPDATE `products` SET `exclude_keywords` = 'chips příchu kotányi granulovan polévk bistro burger snack směs kroužky smažen dupetky dárkov chutney bruschett šalotk', `updated_at` = NOW() WHERE `name` = 'Cibule';
UPDATE `products` SET `exclude_keywords` = 'vroubky chips chipsy brambůrk snack příchu krekr salám pepři pepřem kaše čaj čistič peprmint pepřenky hermelín camembert chléb kmínový kečup omáčka tyčinky tyčina koleno twistky mysli müsli kuličky svačinka oveska plátky marseillais kapradí riso shot krevet sušenk smetanito gervais tvarůžk russell clatronic tesco.home cool.gurmán menu.inspirace tekut', `updated_at` = NOW() WHERE `name` = 'Koření';
UPDATE `products` SET `exclude_keywords` = 'směs kypřicí koření kořeni mouka monin kotányi', `updated_at` = NOW() WHERE `name` = 'Perník';
UPDATE `products` SET `exclude_keywords` = 'závěs hlavice tyč edp edt', `updated_at` = NOW() WHERE `name` = 'Sprchový gel';
