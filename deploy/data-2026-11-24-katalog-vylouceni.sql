-- Slevohlídka — vyloučená slova katalogu proti chybným shodám u Košíku a Rohlíku (R189)
--
-- Párování hledá začátek slova, takže drogerie a domácnost se přiřazovala k potravinám: vatové
-- polštářky k Cereáliím, Varta Energy k Energetickému nápoji, San Pellegrino „Pesca“ ke Krmivu pro psy,
-- mýdla a čističe „s vůní hrušky“ k ovoci, vlastní značka „Rohlik.cz …“ k Rohlíkům, vibrátor
-- „Pure fantasy“ k Fantě. Skript nastaví vyloučená slova 21 produktů podle jedinečného
-- názvu (ruční úpravy vyloučených slov těchto produktů v /katalog přepíše). Ostatní pravidla nemění.
--
-- Skript je OPAKOVATELNÝ. Přiřazení akcí dopočítá aplikace při dalším stažení akcí každého obchodu
-- (cron); uložení produktu v /katalog ho přepočítá hned.
--
-- Vygenerováno z database/seeders/data/catalog-products.php.
--
-- @author Roman Hlaváček
-- @created 2026-11-24

SET NAMES utf8mb4;

UPDATE `products` SET `exclude_keywords` = 'masové wc domestos veganské activia sušenky cereáliemi kostíci marlenka stripsy ovocné vatov', `updated_at` = NOW() WHERE `name` = 'Cereálie';
UPDATE `products` SET `exclude_keywords` = 'příchu citronová maso masu pečeně nektarink sirup pyré svačink kapsičk čaj guláš čínu lemonade limonád relaxing relaxační tomat vložk sprchov espresso káva kitty yogo gerber koncentrát waterrr aviváž', `updated_at` = NOW() WHERE `name` = 'Džus';
UPDATE `products` SET `exclude_keywords` = 'sprchov gel boost bullet bulldog dog krém koupel snack baterie varta', `updated_at` = NOW() WHERE `name` = 'Energetický nápoj';
UPDATE `products` SET `exclude_keywords` = 'fantas fantai', `updated_at` = NOW() WHERE `name` = 'Fanta';
UPDATE `products` SET `exclude_keywords` = 'vůní mýdl', `updated_at` = NOW() WHERE `name` = 'Hrušky';
UPDATE `products` SET `exclude_keywords` = 'příchu granátov vůní mýdl', `updated_at` = NOW() WHERE `name` = 'Jablka';
UPDATE `products` SET `exclude_keywords` = 'pest pesca pescar', `updated_at` = NOW() WHERE `name` = 'Krmivo pro psy';
UPDATE `products` SET `exclude_keywords` = 'nálev kompot džem marmeláda sušen jogurt nápoj džus čaj sirup zmrzlin dezert kapsičk smoothie tvaroh kaše müsli mysli příchu likér víno želé tyčink lyofiliz čokolád mřížka pudink osvěžovač náplň caprisun darbo vůní čistič', `updated_at` = NOW() WHERE `name` = 'Maliny, borůvky a jahody';
UPDATE `products` SET `exclude_keywords` = 'medov medvíd medvěd medem medovník bebe opavia sušenk meduň medium ořechy mysli mediterr mýdl vanilk nádobí', `updated_at` = NOW() WHERE `name` = 'Med';
UPDATE `products` SET `exclude_keywords` = 'máslov arašíd kakao bylink pomazánk sušenk tělov', `updated_at` = NOW() WHERE `name` = 'Máslo';
UPDATE `products` SET `exclude_keywords` = 'likér pralin bonbon čokolád lego kabelka prací mimi elixír kozičky malina aviváž', `updated_at` = NOW() WHERE `name` = 'Ovocné pálenky a brandy';
UPDATE `products` SET `exclude_keywords` = 'čokolád nugát krém pomazánk tyčink müsli mysli granola káva příchu slunečnic dýňov tykv meruňkov nádobí', `updated_at` = NOW() WHERE `name` = 'Ořechy';
UPDATE `products` SET `exclude_keywords` = 'náplní polevou polevě aromat sušenk tyčink oplatk dort trubičk koláč pita croissant rohlíčk závin kobliha banánek jacobs káva kávy kapsle čaj sprch mýdl šampon svíčk osvěžovač difuzér lepidl silikon glade airwick air wick náhradní elektrick vosk aromalamp domestos raid dettol čistič wc pero pekáč hřbitovní polštář zvlhčovač toaletní dermacol olej šlehačk bonboniér brumík pečivo donut čokoláda čokoládě štola buchty milka lindt protein tabák duck', `updated_at` = NOW() WHERE `name` = 'Polevy, náplně a zdobení';
UPDATE `products` SET `exclude_keywords` = 'příchu šťáv kaše maska vůní', `updated_at` = NOW() WHERE `name` = 'Pomeranče';
UPDATE `products` SET `exclude_keywords` = 'hrnečku hrnečky těstoviny nudle sýr mix směs zeleninová kotányi čína fri tuňák lego rýže', `updated_at` = NOW() WHERE `name` = 'Pánve a hrnce';
UPDATE `products` SET `exclude_keywords` = 'rohlik.cz', `updated_at` = NOW() WHERE `name` = 'Rohlíky';
UPDATE `products` SET `exclude_keywords` = 'sultán chips chipsy snack brambůrk pistácie příchu myčk koupel mořská tyčink suchar ořechy kreksy vroubky vruby somat myček', `updated_at` = NOW() WHERE `name` = 'Sůl';
UPDATE `products` SET `exclude_keywords` = 'sprchov', `updated_at` = NOW() WHERE `name` = 'Tavený sýr';
UPDATE `products` SET `exclude_keywords` = 'hami příkrm maggi omáčk salát zapečen hotov boloňsk vařené hipp kotányi bolognese carbonara instantní yum oyakata ramen vifon polévka hrnečku příchu kuřecí hovězí noodle skvrn odstraňovač', `updated_at` = NOW() WHERE `name` = 'Těstoviny';
UPDATE `products` SET `exclude_keywords` = 'vitana kotányi sušen mletá mletý drcen čaj sirup mýdl sprch šampon krém sůl olej omáčk pesto pomazánk sýr bageta máslo zubní žvýkač bonbon likér ocet dresink zálivka chips lupínky nápoj voda limonád příchu perliv nesycen tea drink pickwick ricola dettol savo racio raciolky wasa grissini krevety bujon hummus dupetky lučina žervé gervais cottage smetanito tofu palouček ořechů jádra zelí viva kozel zlatopramen amundsen magnesia gemerka skořápkových nádobí čistič rejžák', `updated_at` = NOW() WHERE `name` = 'Čerstvé bylinky';
UPDATE `products` SET `exclude_keywords` = 'protein proteinov cereální müsli ovesná zmrzlin nanuk pes psy kočk mléčný marsen marshmallow marshmallows cereálie tabulka kapsl ice prací figurka marsiglia', `updated_at` = NOW() WHERE `name` = 'Čokoládová tyčinka';
