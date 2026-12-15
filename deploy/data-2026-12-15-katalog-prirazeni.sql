-- Slevohlídka — přiřazení zboží v katalogu a ceny váženého zboží Billy (R195)
--
-- 1) Katalog: kontrola všech 286 produktů na 19 755 akcích z 15. 12. 2026. Párování hledá začátek slova
--    v názvu i popisu, takže se k potravinám přiřazovalo cizí zboží — koření „Krkovička“ k Vepřové krkovici,
--    sklenice na sekt k Dětskému šampaňskému, hermelínový salát k Hermelínu, sáčky do vysavače k Vysavači…
--    Nejlevnější z nich pak určovalo cenu v titulku stránky produktu. Skript nastaví hledaná a vyloučená
--    slova 161 produktů podle jedinečného názvu (ruční úpravy pravidel těchto produktů v /katalog přepíše).
--    Přiřazení akcí dopočítá aplikace při dalším stažení akcí každého obchodu (cron).
-- 2) Billa: párky, klobásy a další vážené zboží z pultu mělo uloženou cenu za 100 g jako cenu za kilogram.
--    Nové stažení už ukládá správnou cenu; skript opraví i dřívější akce, jinak by porovnání s minulými
--    cenami (R59) tvrdilo, že bylo zboží desetkrát levnější.
--
-- Skript je OPAKOVATELNÝ (opravená cena už podmínku nesplní). Pustit až PO nahrání kódu — stará verze by
-- při stažení Billy ceny běžících akcí přepsala zpátky.
--
-- Pravidla vygenerovaná z database/seeders/data/catalog-products.php.
--
-- @author Roman Hlaváček
-- @created 2026-12-15

SET NAMES utf8mb4;

