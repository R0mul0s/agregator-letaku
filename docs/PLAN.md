<!--
  Slevohlídka (agregátor letáků) — plán projektu
  @author Roman Hlaváček
  @created 2026-10-02
-->

# Slevohlídka — plán projektu

Pracovní název byl Agregátor letáků; od 2. 10. 2026 se aplikace jmenuje **Slevohlídka**,
motto „Rychlý lovec slev“ (R34). Repozitář a technické názvy (`agregator-letaku`,
konfigurace `letaky.*`) zůstávají.

Webová aplikace, která hlídá akční nabídky z letáků českých obchodů. Uživatel si
zvolí obchody (u Tesca typ prodejny), zadá, co ho zajímá („Coca-Cola Zero“, „vejce“,
„polotučné mléko“), a aplikace mu ukáže, kde a za kolik je to právě ve slevě.

Obchody letáky publikují hlavně jako PDF nebo flipbooky v JS prohlížečích. Průzkum
2026-10-02 ale ukázal, že u většiny z nich jde akční nabídku získat i strukturovaně.
Letáky bez strukturovaných dat čte deterministický parser textu s polohou (Penny SVG, Lidl
a Albert PDF přes `pdftotext`, [R26, R85–R87](ROZHODNUTI.md)); co neověří cena za jednotku (u balení 1 kg / 1 ks
jednoznačná poloha a sedící štítek slevy, [R107](ROZHODNUTI.md)),
zůstane zmínkou bez ceny ([R27](ROZHODNUTI.md)). LLM jen pokud bude potřeba ([R23](ROZHODNUTI.md)).

