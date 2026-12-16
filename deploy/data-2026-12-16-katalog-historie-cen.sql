-- Slevohlídka — vyloučená slova dalších 5 produktů katalogu podle historie cen produktu (R199)
--
-- Historie cen na stránkách produktů ukázala cizí zboží: marinády a omáčky značky „Avokádo“ v Avokádu,
-- kávový sirup a aroma v Rumu, džus v Rajčatech a gordon bleu v Bramborách. V Milce zůstávají jen
-- tabulkové čokolády — nápoje, sušenky, kalendáře a bonboniéry mají jinou cenu za kilogram.
-- Skript nastaví vyloučená slova podle jedinečného názvu produktu (ruční úpravy vyloučených slov těchto
-- produktů v /katalog přepíše). Přiřazení platných akcí dopočítá aplikace při dalším stažení akcí každého
-- obchodu, skončených akcí úklid /cron/prune-sessions.
--
-- Skript je OPAKOVATELNÝ, pustit kdykoli.
--
-- Pravidla vygenerovaná z database/seeders/data/catalog-products.php.
--
-- @author Roman Hlaváček
-- @created 2026-12-16

SET NAMES utf8mb4;

UPDATE `products` SET `exclude_keywords` = 'pomazánk křen olej kořen pepř guacamole feta marinád omáčk dresink dresing majonéz', `updated_at` = NOW() WHERE `name` = 'Avokádo';
UPDATE `products` SET `exclude_keywords` = 'rump rummo rumov rumcajs rumba pralin bonbon kuličk mojito colada libre tai nealko cola protein náplň špička sirup aroma tyčink', `updated_at` = NOW() WHERE `name` = 'Rum';
UPDATE `products` SET `exclude_keywords` = 'tassimo jacobs nápoj mražen pomazánk pečivo croissant čokopiškot cookie jaffa snack dezert kalendář bonbon pralin kuličky figurk mikuláš balíček tyčink sušenky talíř party.mix naps.mix choco.pause choco.mini santa salonk snowballs domeček plyšák nanuk rolád waffelini', `updated_at` = NOW() WHERE `name` = 'Milka';
UPDATE `products` SET `exclude_keywords` = 'hami příkrm kotányi maggi mražen americk hranolky knedlík chips chipsy kaše placky salát krokety lupínky zapečen vitana omáčk šťouchadlo cordon řízek tesco.home menu.inspirace sladké batát gordon.bleu', `updated_at` = NOW() WHERE `name` = 'Brambory';
UPDATE `products` SET `exclude_keywords` = 'racio loupan sušen protlak pasírovan kečup omáčk konzerv gervais kořen plněn krájen sýr sendvič hello džus', `updated_at` = NOW() WHERE `name` = 'Rajčata';