-- Katalog
UPDATE `products` SET `keywords` = 'arašíd', `exclude_keywords` = 'máslo krém tyčink zmrzlin croissant křupky pomazánk', `updated_at` = NOW() WHERE `name` = 'Arašídy';
UPDATE `products` SET `keywords` = 'motorový|nemrznoucí|ostřikovač|ostřikovače|ostřikovačů|autokosmetika|stěrač|stěrače|autokoberce|škrabka|autobaterie|odmrazovač|rozmrazovač', `exclude_keywords` = 'tesco.home go.cook', `updated_at` = NOW() WHERE `name` = 'Autopotřeby';
UPDATE `products` SET `keywords` = 'aviváž|avivážní|coccolino|lenor|silan|softlan|parfém', `exclude_keywords` = 'gel kapsle toaletní eau vložk intimk neparfém deodor sprch svíčk glade parfemac prací.prostředek lego dámsk pánsk', `updated_at` = NOW() WHERE `name` = 'Aviváž';
UPDATE `products` SET `keywords` = 'avokád', `exclude_keywords` = 'pomazánk křen olej kořen pepř guacamole feta', `updated_at` = NOW() WHERE `name` = 'Avokádo';
UPDATE `products` SET `keywords` = 'balkánský|feta|salakis', `exclude_keywords` = 'burek salát avokád', `updated_at` = NOW() WHERE `name` = 'Balkánský sýr a feta';
UPDATE `products` SET `keywords` = 'rty|labello|carmex', `exclude_keywords` = 'rtěnk dárkov box sada', `updated_at` = NOW() WHERE `name` = 'Balzám na rty';
UPDATE `products` SET `keywords` = 'banány', `exclude_keywords` = 'příchu orion tyčink oplatk svačink čokolád', `updated_at` = NOW() WHERE `name` = 'Banány';
UPDATE `products` SET `keywords` = 'barva|barvení|color|palette|casting vlasy|vlasů', `exclude_keywords` = 'šampon shampoo kondicionér kříd barbie', `updated_at` = NOW() WHERE `name` = 'Barva na vlasy';
UPDATE `products` SET `keywords` = 'baterie|varta|duracell', `exclude_keywords` = 'na.baterie součást displej led li-ion bluetooth rádio vrtačk výdrž efekt ovládán nůžky zuru f&f fotoaparát projektor telefon váza', `updated_at` = NOW() WHERE `name` = 'Baterie';
UPDATE `products` SET `keywords` = 'bonboniér|merci|raffaello|ferrero|lindor|pralin|pralinky|toffifee|celebrations|heroes|chéri', `exclude_keywords` = 'rum likér nanuk zmrzlin paštik smilegummi', `updated_at` = NOW() WHERE `name` = 'Bonboniéra';
UPDATE `products` SET `keywords` = 'bonbon', `exclude_keywords` = 'bonboniér magnum', `updated_at` = NOW() WHERE `name` = 'Bonbony';
UPDATE `products` SET `keywords` = 'brambory', `exclude_keywords` = 'hami příkrm kotányi maggi mražen americk hranolky knedlík chips chipsy kaše placky salát krokety lupínky zapečen vitana omáčk šťouchadlo cordon řízek tesco.home menu.inspirace', `updated_at` = NOW() WHERE `name` = 'Brambory';
UPDATE `products` SET `keywords` = 'camembert', `exclude_keywords` = 'příchu salát pomazánk', `updated_at` = NOW() WHERE `name` = 'Camembert';
UPDATE `products` SET `keywords` = 'cereálie|cornflakes|flakes|polštářky|čtverečky|kuličky', `exclude_keywords` = 'masové wc domestos veganské activia sušenky cereáliemi kostíci marlenka stripsy ovocné vatov garden vegetarián miska koliba kosmetick', `updated_at` = NOW() WHERE `name` = 'Cereálie';
UPDATE `products` SET `keywords` = 'chips|chipsy|brambůrky|lupínky', `exclude_keywords` = 'jablečn jablkov mccain špaldov', `updated_at` = NOW() WHERE `name` = 'Chipsy';
UPDATE `products` SET `keywords` = 'chléb', `exclude_keywords` = 'pita toust toastov strouhan krutony suchar mouka krevet chlebíč fackelmann f&f pekárna kvas', `updated_at` = NOW() WHERE `name` = 'Chléb';
UPDATE `products` SET `keywords` = 'cibule', `exclude_keywords` = 'chips příchu kotányi granulovan polévk bistro burger snack směs kroužky smažen dupetky dárkov chutney bruschett', `updated_at` = NOW() WHERE `name` = 'Cibule';
UPDATE `products` SET `keywords` = 'dezinfekce|dezinfekční|dezinfikuje|dezinfekčních|savo|domestos|dettol|antibakteriální|chlorový|chlor', `exclude_keywords` = 'mýdl gel ruce ubrousk sprch praní prací houbičk mikrohadřík hadřík vak blok kuličky dávkovač savojsk', `updated_at` = NOW() WHERE `name` = 'Dezinfekce';
UPDATE `products` SET `keywords` = 'dort|dortík|dorty|zákusek|zákusky|větrník|tiramisu|cheesecake|laskonky|laskonka|indiánek|rakvička|špička|kremrole', `exclude_keywords` = 'zdob směs forma podložk svíčk ozdob krabic zmrzlin želatina nepečený protein bar čokoláda vepřov boku šunka karuzo carte curver zenker lego oreo aspik', `updated_at` = NOW() WHERE `name` = 'Dorty a zákusky';
UPDATE `products` SET `keywords` = 'dresink|dresing|dressing|tatarská', `exclude_keywords` = 'salát bageta wrap kyblík krevety řízek tortilla rohnson mixér smažen', `updated_at` = NOW() WHERE `name` = 'Dresinky a tatarská omáčka';
UPDATE `products` SET `keywords` = 'příkrm|přesnídávka|přesnídavka|kašička|hami|sunar|gerber|hipp|nutrilon|bebivita|bebevita|smootík|beba', `exclude_keywords` = 'babysanft ubrousky šampon koupel pleťov sprchov lego', `updated_at` = NOW() WHERE `name` = 'Dětská výživa';
UPDATE `products` SET `keywords` = 'robby|šampíčko|šampus|dětské|dětský bubble|šampaňské|šampíčko|šampus|sekt', `exclude_keywords` = NULL, `updated_at` = NOW() WHERE `name` = 'Dětské šampaňské';
UPDATE `products` SET `keywords` = 'džem|marmeláda', `exclude_keywords` = 'pekárna', `updated_at` = NOW() WHERE `name` = 'Džem';
UPDATE `products` SET `keywords` = 'džus|nektar|šťáva|cappy|rauch|granini|pfanner|capri|relax|toma|hello', `exclude_keywords` = 'příchu citronová maso masu pečeně nektarink sirup pyré svačink kapsičk čaj guláš čínu lemonade limonád relaxing relaxační tomat vložk sprchov espresso káva kitty yogo gerber koncentrát waterrr aviváž palmolive caprice f&f hračka glow kokosov mytea', `updated_at` = NOW() WHERE `name` = 'Džus';
UPDATE `products` SET `keywords` = 'eidam|eidamsk', `exclude_keywords` = 'sušenk obalovan', `updated_at` = NOW() WHERE `name` = 'Eidam';
UPDATE `products` SET `keywords` = 'energy|energetický|bull|monster|semtex|shock', `exclude_keywords` = 'sprchov gel boost bullet bulldog dog krém koupel snack baterie varta tyčink bombus truck lego hračk figurk pudding lilien lampičk osvětlení monsterflex moverz flippy čaj race', `updated_at` = NOW() WHERE `name` = 'Energetický nápoj';
UPDATE `products` SET `keywords` = 'fazole', `exclude_keywords` = 'snack', `updated_at` = NOW() WHERE `name` = 'Fazole';
UPDATE `products` SET `keywords` = 'gin', `exclude_keywords` = 'ginger zázvor ginseng gingham gingko', `updated_at` = NOW() WHERE `name` = 'Gin';
UPDATE `products` SET `keywords` = 'gnocchi|noky|halušky|lokše|šišky', `exclude_keywords` = 'dekorace led livarno borovic fackelmann horalky mila figaro', `updated_at` = NOW() WHERE `name` = 'Gnocchi a halušky';
UPDATE `products` SET `keywords` = 'gouda', `exclude_keywords` = 'sušenk tyčink obalovan olivy', `updated_at` = NOW() WHERE `name` = 'Gouda';
UPDATE `products` SET `keywords` = 'hermelín', `exclude_keywords` = 'salát pomazánk', `updated_at` = NOW() WHERE `name` = 'Hermelín';
UPDATE `products` SET `keywords` = 'hovězí', `exclude_keywords` = 'polévk vývar bujón konzerv paštik párky salám kapsičk krmiv psy pes pro kočk příkrm hami guláš kotányi koření příchu omáčk pet kousky granule vitakraft vitana stick hrnečku jerky sušen', `updated_at` = NOW() WHERE `name` = 'Hovězí maso';
UPDATE `products` SET `keywords` = 'hořčice', `exclude_keywords` = 'příchu dupetky', `updated_at` = NOW() WHERE `name` = 'Hořčice';
UPDATE `products` SET `keywords` = 'hranolky', `exclude_keywords` = 'omáčka lego mandle lupilu', `updated_at` = NOW() WHERE `name` = 'Hranolky';
UPDATE `products` SET `keywords` = 'hračka|hračky|hračkářské|stavebnice|panenka|panenky|puzzle|plyšák|plyšová|plyšový|zuru|clementoni|ravensburger|trefl|dobble|společenská|karetní|stolní|autíčko|autodráha|playmobil|barbie|wheels|nerf', `exclude_keywords` = 'lego pes psy kočk zvířata čokolád figurka vepřová hrozny mixér lampa kalendář víno gerber zubní pršuto', `updated_at` = NOW() WHERE `name` = 'Hračky a hry';
UPDATE `products` SET `keywords` = 'hrozny|hroznové', `exclude_keywords` = 'magnesia aloe mattoni voda kyselka sušen mandarink', `updated_at` = NOW() WHERE `name` = 'Hroznové víno';
UPDATE `products` SET `keywords` = 'hrušky', `exclude_keywords` = 'vůní mýdl nálev sirup', `updated_at` = NOW() WHERE `name` = 'Hrušky';
UPDATE `products` SET `keywords` = 'maggi|vitana|knorr|panzani amore|hostinec|minutes|rychlá|bistro|risottata|mac|carne|kaše', `exclude_keywords` = 'sójová steaková worcester spaghetti fusilli polévk panzani', `updated_at` = NOW() WHERE `name` = 'Instantní hotové jídlo';
UPDATE `products` SET `keywords` = 'nudle|yum|oyakata|ramen', `exclude_keywords` = 'nudlemi vaječné semolinové zátkovy těstoviny polévka bebivita babiččiny celestýnské košile', `updated_at` = NOW() WHERE `name` = 'Instantní nudle';
UPDATE `products` SET `keywords` = 'jogurt|activia|jogobella|ehrmann|florian', `exclude_keywords` = 'bílý nápoj drink sušenk tyčink müsli mysli cereál pomazánk krém pleť granola chips dressing lupínk milka výrobník salát hrnec pekárna shot latte pudding salonky floriano rohlíčk', `updated_at` = NOW() WHERE `name` = 'Jogurt';
UPDATE `products` SET `keywords` = 'kakao', `exclude_keywords` = 'máslo nápoj příchu sušenk tyčink kakaov bebe emco grana croissant corny termix protein srdíčka zmrzlin lipánek pribináček casting minityčin', `updated_at` = NOW() WHERE `name` = 'Kakao';
UPDATE `products` SET `keywords` = 'granko|nesquik|kakaový|čokoládový|kakao nápoj|granko|nesquik|instantní', `exclude_keywords` = 'tyčink krém zmrzlin roláda kapsičk kapsl tassimo dolce oplatk tvaroh kuličk srdíčk polev krupičk lupínky cereálie sušenk pudink dezert mléko monte ledový čokoláda.různé mléčný ledov', `updated_at` = NOW() WHERE `name` = 'Kakaový nápoj';
UPDATE `products` SET `keywords` = 'kečup', `exclude_keywords` = 'křupky lupínk snack sticks extrudovan', `updated_at` = NOW() WHERE `name` = 'Kečup';
UPDATE `products` SET `keywords` = 'kinder', `exclude_keywords` = 'glühwein', `updated_at` = NOW() WHERE `name` = 'Kinder';
UPDATE `products` SET `keywords` = 'kiwi', `exclude_keywords` = 'energy drink kapsičk hami mogli příchu nápoj cider mattoni deva sušen', `updated_at` = NOW() WHERE `name` = 'Kiwi';
UPDATE `products` SET `keywords` = 'klobás', `exclude_keywords` = 'příchu pizza lečo', `updated_at` = NOW() WHERE `name` = 'Klobása';
UPDATE `products` SET `keywords` = 'knedlík|knedle', `exclude_keywords` = 'guláš svíčkov vrabec', `updated_at` = NOW() WHERE `name` = 'Knedlíky';
UPDATE `products` SET `keywords` = 'koláč|koláče|koláčky|buchty|buchta|buchtičky|loupák|loupáky|šnek|šneci|závin|záviny|vánočka|bábovka|bábovky|mazanec|muffin|muffiny|makovník', `exclude_keywords` = 'směs forma pečicí prášek dortov zavináč bob kiddylicious ambition zenker krém.na', `updated_at` = NOW() WHERE `name` = 'Koláče, buchty a záviny';
UPDATE `products` SET `keywords` = 'kompot|kompoty|nálevu|nálev|šťávě kompot|kompoty|broskve|ananas|mandarinky|meruňky|višně|jahody|hrušky|švestky|borůvky|ryngle|angrešt|třešně|koktejl|kotejl|ovoce|ovocný|ovocná', `exclude_keywords` = 'okurk feferon paprik žampion houb tuňák sardin lipton čaj aromatizovaný sáčků hrnek', `updated_at` = NOW() WHERE `name` = 'Kompoty a ovoce v nálevu';
UPDATE `products` SET `keywords` = 'kondicionér|balzám', `exclude_keywords` = 'rty ruce kapesník kaštanem mixa nádobí holení koňsk konopn bylinn masážn borges balzamik', `updated_at` = NOW() WHERE `name` = 'Kondicionér na vlasy';
UPDATE `products` SET `keywords` = 'kozel', `exclude_keywords` = 'lexibook', `updated_at` = NOW() WHERE `name` = 'Kozel';
UPDATE `products` SET `keywords` = 'koření|kotányi|pepř|kmín|majoránka|oregano|kurkuma|bobkový|provensálské|skořice|muškátový|hřebíček|badyán|jalovec|anýz', `exclude_keywords` = 'vroubky chips chipsy brambůrk snack příchu krekr salám pepři pepřem kaše čaj čistič peprmint pepřenky hermelín camembert chléb kmínový kečup omáčka tyčinky tyčina koleno twistky mysli müsli kuličky svačinka oveska plátky marseillais kapradí riso shot krevet sušenk smetanito gervais tvarůžk russell clatronic tesco.home cool.gurmán menu.inspirace', `updated_at` = NOW() WHERE `name` = 'Koření';
UPDATE `products` SET `keywords` = 'krevet', `exclude_keywords` = 'chips příchu surimi', `updated_at` = NOW() WHERE `name` = 'Krevety';
UPDATE `products` SET `keywords` = 'kočk|whiskas|felix|sheba|kitekat', `exclude_keywords` = 'stelivo solis vzor lego plstěn vtech', `updated_at` = NOW() WHERE `name` = 'Krmivo pro kočky';
UPDATE `products` SET `keywords` = 'psy|pedigree|chappi|psí|pes', `exclude_keywords` = 'pest pesca pescar hrnek vzor dekorac hustilka', `updated_at` = NOW() WHERE `name` = 'Krmivo pro psy';
UPDATE `products` SET `keywords` = 'krém ruce|ruky', `exclude_keywords` = 'dárkov', `updated_at` = NOW() WHERE `name` = 'Krém na ruce';
UPDATE `products` SET `keywords` = 'krůtí', `exclude_keywords` = 'šunka salám párky klobás příkrm hami hipp kapsičk šunk jerky guláš croissant párečk párk viva vepřové.krůtí', `updated_at` = NOW() WHERE `name` = 'Krůtí maso';
UPDATE `products` SET `keywords` = 'mixér|mixer|fritéza|toustovač|konvice|kávovar|vaflovač|robot|masomlýnek|sendvičovač|výrobník|odšťavňovač|odštavňovač|trouba|mikrovlnná|vařič|rychlovarná|pečicí', `exclude_keywords` = 'lego hračka programovatelný robotický papír cif žárovka sprej filtrační odvápňovač silverlit go.cook', `updated_at` = NOW() WHERE `name` = 'Kuchyňské spotřebiče';
UPDATE `products` SET `keywords` = 'utěrk', `exclude_keywords` = 'kosmetick houbov víceúčel dezinfek f&f tesco.home go.cook interiér ostřikova', `updated_at` = NOW() WHERE `name` = 'Kuchyňské utěrky';
UPDATE `products` SET `keywords` = 'kytice|kytička|květiny|květina|chryzantéma|chryzantémy|orchidej|orchidea|růže|tulipány|gerbery|karafiáty|vřes|macešky|cyklámen|azalka|kalanchoe|hortenzie|vřesovec|pokojová', `exclude_keywords` = 'čaj sirup víno šampon sprch mýdl vůně osvěžovač aviváž ubrousky deodor lego gel olej krém vonn svíčk prac hnojivo gin příchu rajec perlivá petržel bylink meduňka lízát barbie umělá výroba', `updated_at` = NOW() WHERE `name` = 'Kytice a květiny';
UPDATE `products` SET `keywords` = 'lak|gel|pěna|pěnové|vosk|pasta|tužidlo|styling|stylingový|taft|got2b|wellaflex vlasy|vlasů|taft|got2b|wellaflex|tužidlo|styling|stylingový', `exclude_keywords` = 'sprch šampon kondicion barva maska olej koupel tělo home zuru', `updated_at` = NOW() WHERE `name` = 'Lak a gel na vlasy';
UPDATE `products` SET `keywords` = 'salát ledový|hlávkový', `exclude_keywords` = 'sendvič', `updated_at` = NOW() WHERE `name` = 'Ledový salát';
UPDATE `products` SET `keywords` = 'ledový|fuzetea|lipton|nestea', `exclude_keywords` = 'salát zásobník čokoládov casting', `updated_at` = NOW() WHERE `name` = 'Ledový čaj';
UPDATE `products` SET `keywords` = 'likér|baileys|peprmint|griotka|griotte|jägermeister|amaretto|limoncello|vaječný', `exclude_keywords` = 'likérov likérem zakysaná campari elixir salát pomazánk těstoviny náplní bonbón bonbon tiramisu figurk mixit sušenk', `updated_at` = NOW() WHERE `name` = 'Likér';
UPDATE `products` SET `keywords` = 'limonáda|limonády|limonata|aranciata|targa|tonic|tonica|schweppes|7up|mirinda|dew|vinea|kinley|ginger|orangina|chito|almdudler|malinovka', `exclude_keywords` = 'sirup zmrzl bonbon nanuk gin tyčink sušenk čaj pivo radler káva tullamore whiskey proper čisticí čistič sodastream vodka beefeater g.tonic', `updated_at` = NOW() WHERE `name` = 'Limonáda';
UPDATE `products` SET `keywords` = 'těsto', `exclude_keywords` = 'těstovin mouka čokoláda nudlemi štětec váleček trouba', `updated_at` = NOW() WHERE `name` = 'Listové a jiné těsto';
UPDATE `products` SET `keywords` = 'losos', `exclude_keywords` = 'kočk pet paštik pomazánk kapsičk krmiv želé pamlsk psy dreamies purina gourmet barkley vitakraft příchu paté krém pstruh matjes remulád treska', `updated_at` = NOW() WHERE `name` = 'Losos';
UPDATE `products` SET `keywords` = 'majonéz', `exclude_keywords` = 'chléb bageta sendvič pomazánk salát surimi chlebíč', `updated_at` = NOW() WHERE `name` = 'Majonéza';
UPDATE `products` SET `keywords` = 'maliny|borůvky|jahody|ostružiny', `exclude_keywords` = 'nálev kompot džem marmeláda sušen jogurt nápoj džus čaj sirup zmrzlin dezert kapsičk smoothie tvaroh kaše müsli mysli příchu likér víno želé tyčink lyofiliz čokolád mřížka pudink osvěžovač náplň caprisun darbo vůní čistič taštičk dražé', `updated_at` = NOW() WHERE `name` = 'Maliny, borůvky a jahody';
UPDATE `products` SET `keywords` = 'mandarinky', `exclude_keywords` = 'kompot nálev šťáv', `updated_at` = NOW() WHERE `name` = 'Mandarinky';
UPDATE `products` SET `keywords` = 'rama|flora|margarín|rostlinná', `exclude_keywords` = 'floral chryzantém perfumes toaletní utěrk pomazánk tofu crema cremefine fauna', `updated_at` = NOW() WHERE `name` = 'Margarín';
UPDATE `products` SET `keywords` = 'mascarpone', `exclude_keywords` = 'zmrzlin mochi omáčk dezert mražený gelato jogurt', `updated_at` = NOW() WHERE `name` = 'Mascarpone';
UPDATE `products` SET `keywords` = 'med', `exclude_keywords` = 'medov medvíd medvěd medem medovník bebe opavia sušenk meduň medium ořechy mysli mediterr mýdl vanilk nádobí medicube medailon dupetky médoc měděn medjoul mochi loyd jubilejná camembert sekáč anticol twistky corn medusa hořčice jádra nice.bites', `updated_at` = NOW() WHERE `name` = 'Med';
UPDATE `products` SET `keywords` = 'milka', `exclude_keywords` = 'tassimo jacobs', `updated_at` = NOW() WHERE `name` = 'Milka';
UPDATE `products` SET `keywords` = 'dezert|monte|termix|pribináček', `exclude_keywords` = 'pes psy kočk zmrzlin mražen montepulciano tyčinka zmrzk montessori pietroso christo dezertní f&f písek zdobení los.monteros', `updated_at` = NOW() WHERE `name` = 'Mléčný dezert';
UPDATE `products` SET `keywords` = 'mop|vileda|spontex|smeták|houbičk|hadr', `exclude_keywords` = 'vysavač prkno sušák rukavice svíčka panenk klein gel', `updated_at` = NOW() WHERE `name` = 'Mop, houbičky a hadříky';
UPDATE `products` SET `keywords` = 'mozzarella|mozarella', `exclude_keywords` = 'pizza focaccia pizz náplní', `updated_at` = NOW() WHERE `name` = 'Mozzarella';
UPDATE `products` SET `keywords` = 'mrkev', `exclude_keywords` = 'příkrm kaše hami šťáv džus nápoj hipp gerber kapsičk křupky hrášk nálev juice mattoni', `updated_at` = NOW() WHERE `name` = 'Mrkev';
UPDATE `products` SET `keywords` = 'máslo', `exclude_keywords` = 'máslov arašíd kakao bylink pomazánk sušenk tělov hračka dóza fackelmann přepuštěn', `updated_at` = NOW() WHERE `name` = 'Máslo';
UPDATE `products` SET `keywords` = 'koktejl|cocktail|margarita|spritz|libre|mojito|colada|pornstar|daiquiri', `exclude_keywords` = 'nealko ovocný sirup krevet okurky energy čokolád rajčat párky omáčk mixér', `updated_at` = NOW() WHERE `name` = 'Míchané alkoholické nápoje';
UPDATE `products` SET `keywords` = 'müsli|mysli|granola', `exclude_keywords` = 'tyčink mysliv activia yopro mušličk', `updated_at` = NOW() WHERE `name` = 'Müsli';
UPDATE `products` SET `keywords` = 'mýdlo', `exclude_keywords` = 'dávkovač prášek růže dárkov darček', `updated_at` = NOW() WHERE `name` = 'Mýdlo';
UPDATE `products` SET `keywords` = 'nealko|nealkoholické|birell|soulad', `exclude_keywords` = 'víno vína sekt nápoj mattoni cocktail mojito daiquiri beach republica střik guarana drwitt mionetto spritz tonic crodino', `updated_at` = NOW() WHERE `name` = 'Nealkoholické pivo';
UPDATE `products` SET `keywords` = 'niva|gorgonzola|roquefort', `exclude_keywords` = 'varmuža pomazánk', `updated_at` = NOW() WHERE `name` = 'Niva';
UPDATE `products` SET `keywords` = 'parkside|vrtačka|šroubovák|šroubováků|aku|akumulátorový|bruska|pila|nářadí|kladivo|svěrka|ponk|kompresor|pájecí|bitů|vrtáky|vodováha|dílna|dílenské|multimetr|reikel', `exclude_keywords` = 'lego vysavač kalhoty bunda triko džíny hodinky hodiny okna oken addo klein dove holicí zastřihovač buddy misk adventní', `updated_at` = NOW() WHERE `name` = 'Nářadí a dílna';
UPDATE `products` SET `keywords` = 'esmara|livergy|pepperts|triko|tričko|trička|mikina|mikiny|kalhoty|ponožky|punčochy|legíny|pyžamo|bunda|boty|obuv|svetr|podprsenka|boxerky|kalhotky|čepice|tepláky|šaty|košile|bačkory|papuče|rukavice|nákrčník|župan', `exclude_keywords` = 'plenk pampers rascals huggies pracovní montážní máčené malířské ochranné jednorázové nitril latex úklid povlečení prostěradlo polštář regál masážní vileda spontex handy food absorpční bella trikolora odkapávač kuchyňsk podložk brýle', `updated_at` = NOW() WHERE `name` = 'Oblečení a obuv';
UPDATE `products` SET `keywords` = 'ocet', `exclude_keywords` = 'příchu rozprašovač pringles', `updated_at` = NOW() WHERE `name` = 'Ocet';
UPDATE `products` SET `keywords` = 'olej olivový', `exclude_keywords` = 'rama tuňák sardink tyčink krekr carpaccio sušenk', `updated_at` = NOW() WHERE `name` = 'Olivový olej';
UPDATE `products` SET `keywords` = 'omáčka rajčatová|bazalkou|arrabbiata|napoletana|boloňská|bolognese|basilico', `exclude_keywords` = 'pesto patak tikka santa.maria', `updated_at` = NOW() WHERE `name` = 'Omáčka na těstoviny';
UPDATE `products` SET `keywords` = 'oplatk|oplatek|tatranky|tatranka|horalky|horalka|fidorka|miňonky|kolonáda', `exclude_keywords` = 'zmrzlin ferrero raffaello', `updated_at` = NOW() WHERE `name` = 'Oplatky';
UPDATE `products` SET `keywords` = 'osvěžovač|glade|wick|ambi|difuzér', `exclude_keywords` = 'konvice pánev svíčka ambition vlasů finish', `updated_at` = NOW() WHERE `name` = 'Osvěžovač vzduchu';
UPDATE `products` SET `keywords` = 'kapsička|kapsičky|kapsičce|svačinka|svačinky', `exclude_keywords` = 'pes psy kočk sýr tuňák losos waterrr nápoj džus šťáva pomazánka májka matěj tvarohová mléčná krupice peekimo termix fantasia kostíci olmíci louisa bodie', `updated_at` = NOW() WHERE `name` = 'Ovocná kapsička';
UPDATE `products` SET `keywords` = 'ořechy|mandle|kešu|pistácie|vlašské|lískové|jádra|pekanové|makadamové', `exclude_keywords` = 'čokolád nugát krém pomazánk tyčink müsli mysli granola káva příchu slunečnic dýňov tykv meruňkov nádobí blaťácké trubičk zmrzlin nanuk mochi dort raw fitkitchen vánočk lojov müllermilch puding nápoj croissant panettone lučina studentská likér olivy carla cukroví vloček', `updated_at` = NOW() WHERE `name` = 'Ořechy';
UPDATE `products` SET `keywords` = 'paprika|papriky', `exclude_keywords` = 'plněn marinovan pomazánk omáčk pasta olivy rýže nudle těstoviny žervé kmotr sladká mletá paté lalok příkrm chips chipsy brambůrk křupk koření kotányi vitana sterilovan paprikáš snack příchu hermelín řezaná gervais tvarohov krispers sidechips pringles rapa', `updated_at` = NOW() WHERE `name` = 'Paprika';
UPDATE `products` SET `keywords` = 'parmazán|parmezán|parmigiano|padano|moravia|pecorino|tvrdý|ementál|emmental|emmentaler|cheddar|gruyère|gruyere|maasdam|maasdamer|leerdammer', `exclude_keywords` = 'omáčk chips těstoviny noky gnocchi krekr tyčink pizz pesto chléb bageta salát snack příchu povrch tvaroh čistič tavený kráva salám donut masomlýnek cabernet víno smetana colline vitana palačink sušenk perline carpaccio podmáslí kefír cool.gurmán', `updated_at` = NOW() WHERE `name` = 'Parmazán a tvrdý sýr';
UPDATE `products` SET `keywords` = 'pepsi', `exclude_keywords` = 'sodastream', `updated_at` = NOW() WHERE `name` = 'Pepsi';
UPDATE `products` SET `keywords` = 'perník|perníčky', `exclude_keywords` = 'směs kypřicí koření kořeni mouka monin', `updated_at` = NOW() WHERE `name` = 'Perník';
UPDATE `products` SET `keywords` = 'pesto', `exclude_keywords` = 'pizza gouda dip', `updated_at` = NOW() WHERE `name` = 'Pesto';
UPDATE `products` SET `keywords` = 'pizza', `exclude_keywords` = 'příchu chips popcorn koření omáčk křupky vroubky suchar vitana', `updated_at` = NOW() WHERE `name` = 'Pizza';
UPDATE `products` SET `keywords` = 'pleny|plenky|pampers|huggies', `exclude_keywords` = 'ubrousk sáčky panenk', `updated_at` = NOW() WHERE `name` = 'Pleny';
UPDATE `products` SET `keywords` = 'pomazánka|pomazánky', `exclude_keywords` = 'lískooříšk biscoff ovocná jahodová snickers milka nutella ovocné meruňkov arašídov', `updated_at` = NOW() WHERE `name` = 'Pomazánka';
UPDATE `products` SET `keywords` = 'pomeranče', `exclude_keywords` = 'příchu šťáv kaše maska vůní čokolád sirup nápoj sušenk', `updated_at` = NOW() WHERE `name` = 'Pomeranče';
UPDATE `products` SET `keywords` = 'povlečení|deka|deky|prostěradlo|prostěradla|polštář|polštáře|přikrývka|pléd|přehoz', `exclude_keywords` = 'dekor polštářky cereální ovocné emco kiddylicious minerální spontex sensiplast squishies', `updated_at` = NOW() WHERE `name` = 'Povlečení a deky';
UPDATE `products` SET `keywords` = 'prací|praní|persil|ariel|perwoll|lanza|bonux', `exclude_keywords` = 'myčk aviváž avivážní perličky parfém houbičk mikrohadřík odstraňovač pampers sítěk síťk dečk', `updated_at` = NOW() WHERE `name` = 'Prací prostředek';
UPDATE `products` SET `keywords` = 'nádobí', `exclude_keywords` = 'myčk sušák kartáč houbičk myčce sada lamart', `updated_at` = NOW() WHERE `name` = 'Prostředek na nádobí';
UPDATE `products` SET `keywords` = 'protein', `exclude_keywords` = 'tyčink bar müsli mysli ořechy chléb bread sendvič vločky kaše crunchy sýr plátky hermelín madeland emco corny vlas pomazánk šejkr mozzarell eidam ubrousk gervais pancake zmrzlin guľôčk smetanito', `updated_at` = NOW() WHERE `name` = 'Proteinové dezerty a nápoje';
UPDATE `products` SET `keywords` = 'puding|pudink', `exclude_keywords` = 'zmrzlin šáteč závitek mřížka zákusek croissant vafle', `updated_at` = NOW() WHERE `name` = 'Pudink';
UPDATE `products` SET `keywords` = 'pytle|pytel', `exclude_keywords` = 'vakuov', `updated_at` = NOW() WHERE `name` = 'Pytle na odpadky';
UPDATE `products` SET `keywords` = 'pánev|pánve|hrnec|hrnce|kastrol|rendlík|wok|tlakový', `exclude_keywords` = 'hrnečku hrnečky těstoviny nudle sýr mix směs zeleninová kotányi čína fri tuňák lego rýže smetanito hrneček kalíšek podložka.pod', `updated_at` = NOW() WHERE `name` = 'Pánve a hrnce';
UPDATE `products` SET `keywords` = 'párky|párek', `exclude_keywords` = 'fazol', `updated_at` = NOW() WHERE `name` = 'Párky';
UPDATE `products` SET `keywords` = 'pleťový|pleťová|pleťové|micelární|odličovací|odličovač|sérum|facial|obličej|vrásk|hyaluron|textilní|oční', `exclude_keywords` = 'ubrousky vlas šampon sprch holení elseve afty kniha kapky halloween dekorac ručník', `updated_at` = NOW() WHERE `name` = 'Péče o pleť';
UPDATE `products` SET `keywords` = 'rajčata|rajče', `exclude_keywords` = 'racio loupan sušen protlak pasírovan kečup omáčk konzerv gervais kořen plněn krájen sýr sendvič hello', `updated_at` = NOW() WHERE `name` = 'Rajčata';
UPDATE `products` SET `keywords` = 'rum|republica|bacardi|bacardí|morgan|havana|diplomatico|zacapa|kraken|malibu|stroh|legendario|bumbu|heffron|bucanero|professorado', `exclude_keywords` = 'rump rummo rumov rumcajs pralin bonbon kuličk mojito colada libre tai nealko cola protein náplň špička', `updated_at` = NOW() WHERE `name` = 'Rum';
UPDATE `products` SET `keywords` = 'rýže', `exclude_keywords` = 'radegast pivo ležák chlebíčk mléčná chipsy nápoj svačink předvařen bonduelle hipp dětská kubík rýžovar insalatissime salát', `updated_at` = NOW() WHERE `name` = 'Rýže';
UPDATE `products` SET `keywords` = 'víno|vína|rosé|rosato|rosado|klaret růžové|rosé|rosato|rosado|klaret', `exclude_keywords` = 'ocet domestos vložk sprch gel mýdl šampon deodor aviváž rosemary f&f wham coccolino dove', `updated_at` = NOW() WHERE `name` = 'Růžové víno';
UPDATE `products` SET `keywords` = 'salám|poličan|vysočina|uherák|kmotrovky|lovecký|herkules|gothajský|čabajka|chorizo|fuet|kolbász|salami|salame', `exclude_keywords` = 'pizza příchu salámový sýr.lovecký lovecký.sýr agricol chlebíč', `updated_at` = NOW() WHERE `name` = 'Salám';
UPDATE `products` SET `keywords` = 'sardin', `exclude_keywords` = 'suchar', `updated_at` = NOW() WHERE `name` = 'Sardinky';
UPDATE `products` SET `keywords` = 'sekt|šumivé', `exclude_keywords` = 'tablety croissant karamely', `updated_at` = NOW() WHERE `name` = 'Sekt';
UPDATE `products` SET `keywords` = 'semena|semínka|semínko|semínek|chia|lněné|lněná|sezam|sezamová|sezamové', `exclude_keywords` = 'chléb pečivo rohlík bageta bagel kaiserk bulka krekr tyčink sušenk müsli mysli housk dalamánek žitn ptá ptáky pomazánk mýdl chianti omáčk nudle noodles kaše granola knäckebrot salát dupetky tahini pasta pane olej odkolek', `updated_at` = NOW() WHERE `name` = 'Semínka';
UPDATE `products` SET `keywords` = 'sirup', `exclude_keywords` = 'kašel müsli čekankov javorov sušenk třešně hrušky', `updated_at` = NOW() WHERE `name` = 'Sirup';
UPDATE `products` SET `keywords` = 'slanina', `exclude_keywords` = 'příchu chips brambůrk snack sendvič suchar pizza', `updated_at` = NOW() WHERE `name` = 'Slanina';
UPDATE `products` SET `keywords` = 'tyčinky|kreksy|krekry|krekr|preclík|hradecké|bake|crackers|tuc|pom-bär|křupky', `exclude_keywords` = 'vatové bavlněné tučný zmrzlina makronky čokolád surimi mozzarell ovesné lupínky gerber sunar ella kiddylicious goodies praskací tučňá half.baked lego dentál dětsk fruchtbar rej', `updated_at` = NOW() WHERE `name` = 'Slané tyčinky a krekry';
UPDATE `products` SET `keywords` = 'maggi|knorr|vitana|kotányi nápady|fix|základ|směs|harmonie', `exclude_keywords` = 'polévk bujón vývar bylin zahuštění hermelín svařen', `updated_at` = NOW() WHERE `name` = 'Směs na přípravu jídla';
UPDATE `products` SET `keywords` = 'staropramen', `exclude_keywords` = 'guin', `updated_at` = NOW() WHERE `name` = 'Staropramen';
UPDATE `products` SET `keywords` = 'sušenky|sušenka', `exclude_keywords` = 'psy pes kočk mražený müsli', `updated_at` = NOW() WHERE `name` = 'Sušenky';
UPDATE `products` SET `keywords` = 'sůl', `exclude_keywords` = 'sultán chips chipsy snack brambůrk pistácie příchu myčk koupel mořská tyčink suchar ořechy kreksy vroubky vruby somat myček russell clatronic lampa sidechips sulov pringles', `updated_at` = NOW() WHERE `name` = 'Sůl';
UPDATE `products` SET `keywords` = 'myčk|myčce|somat|finish', `exclude_keywords` = 'sůl leštidl osvěžovač čistič spray hrnec sekáč lahev', `updated_at` = NOW() WHERE `name` = 'Tablety do myčky';
UPDATE `products` SET `keywords` = 'tampon', `exclude_keywords` = 'odličovac pleťov', `updated_at` = NOW() WHERE `name` = 'Tampony';
UPDATE `products` SET `keywords` = 'tavený|tavené|tavená|tavených|smetanito|apetito|kráva', `exclude_keywords` = 'sprchov klobásk', `updated_at` = NOW() WHERE `name` = 'Tavený sýr';
UPDATE `products` SET `keywords` = 'toaletní papír', `exclude_keywords` = 'vlhčen', `updated_at` = NOW() WHERE `name` = 'Toaletní papír';
UPDATE `products` SET `keywords` = 'tortill', `exclude_keywords` = 'chips chipsy snack fajita strips caesar pečeným', `updated_at` = NOW() WHERE `name` = 'Tortilla';
UPDATE `products` SET `keywords` = 'toustový|toastový|toust', `exclude_keywords` = 'šunk kuřecím sendvič tuňák pomazánk hamé viva toustovač', `updated_at` = NOW() WHERE `name` = 'Toustový chléb';
UPDATE `products` SET `keywords` = 'tuňák', `exclude_keywords` = 'kočk psy pes krmiv kapsičk pomazánk paté krém salát', `updated_at` = NOW() WHERE `name` = 'Tuňák';
UPDATE `products` SET `keywords` = 'tvaroh', `exclude_keywords` = 'tvarohov mřížk dezert koláč šáteč jogurt termix kiri žervé hamánek tavený nanuk mrož tyčink', `updated_at` = NOW() WHERE `name` = 'Tvaroh';
UPDATE `products` SET `keywords` = 'tělové|tělový', `exclude_keywords` = 'deodorant ponož podkolen punčoch šortk bellinda dárkov sprchov 2pack', `updated_at` = NOW() WHERE `name` = 'Tělové mléko a krém';
UPDATE `products` SET `keywords` = 'těstoviny|špagety|penne|fusilli|spaghetti|kolínka|vřetena|fleky|mašličky|trubky|lasagne|tagliatelle|farfalle|rigatoni|tortiglioni|makarony|tortellini|tortelloni|ravioli|nudle', `exclude_keywords` = 'hami příkrm maggi omáčk salát zapečen hotov boloňsk vařené hipp kotányi bolognese carbonara instantní yum oyakata ramen vifon polévka hrnečku příchu kuřecí hovězí noodle skvrn odstraňovač miska talíř vitana pekárna', `updated_at` = NOW() WHERE `name` = 'Těstoviny';
UPDATE `products` SET `keywords` = 'čistič|čisticí|čistící', `exclude_keywords` = 'wc toalet bref myčk zub pleť obličej make pleťov ubrous váleček ultrazvuk klein teekanne odpadů kartáč corega skvrn čalounění cockpit palubní interiér', `updated_at` = NOW() WHERE `name` = 'Univerzální čistič';
UPDATE `products` SET `keywords` = 'vejce', `exclude_keywords` = 'maggi polévka těstoviny toust aspik pomazánka bageta ruské kráječ kalíšek dino chlebíč obložen vaspiku tesco.home f&f fackelmann hatch', `updated_at` = NOW() WHERE `name` = 'Vejce';
UPDATE `products` SET `keywords` = 'krkovice|krkovička', `exclude_keywords` = 'kotányi koření vitana', `updated_at` = NOW() WHERE `name` = 'Vepřová krkovice';
UPDATE `products` SET `keywords` = 'vepřov pečen|kotlet', `exclude_keywords` = 'kotányi koření plec paštik pečeným pečení', `updated_at` = NOW() WHERE `name` = 'Vepřová pečeně';
UPDATE `products` SET `keywords` = 'vepřov', `exclude_keywords` = 'šunka salám párky klobás paštik konzerv sádlo kotányi koření polévk příchu krkovice pečeně kotlet lasagne kabanos májka hamé viva pelmeni pizza fuet snack stripsy', `updated_at` = NOW() WHERE `name` = 'Vepřové maso';
UPDATE `products` SET `keywords` = 'vlhčen', `exclude_keywords` = NULL, `updated_at` = NOW() WHERE `name` = 'Vlhčené ubrousky';
UPDATE `products` SET `keywords` = 'vodka|leon|magister|krolewski|finlandia|absolut|smirnoff|wyborowa', `exclude_keywords` = 'likér sýr plátky ementál cocktails fernet leonardo', `updated_at` = NOW() WHERE `name` = 'Vodka';
UPDATE `products` SET `keywords` = 'perličky', `exclude_keywords` = 'cukrov zdob oetker', `updated_at` = NOW() WHERE `name` = 'Vonné perličky';
UPDATE `products` SET `keywords` = 'vysavač|vysavače|vysavačem', `exclude_keywords` = 'klein sáčky aiper', `updated_at` = NOW() WHERE `name` = 'Vysavač';
UPDATE `products` SET `keywords` = 'věnec|věnce|dušičkový|dušičková|dušičkové|dušičky|hrob|hroby|smuteční|aranžmá', `exclude_keywords` = 'věneček věnečky svíčk kahan lego substrát led lampa', `updated_at` = NOW() WHERE `name` = 'Věnce a dekorace na hrob';
UPDATE `products` SET `keywords` = 'whisky|whiskey|bourbon|jameson|tullamore|ballantine|ballantines|daniel|beam|johnnie|grant|chivas|tennessee|scotch', `exclude_keywords` = 'cola prosciutto san vanilk žebírk trhané', `updated_at` = NOW() WHERE `name` = 'Whisky';
UPDATE `products` SET `keywords` = 'zelí', `exclude_keywords` = 'knedlík bageta chléb koleno halušky vrabec coleslaw', `updated_at` = NOW() WHERE `name` = 'Zelí';
UPDATE `products` SET `keywords` = 'zmrzlina|zmrzliny|zmrzlin|nanuk|nanuky|magnum|cornetto|häagen|carte|algida|mrož|ledňáček|solero|twister|sorbet|gelato|mražený zmrzlina|zmrzliny|zmrzlin|nanuk|nanuky|magnum|cornetto|häagen|carte|algida|mrož|ledňáček|solero|twister|sorbet|gelato|krém|krémy', `exclude_keywords` = 'kornoutky kornouty výrobník rohnson robot carters slanin bonbóny želé prosecco boby pizzov lego naběračk waterrr', `updated_at` = NOW() WHERE `name` = 'Zmrzlina';
UPDATE `products` SET `keywords` = 'čaj|teekanne|pickwick|jemča|dilmah|twinings|ahmad|milford|basilur|rooibos', `exclude_keywords` = 'ledový ice fuzetea nestea limonád čajov šampon sprch mýdl krém zubní nápoj bonbón bonbóny zmrzlin toaletní dort ricola halls balíček prosecco aquila mytea drwitt sítko tesco.home f&f', `updated_at` = NOW() WHERE `name` = 'Čaj';
UPDATE `products` SET `keywords` = 'byliny|bylinky|bazalka|koriandr|pažitka|petržel|kopr|máta|rozmarýn|tymián|libeček|meduňka|majoránka|oregano', `exclude_keywords` = 'vitana kotányi sušen mletá mletý drcen čaj sirup mýdl sprch šampon krém sůl olej omáčk pesto pomazánk sýr bageta máslo zubní žvýkač bonbon likér ocet dresink zálivka chips lupínky nápoj voda limonád příchu perliv nesycen tea drink pickwick ricola dettol savo racio wasa grissini krevety bujon hummus dupetky lučina žervé gervais cottage smetanito tofu palouček ořechů jádra zelí viva kozel zlatopramen amundsen magnesia gemerka skořápkových nádobí čistič rejžák brite tortellini kořen losos frosta', `updated_at` = NOW() WHERE `name` = 'Čerstvé bylinky';
UPDATE `products` SET `keywords` = 'gervais|lučina|žervé|philadelphia|ricotta|kiri', `exclude_keywords` = 'chips příchu těstoviny plněná křup tortellini pesto dort perline', `updated_at` = NOW() WHERE `name` = 'Čerstvý sýr';
UPDATE `products` SET `keywords` = 'víno|vína|merlot|cabernet|frankovka|zweigelt|svatovavřinecké|primitivo|tempranillo|malbec|shiraz|syrah|montepulciano|chianti|rioja|sangiovese|negroamaro|dávola|avola|dornfelder|andré|neronet|carmenère|portugal|valpolicella|noir|bordeaux červené|modré|modrý|merlot|cabernet|frankovka|zweigelt|svatovavřinecké|primitivo|tempranillo|malbec|shiraz|syrah|montepulciano|chianti|rioja|sangiovese|negroamaro|dávola|avola|dornfelder|andré|neronet|carmenère|portugal|valpolicella|noir|bordeaux', `exclude_keywords` = 'bílé růžové rosé rosato klaret tramín ocet hroznové osušk ručník dessert dezert neroli luminarc omáčk whisky sklenice punč', `updated_at` = NOW() WHERE `name` = 'Červené víno';
UPDATE `products` SET `keywords` = 'česnek', `exclude_keywords` = 'příchu chips koření kotányi omáčk dresink pečivo bageta žervé sýr pomazánk aioli granulov sušen mlet vitana zálivk salám krevet olivy brambůrk suchar korbáč okurky olej lis.na nálev chléb bok špenát efko bagetk kmotr dressing kýta camembert', `updated_at` = NOW() WHERE `name` = 'Česnek';
UPDATE `products` SET `keywords` = 'čokoláda|excellence', `exclude_keywords` = 'tyčink sušenk oplatk nápoj pomazánk krém zmrzlin dezert pudink kaše müsli mysli cereál milka somat myčk ubrousk rosé jogurt.čokoláda protein mousse liqueur crémant casting krupice kapsičk kunín topping bonavita řecký puding', `updated_at` = NOW() WHERE `name` = 'Čokoláda';
UPDATE `products` SET `keywords` = 'tyčinka|tyčinky|twix|snickers|mars|bounty|lion|kitkat|tatranka|horalky|kofila|margot|3bit čokoládová|čokoládové|čokoládě|čokoládou|polevě|twix|snickers|mars|bounty|lion|kitkat|tatranka|horalky|kofila|margot|3bit', `exclude_keywords` = 'protein proteinov cereální müsli ovesná zmrzlin nanuk pes psy kočk mléčný marsen marshmallow marshmallows cereálie tabulka kapsl ice prací figurka marsiglia lego marshall danette', `updated_at` = NOW() WHERE `name` = 'Čokoládová tyčinka';
UPDATE `products` SET `keywords` = 'čočka', `exclude_keywords` = 'cockap', `updated_at` = NOW() WHERE `name` = 'Čočka';
UPDATE `products` SET `keywords` = 'olej řepkový', `exclude_keywords` = 'slunečnicov', `updated_at` = NOW() WHERE `name` = 'Řepkový olej';
UPDATE `products` SET `keywords` = 'šunka', `exclude_keywords` = 'pizza bageta toust sendvič chips popcorn příchu maggi kočk pamlsk chlebíč', `updated_at` = NOW() WHERE `name` = 'Šunka';
UPDATE `products` SET `keywords` = 'žampion', `exclude_keywords` = 'omáčk polévk maggi obalovan pizza závitk', `updated_at` = NOW() WHERE `name` = 'Žampiony';
UPDATE `products` SET `keywords` = 'želé|haribo|pedro|gumové|gumídci|žvýkací|wummis|jelly', `exclude_keywords` = 'zelen zelí maska mask noční pečivo čokopiškoty kladivo těsnění creatine studentská carmen želez koberc', `updated_at` = NOW() WHERE `name` = 'Želé bonbony';