- **Vývoj:** `http://localhost:54720` (Docker, viz [CLAUDE.md](../CLAUDE.md))
- **Produkce:** sdílený hosting Websupport, `https://slevohlidka.cz` (do R93 `slevohlidka.rhsoft.cz`, ta přesměrovává), nasazeno 2026-10-02 ([R20, R38](ROZHODNUTI.md), [DEPLOYMENT.md](../deploy/DEPLOYMENT.md))
- **Repozitář:** [github.com/R0mul0s/agregator-letaku](https://github.com/R0mul0s/agregator-letaku), osobní projekt
- **Pravidla pro psaní kódu:** [CODING_GUIDELINES.md](CODING_GUIDELINES.md)
- **Zdroje dat jednotlivých obchodů (endpointy, pole, pasti):** [ZDROJE_DAT.md](ZDROJE_DAT.md)

### Co platí a co ne (stav k 4. 10. 2026, po revizi před spuštěním)

Log rozhodnutí (kap. 8) se nepřepisuje — starší rozhodnutí nahrazují novější. Tady je výsledek:

| Platí | Neplatí (čím nahrazeno) |
|---|---|
| Obchody se sledují celé, u Tesca (a Albertu) podle **typu prodejny** HM / SM (R19, R21); **u Kauflandu a Globusu výběr více prodejen** (R49, R131), **u COOP prodejny podle letáků na jejich stránce** (R169) | Výběr **konkrétních prodejen** a seznamy prodejen (R3 → R21), výběr prodejen Kauflandu (R19 → R21) |
| Kaufland po prodejnách (R49): seznam 149 prodejen a jejich akcí (cron `import-stores`), k výchozí nabídce stránky prodejen s chybějícími akcemi; akce, která neplatí všude, má prodejny (`offer_stores`); Moje slevy jen akce vybraných prodejen, u akce „Jen Trutnov“ | Jedna výchozí varianta pro všechny prodejny (R15 → R49); stahování jen prodejen vybraných uživateli (R3) |
| Globus po hypermarketech (R131): katalog akcí všech 16 hypermarketů souběžně, akce s jinou cenou v části hypermarketů jako samostatná nabídka s prodejnami (ID `vanr-ceny`), PDF budoucích letáků za každé cenové pásmo (Praha a Brno, ostatní); hypermarkety v `stores` zakládá migrace | Jeden hypermarket (Čakovice) pro všechny (R46 → R131); všech 16 PDF letáků (hosting by nestihl) |
| Bez LLM: Kaufland, Tesco, Lidl (kampaně na webu + PDF letáku), Penny (API + parser SVG letáku), Albert (PDF letáku), Globus (REST API webu), Billa (API celého katalogu + PDF budoucích letáků), Hruška (PDF aktuálního letáku a letáku dalšího týdne, R165), Norma (PDF letáků tohoto a příštího týdne, natočené ceny, R166), COOP (PDF celostátního a regionálních letáků Čech, R167), Košík.cz (JSON API e-shopu po odděleních akcí, R179) (R23, R25, R26, R46, R48, R85–R89); dlaždice 1 kg / 1 ks bez ceny za jednotku u Albertu a Penny podle polohy a štítku slevy (R107), u Albertu cena mezi dvěma dlaždicemi té, jejíž soused má vlastní cenu (R142); akce Lidlu z webu převezme řádek dlaždice letáku, který vyšel dřív (R136); balení Lidlu jako štítek nad cenou (R150) | LLM jako hlavní cesta pro letáky (R6 → R23); LLM jen v etapě 6, pokud bude potřeba |
| **E-shopy Košík.cz a Rohlik.cz vypnuté (R191):** zdroje jsou hotové (R179, R180, R190), ale oba e-shopy mají ceník a akce podle oblasti doručení — nepřihlášenému návštěvníkovi bez cookies je přidělí podle IP (server dostával jinou oblast než Praha), u Košíku se oblast nastavit nedá (našeptávač adres je chráněný proti robotům), u Rohlíku pevná oblast neodpovídá každému uživateli. `enabled_by_default` false, zapne je `LETAKY_ENABLED_CHAINS` | Košík.cz a Rohlik.cz jako 11. a 12. obchod (R179, R189) |
| **Rohlík jedna oblast nabídky (R190):** import nastaví relaci pevný sklad (`warehouse_id` 8799, Čechy – Východ) přes `PATCH /services/frontend-service/warehouse/{id}/set` a stahuje s její cookie; Moje obchody u Rohlíku ukážou, pro jakou oblast akce platí (`ChainCatalog::note`, `preferences.chain_notes`) | Sklad podle IP serveru (hosting dostal Čechy – Západ, akce nesouhlasily s tím, co uživatel vidí na webu) |
| **Kvalita dat katalogu po e-shopech (R190):** vyloučená slova dalších 59 produktů proti drogerii, nápojům a mraženým u potravin (omalovánky „Veselá pastelka“ u Taveného sýra — ten teď hledá „kráva“, ledový salát u Ledového čaje, „Rohlíkův nanuk“ u Rohlíků, „Vanilka Bourbon“ u Whisky…); Hamánek ve skupině dětské výživy | — |
| **Skupiny akcí (R50, R189):** krmivo, dětská výživa (HiPP, Babybio, Gerber…, „příkrm“, „od 6. měsíce“) a vůně do domácnosti (Air Wick, Glade, osvěžovače, vonné svíčky) se ukážou jen u hlídání ze stejné skupiny (`OfferGroups`, `letaky.offer_groups`); výjimky skupiny (`except_words`: kosmetika HiPP Babysanft, mýdla); vyloučená slova 21 produktů proti drogerii a domácnosti u potravin (`data-2026-11-24-katalog-vylouceni.sql`) | Jen krmivo (R50); dětská výživa ručně vyloučenými slovy „příkrm hami hipp“ u jednotlivých produktů |
| **Erotické pomůcky se neukládají (R181):** vibrátory, masturbátory, vibrační kroužky a masérky vyřadí import u všech obchodů podle vzoru názvu `letaky.import.excluded_name_pattern`; kondomy, lubrikanty a intimní gely zůstávají | Všechny akce obchodu včetně erotických pomůcek (Košík R179) |
| **Hruška od letáku 46/26 (R183):** odkaz na PDF i s příponou („46_26-web.pdf“), leták dalšího týdne se zkouší bez přípony i s „-web“; výšky písma podle rozvržení letáku (`HruskaLayout`, pozná se podle výšky ceny za jednotku), klubová cena podle běžné ceny u ní, značka zůstává v názvu | Odkaz jen „43_26.pdf“; pevné výšky písma a klubová cena podle větších korun (R165) |
| **Po 429 čekat na kvótu (R184):** `SourceHttp` po odpovědi 429 opakuje až v čase z `Retry-After` nebo z textu odpovědi (Globus: kvóta po minutách) s rezervou 2 s, bez času po 20 s, nejdéle 70 s | Opakování 429 po pevných 2 s jako u chyby serveru |
| **Zmínky v letácích bez ceny** — Lidl, Penny a Albert (R27, R36); vyloučená slova položky jen v okolí hledaného slova, zmínku skryje i akce, která už skončila, ale platila v období letáku (R107) | Vyhledávací API letáků Lidlu (zakázané v robots.txt); zmínky bez vyloučených slov (R27 → R107) |
| Hlídaná položka = slova + varianta + vyloučení (R18); katalog produktů (R24, R28–R31) — kategorie ze stromu Tesca, produkty spravuje admin, přiřazení nabídek se ukládá s ručními opravami; hlídaná položka = produkt z katalogu, nebo vlastní slova | Dva oddělené typy hlídání produkt / kategorie (R9 → R18; tři stavy shody platí dál); vymýšlení vlastních kategorií (→ R28); šablony hlídaných položek v konfiguraci (→ produkty katalogu, R31) |
| Obrázky produktů odkazem na CDN obchodu (R22), u Billy a Penny menší varianta CDN (R108); loga obchodů jako soubory aplikace (R32) | Ukládání obrázků; originály fotek Billy a Penny (→ R108) |
| Katalog 286 produktů ověřených na skutečných akcích (R33, R37, R70, R135, R174) včetně nepotravinového zboží (nářadí, textil, hračky, kuchyň) a sezónních sladkostí, data v `database/seeders/data/catalog-products.php`; admin ho spravuje v tabulce `/katalog`; pravidla mají nejvýš 500 znaků; nepotravinové zboží v oddělení „Domov a zábava“ stromu Tesca (R174), bez kategorie jen oblečení | Startovní sada 4 produktů ze šablon (→ R33, R37); jen potraviny a drogerie (→ R135); nepotravinové zboží bez kategorie v „Ostatní“ (R135 → R174) |
| Název **Slevohlídka**, motto „Rychlý lovec slev“, barvy a motivy z loga (R34, R35): písmo Nunito, cenovky slev, maskot v prázdných stavech, vodoznak loga obchodu v kartách | Pracovní název Agregátor letáků; vzhled v růžové barvě cenovky |
| **Pohyb a mikrointerakce (R182):** tokeny křivek (`--ease-out`, `--ease-spring`, `--ease-in`) a délek (`--duration-medium`, `--duration-exit`, `--duration-pop`); najetí myší jen na zařízení s myší (mixin `hover`), stisk prstem lehce zmenší tlačítko, čip nebo dlaždici (mixin `press`); okna se zavírají animovaně (`data-closing` v `lib/modalDialog.js`); přechod na jinou stránku krátce prolne obsah přes View Transitions (`lib/pageTransition.js`, jen GET bez zachování stavu), hlavička a spodní lišta stojí; lišta načítání v barvě akcentu; „Do seznamu“ a „Hlídat“ po klepnutí poskočí, záložka Seznam poskočí a telefon krátce zavibruje (`lib/feedback.js`); v nákupním seznamu se přeškrtnutí protáhne a odškrtnutá položka plynule přesune; fotky akcí se po načtení prolnou (`v-fade-in`), karty akcí při posunu vyjedou zespodu (`animation-timeline: view()`), rozbalená skupina Mých slev se prolne. Vše vypíná omezený pohyb | Výchozí `ease` u všech přechodů; nadzvednutá karta po klepnutí na telefonu; okna a toasty mizely skokem; stránka se vyměnila naráz s modrou lištou načítání; přidání do seznamu jen změnou textu |
| Hledání ve Všech akcích s našeptávačem; výběr obchodu s logy (R32); čísla stránek a „Načíst další“ s rozsahem v adrese (R43), stejně v tabulce katalogu s hledáním a řazením na serveru | Jen „Předchozí / Další“; katalog filtrovaný a řazený v prohlížeči |
| **Tón (R72):** web i právní texty mluví za provozovatele „my“, vřele s jemným humorem (právní texty věcně, genderově neutrálně); stránka `/kontakt`; v patičce místo sekce Kontakt loga obchodů a čerstvost akcí (R92) | Texty za „Slevohlídku“ ve 3. osobě a právní texty za jednotlivce („já“, „zapsaný“); v patičce „Provozovatel“ a odkaz Kontakt jako mailto |
| **České adresy (R73):** přihlášení `/prihlaseni`, registrace `/registrace`, obnova hesla `/zapomenute-heslo` a `/nove-heslo`, ověření e-mailu `/overeni-emailu`, změna údajů a hesla pod `/ucet` (cesty Fortify v `config/fortify.php` `paths`); staré anglické adresy přesměrovává 301 | Výchozí anglické adresy Fortify (`/login`, `/register`, `/user/password`…) |
| **Centrum upozornění (R74):** `/upozorneni` se zvonkem a počtem nepřečtených v hlavičce; záznam (databázová notifikace Laravelu) vznikne po stažení s novými akcemi každému uživateli, i bez zapnutých upozornění; upozornění v telefonu se skládá ze záznamů a vede na detail, číslo na ikoně aplikace = nepřečtené; odpoledne záznam „Zítra končí…“ s akcemi z nákupního seznamu (11b); akce nejlevnější za 12 týdnů v nadpisu a se štítkem (11c); zprávy od nás od admina — o službě všem (i do telefonu), propagační jen se souhlasem a jen do centra (11d), s odkazy v textu `[slova](/cesta)` a náhledem (R175); 30 dní | Upozornění v telefonu jen s textem a odkazem na Moje slevy, nic se neukládá (R66); číslo na ikoně mazala návštěva Mých slev |
| **Hledání (R71):** živé výsledky bez tlačítka, od začátku slova, podle relevance (název → značka → popis); našeptávač s produkty (počet akcí, cena od, Hlídat), akcemi (obrázek, obchod, cena), posledními a oblíbenými hledáními; oprava překlepu; filtr produktu („Jen slevy“ zrušené, R77); na telefonu přes celou obrazovku. Hlídám: návrhy s počtem akcí a cenou, náhled vlastních slov, „Vrátit“ v toastu | Hledání podřetězce kdekoli (`%slovo%`) a výsledky podle data; našeptávač jen s texty; hledání až po tlačítku |
| Hlavička pro vyhledávače a sdílení ze serveru (meta, canonical, OG, schema.org; akce jako `Offer` bez vnořeného `Product`, R111), `robots.txt` / `sitemap.xml` / `llms.txt` z rout, limity požadavků, `trustProxies` (R45); podmínky a zásady `noindex, follow` a mimo sitemap, kontakt indexovaný (R121); `lastmod` stránky akcí = poslední přibytí nebo stažení akce na ní (`OfferPageChanges`, R122); přednačtená písma a loga s rozměry bez posunu rozvržení, přihlášení a registrace s nadpisem i bez JS (R123); další stránky výpisu `noindex, follow` (R192) | Statický `public/robots.txt` povolující vše; podmínky a zásady ve výsledcích hledání (R121); `lastmod` všech stránek akcí = čas posledního stažení (R122); `itemOffered` typu `Product` v akci (R99 → R111); jen obecný popis v hlavičce; registrace a obnova hesla bez limitu; další stránky výpisu indexované (R192) |
| Úvodní stránka pro nepřihlášené na `/` (co Slevohlídka umí, ukázka akcí, výzva k registraci); Všechny akce veřejné (R44); hledání, živá ukázka hlídání místo kroků a hra „Co je levnější?“ (R90); Všechny akce v tomtéž vzhledu — červený pruh s hledáním a obchody jako logy, oddělení jako dlaždice s počtem, výzva pro nepřihlášené uprostřed výpisu (R141); červený pruh s hledáním a maskotem, lišta obchodů s časem aktualizace, oddíly střídající podklad, vykukující maskot, podklad aplikace #f6f5f3 (R137) | Celá aplikace jen po přihlášení; `/` nepřihlášeného přesměrovalo na přihlášení; čtyři dlaždice s počty a dlaždice „A k tomu navíc“ s miniaturami (R90 → R137) |
| Moje slevy: sbalitelné skupiny s přehledem, akcemi upravit / přestat hlídat a „Rozbalit vše“ (R43), na telefonu a tabletu se hlavička rozbalené skupiny drží nahoře jako lišta na jeden řádek, dokud skupina nekončí (R117), na telefonu nad ní plovoucí ikony Jsem v obchodě, Seřadit, Filtry, karty / řádky a Rozbalit vše (R120); výběr „Jsem v obchodě“ s akcemi jednoho obchodu rozbalenými (R55); vzhled podle úvodní stránky — červený pruh s pozdravem, nákupním seznamem a nejvyšší slevou dne, lišta filtrů v kartě, skupiny jako karty s ikonou oddělení, „Rozbalit vše“ u nadpisu seznamu, Brzy v modrém pruhu (sbaluje se nadpisem se šipkou, „+3 brzy“ a odkaz ve skupině do něj vedou, R140), Zatím bez akce jako dlaždice, karta akce bez fotky se siluetou maskota (R138) | Všechny akce všech položek rozbalené pod sebou; menší pruh při další návštěvě (R102 → R138); Zatím bez akce sbalená (R100 → R138) |
| **Všechny akce a zobrazení (R82):** víc obchodů najednou (`?chain=kaufland,lidl`, přihlášený má předvybrané sledované, `?chain=vse` všechny), štítek „Bez e-shopu“ (`?bez-eshopu=1`); přepínač karty / řádky ve Všech akcích i v Mých slevách (volba společná, „Jsem v obchodě“ má vlastní a začíná v řádcích) | Výběr jen jednoho obchodu; řádky jen v režimu „Jsem v obchodě“ (R62) |
| **Řazení a filtry výpisů (R100):** Všechny akce řadí podle volby (`?razeni=`, výchozí Doporučené, s textem relevance, u produktu cena za jednotku) a přihlášenému uplatní nastavení Mých obchodů — prodejny, karty, e-shop (`ShoppingPreferencesScope`, `?moje-obchody=0` vypne, počet skrytých akcí pod štítky); Moje slevy mají řazení nad skupinami, položky bez akce ve sbalené sekci dole a obchod u nejnižší ceny; štítky Nové, Končí brzy, Sleva od a Zrušit filtry ve Všech akcích, Nové, Končí brzy, Jen jisté shody a dočasně všechny prodejny v Mých slevách (R101); kategorie přes katalog, Moje slevy Podle obchodů, menší úvodní pruh a na telefonu Seřadit / Filtry v oknech zespodu (R102), ve Všech akcích po odjetí lišty plovoucí ikony Hledat, Seřadit, Filtry a karty / řádky pod hlavičkou (R119) | Všechny akce bez hledání od nejdříve platných a bez nastavení Mých obchodů; řazení Mých slev jen v Mém účtu |
| **Neutrální tmavý režim (R83):** červená jen tlačítka a cenovky slev, ceny bílé, odkazy a aktivní položky šedé | Tmavý režim se světle lososovým akcentem, růžovými cenami a odkazy (R35) |
| **Akce, které ještě nezačaly (R76):** v Mých slevách ve sbalené sekci Brzy (v obchodě vůbec), „Vyplatí se počkat“ u výrazně levnější budoucí akce, štítek s datem začátku, filtr „Brzy začnou“, v nákupním seznamu za platnými; upozornění hned po zveřejnění s datem začátku a ráno „Od dneška platí…“ | Budoucí akce mezi platnými bez rozlišení |
| Nový účet sleduje všechny obchody (R55) a po registraci jde do průvodce prvním nastavením `/vitejte` (R153) | Po registraci prázdné Moje slevy s výzvou vybrat obchody; od R55 do R153 rovnou do Hlídám |
| **Aplikace v telefonu** (R66): manifest se zkratkami a maskovatelnou ikonou, úvodní obrazovky iPhonu, spodní lišta záložek, výzva k přidání na plochu (bílá karta s výhodami a ilustrací telefonu na hlavních stránkách přihlášeného, po „Teď ne“ se vrací za 3, 7, 14 a pak 30 dní, R139); service worker — Moje slevy, nákupní seznam a Hlídám fungují offline, odškrtávání bez signálu; **upozornění v telefonu** (web push) z cronu souhrnů; nová verze po nasazení se načte sama nebo lištou „Načíst“ (R78); v aplikaci z plochy stažení stránky dolů načte data znovu (R112); odkaz z jiné aplikace otevře spuštěnou aplikaci na své adrese (R132) | Jen manifest bez service workeru (R55 bod 5); navigace přihlášeného pod hamburgerem na telefonu; jen e-mailová upozornění |
| Účet v menu pod avatarem (vlastní obrázek nebo iniciály), přihlášená zařízení s odhlášením ostatních, zrušení účtu (R40); admin má v menu i katalog a zprávy uživatelům (R75); řazení a minimální sleva v Mých slevách jako předvolba účtu (R41); e-mailový souhrn nových akcí denně / týdně (R42) | Položka „Účet“ v hlavní navigaci, přepínač vzhledu a odhlášení přímo v hlavičce |
| **Přihlášení přes Google, Seznam (R98) a Facebook (R96):** tlačítka nad přihlášením a registrací (Seznam v jednobarevné variantě manuálu jako ostatní, text „Přihlásit přes Seznam“ předepsaný, R124), nový účet dokončí registraci se souhlasy a nemá heslo; k existujícímu účtu se sám připojí jen e-mail ověřený Googlem (Seznam a Facebook ne); v Mém účtu propojit / odpojit, účet bez hesla potvrzuje citlivé změny přihlášením u poskytovatele | Přihlášení jen e-mailem a heslem; Instagram (Meta ho pro běžné uživatele zrušila) a Apple (placený program) zatím ne |
| Hlídám: jedno pole s našeptávačem katalogu a volbou vlastních slov, dlaždice položek s počtem akcí a nejnižší cenou (R39); katalog k procházení jako v e-shopu — dlaždice oddělení s ikonou, po klepnutí pododdělení s produkty (R47) | Seznam katalogu a formulář vlastních slov stále rozbalené vedle seznamu položek (R31 → R39); sbalený seznam všech produktů s čipy oddělení (R39 → R47) |
| Potvrzení po uložení jako toast dole uprostřed obrazovky (kód stavu v `session('status')` → `ui.toast.messages`); nevratné akce potvrzuje vlastní okno (`<dialog>`); Moje obchody jako karty s přepínači; oslovení v 5. pádě („Ahoj, Romane!“) (R47) | Zpráva o uložení v obsahu stránky jen na Účtu a v Mých obchodech, jinde nic; `window.confirm`; Moje obchody se zaškrtávátky a červeným rámečkem u každého obchodu |
| Globus z REST API webu: všechny hypermarkety (R131), jen akce VKA0, bez oblečení a obuvi, cena s aplikací Můj Globus (R46) | Globus jen jako budoucí průzkum; Makro bez zdroje (ochrana proti robotům) |
| Billa z API celého katalogu (kvůli akcím jen s BILLA Klubem), platnost = akční týden středa–úterý, který obsahuje dnešek (R48); letáky, které ještě nezačaly, z PDF spárované s katalogem — akce celého týdne pod kódem produktu, jiná platnost pod předběžným ID (R89) | Jen filtr `inPromotion` (bez akcí s Klubem) |
| Krmivo pro zvířata se ukáže jen u hlídání o zvířatech (R50; od R189 jedna ze skupin akcí vedle dětské výživy a vůní do domácnosti) — pozná ho kategorie obchodu nebo slova a značky v textu, platí pro hlídané položky i katalog | Vylučovat krmivo vyjmenovanými slovy u každého produktu zvlášť (Friskies, Cesar… chyběly) |
| Příprava na zveřejnění (R51): podmínky užití a zásady zpracování osobních údajů (`resources/legal`), patička webu s provozovatelem (e-maily jen s mottem, R81), povinný souhlas s podmínkami a dobrovolný souhlas s obchodními sděleními při registraci, **ověření e-mailu** (souhrn jen na ověřenou adresu), odhlášení z e-mailů jedním klepnutím, české chybové stránky; lišta souhlasu s cookies a Google Analytics až po souhlasu (R52) | Ověření e-mailu vypnuté (R13 → R51); souhrn na neověřenou adresu; odhlášení jen po přihlášení; anglické chybové stránky Laravelu; provozovatel v patičce e-mailů (R51 → R81) |
| Odkaz akce Kauflandu vede na kategorii s otevřeným detailem akce (`kloffer-articleID` = `klNr`, R109) | Odkaz na celý přehled nabídky; textový fragment na dlaždici (→ R109) |
| Odkaz akce na stránku letáku má text „Do letáku“, ostatní „Do obchodu“ — podle adresy odkazu (`letaky.offers.leaflet_link_prefixes`, R110) | Vždy „Do obchodu“; přímé vložení do košíku Tesca (vyžaduje přihlášení u Tesca, R110) |
| Produkce Websupport, cron URL, SQL skripty migrací, bez fronty (R20); balíček v `deploy/` pro `slevohlidka.cz` (R93), cron po obchodech, `/health/imports` pro UptimeRobot (R38); `/health/tasks` hlídá seznamy prodejen, každý kanál upozornění, úklid a kategorie (`task_heartbeats`, R115) | GitHub CI (R14 — zatím ne); jedna cron URL pro všechny obchody (O8) |
| Import s pojistkami (R54): nula akcí je chyba i se stránkami letáku (kromě Alberta), chybí-li víc než 40 % neskončených akcí, žádná se neoznačí jako stažená (stav `partial`); Billa prodlužuje pokračující akce se stejnou cenou; souhrny po dávkách 100 uživatelů, cron každou hodinu 6:30–22:30 s okamžitým upozorněním (R58) | Stažení všeho, co v novém stažení chybí (R16 bez pojistky); každý týden nový řádek akce Billy; souhrny všem v jednom požadavku jednou denně |
| Jedno stažení obchodu najednou (zámek v cache, R57); User-Agent `Slevohlidka/1.0 (+slevohlidka.cz)` bez schématu (R65, R80) | Souběžná stažení bez zámku; UA s `https://…` (R53 bod 6) |
| Upozornění a souhrny berou akce do **horizontu úplných akcí** (před začátkem běžícího stažení) a cron je zpracovává po dávkách s **časovým rozpočtem** sdíleným mezi kroky; uživatel s opakovanou chybou se po 3 pokusech přeskočí (R106). Seznam prodejen akce až po otevření okna, „Načíst další“ jen s novou stránkou (R106) | Hranice nových akcí = čas cronu (akce stažení běžícího během cronu se neohlásily); pevné dávky bez časového limitu; seznam prodejen u každé akce; „Načíst další“ s celým načteným rozsahem |
| Upozornění e-mailem hned (nejvýš jednou za hodinu), denně nebo týdně (R58); u akce srovnání s dřívějšími akcemi stejné položky za 12 týdnů (R59) | Jen souhrn denně / týdně |
| „Hlídat“ přímo z karty ve Všech akcích, nepřihlášený přes registraci (R60); Hlídat a Do seznamu na kartě s plným jemným pozadím (`button--soft`), logo obchodu na kartě klepnutím ukáže název (R118); nákupní seznam po obchodech s odškrtáváním (R61); „Jsem v obchodě“ jako kompaktní řádky (R62) | Hlídání jen ze stránky Hlídám; akce v obchodě jen jako velké karty |
| Registrace a přihlášení s panelem skutečných akcí, heslo při registraci jen jednou s tlačítkem Ukázat (R56); Můj účet jako sekce pod sebou s navigací (R63), na telefonu a tabletu jako lišta přilepená pod hlavičkou, která se posouvá do stran k aktivní sekci — stejně kapitoly podmínek a zásad (R116); nastavení v Účtu i v Mých obchodech se ukládá hned po změně (R63, R64) | Panel s maskotem a obecnými větami; „Heslo znovu“ při registraci; mřížka karet účtu se šesti tlačítky Uložit; lišta Uložit v Mých obchodech |
| Revize před spuštěním (R67–R69): adresy vždy z `APP_URL` (`URL::forceRootUrl`), `/public/…` a lomítko na konci přesměrují (THE_REQUEST), proxy bez `X-Forwarded-Prefix`; po změně nebo obnově hesla odhlášení ostatních zařízení; hodinový limit formulářů s e-mailem; upozornění v telefonu jen ověřenému účtu a zrušení odběru při odhlášení; titulky ze serveru i ve Vue, Albert `noindex`, loga na úvodní stránce jako odkazy, `security.txt`; GA dostává adresy bez tokenů; odvolání souhlasu nechá doklad o udělení; úklid prošlé cache; odhlášení jen tohoto zařízení, „Zapamatovat si mě“ po registraci vždy a při přihlášení předvyplněné (R151) | Canonical a odkazy v e-mailech z adresy požadavku; odhlášení Fortify `logout()` měnilo token zapamatování všem zařízením (R151); měření stránek GA podle historie prohlížeče; odvolání souhlasu mazalo čas udělení |
| **Audit technického dluhu (R113):** data z letáků přes Nový rok (`LeafletDates`); cron upozornění jen jednou najednou (zámek, `RunNotificationChannels`); zrušení účtu smaže i centrum upozornění (`DeleteAccount`); sleva jen jedním výpočtem (`Offer::effectiveDiscountPercent` / `discountSql`, Vue ji dostává hotovou), cena pro uživatele v `UserPricing`; začátky slov hledání jako párování (`WordStart::SEPARATORS`); jednotky dlaždic PDF ve `Pdf\TileUnits`; registr veřejných stránek `PublicPages`; náhled Hlídám hledá v historii jen za rok; `offers.raw` se po 60 dnech od konce akce vyprázdní; indexy pro rostoucí historii; zavřená prodejna Kauflandu zmizí z výběru uživatelů; leták Penny na příští týden se nezahodí kvůli dnešní akci v API; zmizelá stránka letáku se smaže; cron URL: chybný parametr 422, souběh 409 (zámky i pro prodejny a kategorie). Úklid (R114): import rozdělený na řízení, zápis a navázání řádků, sdílené pomocníky PDF, PDF na disk, opakování jen 5xx; ve frontendu sdílené `latestRequest`, `debounce`, `listbox`, `modalDialog`, `scrollSpy`, `pwaInstall` / `pwaUpdates`, SCSS po komponentách, ESLint | Rok začátku letáku = rok konce (Penny, Albert, Lidl s patičkou) a prosincový začátek zahozený (Billa, Globus); souběžné spuštění cronu bez zámku; řazení relevance a ukázka slev podle surového `discount_percent`; seznam veřejných stránek na šesti místech; `raw` navždy |
| **„Tohle ne“ a hlášení chyb (R125):** v Mých slevách skrýt akci u hlídané položky, nebo klepnutím na slovo z názvu i podobné akce (vyloučené slovo, u položky z katalogu navíc k pravidlům produktu); přehled skrytého s vrácením u položky; skryté akce nejsou ani v souhrnech a upozorněních. Přihlášený nahlásí chybu v akci (tři tečky na kartě a řádku kdekoli); admin na `/hlaseni` vidí hlášení a co lidé skrývají u produktů katalogu | Jediná možnost bylo přestat hlídat celou položku; položka z katalogu bez vlastních vyloučených slov; chyby v akcích nebylo jak nahlásit |
| **Upozornění adminům (R126):** hlášení chyb v akcích a výpadky stahování a úloh cronu (stejné kontroly jako `/health/imports` a `/health/tasks`) jako záznamy v centru upozornění admina, hned i do telefonu; výpadkem je od 8:00 i obchod bez jediné dnes platné akce (R200); výpadek jen při změně a jednou „Všechno zase běží“ | Hlášení jen v menu pod avatarem; výpadky jen přes UptimeRobot |
| **Množství v nákupním seznamu (R133):** počet kusů nebo balení 1–99, štítek „2×“, −/+ po klepnutí na název, „2x mléko“ v poli „Co koupit“, cena za celé množství; bez jednotek a bez součtu za obchod | Množství jen v názvu vlastní položky |
| **Vlastní události v Google Analytics (R134):** `sign_up` (způsob registrace), `add_watch_item`, `add_to_shopping_list` (druh a obchod), `onboarding_complete` (dokončený průvodce, nebo zavřená karta, R153) ze serveru po uložení přes flash a sdílený prop `analyticsEvents`, `share`, `offer_detail` (otevřený detail akce s obchodem, R159) `watch_intent` (klepnutí nepřihlášeného na „Hlídat“ s místem tlačítka, R192) a `shopping_trip_plan` (změněný výběr v Kam na nákup, R204) z prohlížeče; odkazy ze souhrnu a upozornění v telefonu s UTM (`CampaignUrl`, R192); jen se souhlasem, bez názvů položek a hledaných slov; klíčové události a vlastní dimenze se nastavují v GA ručně | Jen zobrazení stránek (klíčové události 0); návrat ze souhrnu a upozornění jako přímá návštěva (R192) |
| **Nákupní seznam (R130):** vlastní položky bez akce (pole „Co koupit“ s našeptávačem akcí, obchod nepovinný, skupina „Kdekoli“), sdílení odkazem `/seznam/s/{token}` — partner bez účtu vidí a odškrtává, odkaz jde zrušit; „Smazat skončené akce“; sdílení akce z karty (text a odkaz k obchodu) | Seznam jen z akcí, sdílení jen jako text; skončené akce mazat po jedné |
| **Kvalita dat (R129):** statistika letáku za každé stažení (`leaflet_stats`: akce, u PDF/SVG nalezené a ověřené ceny), přehled `/kvalita-dat` pro admina s grafy vývoje, propad akcí nebo ověřených cen hlásí adminům centrum upozornění jako výpadek; historie 90 dní; akce letáku, které převzal web Lidlu nebo API Billy, se k letáku počítají (`covered_offers`, R136, R177); počet akcí je z dávek zdroje, akce ve více kampaních se počítá každé, kampaň Lidlu má ID s datem začátku (R150); katalogy (`special_leaflet_pattern`) porovnávají ověřené ceny jen se sebou a v poslední den platnosti letáku se propad akcí nehlásí (R176), akce, které od porovnávaných stažení normálně skončily, se k dnešnímu počtu přičtou (R178); nahoře podezřelé ceny — akce s cenou za jednotku výrazně mimo ostatní akce produktu (`PriceOutliers`, R196), bez upozornění; balení multipacků a zboží na váhu se opravuje podle názvu, hmotnosti a ceny za kilogram od obchodu, a když správné balení zjistit nejde, cena za jednotku se neukáže (R197) | Ruční měření parserů skripty mimo git, propad poznaný až podle chybějících akcí |
| **Historie cen produktu (R198, R199, R201):** karta „Vývoj cen“ na stránce produktu — nejníž za 12 týdnů napříč obchody, obvyklá cena v akci, nejnižší cena po týdnech a jak často má produkt v akci který obchod; i v obsahu pro roboty. Přihlášený ji vidí ze všech obchodů, i když mu výpis omezují sledované; skončené akce v méně než 4 prodejnách nebo pod 40 % obvyklé akční ceny stejného zboží v obchodě se nepočítají. Skončené akce přiřazuje k produktům se změněnými pravidly znovu denní úklid | Historie jen u jedné položky jednoho obchodu v okně s detailem akce (R163); skončené akce si nechávaly přiřazení podle starých pravidel (R30) |
| **Hlídání na e-mail bez hesla (R202):** „Hlídat“ u produktu katalogu otevře nepřihlášenému okno s e-mailem a četností (týdně, nebo denně), potvrzuje se tlačítkem z odkazu v e-mailu, správa a zrušení odkazem v každém e-mailu; účet jen na e-mail (`users.is_email_only`) jde dokončit na plný; vyčerpaný společný limit e-mailů hlásí adminům (R203) | Nepřihlášený mohl hlídat jen po registraci (R60) — dnes jen u akce bez produktu katalogu |
| **Kam na nákup (R204):** veřejná stránka `/kam-na-nakup` — z vybraných položek (katalog, u přihlášeného i hlídané s vlastními slovy) řekne hlavní obchod a nejvýš jednu další zastávku, když přidá položku v akci nebo ušetří aspoň 20 Kč; srovnává cenu za jednotku dnešních akcí (bez známého balení nesrovnává, R205), cenu celého nákupu neukazuje; obchody i výrobky jde vyměnit, výběr je v adrese, přihlášený nákup uloží do nákupního seznamu | — |
| **Pole hledání (R147):** jedna komponenta `SearchField` (pilulka s ikonou a tlačítkem) ve Všech akcích, na úvodní stránce, v Hlídám (Hlídat) i v nákupním seznamu (Přidat) | Pilulka jen na červeném pruhu, v Hlídám a seznamu hranaté pole bez tlačítka |
| **Sdílení (R130, R146):** systémové okno sdílení jen na dotykovém zařízení, na počítači zkopírování do schránky; nákupní seznam má kartu „Sdílet seznam“ (odkaz, text) a přepínač „Nezhasínat displej“ | Systémové sdílení všude, kde ho prohlížeč má (Windows text zkopírovat neumí); šedá tlačítka nad seznamem |
| **Filtry Mých slev (R101, R145):** Nové, Končí brzy, Nejlevněji za poslední týdny, Jen jisté shody, Sleva od X % (nad hranicí z účtu), Bez e-shopu (jen když jsou akce z e-shopu), Jen moje prodejny | Jen Nové, Končí brzy a Jen jisté shody |
| **Hlavičky stránek (R144):** každá stránka s nadpisem začíná kompaktním červeným pruhem (`.page-hero`, oblý konec, štítky s počty, maskot), karta za pruhem vede přes oblý konec, hlavička aplikace bez červené linky; zapnuté filtry na telefonu v kartě filtrů jako posuvný řádek malých štítků se „Zrušit vše“; spodní lišta reaguje na puštění prstu | Hlavička s červenou linkou a nadpis na šedém podkladu; zapnuté filtry jako obrysové štítky pod kartou |
| **Nejlepší slevy týdne (R128):** veřejná stránka `/tyden/2026-41` (ISO týden po–ne, `/tyden` = aktuální) — žebříček nejvyšších slev napříč obchody a nejlepší slevy každého obchodu, archiv týdnů od prvního stažení počítaný z akcí; každý týden indexovaný, v sitemapě, `llms.txt` a obsahu bez JS; vzhled jako Všechny akce — červený pruh s přepínačem týdnů a stupni vítězů, zkratky na obchody, žebříček s pořadím, obchody jako řady menších dlaždic na růžovém pruhu, archiv jako dlaždice (R143) | Snímek výběru v tabulce; akční týden st–út |
| **Návrhy, co hlídat (R148):** co si uživatel opakovaně dává do nákupního seznamu (vlastní položka podle názvu, akce podle produktu katalogu; server, `watch_suggestions`) a co opakovaně hledá (jen v prohlížeči) se od 2 zásahů za 60 dní nabídne v kartě „Nechcete tohle hlídat?“ v Hlídám a v seznamu; „Ne, díky“ a začátek hlídání návrh zavřou natrvalo | Hlídání jen formulářem Hlídám a „Hlídat“ z karty |
| **Odběr přes RSS (R149):** kanál `/akce/lidl/rss` a `/akce/pivo/rss` s 50 nejnovějšími akcemi obchodu nebo produktu, `Last-Modified` a 304, `noindex`; odkaz v hlavičce stránky a „Odebírat přes RSS“ ve výpisu | — |
| **Kdy naposledy v akci (R152):** dlaždice hlídané položky v Hlídám bez akce napíše pod „Teď v akci není“ „Naposledy v akci do 12. 10. — Lidl za 34,90 Kč“ — poslední skončená nebo obchodem stažená akce z kteréhokoli obchodu za okno historie (`WatchHistory::lastSeenForItem`, jako náhled R104), bez akcí skrytých „Tohle ne“ a vyřazených z produktu katalogu; bez historie řádek chybí | — |
| **Průvodce prvním nastavením (R153):** nový účet jde po registraci na `/vitejte` — 1. co kupuje (32 produktů běžného nákupu po odděleních z `letaky.onboarding.products` jako dlaždice s počtem akcí a cenou od, hledání `WatchAdd` s vlastními slovy), 2. obchody, 3. věrnostní karty (kolik akcí jen pro členy bez karty neuvidí), 4. souhrn e-mailem, upozornění v telefonu a přidání na plochu; dole přilepená lišta s počítadlem akcí, Zpět a Pokračovat, pak Hotovo. Volby se ukládají hned bez toastu, hlavička bez navigace a spodní lišty (`AppLayout focus`). Kdo průvodce přeskočí, má na Mých slevách kartu „Dokončete nastavení“ se stavem podle skutečného nastavení účtu, dokud průvodce nedokončí nebo kartu nezavře (`users.onboarded_at`, dosavadní účty vyplněné). Výběr z ukázky na úvodní stránce jde do registrace (`?hlidat=1,2,3`) a průvodce ho má vybraný. Kdo nic nehlídá, má v prázdném stavu Hlídám (a Mých slev po zavření karty) „Pomozte mi s nastavením“ zpět do průvodce | Po registraci rovnou Hlídám s prázdným stavem |
| **Chyby aplikace adminům (R154):** každá výjimka z logu jde přes `ErrorAlerts` adminům do centra upozornění a hned do telefonu (`system_alert`) se zprávou, místem v kódu a požadavkem bez parametrů; stejná chyba jednou za den, nejvýš 5 za hodinu, jen na produkci (`LETAKY_ERROR_ALERTS`) | Chyby, které nezpůsobily výpadek z `/health/*`, byly jen v logu na hostingu (čtení přes FTP) |
| **Vypínač obchodu (R155, R180):** `LETAKY_DISABLED_CHAINS=tesco` v `.env` — obchod se nestahuje (cron URL odpoví 200) a jeho uložené akce zmizí ze všech výpisů, upozornění, sitemapy i archivu týdnů (`Offer::active`, `fromEnabledChains`), stránka obchodu je 404; data a sledování obchodu zůstávají a po zapnutí se vrátí. **Zapnutí (R180):** obchod vypnutý ve výchozím stavu (`sources.<obchod>.enabled_by_default` false — např. nový obchod do písemného souhlasu, jako do R189 Rohlík) zapne `LETAKY_ENABLED_CHAINS`; vypnutí má přednost | Vyhovět výzvě obchodu (O6) šlo jen úpravou kódu a nasazením; zvláštní přepínač jen pro jeden obchod |
| **Pasti projektu v `docs/PASTI.md` (R156)** po oblastech se stálými čísly bodů; CLAUDE.md má jen jádro a rozcestník | 52 bodů *Nejčastější zdroje chyb* přímo v CLAUDE.md |
| **Admin se v GA a Clarity neměří (R157)** (`cookieConsent.measure`); IndexNow ohlašuje nejdřív Seznamu, při odmítnutí api.indexnow.org (R178), vyhledávač po 429 stojí 24 h, každá adresa nejvýš jednou denně a důvod 429 v logu (R176); `/apple-touch-icon.png` z kořene webu; nadpis jedné nové akce „V akci: :name“ | Admin se měřil jako ostatní; IndexNow po 429 zkoušel znovu při každém stažení; nadpis „:name je v akci“ |
| **Stránka produktu (R158, R195):** v červeném pruhu nejvýhodnější dnes platná akce, počet akcí a žluté „Hlídat“ (registrace s předvyplněným produktem); titulek a popis pro vyhledávače s cenou nejvýhodnější akce za kilo, litr nebo kus, počtem akcí a dalšími obchody (`ProductOfferSummary`) | Obecný popis výpisu (na telefonu skrytý) a titulek „… v akci — kde je nejlevněji“, výzva k registraci až po šesti akcích |
| **Detail akce (R159):** klepnutí na fotku nebo název akce (karta, řádek, detail upozornění) otevře okno s velkou fotkou, cenami, platností, odkazem do obchodu a akcemi (Do seznamu, Hlídat, sdílet, Tohle ne); štítek „N hlídaných položek“ v Mých slevách vede do Hlídám | Fotka a název akce byly jen text; štítek hlídaných položek nic nedělal |
| **Přihlášení přes Facebook vypnuté (R160)** — Meta dvakrát zamítla ověření aplikace; bez klíčů `FACEBOOK_*` v `.env` se tlačítko nenabízí, kód zůstává. Název dlaždice v Hlídám vede na akce položky v Mých slevách | Přihlášení přes Google, Seznam a Facebook (R96, R98); název dlaždice jen text |
| **Kaufland XTRA (R161):** karta Kauflandu se v textech jmenuje „Kaufland XTRA“; kompaktní řádek akce ukazuje vedle ceny, kterou uživatel zaplatí, i druhou (s kartou nebo bez ní) a cenu za jednotku k zaplacené ceně | „Kaufland Card“; řádek jen s cenou uživatele, cena za jednotku vždy z ceny bez karty |
| **Cena s kartou jako hlavní (R162):** kdo kartu má, vidí v Mých slevách a centru upozornění na kartě, v řádku i v detailu akce jako hlavní cenu tu s kartou, pod ní „bez karty …“; sleva a cena za jednotku k ceně s kartou (`Offer::loyaltyDiscountPercent`, dolů jako obchod) | Na kartě hlavní cena bez karty i pro držitele karty |
| **Všechny akce podle karet a graf cen (R163):** přihlášený vidí ve Všech akcích cenu, kterou zaplatí (`userPrice`); okno s detailem akce má graf cen v akcích stejné položky za 12 týdnů (`PriceHistory::timeline`, `/akce/{offer}/historie`) a „Tohle ne“ / hlášení chyby přes tři tečky | Ve Všech akcích cena bez karty i pro držitele karty; v okně jen štítek „Je to opravdu sleva?“ |
| **Prodejna ve Všech akcích (R164):** okno Filtry má typ prodejny (`?typ-prodejny`) a vybrané prodejny Kauflandu a Globusu (`?prodejny`); nepřihlášenému zapamatované v prohlížeči, přihlášenému předvyplněné z Mých obchodů a změna platí jen pro výpis | Typ prodejny a prodejny jen v Mých obchodech přihlášeného |
| **Výběr prodejen (R168):** jedno pole se seznamem (combobox) v Mých obchodech i ve Filtrech — klepnutí ukáže všechny prodejny podle abecedy, psaní filtruje, víc prodejen se zaškrtává; u COOP prodejny bez sledovaného letáku s poznámkou, ve Všech akcích se prodejny načtou až s oknem Filtry (R169) | Hledací pole s nabídkou jen nalezených prodejen (R49); družstva COOP v dlouhé nápovědě (R167) |
| **Přečtení v centru upozornění (R127):** záznam je přečtený až po otevření, nad seznamem „Označit vše jako přečtené“; zvonek s nepřečtenými po načtení stránky dvakrát zacinká | Otevření seznamu označilo všechny záznamy jako přečtené (R74) |
| **Revize 25. 10. 2026 (R170):** propojit účet u poskytovatele jen s ověřeným e-mailem, převzetí účtu a obnova hesla smažou cizí propojení; obnova hesla neprozradí existenci účtu; Clarity zakrývá texty; stahování jen z veřejných https adres; upozornění „hned“ s rezervou intervalu; prodejny se nesmažou při podezřele velkém úbytku a Kaufland jako COOP potřebuje čerstvé seznamy u 90 % prodejen, `/health/tasks` měří jejich podíl; historie cen akcí z letáku podle názvu a balení; „Do seznamu“ a odškrtnutí posílají chtěný stav asynchronně, akce stažená obchodem je v seznamu označená; okna akce a styly jednotlivých stránek se načtou až s nimi | Propojení poskytovatele s neověřeným účtem (zůstalo i po převzetí); chyba u pole při obnově hesla neexistujícího účtu; nejnovější seznam prodejny jako zdraví seznamů; „Do seznamu“ jako přepínač |
| **Bezpečnostní revize 16. 11. 2026 (R185):** odhlášení ostatních zařízení a změna hesla nechají upozornění v telefonu jen aktuálnímu zařízení, obnova hesla a převzetí účtu přes Google zruší všechna; převzetí neověřeného účtu zruší i odkaz zakladatele na sdílený seznam; hlášení chyby upozorní adminy jen jako nové nebo znovu otevřené; host požadavku jen doména z `APP_URL` (`trustHosts`); potvrzení hesla Fortify s přísným limitem; přihlášení bez ID uživatele odmítnuto | Upozornění zůstávala odhlášeným zařízením i po převzetí účtu; každé opakované hlášení upozornilo všechny adminy; libovolný host z `X-Forwarded-Host` |
| **Šifrovaná historie a ochrana stahování (R186):** data stránek v historii prohlížeče šifrovaná, odhlášení a vypršelé přihlášení zahodí klíč, service worker smaže offline stránky po přesměrování na přihlášení; stahování odmítne jméno vedoucí na neveřejnou adresu (i zkrácený zápis IP), soubor nad 100 MB přeruší | Zpět po odhlášení ukázalo data účtu; kontrola adres jen podle zápisu; stahování bez limitu velikosti |
| **Hledání bez výsledků (R171):** co lidé ve Všech akcích a v Hlídám hledali a nic nenašli — souhrnně bez vazby na uživatele, jeden člověk jednou za den; v katalogu karta „Co lidé hledají a nenašli“ (od 2 hledání, 90 dní, začátky slova sloučené) s „Vytvořit produkt“ a „Skrýt“ | Katalog rozšiřovaný jen podle nepřiřazených akcí |
| **Stránky prodejen (R172):** `/akce/kaufland/trutnov`, `/akce/globus/brno` — akce, které v prodejně platí, s vlastním titulkem, canonical a v sitemap.xml; stránka obchodu na prodejny odkazuje, `?prodejny=` s jednou prodejnou přesměruje (i z okna Filtry); na širokém displeji štítek „Prodejna ▾“ a v pruhu „Změnit prodejnu“ otevřou okno Filtry na oddílu Prodejna; jen obchody se `store_pages` (Kaufland, Globus, ne COOP) | Prodejna jen jako filtr ve Všech akcích (`?prodejny=`, noindex) |

---

## 1. Rozsah a cíl

### Co systém dělá
- Jednou až dvakrát denně stáhne aktuální akční nabídku z obchodů **Kaufland, Tesco, Albert, Lidl, Penny, Globus, Billa, Hruška, Norma a COOP**, včetně příštího týdne, pokud už je zveřejněný.
- Nabídky převede do jednotného tvaru: obchod, název, balení, cena, původní cena, cena s kartou nebo aplikací, cena za jednotku, platnost od–do a typ akce ([R7](ROZHODNUTI.md), [R8](ROZHODNUTI.md)).
- Uživatel si založí účet, vybere **obchody** (u Tesca typ prodejny, akce jen z e-shopu) a věrnostní programy, které používá ([R19](ROZHODNUTI.md), [R21](ROZHODNUTI.md)).
- Uživatel zadá **hlídané položky**, buď konkrétní produkt, nebo kategorii bez ohledu na značku ([R18](ROZHODNUTI.md)).
- Zobrazí **seznam aktuálních slev** k hlídaným položkám ve sledovaných obchodech, porovnatelný podle ceny za jednotku.
- Akce, které obchod zveřejnil dopředu, ukáže zvlášť jako **„brzy“** — poradí, kdy se vyplatí počkat, a ráno v den začátku připomene ([R76](ROZHODNUTI.md)).
- Ukáže i **zmínky v letácích bez ceny** — položka je na stránce letáku, ale cenu z něj neumíme přečíst ([R27](ROZHODNUTI.md)).
- Nabídky archivuje, takže zůstává historie cen i po zmizení letáku ([R10](ROZHODNUTI.md)); u akce ukáže srovnání s dřívějšími akcemi stejné položky ([R59](ROZHODNUTI.md)).
- Pošle e-mailem nové akce na hlídané položky — hned po stažení, denně, nebo týdně ([R42](ROZHODNUTI.md), [R58](ROZHODNUTI.md)) — a upozorní na ně v telefonu ([R66](ROZHODNUTI.md)).
- Jde přidat na plochu telefonu jako aplikace; Moje slevy a nákupní seznam fungují i bez signálu ([R66](ROZHODNUTI.md)).
- V **centru upozornění** pod zvonkem v hlavičce ukáže, na co za posledních 30 dní upozornil, i když upozornění v telefonu ani e-mailem zapnutá nejsou ([R74](ROZHODNUTI.md)).
- Akce jde dát do **nákupního seznamu** po obchodech a v obchodě je odškrtávat ([R61](ROZHODNUTI.md)).

### Co systém nedělá
- Nebere data z agregátorů (kupi.cz, akcniceny.cz), jen přímo od obchodů ([R1](ROZHODNUTI.md)).
- Nepřebírá letáky ani fotky produktů. Ukládá fakta a odkaz na zdroj ([R5](ROZHODNUTI.md)).
- Neřeší nákupní košík ani objednávky — nákupní seznam je jen pro uživatele.

### Typické scénáře (z průzkumu)

| Scénář | Typ hledání | Na co dát pozor |
|---|---|---|
| Coca-Cola Zero | konkrétní produkt | Kaufland a Albert mají jen „Coca-Cola různé druhy“ → stav **možná** ([R9](ROZHODNUTI.md)); Tesco má „Super cenu“, která není slevou ([R8](ROZHODNUTI.md)) |
| vejce | kategorie | vyřadit vaječné těstoviny, ruské vejce, „Přidej vejce“; porovnávat cenu za kus (10 / 20 / 30 ks) |
| polotučné mléko | kategorie | vyřadit kefírové a kokosové mléko a mléčnou čokoládu; trvanlivé i čerstvé; časté víkendové akce jen s kartou |

---

## 2. Obchody a zdroje dat

Podrobnosti ke každému obchodu (URL, struktura odpovědí, pole, pasti) jsou
v [ZDROJE_DAT.md](ZDROJE_DAT.md). Přehled:

| Obchod | Hlavní zdroj | Doplněk | Pokrytí letáku strukturovanými daty | Náročnost |
|---|---|---|---|---|
| **Kaufland** | JSON v HTML `prodejny.kaufland.cz/nabidka/prehled.html` (`window.SSR`) | API letáků Schwarz (PDF s textem) | 100 % | nízká |
| **Tesco** | GraphQL e-shopu `xapi.tesco.com` (akce a Clubcard) | GraphQL letáků (seznam produktů v letáku bez cen) | ~100 % | nízká až střední |
| **Lidl** | JSON v HTML kampaňových stránek `lidl.cz/c/…` (`data-grid-data`), ~140 potravin týdně + PDF letáku přes `pdftotext` (R86), ~90 akcí navíc z každého potravinového letáku — hotovo | LLM pro neověřené dlaždice letáku | web ~1/3, s letákem ~60 % cen letáku | střední |
| **Penny** | JSON API `penny.cz/api/product-discovery` + parser vektorové vrstvy letáku (R26, R85) — hotovo, ~500 akcí týdně | LLM pro neověřené dlaždice letáku | API 33 položek, s letákem ~85 % cen letáku | střední až vysoká |
| **Albert** | GraphQL `getLeaflets` + Publitas `data.json` → **PDF letáku přes `pdftotext`** (R87), ~400 akcí v hypermarketu a ~300 v supermarketu týdně; text stránek pro zmínky (R36), PDF z Ghostscriptu s menším písmem s měřítkem výšek 0,85 (R194) — hotovo | LLM pro neověřené dlaždice letáku | ~70 % cen letáku | střední |
| **Globus** | REST API webu `globus.cz/api/v1/gsoa/actionOffers` — katalog akcí všech hypermarketů s cenou, platností a cenou Můj Globus, popis z položek letáku (R46, R131) — hotovo, ~650 akcí bez oblečení; API má jen akce, které už platí, **budoucí leták z PDF přes `pdftotext`** (R88), ~140 akcí na příští týden | LLM pro neověřené dlaždice letáku | platné ~100 %, budoucí ~55 % cen letáku | nízká až střední |
| **Billa** | JSON API `billa.cz/api/product-discovery` s celým katalogem (R48) — hotovo, ~3 400 akcí včetně ~370 jen s BILLA Klubem; letáky, které ještě nezačaly, z **PDF přes `pdftotext`** spárované s katalogem podle běžné ceny (R89), ~190 akcí na příští týden | LLM pro neověřené dlaždice letáku | API nemá platnost akcí — akční týden st–út; budoucí ~50 % ověřených dlaždic letáku | nízká až střední |
| **Hruška** | jen **PDF letáku přes `pdftotext`** z odkazu na úvodní stránce `mojehruska.cz` a leták dalšího týdne podle adresy (R165) — hotovo, ~170 akcí na leták, cena s Hruška klubem | — | ~95 % cen letáku | střední |
| **Norma** | jen **PDF letáků přes `pdftotext`** ze stránky nabídky `norma-online.de/cz/angebote/` — tento a příští týden (R166), natočené ceny skládané ze znaků — hotovo, ~100–110 akcí na leták; leták, který ještě nezačal, s málo ověřenými akcemi stažení nezastaví (R187); PDF s jinými metrikami písma čte s hranicemi výšek 0,89× nebo 1,14× (R188, R193) | — | ~95 % cen potravin (nepotraviny nemají cenu za jednotku) | střední |
| **Košík.cz** | JSON API e-shopu `kosik.cz/api/front/…` po odděleních akcí (R179) — hotovo, **vypnuté (R191)**, ~1 330 akcí bez lékárny Dr. Max, všechny jen s doručením (`online_only`); konec akce jen z popisku „Akce platí do 10. 11.“, začátek = první stažení | — | e-shop, leták nemá | nízká |
| **Rohlik.cz** | JSON API e-shopu `rohlik.cz/api/v1/…` — ID akcí po odděleních (`categories/sales`), ceny s typy akcí a detaily po dávkách (R180, R189) — hotovo, **vypnuté (R191)**, 24. 11. 2026 3 246 akcí (3 002 slev, 244 na množství), konec `validTill` strojově | — | e-shop, leták nemá | nízká |
| **COOP** | jen **PDF letáků přes `pdftotext`** z RSS kanálu `coopclub.cz/letaky/feed/` — celostátní leták a regionální letáky Čech (SČ, JČ, VČ, ZČ), cena s kupónem v aplikaci COOP Česko (R167) — hotovo, 45–75 akcí na leták | LLM nebo OCR pro obrázkové letáky Moravy (TIP, TUTY, Tempo) | ~85 % cen letáků Čech | střední |

Ověřeno na všech obchodech: **nikde není potřeba headless prohlížeč ani obcházení
ochrany proti botům**. Stačí HTTP klient Laravelu.

### Prodejny a varianty nabídky

| Obchod | Liší se nabídka podle prodejny? | Jak |
|---|---|---|
| Kaufland | mírně: 646 akcí všude, 70 jen v některých (pultové maso, ryby…), 74 různých kombinací ze 149 prodejen (3. 10. 2026) | cookie `x-aem-variant=CZxxxx`, seznam 149 prodejen v `.klstorefinder.json`, akce prodejny `.kloffers.storeName=CZxxxx.json` (R49) |
| Tesco | podle formátu (hypermarket / supermarket) + výjimky | leták HM / SM; e-shop zvlášť ([R4](ROZHODNUTI.md)) |
| Albert | podle formátu + lokální varianty | leták HM / SM, `getLeaflets` vrací seznam prodejen letáku |
| Lidl | celostátně, „Rozšířená nabídka“ jen ve vybraných prodejnách | příznak u položky |
| Penny | celostátně | — |
| Billa | velký a malý leták podle velikosti prodejny, API jedna celostátní cena | — |
| Hruška | jeden leták pro celou síť (421 prodejen, Morava a Slezsko), neplatí v Hruška Mini a Partner; pár položek „jen ve vybraných prodejnách“ | nerozlišuje se (R165) |
| Norma | jeden leták pro celou síť, výjimky jen textem („Nabídka rozpékaného pečiva není platná pro prodejnu Praha – Větrník“) | nerozlišuje se (R166) |
| COOP | ~45 družstev s vlastními letáky: celostátní leták ve „vybraných prodejnách“, regionální letáky Čech pro svá družstva, Morava jen obrázky | prodejny COOP s letáky ze své stránky — akce letáku jen v nich (R169) |
| Košík.cz | ceník a akce podle oblasti doručení, kterou přidělí IP (25. 11. 2026: Coca-Cola Zero 4×1,5 l pro server 95 Kč v akci, pro Prahu 149,90 Kč bez akce); oblast jde nastavit jen přes chráněný našeptávač adres | vypnuto (R191) |
| Rohlik.cz | 4 oblasti nabídky (sklady): Čechy – Východ, Čechy – Západ, Brno, Ostrava; akce se liší o 5–13 % (doprodeje, regionální zboží), ceny skoro stejné (24. 11. 2026) | vypnuto (R191); dřív pevná oblast Čechy – Východ (sklad 8799) nastavená relaci, poznámka v Mých obchodech (R190); po oblastech jako prodejny — TODO |
| Globus | cenová pásma a místní akce: z 656 akcí 31 s jinou cenou v části hypermarketů (Praha a Brno dražší), 97 jen někde (10. 10. 2026); PDF letáku má každý hypermarket vlastní | katalog akcí každého hypermarketu `/houses/{gsoaId}/actionProductsCatalog`, PDF za cenové pásmo (R131) |

---

## 3. Technologie

Stejný stack jako projekt Počasí ([R2](ROZHODNUTI.md)).

| Vrstva | Volba | Poznámka |
|---|---|---|
| Jazyk | PHP 8.4 | |
| Framework | Laravel 13 | HTTP klient (Guzzle) pro scrapery |
| Frontend | Inertia + Vue 3 | |
| Styly | SCSS, BEM, design tokeny v CSS proměnných | bez Tailwindu |
| Přihlášení | Laravel Fortify + vlastní Vue stránky | [R12](ROZHODNUTI.md) |
| Databáze | MariaDB 11.4 | |
| Extrakce letáků | LLM s vision (Claude API) | etapa 6, model a rozpočet viz [O2](#7-otevřené-otázky) |
| Testy | Pest, Larastan level 8, Pint | HTTP odpovědi obchodů jako fixtures ([R11](ROZHODNUTI.md)) |
| Vývoj | Docker Compose | PHP, Composer ani Node se lokálně neinstalují |

---

## 4. Datový model

Tabulky `leaflets`, `offers` a `scrape_runs` existují od etapy 2, tabulky hlídání od etapy 3.
Tabulka prodejen `stores` byla v etapách 1–3 a zrušila se (R21); znovu je od R49, jen pro obchody, jejichž akce se liší po prodejnách (Kaufland, Globus R131), s vazbou `offer_stores`. Obchody (řetězce) jsou pevný výčet `Chain` v kódu, jejich nastavení je
v `config/letaky.php`.

### `leaflets`: zdroje nabídek (leták, kampaňová stránka, e-shop)
| Sloupec | Význam |
|---|---|
| `chain`, `kind` | obchod; `leaflet` / `web` / `eshop` |
| `external_id`, `title`, `source_url` | identifikace u obchodu, odkaz pro uživatele |
| `format` | pro letáky HM / SM |
| `valid_from`, `valid_to` | platnost, **místní datum** ([R7](ROZHODNUTI.md)); null u průběžných akcí e-shopu |
| `fetched_at` | kdy se naposledy stáhl |

Klíč je `chain` + `kind` + `external_id` (Kaufland `nabidka-2026-09-30`, Tesco `708`, e-shop Tesco `eshop`).

### `offers`: akční nabídky
| Sloupec | Význam |
|---|---|
| `chain`, `leaflet_id` | obchod a zdroj; nabídka e-shopu Tesco, která je v letáku, patří k letáku ([R17](ROZHODNUTI.md)) |
| `store_format` | `hypermarket` / `supermarket`; null = všechny prodejny obchodu |
| prodejny (`offer_stores`) | jen u akce, která neplatí ve všech prodejnách (Kaufland R49, Globus R131); bez řádků = všude |
| `scrape_run_id`, `withdrawn_at` | stažení, ve kterém se nabídka naposledy objevila; kdy ji obchod stáhl před koncem platnosti ([R16](ROZHODNUTI.md)) |
| `external_id` | ID položky u obchodu (Kaufland `klNr`, Tesco `id` produktu…) |
| `name`, `brand`, `description` | |
| `variant_note` | „různé druhy“, „vybrané druhy“ → párování „možná“ ([R9](ROZHODNUTI.md)) |
| `package_text`, `quantity`, `unit` | balení: text obchodu a rozparsované množství (g / ml / ks); nejednoznačné („250 ml/500 ml“) bez množství |
| `price`, `original_price`, `loyalty_price` | **v haléřích** ([R7](ROZHODNUTI.md)); `price` = bez karty (null, když ji obchod neuvádí), `loyalty_price` = s kartou nebo aplikací |
| `loyalty_program` | `kaufland_card` / `clubcard` / `muj_albert` / `lidl_plus` / `penny_karta` / null |
| `discount_percent` | sleva podle obchodu, jen u typu `discount` |
| `offer_type` | `discount` / `promo_price` / `loyalty_only` / `multibuy` ([R8](ROZHODNUTI.md)) |
| `promotion_text` | popis akce od obchodu („3 za cenu 2“, „Více než o polovinu nižší cena s Clubcard“) |
| `online_only` | jen e-shop Tesco ([R4](ROZHODNUTI.md)) |
| `valid_from`, `valid_to` | platnost položky (víkendové akce mají kratší než leták) |
| `source_category` | kategorie u obchodu |
| `image_url`, `source_url` | odkazy u obchodu, obrázky se nestahují ([R5](ROZHODNUTI.md)) |
| `raw` | JSON původní položky, aby se nic neztratilo |

Klíč je `chain` + `external_id` + `valid_from` + `valid_to`. Cena za jednotku se nepočítá
do sloupce, ale při zobrazení z ceny a množství (`UnitPrice`). Přibudou `category_id`
(etapa 5) a `purchase_limit` (až ho bude některý zdroj dodávat: Lidl, Penny, Albert).

### `leaflet_pages`: text stránek letáku (R27)
| Sloupec | Význam |
|---|---|
| `leaflet_id`, `number` | leták (`kind = leaflet`) a číslo stránky od 1; klíč |
| `text` | slova stránky — Lidl `keyWords` + `altText` z API letáků, Penny text vektorové vrstvy |
| `image_url`, `page_url` | náhled stránky na CDN obchodu (Lidl), odkaz na stránku v prohlížeči letáku |

Stránka se při dalším stažení přepíše. Slouží jen pro zmínky bez ceny v Mých slevách.

### Katalog produktů (etapa 5, R28–R30)
- `categories`: strom kategorií převzatý z e-shopu Tesco — `parent_id`, `name`, `source_id` (ID uzlu u Tesca), `depth` (0 oddělení … 3 police), `position`; nemaže se
- `products`: `name` (jedinečný), `category_id` (nepovinně), `keywords`, `variant_keywords`, `exclude_keywords` — pravidla jako hlídaná položka (R18)
- `offer_product`: přiřazení nabídky k produktu — `status` (shoda / možná), `is_manual`; automatická přiřazení neskončených nabídek se přepočítají po importu obchodu a po uložení produktu, ruční zůstávají
- `offer_product_exclusions`: ruční „sem nepatří“, přepočet je přeskočí
- `users.is_admin`: smí spravovat katalog (`/katalog`); nastavuje příkaz `letaky:admin {email}`

### Uživatelé a hlídání (etapa 3)
- `users`: účty (Fortify), `password` null = účet bez hesla založený přes Google nebo Facebook (R96); `loyalty_programs` = JSON seznam karet a aplikací, které uživatel má ([R19](ROZHODNUTI.md)); předvolby Mých slev `offers_sort`, `min_discount_percent` (R41); upozornění `digest_frequency` (off / instant / daily / weekly) a `digest_sent_at` = poslední zpracování (R42, R54, R58); souhlasy `terms_*`, `marketing_consent_*` (R51); `avatar_path` (R40); `is_email_only` = hlídání na e-mail bez jména, hesla a přihlášení (R202)
- `followed_chains`: sledované obchody — `chain`, `store_format` (null = všechny typy prodejen), `include_online_only`, `store_codes` (vybrané prodejny Kauflandu a hypermarkety Globusu, R49, R131) ([R19](ROZHODNUTI.md)); nový účet sleduje všechny obchody (R55)
- `watch_items`: hlídané položky — `name`, `product_id` (produkt katalogu, R31) nebo vlastní `keywords`, `variant_keywords`, `exclude_keywords` ([R18](ROZHODNUTI.md))
- `shopping_list_items`: nákupní seznam — `user_id`, `offer_id` (unikátní dvojice), `checked_at` = odškrtnuto v obchodě ([R61](ROZHODNUTI.md)); vlastní položka bez akce má `offer_id` null, `custom_name` a nepovinný `chain`, sdílený odkaz `users.shopping_share_token` ([R130](ROZHODNUTI.md)), `quantity` = počet kusů nebo balení ([R133](ROZHODNUTI.md))
- `social_accounts`: propojené účty Google a Facebook — `user_id`, `provider`, `provider_user_id` (unikátní dvojice poskytovatel + ID i uživatel + poskytovatel) ([R96](ROZHODNUTI.md))

Shody hlídaných položek s nabídkami se neukládají, počítají se při zobrazení ([R19](ROZHODNUTI.md)).
Upozornění e-mailem pozná „novou“ akci podle `offers.created_at` a `users.digest_sent_at` (R42, R58);
tabulka `watch_matches` zatím není potřeba (TODO).

### Provoz
- `scrape_runs`: každé stažení obchodu (začátek, konec, stav, počet uložených a stažených nabídek, chyba). **Nula položek je chyba**, ne „žádné akce“ (kromě Alberta jen se zmínkami). Stav `partial`: nabídky uložené, ale chybějící akce se neoznačily jako stažené, protože jich chybělo podezřele mnoho (R54).
- `leaflet_stats`: statistika letáku za každé stažení — počet akcí, které leták v dávce zdroje nesl (R150), akce převzaté webem obchodu (`covered_offers`, R136) a u letáků z PDF/SVG nalezené a ověřené ceny (R129); přehled kvality dat `/kvalita-dat`, propad hlásí adminům centrum upozornění, starší než 90 dní maže denní úklid.
- `llm_extractions`: (etapa 6) vytěžené stránky letáků, aby se stránka neposílala do LLM dvakrát.

---

## 5. Toky dat

```
php artisan letaky:import-offers [obchod…]      (lokálně ručně, na produkci cron URL po obchodech — R20, R38)
   └─▶ ImportChainOffers (pro každý obchod, selhání jednoho nezastaví ostatní)
          ├─ zámek obchodu v cache; zaseknutá stažení obchodu → chyba (R57)
          ├─ zdroj obchodu (Sources/<Obchod>, SourceHttp s pauzami) ──HTTP──▶ web / API obchodu
          │     └─ převod na OfferData: cena v haléřích, balení, typ akce, místní platnost
          ├─ Billa: pokračující akce se stejnou cenou převezme začátek uložené (R54)
          ├─ upsert leaflets + offers (deduplikace podle klíče), v jedné transakci
          ├─ nula akcí (kromě Alberta jen se zmínkami) → chyba (R54)
          ├─ neskončené nabídky obchodu, které chyběly → withdrawn_at (R16);
          │     chybí-li víc než 40 % → nic, stažení „partial“ (R54)
          ├─ AssignProducts::forChain: nabídky obchodu → produkty katalogu (offer_product, R30)
          └─▶ scrape_runs (úspěch / částečné / chyba)

php artisan letaky:import-stores kaufland       (před stažením Kauflandu; akce 149 prodejen, R49)
php artisan letaky:import-categories            (občas; strom kategorií e-shopu Tesco, R28)
/katalog (admin): uložení produktu → AssignProducts::forProduct; „sem patří / nepatří“ → CorrectAssignment

php artisan letaky:send-digests                 (na produkci cron každou hodinu 6:30–22:30 — R42, R54, R58)
   └─▶ SendDigests: dávka nejvýš 100 uživatelů, kterým je čas a od jejichž posledního souhrnu
          doběhlo stažení → MyOffers bez zmínek → nové akce (created_at) → e-mail; digest_sent_at
```

Moje slevy (etapa 3) se počítají při zobrazení stránky:

```
GET / ──▶ MyOffers::forUser
             ├─ položka z katalogu (R31): nabídky z offer_product jejího produktu (sledované obchody)
             ├─ kandidáti: neskončené a nestažené nabídky sledovaných obchodů (typ prodejny,
             │  akce jen z e-shopu, vybrané prodejny R49), které obsahují nejdelší slovo některé hlídané položky (SQL LIKE, R54)
             ├─ WatchItemMatcher: všechna slova, vyloučení, varianta → shoda / možná (R18, R9)
             ├─ akce jen s kartou, kterou uživatel nemá, vynechá (R19)
             ├─ řazení: shody, pak akce s cenou od nejnižší ceny za jednotku (s kartou, pokud ji má),
             │  akce na více kusů, nakonec „možná“
             └─ zmínky bez ceny (R27): stránky neskončených letáků sledovaných obchodů (SQL LIKE),
                bez stránek s receptem, celá slova, vyloučená slova jen v okolí slova (R107), chybí varianta → „možná“;
                leták, kde má obchod k položce akci s cenou ve stejném období (i už skončenou, R107), se přeskočí
```

Doba stažení (2. 10. 2026): Kaufland ~2 s (1 požadavek, příští týden +1),
Tesco ~45 s (seznam letáků, 2 letáky, 26 stránek akcí po 200 s pauzou 1,5 s),
Lidl ~30 s (~40 kampaní s pauzou 0,5 s), Penny ~23 s (API + ~37 stran letáku s pauzou 0,5 s), Globus ~23 s (11 stránek API po 200 s pauzou 1,5 s), Billa ~47 s (25 stránek katalogu po 500 s pauzou 1 s), Hruška ~9 s (úvodní stránka a 2 PDF po 11–16 MB, 25. 10.), Norma ~13 s (stránka nabídky a 2 PDF po ~30 MB), COOP ~18 s (RSS, 5 stránek letáků a 5 PDF po 2–9 MB), Košík ~30 s (~70 stránek API po 30 položkách s pauzou 0,5 s, 8. 11.), Rohlík ~75 s (~180 požadavků s pauzou 0,3 s, 24. 11.).
Všechny obchody najednou ~1,5 minuty — na hostingu poběží každý obchod samostatně (O8).

Na produkci každý obchod stahuje vlastní cron URL `/cron/import-offers?chain=…&token=…`
(R38, postup v [deploy/DEPLOYMENT.md](../deploy/DEPLOYMENT.md)); `/health/imports` vrací 503,
když některý obchod nemá úspěšné stažení za posledních 26 hodin nebo od 8:00 žádnou dnes platnou akci (R200); ostatní úlohy cronu hlídá
`/health/tasks` (R115).

Etapa 6 přidá extrakci letáků:

```
leták (obrázky stránek / PDF / SVG) ──▶ ExtractLeafletPage ──Claude API──▶ položky ──▶ normalizace ──▶ offers
```

Produkce na Websupportu nemá scheduler ani frontu ([R20](ROZHODNUTI.md)): úlohy spouští
cron WebAdminu voláním URL s tokenem. Proto je každá úloha **Action** volatelná
z artisan příkazu i z kontroleru.

---

## 6. Etapy

| # | Obsah | Stav |
|---|---|---|
| 0 | Technický průzkum zdrojů dat všech 5 obchodů ([ZDROJE_DAT.md](ZDROJE_DAT.md)), dokumentace | hotovo 2026-10-02 |
| 1 | **Kostra:** Laravel 13, Docker, Pint, Larastan, Pest, SCSS tokeny, layout; přihlášení a registrace (Fortify) | hotovo 2026-10-02 |
| 2 | **Kaufland a Tesco:** zdroje, normalizace, `offers`, `leaflets`, `scrape_runs`, artisan příkaz importu; přehled všech nabídek s hledáním (`/akce`); stažené nabídky (R16) | hotovo 2026-10-02 |
| 3 | **Hlídání:** výběr obchodů s upřesněním a věrnostních karet (`/obchody`), hlídané položky se slovy, variantou a vyloučením a šablonami (`/hlidam`), Moje slevy seřazené podle ceny za jednotku (`/`) | hotovo 2026-10-02 |
| 4 | **Lidl a Penny bez LLM** (R23, R25, R26): Lidl `data-grid-data` z kampaní (potraviny), Penny product-discovery API a parser vektorové vrstvy letáku ověřený cenou za jednotku | hotovo 2026-10-02 |
| 4b | **Zmínky v letácích bez ceny** (R27): text stránek letáků Lidl (API letáků Schwarz) a Penny (vektorová vrstva), sekce „V letáku, ale bez ceny“ v Mých slevách | hotovo 2026-10-02 |
| 5 | **Katalog produktů** ([O3](#7-otevřené-otázky), R24, R28–R31, návrh v kap. 7): 5a strom kategorií z e-shopu Tesco (`categories`, `letaky:import-categories`); 5b produkty se slovy a správa katalogu pro admina (`/katalog`, `letaky:admin`), přiřazení nabídek při importu s ručními opravami (`offer_product`); 5c hlídaná položka z katalogu nebo s vlastními slovy, šablony nahradí produkty | hotovo 2026-10-02 |
| 5b | **Dolaďování podle zkoušení** (R32–R37): loga obchodů a výběr obchodu s logy, našeptávač ve Všech akcích, Hlídám s katalogem klepnutím (produkt jen jednou), odkazy Kauflandu na dlaždici, název Slevohlídka a vzhled podle loga, Albert jako zmínky z textu stránek Publitas, katalog 164 produktů a tabulka katalogu | hotovo 2026-10-02 |
| 5c | **Přívětivost podle zkoušení** (R39–R44): přehledné Hlídám, Obchody v mřížce, menu účtu s avatarem, přihlášená zařízení a zrušení účtu, předvolby Mých slev, e-mailový souhrn, sbalitelné Moje slevy, stránkování Všech akcí a katalogu, úvodní stránka a veřejné Všechny akce | hotovo 2026-10-02 |
| 5d | **Globus** (R46): zdroj z REST API webu (katalog akcí jednoho hypermarketu, popis „různé druhy“ z položek letáku podle EAN), aplikace Můj Globus, bez oblečení a obuvi | hotovo 2026-10-02 |
| 5f | **Billa** (R48): zdroj z product-discovery API s celým katalogem, akce jen s BILLA Klubem, akce na množství, zboží na váhu, platnost jako akční týden st–út | hotovo 2026-10-02 |
| 5g | **Kaufland po prodejnách** (R49): seznam prodejen a jejich akcí, stránky prodejen s akcemi mimo výchozí nabídku, prodejny akce, výběr více prodejen v Mých obchodech, štítek „Jen Trutnov“ | hotovo 2026-10-03 |
| 5h | **Hruška** (R165): osmý obchod jen z PDF letáku — aktuální leták z úvodní stránky a leták dalšího týdne podle adresy, cena ověřená cenou za jednotku, cena s Hruška klubem, ovoce a pult „1 kg“ podle polohy, rámeček „POUZE“ a sloupce dnů; sdílené ID dlaždice `LeafletOfferId` | hotovo 2026-10-25 |
| 5i | **Norma** (R166): devátý obchod jen z PDF letáků tohoto a příštího týdne — natočená cena a procento slevy skládané ze znaků, ověření cenou za jednotku v závorce, sleva s přeškrtnutou cenou, platnost víkendových stran z hlavičky | hotovo 2026-10-25 |
| 5j | **COOP pro Čechy** (R167): desátý obchod z PDF letáků coopclub.cz — celostátní a 4 regionální letáky, prodejny podle letáků na své stránce (R169), cena s kupónem v aplikaci, text dlaždice z bloků pdftotext s písmem podle letáku | hotovo 2026-10-25 |
| 5k | **Košík.cz** (R179): jedenáctý obchod a první online supermarket — JSON API e-shopu po odděleních akcí s kurzorem, akce jen s doručením (`online_only`), konec z popisku bez roku, začátek z prvního stažení (prodloužení R54), zboží na kusy vážené za kg, pojistka úplnosti oddělení; Rohlik.cz ne (obchodní podmínky zakazují automatizované získávání obsahu) | hotovo 2026-11-08, vypnuto 2026-11-25 (R191) |
| 5l | **Rohlik.cz** (R180, R189): dvanáctý obchod, do písemného souhlasu obchodu vypnutý (obchodní podmínky) — ID akcí po odděleních, ceny s typy akcí a detaily po dávkách, týdenní a dlouhodobé akce a akce na množství (ne Xtra, dětský klub, doručení dnes), vážené zboží za kg; obecné zapnutí obchodu vypnutého ve výchozím stavu `LETAKY_ENABLED_CHAINS`; zapnutí se skupinami dětské výživy a vůní do domácnosti (R189) | hotovo 2026-11-08, vypnuto 2026-11-25 (R191) |
| 5e | **Vzhled podle zkoušení** (R47): toasty místo zpráv v obsahu, vlastní potvrzovací okno, Moje obchody s přepínači, katalog v Hlídám jako dlaždice oddělení, jedoucí košík v Mých slevách, oslovení v 5. pádě, posuvník v barvách webu | hotovo 2026-10-02 |
| 6 | **LLM** (R23), jen pokud bude potřeba: neověřené dlaždice letáků (Albert, Lidl, Penny), „Super ceny“ Tesca, třídění nepřiřazených nabídek. Albert a zbytek letáku Lidlu vyřešil bez LLM `pdftotext` (R86, R87) | |
| 7 | **Nasazení na Websupport** (R20, R38): cron URL pro stahování, hlídání stažení (`/health/imports`), HTTPS a bezpečnostní hlavičky v `public/.htaccess`, SQL skripty schématu a katalogu, build balíčku, [deploy/DEPLOYMENT.md](../deploy/DEPLOYMENT.md), ověření O8 | nasazeno 2026-10-02 (první verze `c5d45d7`, aktualizace `20ef035` s R39–R48, `ae88b48` s R49 2026-10-03; další verze v řádcích 8 a 9 a v [DEPLOYMENT.md](../deploy/DEPLOYMENT.md#nasazené-verze)) |
| 8 | **Zveřejnění** (R51–R53, [ZVEREJNENI.md](ZVEREJNENI.md)): podmínky a zásady, patička, souhlasy při registraci, ověření e-mailu, odhlášení z e-mailů jedním klepnutím, české chybové stránky, cookie lišta a GA4, ochrana účtů; zbývá právní posouzení O6 a organizační body checklistu | nasazeno 2026-10-03 (`aed786f`, `b2996c0`) |
| 9 | **Kritická revize před spuštěním** (R54–R65): pojistky importu a zámek stažení, prodlužování akcí Billy, souhrny po dávkách a okamžité upozornění; první kroky po registraci, „Jsem v obchodě“ s kompaktními řádky, „Je to opravdu sleva?“, „Hlídat“ z karty, nákupní seznam, manifest; nová registrace, Můj účet a Moje obchody s ukládáním hned; User-Agent bez `https://` | nasazeno 2026-10-04 (`10072aa`, R54–R64); R65 v kódu, na produkci zatím přes `.env` |
| 10 | **Aplikace v telefonu** (R66): manifest, iPhone, spodní lišta záložek, výzva k přidání na plochu, obnovení po návratu do aplikace, nezhasínání displeje a poslání seznamu; service worker s offline režimem a odškrtáváním bez signálu; upozornění v telefonu (web push) | nasazeno 2026-10-04 (`046d8eb`) |
| 11 | **Centrum upozornění** (R74): 11a nové akce — záznamy z cronu, zvonek, stránka a detail, upozornění v telefonu ze záznamů; 11b akce ze seznamu brzy končí; 11c nejlevněji za 12 týdnů (zlevnění běžící akce ne — vzácné); 11d zprávy od nás | hotovo 2026-10-05 |
| 12 | **Akce, které ještě nezačaly** (R76): sekce Brzy v Mých slevách, „Vyplatí se počkat“, štítek „Od čt 8. 10.“, filtr „Brzy začnou“ ve Všech akcích, nákupní seznam, upozornění „Od dneška platí…“ | hotovo 2026-10-05 |

---

## 7. Otevřené otázky

| # | Otázka | Stav |
|---|---|---|
| O1 | **Kde poběží produkce?** Shared hosting jako Počasí (Websupport: bez SSH, fronty a scheduleru, cron umí jen volat URL), nebo VPS? | rozhodnuto (R20): Websupport |
| O2 | **LLM pro extrakci letáků:** je potřeba a jde na shared hostingu? | rozhodnuto (R23): zatím bez LLM; jde to (jen volání API). Albert ani zbytek Lidlu LLM nepotřebují — PDF přes `pdftotext` (R86, R87) |
| O3 | **Kategorie:** jak párovat „polotučné mléko“, když obchod píše jen „tuk 1,5 %“, a jak nehlídat stejná pravidla u každého uživatele zvlášť? Návrh: sdílený katalog produktů se štítky a pravidly, nabídky se k produktům přiřadí automaticky při importu — viz *Návrh katalogu produktů* níž | rozhodnuto (R24): katalog produktů, etapa 5 |
| O4 | **Seznamy prodejen** Tesco, Lidl a Penny: odkud je brát | rozhodnuto (R21): nejsou potřeba, výběr prodejen i jejich seznam zrušené |
| O5 | **„Různé druhy“:** jde konkrétní variantu dohledat? Hotspoty letáku Tesco obsahují jednotlivé varianty (COCA-COLA ZERO 1,5l), Albert má katalog `productSearch`. U Kauflandu a Penny zřejmě ne | zatím stačí stav „Možná“ (R18); zpřesnění v [TODO.md](TODO.md) |
| O6 | **Zveřejnění aplikace:** před zpřístupněním dalším lidem právně posoudit. Podmínky Tesco výslovně zakazují užití obsahu pro jinou než osobní potřebu, VOP Albert zakazují stahování obsahu e-shopu a aplikace; dále autorský zákon a právo pořizovatele databáze. Viz [R5](ROZHODNUTI.md) — technická a GDPR část v R51 a [ZVEREJNENI.md](ZVEREJNENI.md), zbývá právo k obsahu obchodů. Rozbor 3. 10. 2026 (kap. 5 ZVEREJNENI.md): ceny jsou fakta, právo pořizovatele databáze sporné (obchod ceny vytváří, C-203/02; C-762/19 vyžaduje újmu pořizovateli), střední riziko fotky přes hotlink a podmínky Tesca/Alberta; Kupi.cz má souhlas obchodů (placená propagace), my ne. Nejhorší reálný případ výzva k ukončení, riziko roste s monetizací — advokát před monetizací | odloženo do zveřejnění |
| O7 | Obrázky produktů: zobrazovat odkazem na CDN obchodu, nebo vůbec? | rozhodnuto (R22): odkazem |
| O8 | **Jak dlouho smí na Websupportu běžet PHP požadavek** (`max_execution_time`, timeout proxy)? Stažení trvá Billa ~47 s, Tesco ~45 s, Lidl ~30 s, Penny ~23 s, Globus ~23 s, Košík ~30 s, COOP ~18 s, Norma ~13 s, Hruška ~9 s, Kaufland ~2 s — cron URL proto po obchodech. Ověřit při nasazení; když nestačí, kratší pauza nebo stažení po částech | ověřit při nasazení |

### Katalog produktů (k O3, R24)

Dnes si každý uživatel píše pravidla sám (R18). Návrh je mít **sdílený katalog**, ke kterému
se nabídky přiřadí automaticky při importu:

- **Produkt** = věc, kterou člověk hledá, bez ohledu na obchod: „Vejce“, „Polotučné mléko“,
  „Máslo“, „Coca-Cola Zero“. Volitelně ve stromu kategorií (Mléčné výrobky → Mléko → Polotučné).
- **Štítky a pravidla produktu** = pod čím je dohledatelný: hledaná slova a alternativy
  („polotučné | 1,5 %“), vyloučená slova, případně značka a varianta. To jsou dnešní šablony,
  jen sdílené a udržované na jednom místě.
- **Přiřazení** nabídka → produkt se spočítá při každém importu (tabulka `offer_product`) a jde
  ručně opravit („tahle nabídka sem nepatří“). Ruční značení každé nabídky nejde — je jich
  ~6 000 týdně.
- **Hlídaná položka** pak vybírá produkt z katalogu (a volitelně zúží značkou nebo variantou);
  vlastní slova zůstanou jako možnost pro věci, které v katalogu nejsou.
- Nepřiřazené nabídky jde později třídit pomocí LLM (návrh nového produktu nebo zařazení).

Upřesnění 2026-10-02 (R28–R31): katalog spravuje admin na stránce `/katalog`, kategorie
jsou převzaté ze stromu e-shopu Tesco, přiřazení se ukládá při importu s ručními opravami
a hlídaná položka je buď produkt z katalogu, nebo vlastní slova.

Konkrétní výrobek napříč obchody (stejné EAN) se párovat nedá — Kaufland EAN má jen v URL
obrázku, Tesco vůbec. Produkt je proto úroveň „co hledám“, ne čárový kód.

---

## 8. Log rozhodnutí

Log rozhodnutí R1–R… je v samostatném dokumentu [ROZHODNUTI.md](ROZHODNUTI.md) (R106) — nepřepisuje se,
nové rozhodnutí dostane další volné číslo. Co z něj dnes platí, shrnuje tabulka *Co platí a co ne*
na začátku tohoto dokumentu.