-- Billa: cena za 100 g (`basePriceFactor`) na cenu za kilogram

UPDATE `offers`
SET `original_price` = `original_price` * 10,
    `loyalty_price` = `loyalty_price` * 10,
    `price` = `price` * 10,
    `updated_at` = NOW()
WHERE `chain` = 'billa'
  AND JSON_VALUE(`raw`, '$.weightPieceArticle') = 1
  AND JSON_VALUE(`raw`, '$.price.baseUnitShort') = 'g'
  AND JSON_VALUE(`raw`, '$.price.basePriceFactor') = 100
  AND `price` = JSON_VALUE(`raw`, '$.price.regular.perStandardizedQuantity');

-- Akce skončené před víc než 60 dny už surovou odpověď nemají (úklid raw_retention_days). Poznají se
-- podle kódu zboží, které je v novějších akcích na gramy: cena je proti nim víc než čtyřikrát nižší.

UPDATE `offers`
    JOIN (
        SELECT `external_id`, MIN(`price`) AS `kilogram_price`
        FROM `offers`
        WHERE `chain` = 'billa'
          AND JSON_VALUE(`raw`, '$.weightPieceArticle') = 1
          AND JSON_VALUE(`raw`, '$.price.baseUnitShort') = 'g'
          AND JSON_VALUE(`raw`, '$.price.basePriceFactor') = 100
        GROUP BY `external_id`
    ) AS `weighed` ON `weighed`.`external_id` = `offers`.`external_id`
SET `offers`.`original_price` = `offers`.`original_price` * 10,
    `offers`.`loyalty_price` = `offers`.`loyalty_price` * 10,
    `offers`.`price` = `offers`.`price` * 10,
    `offers`.`updated_at` = NOW()
WHERE `offers`.`chain` = 'billa'
  AND JSON_LENGTH(`offers`.`raw`) = 0
  AND `offers`.`price` * 4 < `weighed`.`kilogram_price`;
