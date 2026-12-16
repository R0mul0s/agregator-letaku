<?php

/**
 * Konstanty aplikace Slevohlídka (repozitář agregator-letaku).
 *
 * Do .env patří jen infrastruktura a tajemství; tady jsou výchozí hodnoty
 * a vše, co se v kódu nesmí objevit jako magic number.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

use App\Domain\Sources\Albert\AlbertOfferSource;
use App\Domain\Sources\Billa\BillaOfferSource;
use App\Domain\Sources\Coop\CoopOfferSource;
use App\Domain\Sources\Coop\CoopStoreSource;
use App\Domain\Sources\Globus\GlobusOfferSource;
use App\Domain\Sources\Hruska\HruskaOfferSource;
use App\Domain\Sources\Kaufland\KauflandOfferSource;
use App\Domain\Sources\Kaufland\KauflandStoreSource;
use App\Domain\Sources\Kosik\KosikOfferSource;
use App\Domain\Sources\Lidl\LidlOfferSource;
use App\Domain\Sources\Norma\NormaOfferSource;
use App\Domain\Sources\Penny\PennyOfferSource;
use App\Domain\Sources\Rohlik\RohlikOfferSource;
use App\Domain\Sources\Tesco\TescoOfferSource;

return [

    /*
    | Časová zóna pro zobrazení a pro „místní datum“ platnosti akcí (R7).
    | Aplikace i databáze běží v UTC.
    */
    'display_timezone' => env('LETAKY_DISPLAY_TIMEZONE', 'Europe/Prague'),

    /*
    | Loga obchodů v public/ (sprintf s hodnotou App\Enums\Chain) — zdroje v hlavičkách souborů.
    */
    'chain_logo_path' => 'images/chains/%s.svg',

    /*
    | Písma přednačtená v hlavičce stránky (R123) — zdroje v manifestu Vite, stejné soubory jako
    | @font-face v resources/scss/base/_fonts.scss. Bez přednačtení je prohlížeč objeví až po
    | vykreslení textu aplikací a text se po jejich příchodu přeskládá (layout shift).
    */
    'preload_fonts' => [
        'node_modules/@fontsource-variable/nunito/files/nunito-latin-wght-normal.woff2',
        'resources/fonts/nunito-czech-wght-normal.woff2',
    ],

    /*
    | Barva lišty prohlížeče na mobilu podle režimu (= --color-bg v base/_tokens.scss).
    */
    'theme_colors' => [
        'light' => '#f6f5f3',
        'dark' => '#121418',
    ],

    /*
    | Provozovatel (R51) — patička webu a e-mailů, podmínky a zásady (resources/legal).
    | Podnikatel musí mít na webu jméno, IČO a sídlo (§ 435 OZ) — všechny jsou v podmínkách
    | a zásadách; patička webu ukazuje jméno a sídlo, IČO ne. Chybějící údaj ukážou právní
    | stránky jako „[doplnit]“, patička ho vynechá.
    */
    'operator' => [
        'name' => 'Roman Hlaváček',
        // Značka provozovatele v patičce (sekce Kontakt) a na stránce /kontakt (R72)
        'brand' => 'RHsoft.cz',
        'company_id' => '88688143',
        // Sídlo po řádcích — patička je vypíše pod sebou, texty a e-maily spojí čárkou (App\Support\Operator)
        'address' => ['Rodov 133', '503 03 Smiřice'],
        'email' => 'info@slevohlidka.cz',
        // Telefon k zobrazení; odkaz tel: je bez mezer (Operator::phoneHref)
        'phone' => '+420 736 449 607',
        // Živnostenský úřad, u kterého je provozovatel zapsaný (kontaktní stránka a právní texty)
        'trade_office' => 'Magistrát města Hradec Králové',
    ],

    /*
    | Podmínky užití a zásady zpracování osobních údajů (R51): Markdown v resources/legal.
    | Verze podmínek se ukládá k uživateli při registraci (users.terms_version), verze textu
    | souhlasu s obchodními sděleními k souhlasu (users.marketing_consent_version) — při
    | podstatné změně textu zvýšit. Datum účinnosti (Y-m-d) je na stránkách a v sitemap.xml (lastmod),
    | při změně textů ho posunout na den nasazení (R69).
    */
    'legal' => [
        'directory' => 'legal',
        'terms_version' => 1,
        'marketing_consent_version' => 1,
        'effective_from' => '2026-12-16',
    ],

    /*
    | Souhlas s cookies, Google Analytics 4 (R52) a Microsoft Clarity (R103). Oba nástroje se načtou
    | jen na produkci a jen po souhlasu s analytickými cookies (resources/js/lib/consent.js); jiné ID
    | nebo prázdné (vypnuto) jde nastavit v .env. Verze souhlasu: při změně kategorií nebo nástrojů
    | zvýšit — všichni se pak vyberou znovu (2 = přibyla Clarity). Platnost volby 6 měsíců, pak se
    | lišta ukáže znovu (doporučení ÚOOÚ).
    */
    'cookie_consent' => [
        'google_measurement_id' => env('LETAKY_GA_MEASUREMENT_ID', 'G-BM3CZ7M4PD'),
        // Microsoft Clarity — nahrávky a heatmapy (R103), stejně jen na produkci a po souhlasu
        'clarity_project_id' => env('LETAKY_CLARITY_PROJECT_ID', 'ytzznafiw5'),
        'version' => 2,
        'max_age_days' => 180,
        // Stránky s tokenem nebo e-mailem v adrese (R69): do GA jde jen tento začátek cesty,
        // bez zbytku a parametrů — obnova hesla, ověření e-mailu, odhlášení z e-mailů, nákupní seznam
        // sdílený odkazem (R130), hlídání na e-mail (R202);
        // Clarity se na nich vůbec nespustí (R103)
        'redacted_paths' => ['/nove-heslo', '/overeni-emailu', '/odhlaseni', '/seznam/s', '/hlidani-emailem'],
    ],

    /*
    | Ověření webu v nástrojích pro webmastery — kód se vloží jako <meta> do hlavičky každé
    | stránky (resources/views/app.blade.php). Kód je veřejný (je ve zdroji stránky), prázdný
    | = značka se nevloží. Search Console se ověřuje záznamem TXT v DNS, značku nepotřebuje.
    */
    'site_verification' => [
        // Seznam Webmaster (webmaster.seznam.cz), web https://slevohlidka.cz, ověřeno 2026-10-06
        'seznam' => env('LETAKY_SEZNAM_WMT', 'kl1RlphL80Y3tuX7hTOTuG68ytbhphLp'),
    ],

    /*
    | IndexNow (R105) — po stažení obchodu se vyhledávačům (Bing, Seznam, Yandex, Naver; sdílí si
    | adresy mezi sebou) ohlásí změněné veřejné stránky. Jen na produkci. Klíč je veřejný
    | (vystavený na /{klíč}.txt), prázdný = vypnuto. Každá adresa nejvýš jednou za
    | min_interval_hours — opakované ohlášení stejné adresy vyhledávače berou jako spam.
    */
    'indexnow' => [
        'key' => env('LETAKY_INDEXNOW_KEY', 'e95b18a32d1f9a6d13a434d40f8cccb7'),
        // Vyhledávače v pořadí, v jakém se zkoušejí; ohlášení stačí jednomu, adresy si sdílejí. Seznam
        // první — v Česku důležitější a api.indexnow.org (Bing) vracel 429 i po celodenní pauze (R178)
        'endpoints' => ['https://search.seznam.cz/indexnow', 'https://api.indexnow.org/indexnow'],
        // Úvodní stránka, Všechny akce a týden se mění s každým stažením (~20 za den) — každá adresa
        // nejvýš jednou denně, častější ohlášení vyhledávače berou jako spam (R176)
        'min_interval_hours' => 24,
        // Po odpovědi 429 se neohlašuje nic (R157) — Bing ho vracel skoro denně a každé další
        // stažení obchodu ho zkoušelo znovu
        'pause_hours' => 24,
        'timeout_seconds' => 10,
    ],

    /*
    | Přihlášení a registrace (R12, R53).
    | - Pokusy o přihlášení za minutu: pro dvojici e-mail + IP (hádání hesla k jednomu účtu)
    |   a pro samotnou IP (zkoušení uniklých přihlašovacích údajů přes různé e-maily).
    | - Heslo: nejmenší délka a kontrola proti únikům Have I Been Pwned — posílá se jen
    |   prvních 5 znaků SHA-1 otisku hesla (k-anonymita). V testech vypnutá (testy nesmí na síť).
    | - Registrace proti botům: skryté pole (vyplní jen robot) a podepsaný čas načtení
    |   formuláře — rychlejší odeslání, než zvládne člověk, nebo příliš starý formulář neprojde.
    */
    'auth' => [
        'login_attempts_per_minute' => 5,
        'login_attempts_per_minute_per_ip' => 20,
        'password' => [
            'min_length' => 8,
            'uncompromised' => (bool) env('LETAKY_PASSWORD_UNCOMPROMISED', true),
        ],
        'registration' => [
            'min_seconds' => 3,
            'max_age_minutes' => 120,
        ],
        // Kolik akcí s nejvyšší slevou ukáže panel vedle přihlášení a registrace (R56)
        'showcase_deals' => 5,
        // Přihlášení přes Google a Facebook (R96): jak dlouho po potvrzení u poskytovatele smí
        // účet bez hesla měnit e-mail, nastavit heslo, odhlásit zařízení nebo se zrušit
        'social' => [
            'confirmation_minutes' => 15,
        ],
    ],

    /*
    | Stahování od obchodů — šetrně a s identifikovatelným User-Agentem (R5, R53).
    */
    'http' => [
        // Adresa bez schématu (R65): UA s „https://“ vypadá jako robot vyhledávače a Albert takový
        // požadavek pošle přes prerender, který GraphQL dotaz rozbije (400)
        'user_agent' => env('LETAKY_USER_AGENT', 'Slevohlidka/1.0 (+slevohlidka.cz)'),
        'timeout_seconds' => 30,
        'retries' => 2,
        'retry_delay_ms' => 2000,
        // Po odpovědi 429 (R184) se opakuje až v čase, který server uvede (`Retry-After`, Globus v textu
        // „You can access API after 2026-Nov-15 04:51:00+0000 UTC“ — kvóta za minutu), s rezervou na
        // rozdíl hodin; bez času po pevné pauze. Nejdéle se čeká `rate_limit_max_wait_ms`
        'rate_limit_margin_ms' => 2000,
        'rate_limit_fallback_ms' => 20000,
        'rate_limit_max_wait_ms' => 70000,
        // Pauza mezi požadavky na stejný obchod
        'request_delay_ms' => (int) env('LETAKY_REQUEST_DELAY_MS', 1500),
        // Stažení PDF letáku (25–35 MB) trvá déle než běžná odpověď
        'pdf_timeout_seconds' => 120,
        // Největší stažený soubor (R186): letáky mají 25–55 MB, podvržený by zaplnil disk hostingu (100 MB)
        'download_max_bytes' => 100 * 1024 * 1024,
    ],

    /*
    | Text s polohou z PDF letáků (R86): pdftotext z Poppleru, na hostingu /usr/bin/pdftotext
    | 22.02, v kontejneru balíček poppler-utils. Celý leták (~55 stran) trvá ~7 s.
    */
    'pdf' => [
        'pdftotext_binary' => env('LETAKY_PDFTOTEXT_BINARY', 'pdftotext'),
        'timeout_seconds' => 120,
    ],

    /*
    | Vypnuté obchody (R155): výzvě obchodu, ať ho přestaneme zobrazovat (O6), jde vyhovět bez
    | nasazení kódu — `LETAKY_DISABLED_CHAINS=tesco,albert` v .env na hostingu. Obchod se nestahuje
    | a jeho už uložené akce zmizí ze všech výpisů, souhrnů, upozornění a sitemapy (scope
    | Offer::active); v databázi zůstávají a po odebrání z proměnné se zase ukážou.
    |
    | Zapnuté obchody (R180): obchod s `enabled_by_default` false u zdroje (např. nový obchod do písemného
    | souhlasu, jako dřív Rohlík) je vypnutý, dokud není v `LETAKY_ENABLED_CHAINS`. Vypnutí přes
    | LETAKY_DISABLED_CHAINS má přednost. Obojí čte App\Enums\Chain::disabled().
    */
    'disabled_chains' => array_values(array_filter(array_map(
        trim(...),
        explode(',', (string) env('LETAKY_DISABLED_CHAINS', '')),
    ))),
    'enabled_chains' => array_values(array_filter(array_map(
        trim(...),
        explode(',', (string) env('LETAKY_ENABLED_CHAINS', '')),
    ))),

    /*
    | Zdroje obchodů (docs/ZDROJE_DAT.md). Obchod bez offers_source se nestahuje.
    */
    'sources' => [
        'kaufland' => [
            'offers_source' => KauflandOfferSource::class,
            // Uživatel volí typ prodejny (HM / SM) a akce jen z e-shopu (R19)
            'has_store_formats' => false,
            'has_eshop' => false,
            // Web kamenných prodejen — www.kaufland.cz je marketplace za Cloudflare
            'offers_url' => 'https://prodejny.kaufland.cz/nabidka/prehled.html',
            // Prodejny a akce po prodejnách (R49): seznam prodejen a akce každé z nich (jen klNr a platnost)
            'stores_source' => KauflandStoreSource::class,
            'stores_url' => 'https://prodejny.kaufland.cz/.klstorefinder.json',
            'store_offers_base_url' => 'https://prodejny.kaufland.cz/',
            'store_offers_path' => '.kloffers.storeName=%s.json',
            'store_name_prefix' => 'Kaufland ',
            // 149 malých souborů (~40 kB) — kratší pauza, ať se stažení vejde do limitu hostingu (O8)
            'store_offers_delay_ms' => (int) env('LETAKY_KAUFLAND_STORES_DELAY_MS', 300),
            // Stránka nabídky konkrétní prodejny se volí cookie
            'store_cookie' => 'x-aem-variant',
            // Kolik stránek prodejen nejvýš stáhnout navíc k výchozí, aby měly detail všechny akce
            // všech prodejen (3. 10. 2026 jich stačilo 24, 6. 10. s oběma týdny 25)
            'max_store_pages' => 40,
            // Pauza před stránkou prodejny (~2,5 MB) — 24 stránek se musí vejít do limitu hostingu (O8)
            'store_page_delay_ms' => (int) env('LETAKY_KAUFLAND_STORE_PAGE_DELAY_MS', 1000),
            // Seznam akcí prodejny starší než tohle se při určení prodejen akce nebere v úvahu
            'store_offers_max_age_hours' => 36,
            // Akce dostanou prodejny, jen když je čerstvý seznam aspoň u takového podílu prodejen
            // (R170, jako COOP) — stažení jen pár seznamů by akce ve zbylých prodejnách schovalo
            'store_lists_min_share' => 0.9,
            // /health/tasks: podíl store_lists_min_share čerstvých seznamů starší = výpadek (R115, R170).
            // Seznamy se stahují ve 4:45 a 12:45 — ozve se dřív, než po store_offers_max_age_hours přestanou platit
            'store_lists_health_hours' => 18,
            // Každá prodejna má vlastní stránku akcí pro vyhledávače /akce/kaufland/trutnov (R172)
            'store_pages' => true,
        ],
        'lidl' => [
            'offers_source' => LidlOfferSource::class,
            'has_store_formats' => false,
            'has_eshop' => false,
            'base_url' => 'https://www.lidl.cz',
            // Úvodní stránka odkazuje na kampaně týdne (/c/{slug}/a{id}), na nich jsou akce
            'campaign_index_path' => '/',
            // Trvalé ceny, ne akce (R8)
            'excluded_campaigns' => ['ceny-v-klidu'],
            // Akce kamenných prodejen — nepotravinové zboží (móda, dílna…) se zatím nesleduje
            'categories' => ['Food'],
            // Kampaní je ~40 malých stránek — kratší pauza, ať stažení nepřesáhne limit hostingu (O8)
            'request_delay_ms' => (int) env('LETAKY_LIDL_REQUEST_DELAY_MS', 500),
            // Letáky pro zmínky bez ceny (R27): seznam letáků, jen potravinové, API letáků Schwarz
            'leaflets_page_path' => '/c/akcni-letak/s10008644',
            'leaflet_slug_prefixes' => ['akcni-letak-od-'],
            'flyer_api_url' => 'https://endpoints.leaflets.schwarz/v4/flyer',
            'flyer_page_path' => '/l/cs/letak/%s/view/flyer/page/%d',
        ],
        'penny' => [
            'offers_source' => PennyOfferSource::class,
            'has_store_formats' => false,
            'has_eshop' => false,
            'base_url' => 'https://www.penny.cz',
            'products_api_path' => '/api/product-discovery/products',
            'product_url_path' => '/products/',
            'page_size' => 100,
            // Stránka s odkazem na leták (…/PennyIntLeaflet/CZ/DD_MM_YYYY/)
            'leaflets_page_path' => '/nabidky/letaky',
            'leaflet_base_url' => 'https://files.rewe.co.at/PennyIntLeaflet/CZ/',
            // Vektorová vrstva stránky letáku (číslo stránky od 1)
            'leaflet_page_svg_path' => 'files/assets/common/page-vectorlayers/%04d.svg',
            // Leták má ~40 stránek — kratší pauza, ať stažení nepřesáhne limit hostingu (O8)
            'request_delay_ms' => (int) env('LETAKY_PENNY_REQUEST_DELAY_MS', 500),
        ],
        'globus' => [
            // Veřejné REST API webu (R46): akce s cenou v prodejně a k nim položky letáku
            'offers_source' => GlobusOfferSource::class,
            'has_store_formats' => false,
            // Každý hypermarket má vlastní stránku akcí /akce/globus/brno (R172)
            'store_pages' => true,
            'has_eshop' => false,
            'api_url' => 'https://www.globus.cz/api/v1/gsoa/actionOffers/houses/%d/',
            'catalog_path' => 'actionProductsCatalog',
            'leaflet_items_path' => 'actionProducts',
            // Výchozí hypermarket (4005 = Praha-Čakovice): položky letáku k popisu a akce, které tu
            // platí, mají ID bez přípony (R131 — dřív se stahoval jen on, R46)
            'house_id' => 4005,
            // Hypermarkety po cenových pásmech (R131, průzkum 10. 10. 2026): Praha a Brno mají u části
            // akcí vyšší cenu než ostatní. Katalog akcí se stahuje ze všech; klíč pásma je hypermarket,
            // jehož PDF budoucích letáků platí pro celé pásmo (PDF se po hypermarketech liší cenou
            // i pultovým zbožím). Kódy musí sedět s tabulkou stores (migrace 2026_10_10_300000).
            'price_zones' => [
                4005 => [4001, 4002, 4003, 4005, 4026],
                4007 => [4004, 4006, 4007, 4008, 4009, 4010, 4011, 4012, 4014, 4015, 4019],
            ],
            // Souběžné požadavky na katalogy hypermarketů — stránka katalogu trvá ~2,4 s, 16 hypermarketů
            // po jednom by se do limitu cronu (cron.time_limit_seconds) nevešlo
            'house_concurrency' => 4,
            // Nejvíc, co API dovolí
            'page_size' => 200,
            // Typ ceny akce; VKP0 (pult, platnost do 9999) ani ZTP0 (doprodej) akce z letáku nejsou
            'action_price_types' => ['VKA0'],
            // Skupiny zboží (první 3 znaky `warengroup`), které se nesledují: oblečení (700, 701, 707),
            // obuv (710), bytový textil (654, 661, 706), kabelky a kufry (675). Potraviny, drogerie, krmiva
            // a domácí potřeby zůstávají.
            'excluded_ware_groups' => ['654', '661', '675', '700', '701', '706', '707', '710'],
            'ware_group_prefix_length' => 3,
            'offers_page_url' => 'https://www.globus.cz/globus/hypermarket/akcni-nabidka',
            // Akce budoucích letáků z PDF (R88): API vrací jen akce, které už platí. Stahuje se PDF
            // jen u letáků, které ještě nezačaly (začátek po místním dnešku); seznam má ~25 letáků
            'leaflets_path' => 'actionOffers',
            'leaflets_page_size' => 50,
            // Typy letáků z PDF. „theme“ je část hlavního letáku (ID „<hlavní>-N“, 2–15 jeho stran,
            // isComplete false) — stáhne se, jen když jeho hlavní leták v seznamu není
            'pdf_leaflet_types' => ['mainFlyer', 'theme', 'catalogue'],
            'pdf_main_type' => 'mainFlyer',
            'pdf_theme_type' => 'theme',
            'pdf_catalogue_type' => 'catalogue',
            // Katalogy jen s potravinami, drogerií, úklidem a krmivy (název „41_26_K2_Nápoje“); elektro,
            // textil, hračky ani zahrada ne — oblečení a textil vyřazuje i R46, zbytek nemá cenu za jednotku
            'pdf_catalogue_pattern' => '/_(Nápoje|Úklid|PET|Drogerie|Potraviny|Káva|Vín)/iu',
            // Hlavní leták má 170–250 ověřených akcí (měření R88); méně = změněné rozvržení nebo rozbitý
            // parser. Stažení pak skončí chybou, aby import akce letáku neoznačil jako stažené (R16)
            'pdf_main_min_offers' => 50,
        ],
        'billa' => [
            // Product-discovery API jako Penny, ale s celým katalogem (R48); akce vybere parser
            'offers_source' => BillaOfferSource::class,
            'has_store_formats' => false,
            // Část akcí platí jen v e-shopu (odznak eshop-only) — uživatel je může skrýt (R19)
            'has_eshop' => true,
            'base_url' => 'https://www.billa.cz',
            'products_api_path' => '/api/product-discovery/products',
            'product_url_path' => '/produkt/',
            // Nejvíc, co API dovolí (víc = 400)
            'page_size' => 500,
            // Štítky akce u price.regular; pt-abverkauf (doprodej) akce není
            'promotion_tags' => ['pt-aktion', 'pt-multi'],
            'loyalty_tag' => 'pt-loyalclub',
            'eshop_only_badge' => 'eshop-only',
            // Akce na množství od tolika kusů; „pt-multi“ s 0,001 kg u váženého zboží je obyčejná akce
            'multibuy_min_quantity' => 2,
            // API nemá platnost akcí — akční týden jako leták: středa (ISO 3) až úterý
            'week_start_iso_day' => 3,
            // Konec akce je jen odhad (pokračující akce se prodlužují, R54) — neupozorňovat,
            // že končí (centrum upozornění, R74)
            'estimated_validity' => true,
            // Platnost odvozujeme sami: akce, která se stejnou cenou pokračuje do dalšího týdne,
            // prodlouží svůj řádek, místo aby vznikla „nová“ (R54, ImportChainOffers::continuePrevious)
            'extends_continuing_offers' => true,
            'offers_page_url' => 'https://www.billa.cz/akcni-letaky',
            // ~25 stránek po ~1 MB — pauza kratší než výchozí, ať stažení nepřesáhne limit hostingu (O8)
            'request_delay_ms' => (int) env('LETAKY_BILLA_REQUEST_DELAY_MS', 1000),
            // Akce letáků, které ještě nezačaly, z PDF (R89): API ukazuje jen dnešní stav. Seznam letáků
            // je stránka offers_page_url (karty „Platí od středy 7. 10. do úterý 13. 10. 2026“), PDF se stáhne
            // jen u letáku se začátkem po místním dnešku. Odkaz karty vede na stránku letáku s přímým
            // odkazem na PDF (view.publitas.com, 8–55 MB)
            'pdf_url_pattern' => '#https://view\.publitas\.com/\d+/\d+/pdfs/[0-9a-f-]+\.pdf#',
            // Karty letáků: velký a malý leták, leták BILLA klub a katalogy. Speciály jsou otevření
            // jednotlivých prodejen (/akcni-letaky/special-…) — místní akce, ne celostátní
            'pdf_leaflet_paths' => ['#^/letaky-billa\?tab=#', '#^/akcni-letaky/letak-billa-klub#', '#^/akcni-letaky/katalog-#'],
            // Katalogy bez potravin (podle názvu karty „Katalog: …“) se nestahují — nemají cenu
            // za jednotku a v katalogu API by se párovaly špatně (jako R46 u Globusu)
            'pdf_excluded_titles' => '/(drogerie|kosmetik|elektro|textil|oblečen|hračk|zahrad|domácnost|škol|sport|dekorac|nádobí|vánoční\s+dekor)/iu',
            // Velký leták má ~240 ověřených dlaždic (měření R89); méně = změněné rozvržení nebo rozbitý
            // parser. Stažení pak skončí chybou, aby import akce letáku neoznačil jako stažené (R16)
            // Pozná se podle adresy karty (…/velky-letak, …/velky-letak-nasledujici) — název karty se mění:
            // 28. 10. 2026 „Aktuální leták“ místo „Velký leták“ a pojistka podle názvu se tiše vypnula (R177)
            'pdf_main_path' => '#/velky-letak(?:-nasledujici)?$#',
            'pdf_main_min_items' => 40,
            // Text akce na množství z letáku ve tvaru API („od 2 ks: 13,90 Kč“, R48)
            'pdf_multibuy_text' => 'od %d ks',
            // Předběžné ID akce z letáku s jinou platností než akční týden (víkend, katalog) — API ji
            // po začátku převezme (OfferData::$supersedes, R88, R89)
            'pdf_provisional_prefix' => 'letak-',
        ],
        'albert' => [
            // Akce s cenou z PDF letáku (R86) a text stránek pro zmínky bez ceny (R27, R36) z prohlížeče
            // Publitas. Nula akcí je chyba jako u ostatních obchodů (R54) — rozbitý parser by jinak
            // všechny akce Albertu označil jako stažené (R16)
            'offers_source' => AlbertOfferSource::class,
            'has_store_formats' => true,
            'has_eshop' => false,
            'api_url' => 'https://www.albert.cz/api/v1/',
            // locationType v GraphQL => formát prodejny (App\Enums\StoreFormat)
            'location_types' => ['HYPERMARKET' => 'hypermarket', 'SUPERMARKET' => 'supermarket'],
            // Soubory prohlížeče letáku (viewUrl z GraphQL + cesta)
            'spreads_path' => 'spreads.json',
            // Metadata letáku s odkazem na PDF (config.downloadPdfUrl); PDF má 25–45 MB a stahuje se
            // s letaky.http.pdf_timeout_seconds
            'data_path' => 'data.json',
            'page_path' => 'page/%d',
            'page_image_base_url' => 'https://letaky.albert.cz',
            // Náhled stránky (151 × 263 px) — stačí na kartu zmínky
            'page_image_size' => 'at200',
            'request_delay_ms' => (int) env('LETAKY_ALBERT_REQUEST_DELAY_MS', 500),
        ],
        'hruska' => [
            // Jen PDF letáku přes pdftotext (R165): web nemá akce ani API, úvodní stránka odkazuje na PDF
            // aktuálního letáku (11–16 MB, 12 stran). Leták neplatí v prodejnách Hruška Mini a Partner
            'offers_source' => HruskaOfferSource::class,
            'has_store_formats' => false,
            'has_eshop' => false,
            'base_url' => 'https://mojehruska.cz/',
            // Akce nemají vlastní stránku — odkaz vede na úvodní stránku s letákem
            'offers_page_url' => 'https://mojehruska.cz/',
            // Odkaz na PDF: rok, měsíc nahrání (bez nuly), týden a dvoumístný rok („2026/10/43_26.pdf“),
            // od letáku 46/26 s libovolnou příponou za číslem („2026/11/46_26-web.pdf“, 47/26
            // „47_26-kor11.pdf“, 51/26 „51_26-v2-web.pdf“) — mění se, proto se nekontroluje
            'pdf_url_pattern' => '#https://media\.mojehruska\.cz/(\d{4})/(\d{1,2})/(\d{1,2})_(\d{2})(?!\d)[\w.-]*\.pdf#i',
            // Leták dalšího týdne (od pátku na serveru, bez odkazu): rok a měsíc nahrání, týden, rok2, přípona
            'pdf_url_format' => 'https://media.mojehruska.cz/%d/%d/%d_%02d%s.pdf',
            // Přípony názvu PDF, které se u letáku dalšího týdne zkusí v tomto pořadí: 45/26 byl bez
            // přípony, 46/26 jen „-web“ (bez přípony 404) — nevíme, kterou dostane další
            'pdf_name_suffixes' => ['', '-web'],
            // Leták má ~170 ověřených akcí (měření R165); méně = změněné rozvržení nebo rozbitý parser.
            // Stažení pak skončí chybou, aby import akce letáku neoznačil jako stažené (R16)
            'pdf_min_offers' => 60,
            'request_delay_ms' => (int) env('LETAKY_HRUSKA_REQUEST_DELAY_MS', 1000),
        ],
        'norma' => [
            // Jen PDF letáků přes pdftotext (R166): web nemá akce ani API. Česká část je na německé
            // doméně (norma-online.cz přesměruje), stránka nabídky odkazuje na tento a příští týden
            'offers_source' => NormaOfferSource::class,
            'has_store_formats' => false,
            'has_eshop' => false,
            'base_url' => 'https://www.norma-online.de',
            'offers_page_url' => 'https://www.norma-online.de/cz/angebote/',
            // PDF letáku: rok a ISO týden začátku („2026-44_CZ.pdf“, 27–36 MB, 8 stran)
            'pdf_link_pattern' => '#href="(/cz/angebote/online-prospekt/(\d{4})-(\d{2})_CZ\.pdf)"#',
            // Leták má ~110 ověřených akcí (měření R166); méně = změněné rozvržení nebo rozbitý parser.
            // Stažení pak skončí chybou, aby import akce letáku neoznačil jako stažené (R16)
            'pdf_min_offers' => 40,
            'request_delay_ms' => (int) env('LETAKY_NORMA_REQUEST_DELAY_MS', 1000),
        ],
        'coop' => [
            // Jen PDF letáků přes pdftotext (R167): textovou vrstvu mají na coopclub.cz celostátní leták
            // a regionální letáky Čech, moravská družstva vydávají letáky jako obrázky (bez LLM ne)
            'offers_source' => CoopOfferSource::class,
            'has_store_formats' => false,
            'has_eshop' => false,
            // Seznam letáků: titulek „SČ 22 (od 21.10. do 3.11.)“ a odkaz na stránku letáku
            'feed_url' => 'https://www.coopclub.cz/letaky/feed/',
            // Odkaz na PDF na stránce letáku (složka nahrání nesedí s platností — jen ze stránky)
            'pdf_url_pattern' => '#https://www\.coopclub\.cz/wp-content/uploads/\d{4}/\d{2}/[^"\'\s]+\.pdf#',
            // Sledované letáky podle zkratky v titulku RSS; celostátní leták se zpracuje první (R167).
            // TIP a TUTY jsou jen obrázky
            'leaflets' => ['CSC', 'SČ', 'JČ', 'VČ', 'ZČ'],
            'national_leaflet' => 'CSC',
            // Prodejny (R169): kde akce letáku platí, říká stránka prodejny — odkaz „…/letaky/sc-aktualni-letak/“
            // => zkratka letáku. Seznam ~1 450 prodejen je jeden JSON ve stránce stores_url
            'stores_source' => CoopStoreSource::class,
            'stores_url' => 'https://www.coopclub.cz/prodejny/',
            'store_page_url' => 'https://www.coopclub.cz/prodejny/%s/',
            'leaflet_slugs' => ['csc' => 'CSC', 'sc' => 'SČ', 'jc' => 'JČ', 'vc' => 'VČ', 'zc' => 'ZČ'],
            // Leták VČ žádná stránka prodejny neodkazuje (ověřeno 25. 10. 2026) — prodejna bez odkazu na
            // jakýkoli leták ho dostane podle družstva z patičky letáku („SD Nová Paka, SD v Pardubicích,
            // COOP Dvůr Králové“; na stránce prodejny „COOP Pardubice, družstvo“ apod.)
            'leaflet_cooperatives' => [
                'VČ' => '/Nová Paka|Pardubic|Dvo(?:ře|ůr) Králové/u',
            ],
            // Stránek prodejen je ~1 450 — jedno stažení obnoví jen tolik nejstarších (zbytek příští
            // běh cronu), ať se vejde do limitu požadavku (cron.time_limit_seconds) a coopclub.cz nezatíží
            'store_lists_per_run' => 120,
            'store_page_delay_ms' => (int) env('LETAKY_COOP_STORE_PAGE_DELAY_MS', 500),
            // Seznam letáků prodejny starší než tohle se nebere v úvahu — obnova všech trvá ~1,5 dne
            'store_offers_max_age_hours' => 96,
            // Akce dostanou prodejny, jen když je čerstvý seznam letáků aspoň u takového podílu prodejen
            // (jinak, např. hned po nasazení, platí všude) — chybějící prodejna by akce neviděla
            'store_lists_min_share' => 0.9,
            // /health/tasks (R170): obnova všech prodejen trvá ~1,5 dne, seznam platí 96 h
            'store_lists_health_hours' => 60,
            // Prodejna bez sledovaného letáku (Terno, TIP, TUTY, Morava) má ve výběru poznámku
            'store_note_without_lists' => true,
            // Leták má 45–75 ověřených akcí (měření R167); méně = změněné rozvržení nebo rozbitý parser.
            // Stažení pak skončí chybou, aby import akce letáku neoznačil jako stažené (R16)
            'pdf_min_offers' => 25,
            'request_delay_ms' => (int) env('LETAKY_COOP_REQUEST_DELAY_MS', 1000),
        ],
        'kosik' => [
            // Online supermarket (R179): JSON API webu po odděleních akcí (~70 požadavků, ~1 330 akcí).
            // Všechny akce jsou jen s doručením (online_only) — přepínač „akce jen z e-shopu“ v Mých
            // obchodech by u čistého e-shopu nedával smysl, skrýt je jde filtrem „Bez e-shopu“
            'offers_source' => KosikOfferSource::class,
            // Vypnutý (R191): Košík dává nepřihlášenému ceník a akce podle IP a oblast doručení jde nastavit jen
            // přes chráněný našeptávač adres — server dostával jinou oblast než Praha. Zapne LETAKY_ENABLED_CHAINS=kosik
            'enabled_by_default' => false,
            'has_store_formats' => false,
            'has_eshop' => false,
            // Akce nemá začátek, jen „Akce platí do 10. 11.“ — začátek je den stažení a pokračující akce
            // se stejnou cenou prodlouží svůj řádek (R54), jinak by byla každý den „nová“
            'extends_continuing_offers' => true,
            'base_url' => 'https://www.kosik.cz',
            'page_api_path' => '/api/front/page/products/flexible',
            // Další stránka: POST {cursor, limit}
            'more_api_path' => '/api/front/products/more',
            'offers_slug' => 'akce',
            'offers_page_url' => 'https://www.kosik.cz/akce',
            // Nejvíc, co API dovolí (víc = 400)
            'page_size' => 30,
            // Oddělení akcí (`akce/{oddělení}`) — celá kategorie „akce“ se kurzorem stáhnout nedá. Tematické
            // výběry (Vánoce, Svatý Martin…) jsou podmnožiny oddělení
            'departments' => [
                'ovoce-a-zelenina', 'maso-drubez-a-ryby', 'mlecne-a-chlazene', 'trvanlive', 'napoje',
                'uzeniny-a-lahudky', 'pekarna-a-cukrarna', 'drogerie', 'mrazene', 'domacnost-a-zahrada',
                'deti', 'zdravi-a-zivotni-styl', 'mazlicci',
            ],
            // Oddělení, která se vědomě nestahují (jen jejich počet do pojistky úplnosti): lékárna Dr. Max
            // je jiný prodejce (vendorId 2) s léky a doplňky stravy
            'excluded_departments' => ['lekarna-dr-max'],
            // Prodejce Košík; položky jiných prodejců se vynechají
            'vendor_id' => 1,
            // Oddělení musí pokrýt aspoň (1 − podíl) všech akcí kategorie „akce“ (jinak přibylo oddělení)
            // a nepřevedených položek smí být nejvýš tolik (jiný popisek platnosti) — stažení jinak skončí
            // chybou, aby import zbytek akcí neoznačil jako stažené (R16)
            'max_missing_share' => 0.05,
            // Pojistka proti nekonečnému kurzoru — největší oddělení (trvanlivé, ~500 akcí) má ~17 stránek
            'max_pages_per_department' => 60,
            // Konec akce „Akce platí do 10. 11.“ (den, měsíc; rok chybí)
            'valid_to_pattern' => '/do\s+(\d{1,2})\.\s*(\d{1,2})\./u',
            // Konec, který letos minul nejvýš před tolika dny, je skončená akce (popisek se ještě nezměnil);
            // starší datum je konec v příštím roce („do 5. 1.“ v prosinci)
            'past_end_tolerance_days' => 31,
            // Zboží na kusy vážené („Citron, 1 ks“, cca 140 g): cena je za odhadovaný kus, bere se cena za kg
            'estimated_weight_prefix' => 'cca',
            'kilogram_unit' => 'kg',
            // Adresa obrázku má místo rozměrů zástupný text
            'image_size_placeholder' => 'WIDTHxHEIGHT',
            'image_size' => '300x300',
            'request_delay_ms' => (int) env('LETAKY_KOSIK_REQUEST_DELAY_MS', 500),
        ],
        'rohlik' => [
            // Online supermarket (R180): JSON API webu — ID akcí po odděleních, k nim ceny s typy akcí
            // a detaily produktů po dávkách (~180 požadavků, ~3 100 produktů v akci)
            'offers_source' => RohlikOfferSource::class,
            // Obchodní podmínky Rohlik.cz (čl. 2 c) zakazují automatizované získávání obsahu bez písemného
            // souhlasu — souhlas obchodu přišel v listopadu 2026, do té doby byl vypnutý (R180, R189)
            // Vypnutý (R191): nabídka po 4 oblastech doručení se liší o 5–13 % a pevná oblast (R190) neodpovídá
            // každému uživateli — kvalita dat víc škodila, než pomáhala. Zapne LETAKY_ENABLED_CHAINS=rohlik
            'enabled_by_default' => false,
            'has_store_formats' => false,
            // Všechno jsou akce s doručením (online_only) — přepínač „akce jen z e-shopu“ jako u Košíku ne
            'has_eshop' => false,
            // Akce nemá začátek, jen konec (validTill) — začátek je den stažení a pokračující akce se stejnou
            // cenou prodlouží svůj řádek (R54)
            'extends_continuing_offers' => true,
            'base_url' => 'https://www.rohlik.cz',
            // ID produktů v akci oddělení (typ kategorie „sales“ — filtr ?filter=options:sales API tiše
            // ignoruje a vrátí celý katalog)
            'sales_ids_path' => '/api/v1/categories/sales/%d/products',
            // Ceny a akce produktů (sales[] s typem) a detaily (název, balení, značka, obrázek), po dávkách
            'prices_path' => '/api/v1/products/prices',
            'products_path' => '/api/v1/products',
            'product_url' => 'https://www.rohlik.cz/%d-%s',
            // Oblast nabídky (R190): sklad nastavený relaci na začátku stažení — bez něj Rohlík přiřadí
            // sklad podle IP serveru. Oblasti 24. 11. 2026: 8799 a 8810 Čechy – Východ (Praha 8…),
            // 8791 a 8801 Čechy – Západ (Praha 7…), 8793 Morava – Brno, 8802 Morava – Ostrava
            'warehouse_id' => 8799,
            'warehouse_name' => 'Čechy – Východ',
            'warehouse_set_path' => '/services/frontend-service/warehouse/%d/set',
            'session_cookie' => 'PHPSESSION',
            'cookie_domain' => 'www.rohlik.cz',
            // Web nemá stránku všech akcí — zdroj odkazuje na úvodní stránku
            'offers_page_url' => 'https://www.rohlik.cz/',
            'page_size' => 100,
            'batch_size' => 50,
            // Pojistka proti nekonečnému stránkování — největší oddělení (nápoje, ~920 akcí) má 10 stránek
            'max_pages_per_department' => 30,
            // Hlavní oddělení (ID kategorie => název pro zdrojovou kategorii akce)
            'departments' => [
                300101000 => 'Pekárna a cukrárna',
                300102000 => 'Ovoce a zelenina',
                300103000 => 'Maso a ryby',
                300104000 => 'Uzeniny a lahůdky',
                300105000 => 'Mléčné a chlazené',
                300106000 => 'Trvanlivé',
                300107000 => 'Mražené',
                300108000 => 'Nápoje',
                300109000 => 'Drogerie',
                300110000 => 'Dítě',
                300111000 => 'Domácnost a zahrada',
                300112000 => 'Zvíře',
            ],
            // Akce pro všechny (kusová cena): týdenní a dlouhodobá. Ne: premium (jen předplatitelé Xtra,
            // „−10 % pro vás“), babyClub, sameDayDeliveryDiscount, expiration, groupDiscount (R180)
            'offer_sale_types' => ['sale', 'longtermAction'],
            // Akce na množství („Kup 3“, triggerAmount = počet kusů)
            'multibuy_sale_type' => 'multipack',
            'multibuy_text' => 'od %d ks',
            // Prodejce Rohlík; produkty partnerů a produkty jen pro Xtra (premiumOnly) se vynechají
            'seller_id' => 1,
            'kilogram_unit' => 'kg',
            // Produktů s akcí, ke kterým chybí detail nebo konec akce, smí být nejvýš tolik — jinak se API
            // změnilo a stažení skončí chybou (R16)
            'max_missing_share' => 0.05,
            'request_delay_ms' => (int) env('LETAKY_ROHLIK_REQUEST_DELAY_MS', 300),
        ],
        'tesco' => [
            'offers_source' => TescoOfferSource::class,
            'has_store_formats' => true,
            'has_eshop' => true,
            'eshop_api_url' => 'https://xapi.tesco.com/',
            // Veřejný klíč z HTML e-shopu (mangoApiKey), může se změnit
            'eshop_api_key' => env('TESCO_API_KEY'),
            'eshop_page_size' => 200,
            'eshop_product_url' => 'https://nakup.itesco.cz/groceries/cs-CZ/products/',
            'eshop_promotions_url' => 'https://nakup.itesco.cz/groceries/cs-CZ/promotions',
            'leaflets_api_url' => 'https://api.prod.retail.tesco.com/marketing/leaflets-be/graphql',
            // ID produktu v letáku a v e-shopu se shodují v posledních 8 číslicích (ZDROJE_DAT.md)
            'leaflet_product_id_suffix_length' => 8,
        ],
    ],

    /*
    | Cron URL pro produkci (R20, R38) — WebAdmin Websupportu umí jen zavolat URL.
    | Token: docker compose exec app php -r "echo bin2hex(random_bytes(24));"
    | Prázdný token cron URL vypíná (odpovídají 404).
    */
    /*
    | Účet uživatele (R40). Profilový obrázek ořízne a zmenší prohlížeč na čtverec
    | size_px (hosting nemusí mít knihovnu na úpravu obrázků), server ho jen ověří.
    */
    'account' => [
        'avatar' => [
            'directory' => 'avatars',
            'size_px' => 256,
            'max_kilobytes' => 512,
            'mimes' => ['webp', 'png', 'jpg'],
        ],
        // Nabídka hranic minimální slevy v Mých slevách (R41), v procentech
        'min_discount_options' => [10, 20, 30, 50],
        // Poslední aktivita (R84): zapíše se nejvýš jednou za tolik sekund (ne při každém
        // požadavku) a „online“ je uživatel s aktivitou za posledních tolik minut
        'presence' => [
            'touch_interval_seconds' => 60,
            'online_minutes' => 5,
        ],
    ],

    /*
    | Přehled uživatelů pro admina (R84, /uzivatele): stránkování, hledání a okna aktivity
    | v souhrnu nahoře (aktivní za posledních N dní).
    */
    'users' => [
        'per_page' => 50,
        'search_max_length' => 100,
        'active_days' => [1, 7, 30],
    ],

    /*
    | E-mailový souhrn nových akcí (R42). Cron ho volá každou hodinu od 6:30 do 22:30 (R54, R58)
    | — jedno volání zpracuje dávku uživatelů, kterým je čas a od jejichž posledního souhrnu
    | doběhlo stažení akcí; interval je o pár hodin kratší než den / týden, aby posun cronu
    | souhrn nepřeskočil. Okno začíná po ranním stažení, takže denní souhrn chodí ráno.
    */
    'digest' => [
        // Uživatelů na jedno volání: vejde se do limitu běhu (~1 s na e-mail) i do limitu
        // Websupportu 300 e-mailů za hodinu ze schránky
        'users_per_run' => 100,
        'interval_hours' => [
            // Okamžité upozornění (R58): po stažení, které přineslo nové akce, ale nejvýš jednou za hodinu
            'instant' => 1,
            'daily' => 20,
            'weekly' => 164,
        ],
        // O kolik dřív než po intervalu smí přijít další souhrn (R170) — cron „hned“ běží každou
        // hodinu a čas souhrnu kolísá o délku předchozích kroků; bez rezervy vypadne každá druhá hodina
        'interval_tolerance_minutes' => 10,
        // Kolik akcí jedné hlídané položky e-mail vypíše (zbytek odkaz na Moje slevy)
        'max_offers_per_item' => 5,
    ],

    /*
    | Import akcí (ImportChainOffers). Chybí-li v novém stažení víc než tento podíl neskončených
    | akcí obchodu, zdroj nejspíš vrátil jen část nabídky — chybějící se neoznačí jako stažené
    | (R16) a stažení skončí jako částečné (R54). Běžně chybí jednotky procent; Globus po vyřazení
    | oblečení 24 %, výpadek jednoho ze dvou letáků Penny kolem 50 %.
    */
    'import' => [
        'max_withdrawn_share' => 0.4,
        // Akce, které se u žádného obchodu neukládají (R181, ExcludedOffers): erotické pomůcky — s vysokou
        // slevou by se dostaly do Nejlepších slev týdne a na úvodní stránku. Kondomy, lubrikanty a intimní
        // gely ne (běžná drogerie). Vzor nad názvem akce; prázdný = nic se nevyřazuje
        'excluded_name_pattern' => '/\b(?:vibrátor\w*|masturbátor\w*|erotick\w*|vibrační\s+(?:kroužek|masér|vajíčko)\w*)/iu',
        // Zámek jednoho stažení obchodu (R57): delší než limit běhu cronu (cron.time_limit_seconds),
        // aby nevypršel během stažení; stažení „běží“ déle než tohle = nedoběhlo, označí se jako chyba
        'lock_seconds' => 600,
        // Kolik sekund zámku musí po stažení zbývat na zápis (R170) — jinak se nic neuloží; čekání
        // na síť se do limitu PHP nepočítá a zámek by mohl vypršet uprostřed zápisu
        'write_reserve_seconds' => 120,
        // Kolikrát zkusit zápis stažení při deadlocku se souběžným stažením jiného obchodu (R173,
        // 25. 10. 2026 Billa a Penny spuštěné ručně za sebou)
        'transaction_attempts' => 3,
    ],

    /*
    | „Je to opravdu sleva?“ (R59, App\Domain\Offers\PriceHistory): s dřívějšími akcemi stejné
    | položky u stejného obchodu za kolik týdnů zpátky se cena akce porovná.
    */
    'price_history' => [
        'weeks' => 12,
        // Historie cen produktu napříč obchody (R198) se ukáže, až když byl v akci aspoň v tolika týdnech
        'product_min_weeks' => 4,
        // U zboží po jednom kusu jen s podobnými cenami (rozptyl jako násobek mediánu, PriceSpread::$ratio) —
        // avokádo 1,2, kiwi 1,3, ale LEGO 1,8 a nářadí 3,9 jsou směs různých věcí
        'single_piece_max_spread' => 1.5,
        // Skončená akce v méně prodejnách se nepočítá — Globus doprodává v jednom hypermarketu
        // třeba vejce po 1 Kč jediný den, to není cena, kterou si šlo koupit
        'min_stores' => 4,
        // Skončená akce levnější než tento podíl mediánu akcí stejného zboží (název a balení) v obchodě se
        // nepočítá (R201). Skutečné slevy bývají nejhlouběji na 0,48 (chipsy za 29,90 místo 61,90 Kč)
        'same_item_min_ratio' => 0.4,
        // Posoudit jde až od tolika akcí stejného zboží — ze dvou se nepozná, která cena je chybná
        'same_item_min_offers' => 3,
    ],

    /*
    | Nákupní seznam (R61): nejvýš tolik akcí na uživatele.
    */
    'shopping_list' => [
        'max_items' => 200,
        // Nejvyšší množství položky (R133) — počet kusů nebo balení
        'max_quantity' => 99,
    ],

    /*
    | Kam na nákup (R204, App\Domain\Shopping\Trip): do kterých nejvýš dvou obchodů jet s vybranými
    | položkami. Úspory jsou v haléřích na množství zboží z hlavního obchodu.
    */
    'shopping_trip' => [
        // Nejvíc položek jednoho nákupu
        'max_items' => 40,
        // Druhý obchod se nabídne, až když dá aspoň tolik; tolik se počítá i za položku navíc
        'min_saving' => 2000,
        // Kvůli menší úspoře se položka z hlavního obchodu do druhého nepřesune
        'min_item_saving' => 100,
        // Kolik jiných výrobků u položky nabídnout na výměnu
        'max_alternatives' => 8,
        // Výchozí nákup, dokud si člověk nevybere sám (nepřihlášený, nebo bez hlídaných položek)
        'sample_products' => [
            'Máslo', 'Polotučné mléko', 'Eidam', 'Vejce', 'Šunka', 'Kuřecí prsa', 'Jablka',
            'Pivo', 'Mletá káva', 'Toaletní papír',
        ],
    ],

    /*
    | Aplikace v telefonu (PWA, R66): service worker (/sw.js) a offline režim. Stránky v seznamu
    | offline_paths si service worker ukládá a bez připojení ukáže poslední verzi; ostatní
    | stránky ukážou bez připojení stránku „Jste offline“. Po network_timeout_ms bez odpovědi
    | serveru (slabý signál v obchodě) dostane uživatel uloženou verzi a nová se uloží na příště.
    */
    'pwa' => [
        'offline_paths' => ['/', '/seznam', '/hlidam'],
        'network_timeout_ms' => 4000,
        // Po návratu do aplikace z pozadí se stránka načte znovu, když je starší než tohle —
        // nainstalovaná aplikace nemá tlačítko pro obnovení a v telefonu běží klidně dny
        'refresh_after_minutes' => 30,
        // Nová verze po nasazení (R78): SPA se sama nenačítá znovu, takže se prohlížeč na nový
        // service worker zeptá při návratu do aplikace a pak po tolika minutách v popředí
        'update_check_minutes' => 15,
        // Výzva k přidání na plochu (R139): po kolika dnech se po „Teď ne“ vrátí — po prvním zavření
        // za 3 dny, pak za 7, 14 a dál vždy za 30 (kdo ji opakovaně zavírá, toho přestane otravovat)
        'install_prompt_snooze_days' => [3, 7, 14, 30],
        // Úvodní obrazovka iPhonu při spuštění z plochy — iOS ji nebere z manifestu, chce obrázek
        // přesně na rozlišení displeje: [šířka, výška v CSS px, hustota]. Obrázky
        // public/images/brand/splash-{šířka}x{výška}x{hustota}.png kreslí resources/brand/splash.html
        // (jméno bez „-“ a osmi znaků před příponou — .htaccess by ho jako build cachoval napořád).
        'startup_images' => [
            [440, 956, 3],
            [402, 874, 3],
            [430, 932, 3],
            [393, 852, 3],
            [428, 926, 3],
            [390, 844, 3],
            [414, 896, 3],
            [375, 812, 3],
            [414, 896, 2],
            [375, 667, 2],
        ],
    ],

    /*
    | Upozornění v telefonu — web push (R66). Klíče VAPID vygeneruje `php artisan letaky:push-keys`
    | (veřejný jde do prohlížeče, soukromý jen do .env); bez nich je funkce vypnutá. Cron
    | /cron/send-digests pošle po stažení s novými akcemi upozornění dávce uživatelů, nejvýš
    | jednou za interval_hours. Upozornění se smí posílat jen na adresy push služeb prohlížečů
    | (allowed_hosts, i subdomény) — jinak by šlo server přimět posílat požadavky kamkoli (SSRF).
    */
    'push' => [
        'vapid' => [
            'public_key' => env('LETAKY_VAPID_PUBLIC_KEY'),
            'private_key' => env('LETAKY_VAPID_PRIVATE_KEY'),
        ],
        // Jak dlouho push služba upozornění drží pro vypnutý telefon (sekundy) — ráno je včerejší pozdě
        'ttl_seconds' => 43200,
        'timeout_seconds' => 10,
        'users_per_run' => 200,
        'interval_hours' => 1,
        // Rezerva intervalu jako u souhrnu (digest.interval_tolerance_minutes, R170)
        'interval_tolerance_minutes' => 10,
        // Kolik akcí upozornění vypíše (zbytek „a další…“) — text v telefonu má pár řádků
        'max_offers' => 3,
        'max_subscriptions_per_user' => 10,
        'allowed_hosts' => [
            'fcm.googleapis.com',
            'android.googleapis.com',
            'updates.push.services.mozilla.com',
            'push.apple.com',
            'notify.windows.com',
        ],
    ],

    /*
    | Chyby aplikace adminům (R154, ErrorAlerts): každá výjimka, která jde do logu, se zapíše
    | adminům do centra upozornění a hned do telefonu — na hostingu bez SSH log nikdo nečte.
    | Stejná chyba (třída, soubor, řádek) jednou za repeat_minutes, všech nejvýš max_per_hour
    | za hodinu. Výchozí stav jen na produkci; lokálně LETAKY_ERROR_ALERTS=true.
    */
    'error_alerts' => [
        'enabled' => (bool) env('LETAKY_ERROR_ALERTS', env('APP_ENV') === 'production'),
        'repeat_minutes' => 1440,
        'max_per_hour' => 5,
        // Text výjimky může obsahovat celý dotaz SQL — do záznamu jen začátek
        'message_length' => 600,
    ],

    /*
    | Centrum upozornění (R74, /upozorneni). Cron /cron/send-digests po stažení s novými akcemi
    | zapíše každému uživateli záznam (i bez zapnutých upozornění v telefonu nebo e-mailu);
    | upozornění v telefonu se pak skládá ze záznamů. Po dávkách jako souhrny (R54). Odpoledne
    | zapíše i akce z nákupního seznamu, které zítra končí (bez obchodů s odhadovanou platností).
    | Starší záznamy maže denní úklid (/cron/prune-sessions) — doba je v zásadách (kap. 3).
    */
    'notifications' => [
        // Horní mez dávky — skutečnou velikost určuje časový rozpočet cronu (cron.work_seconds, R106)
        'users_per_run' => 1000,
        'retention_days' => 30,
        // Kolik posledních záznamů stránka ukáže (za 30 dní jich bývá pár za den)
        'max_listed' => 100,
        // Akce z nákupního seznamu, které zítra končí (etapa 11b): jednou denně od této hodiny
        // místního času — cron běží do 22:30, odpoledne je čas akci ještě koupit
        'ending_soon' => [
            'from_hour' => 16,
        ],
        // Hlídané akce a akce ze seznamu, které dnes začínají a známe je dopředu (R76): jednou
        // denně od této hodiny místního času — ráno, před nákupem, po ranním stažení
        'starting_today' => [
            'from_hour' => 7,
        ],
        // Zprávy od nás (etapa 11d): délky polí formuláře a kolik znaků textu ukáže seznam
        // záznamů a upozornění v telefonu
        'announcement' => [
            'title_max_length' => 120,
            'body_max_length' => 1000,
            'url_max_length' => 500,
        ],
        'announcement_excerpt' => 140,
    ],

    /*
    | Akce, které ještě nezačaly (R76). „Vyplatí se počkat“ v Mých slevách: budoucí akce hlídané
    | položky je za jednotku levnější než nejlevnější akce, která platí dnes, aspoň o tolik procent
    | (menší rozdíl nestojí za čekání). Porovnávají se jen ceny za stejnou jednotku.
    */
    'upcoming' => [
        'wait_min_saving_percent' => 10,
    ],

    'cron' => [
        'token' => env('LETAKY_CRON_TOKEN'),
        // Limit běhu jednoho volání — stažení Tesca trvá ~45 s; hosting ho může omezit i tak (O8)
        'time_limit_seconds' => 180,
        // Rozpočet dávek uživatelů v /cron/send-digests (R106): s rezervou pod limitem běhu, kroky
        // (záznamy, končící, začínající, souhrny, telefon) si ho dělí rovným dílem
        'work_seconds' => 150,
        // Zámek cronu upozornění proti souběžnému spuštění (R113) — vyprší sám, kdyby hosting
        // proces ukončil dřív, než ho uvolní; delší než limit běhu
        'lock_seconds' => 300,
        // Uživatel, u kterého zpracování v kanálu padá (R106): po tolika chybách za sebou se jeho
        // čas posune (nebo se do konce dne vynechá), ať není první v každé dávce
        'user_failures' => [
            'max_attempts' => 3,
            'remember_hours' => 24,
        ],
    ],

    /*
    | Přehled kvality dat (R129, /kvalita-dat): statistika letáků za každé stažení (leaflet_stats).
    | Graf ukáže history_runs posledních stažení, starší řádky než retention_days maže denní úklid.
    |
    | Propad (upozornění adminům jako výpadek, R126):
    | - akcí: stažení letáku uložilo o víc než offers_drop_share méně akcí než nejvíc z předchozích
    |   offers_baseline_runs stažení téhož letáku (jen letáky, které měly aspoň min_offers akcí);
    |   akce letáku, které převzal web obchodu (Lidl, R136), se počítají k letáku;
    | - ověřených cen (PDF/SVG): podíl ověřených je o víc než verified_drop_share nižší než medián
    |   ostatních letáků obchodu za verified_baseline_days (nový leták s jiným rozvržením nemá
    |   vlastní historii), bez nich nejvyšší podíl předchozích stažení téhož letáku; jen leták
    |   s aspoň min_candidates nalezenými cenami (titulní strana, malé letáky kolísají).
    | - zvláštní letáky (název nebo adresa podle special_leaflet_pattern — katalogy: vánoční Albertu,
    |   „Katalog Itálie“ Billy, tematické Globusu) mají jiné zboží, dárková balení bez ceny za
    |   jednotku: ověřené ceny jen proti
    |   vlastním předchozím stažením a do mediánu ostatních se nepočítají (R176);
    | - v poslední den platnosti letáku se propad akcí nehlásí — obchod odebírá skončené akce (R176);
    |   akce letáku, které od porovnávaných stažení normálně skončily (valid_to před dneškem), se
    |   k dnešnímu počtu přičtou — trvalé dávky (e-shop Tesca, akční nabídka Globusu) po výměně týdne (R178).
    |
    | Podezřelé ceny (price_outliers, R196; jen přehled, upozornění nechodí): cena za jednotku aspoň
    | min_ratio× nižší nebo vyšší než medián akcí produktu se stejnou jednotkou, a zároveň dál než
    | spread_factor obvyklých rozptylů cen produktu. Produkt s méně než min_offers akcemi se
    | neposuzuje, vypíše se nejvýš shown levných a shown drahých.
    */
    'data_quality' => [
        'history_runs' => 14,
        'retention_days' => 90,
        'offers_drop_share' => 0.3,
        'offers_baseline_runs' => 3,
        'min_offers' => 10,
        'verified_drop_share' => 0.3,
        'verified_baseline_days' => 14,
        'min_candidates' => 20,
        'special_leaflet_pattern' => '/katalog/iu',
        'price_outliers' => [
            'min_offers' => 5,
            'min_ratio' => 3.0,
            'spread_factor' => 3.5,
            'shown' => 50,
        ],
    ],

    /*
    | Hlídání stahování (/health/imports): obchod bez úspěšného stažení za tuto dobu = výpadek;
    | ostatní úlohy cronu hlídá /health/tasks (R115).
    | Cron stahuje jednou až dvakrát denně, rezerva na jeden vynechaný běh.
    */
    'health' => [
        'max_import_age_hours' => 26,
        // Obchod bez jediné dnes platné akce je výpadek od této hodiny (R200) — leták skončí o půlnoci,
        // nový stáhne ranní cron (4:45–6:50)
        'missing_offers_from_hour' => 8,
        // Seznamy akcí prodejen mají limit u obchodu (sources.<obchod>.store_lists_health_hours, R170)
        // Ostatní úlohy cronu (/health/tasks, R115): poslední úspěšný běh starší = výpadek.
        // Klíče = App\Enums\CronTask
        'max_task_age_hours' => [
            // Cron upozornění běží každou hodinu 6:30–22:30, přes noc je pauza 8 hodin
            'notifications' => 9,
            'ending_soon' => 9,
            'starting_today' => 9,
            'digest' => 9,
            'push' => 9,
            'health_alerts' => 9,
            // Úklid jednou denně (3:15), rezerva na posun cronu
            'maintenance' => 26,
            // Kategorie 1. v měsíci — 32 dní
            'categories' => 768,
        ],
    ],

    /*
    | Kategorie katalogu = strom e-shopu Tesco (R28). Oddělení s marketingovými výběry
    | („Top výběr“, „Novinky“) se nepřebírají. Nepotravinové oddělení „Domov a zábava“ ano
    | (R174 — katalog má od R135 i nářadí, textil a spotřebiče), jen bez sekcí (2. úroveň
    | kteréhokoli oddělení), které v letácích nemají zboží.
    */
    'categories' => [
        'excluded_roots' => ['Top výběr', 'Novinky'],
        'excluded_sections' => ['Knihy, noviny a časopisy', 'TESCO Mobile'],
    ],

    /*
    | Prodejny (R49): kolik si jich uživatel u obchodu nejvýš vybere.
    */
    'stores' => [
        'max_selected' => 10,
        // Zmizí-li ze seznamu prodejen obchodu víc než tento podíl, nic se nesmaže a stažení skončí
        // chybou (R170) — změněný formát stránky by jinak smazal prodejny i výběr uživatelů natrvalo
        'max_closed_share' => 0.1,
    ],

    /*
    | Katalog produktů (R29, R30) — správa pro admina.
    */
    'catalog' => [
        // Kolik nalezených nabídek se ukáže při ručním přiřazování k produktu
        'search_results' => 20,
        'per_page' => 50,
        'search_max_length' => 100,
        // Ikona dlaždice oddělení v Hlídám (R47, DepartmentIcon.vue) podle názvu oddělení ze
        // stromu Tesca; oddělení, které tu není, dostane ikonu „other“
        'department_icons' => [
            'Ovoce a zelenina' => 'produce',
            'Mléčné, vejce a margaríny' => 'dairy',
            'Pekárna' => 'bakery',
            'Maso a lahůdky' => 'meat',
            'Mražené' => 'frozen',
            'Trvanlivé' => 'pantry',
            'Nápoje' => 'drinks',
            'Speciální výživa' => 'special',
            'Úklid' => 'cleaning',
            'Drogerie' => 'drugstore',
            'Dítě' => 'baby',
            'Zvíře' => 'pets',
            'Domov a zábava' => 'home',
        ],
    ],

    /*
    | Úvodní stránka pro nepřihlášené (R44): kolik akcí s nejvyšší slevou ukázat a z kolikrát
    | většího výběru je brát (ať se v ukázce vystřídají obchody). Od R137 jedna řada po čtyřech;
    | první dvě z různých obchodů visí i u maskota v hlavním pruhu.
    |
    | Živá ukázka hlídání (R90): nabídne demo_products produktů katalogu s nejvíc akcemi
    | (prvních demo_preselected je předvybraných), vybrat jde nejvýš demo_max_products a ukáže
    | nejvýš demo_offers nejlevnějších akcí za jednotku (po jedné na produkt).
    |
    | Hra „Co je levnější?“ (R90): quiz_rounds dvojic akcí stejného produktu z různých obchodů
    | s cenou za kilo nebo litr, jejichž cena za jednotku se liší aspoň o quiz_min_difference_percent;
    | dvojice se berou z quiz_candidate_products produktů s nejvíc akcemi a mění se každý den.
    |
    | Cache (R95, LandingSnapshot): data z akcí do dalšího stažení, nejdéle cache_minutes —
    | pojistka pro úpravy katalogu a akce stažené obchodem mezi staženími.
    */
    'landing' => [
        'cache_minutes' => 15,
        'top_offers' => 4,
        'top_offers_candidates_factor' => 5,
        'demo_products' => 8,
        'demo_preselected' => 2,
        'demo_max_products' => 8,
        'demo_offers' => 4,
        'quiz_rounds' => 5,
        'quiz_min_difference_percent' => 10,
        'quiz_candidate_products' => 40,
        'quiz_units' => ['kg', 'l'],
    ],

    /*
    | Nejlepší slevy týdne (R128, /tyden/2026-41): nahoře top_offers akcí s nejvyšší slevou
    | a obrázkem napříč obchody (z jednoho obchodu nejvýš top_max_per_chain — Kaufland má
    | vysoké slevy na maso a jinak by žebříček zabral), pod tím chain_offers nejlepších slev každého obchodu; obojí
    | z candidates_factor× většího výběru (stejné názvy po prodejnách Kauflandu, střídání obchodů).
    | Výsledek v cache do dalšího stažení, nejdéle cache_minutes (jako úvodní stránka, R95).
    */
    'weekly' => [
        'top_offers' => 12,
        'top_max_per_chain' => 3,
        'chain_offers' => 6,
        'candidates_factor' => 5,
        'cache_minutes' => 15,
    ],

    /*
    | Hledání ve Všech akcích a v Hlídám (R71). Našeptávač ukáže nejvýš tolik produktů katalogu
    | a akcí; prázdné pole oblíbené produkty (nejvíc akcí). Oprava překlepu jen u slov od
    | typo_min_length znaků, do typo_short_word_length znaků o 1 změnu, delší o 2. Slovník
    | se staví z aktuálních akcí a drží v cache. Náhled vlastních slov ukáže pár příkladů.
    */
    'search' => [
        'suggest_products' => 4,
        'suggest_offers' => 5,
        'popular_products' => 6,
        'typo_min_length' => 3,
        'typo_short_word_length' => 3,
        'vocabulary_cache_minutes' => 60,
        'preview_examples' => 3,
        // Kdy byla položka naposledy v akci (R104) — hledá se jen v akcích skončených za tolik
        // dní; celá historie by při psaní znamenala průchod celou tabulkou (R113)
        'preview_history_days' => 365,
    ],

    /*
    | security.txt (RFC 9116, R68): platnost (pole Expires) dní od dneška — RFC doporučuje
    | méně než rok; jazyky, ve kterých jde chybu nahlásit.
    */
    'security_txt' => [
        'expires_days' => 180,
        'languages' => 'cs, en',
    ],

    /*
    | Omezení počtu požadavků za minutu, u e-mailů za hodinu (R45, R67, App\Support\RateLimits).
    | Běžný uživatel se k limitům nepřiblíží; brání hádání hesel a tokenu cronu, zahlcení
    | našeptávače a vyčerpání limitu e-mailů hostingu (300 za hodinu ze schránky).
    */
    'rate_limits' => [
        'public_per_minute' => 120,
        'suggestions_per_minute' => 60,
        'cron_per_minute' => 20,
        'writes_per_minute' => 60,
        // Čtení stránek přihlášeného (GET, R170) — klepání po stránkách se k limitu nepřiblíží
        'reads_per_minute' => 240,
        'sensitive_writes_per_minute' => 5,
        // Formuláře, které posílají e-mail (registrace, obnova hesla, ověření, změna e-mailu), za hodinu (R67)
        'emails_per_hour' => 10,
    ],

    /*
    | Stránkování s „Načíst další“ (R43) — Všechny akce i katalog: nejvýš tolik stránek
    | najednou; kolik čísel stránek ukázat kolem načteného rozsahu (vždy i první a poslední).
    */
    'pagination' => [
        'max_loaded_pages' => 10,
        'page_link_neighbours' => 1,
    ],

    /*
    | Přehled nabídek.
    */
    'offers' => [
        'per_page' => 50,
        'search_max_length' => 100,
        // Našeptávač a živé hledání: od kolika znaků (počty návrhů v search, R71)
        'suggest_min_length' => 2,
        // Čerstvé akce: zveřejněné za posledních tolik dní — nahoře v řazení „Doporučené“ (R100)
        // a filtr „Nové“ (R101)
        'fresh_days' => 2,
        // Filtr „Končí brzy“ (R101): platnost končí dnes nebo do tolika dní
        'ending_soon_days' => 2,
        // Odkaz akce na stránku letáku (karta „Do letáku“, jinak „Do obchodu“, R110): akce z PDF
        // a SVG letáků Albertu, Lidlu a Penny; akce z letáku Billy, Tesca a Globusu vedou na web
        'leaflet_link_prefixes' => [
            'https://letaky.albert.cz/',
            'https://www.lidl.cz/l/cs/letak/',
            'https://files.rewe.co.at/PennyIntLeaflet/',
            // Hruška: akce jsou jen v letáku, odkaz vede na úvodní stránku s ním (R165)
            'https://mojehruska.cz/',
            // Norma: stránka s letáky (R166)
            'https://www.norma-online.de/cz/angebote/',
            // COOP: stránka letáku na coopclub.cz (R167)
            'https://www.coopclub.cz/letaky/',
        ],
        // Text akce na více kusů verzálkami bez diakritiky (Tesco menu e-shopu „PECIVO+NAPOJ“):
        // slova, která před převodem na větu dostanou diakritiku (PromotionText, R101)
        'promotion_text_words' => [
            'PECIVO' => 'PEČIVO',
            'NAPOJ' => 'NÁPOJ',
        ],
        // Surová odpověď obchodu (`raw`) slouží k ladění a přepočtu aktuálních akcí; u akcí
        // skončených před tolika dny ji denní úklid vyprázdní (R113) — tvořila víc než polovinu tabulky
        'raw_retention_days' => 60,
        // Úklid prochází jen akce skončené tolik dní před hranicí (R170) — rezerva na vynechané
        // běhy denního cronu; starší akce už vyprázdnil dřívější úklid
        'raw_prune_window_days' => 30,
        // Vyprázdnění `raw` po dávkách, ať úklid nedrží zámek tabulky dlouho
        'raw_prune_batch' => 2000,
    ],

    /*
    | Skupiny akcí (R50, R189, App\Domain\Matching\OfferGroups): akce ze skupiny se ukáže jen
    | u hlídání ze stejné skupiny. Hlídání „hovězí“ by jinak našlo „Friskies hovězí v želé“
    | i „HiPP BIO Dýně, brambory a hovězí maso“, „Exotické ovoce“ osvěžovač Air Wick „maracuja
    | a tropické mango“. Akce patří do první skupiny (v tomto pořadí), jejíž kategorie obchodu
    | nebo slovo v textu sedí (`offer_words`: začátek slova bez diakritiky a interpunkce, mezera
    | na konci = celé slovo) a žádné z `except_words` ne; hlídání do skupiny, když jeho hledané slovo začíná slovem
    | z `rule_words`. Pozor na dvojznačná slova: „podestýlk“ (vejce z podestýlky), „dog“
    | (Bull Dog sprej) — krmivo ověřeno na všech akcích 3. 10. 2026, ostatní 24. 11. 2026.
    */
    'offer_groups' => [
        // Krmivo pro zvířata (R50)
        'pets' => [
            'categories' => [
                'Pro kočky', 'Pro psy', 'Pro hlodavce', 'Pro ptáky',                  // Tesco
                'Krmivo pro kocky', 'Krmivo pro psy', 'Hlodavci, ptaci, akvaristika',   // Globus
                'Konzervy a kapsičky', 'Suché krmivo', 'Pamlsky a jiné',                // Billa (Mazlíčci)
                'Zvíře', 'Mazlíčci',                                                    // Rohlík, Košík (oddělení)
            ],
            'offer_words' => [
                'pro psy', 'pro psa', 'pro pejsk', 'pro kocky', 'pro kocku', 'pro kocicky', 'pro kotata',
                'pro stenata', 'pro hlodavce', 'pro ptaky', 'pro morcata', 'krmivo', 'granule', 'pamlsek',
                'pamlsky', 'stelivo', 'friskies', 'cesar ', 'felix ', 'whiskas', 'pedigree', 'sheba', 'kitekat',
                'purina', 'dreamies', 'perfect fit', 'darling', 'chappi', 'frolic', 'adventuros', 'akinu',
                'meat care', 'vitakraft', 'catsan', 'gourmet gold',
            ],
            // Hlídání je o zvířatech, když některé hledané slovo začíná takhle
            'rule_words' => [
                'krmiv', 'granul', 'pamlsk', 'kock', 'kocic', 'kotat', 'pes', 'psi', 'psy', 'pejsk', 'stenat',
                'hlodav', 'ptac', 'ptak', 'steliv', 'friskies', 'cesar', 'felix', 'whiskas', 'pedigree', 'sheba',
                'kitekat', 'purina', 'dreamies', 'darling', 'chappi', 'frolic', 'vitakraft', 'brit',
            ],
        ],
        // Dětská výživa (R189): značky a slova příkrmů — patří jen k hlídání dětské výživy a kapsiček.
        // Dětské svačiny (Mogli, Goodies) ne — jsou to běžné křupky a preclíky. Ne „kojen“ (kojenecká
        // voda, prací prostředek na kojenecké prádlo) ani „měsíců“ (sýr zrající 16 měsíců); „hipp “ jako
        // celé slovo (Kinder Happy Hippo). Kosmetika těchže značek (HiPP Babysanft) do skupiny nepatří
        'baby_food' => [
            'categories' => [],
            'offer_words' => [
                'hipp ', 'babybio', 'beggs', 'ella s kitchen', 'smileat', 'salvest', 'bionek', 'gerber',
                'nutrilon', 'sunar', 'hami ', 'bebivita', 'bebevita', 'beba ', 'deva bio', 'prikrm', 'presnidav',
                'kasick', 'mesice ', 'hamanek',
            ],
            'except_words' => [
                'babysanft', 'ubrous', 'sampon', 'sprchov', 'pletov', 'toaletni', 'zubni', 'praci', 'plen', 'mydl',
            ],
            'rule_words' => [
                'prikrm', 'presnid', 'kasick', 'hami', 'sunar', 'gerber', 'hipp', 'nutrilon', 'bebivita',
                'bebevita', 'smootik', 'beba', 'kojen', 'kapsick',
            ],
        ],
        // Vůně do domácnosti (R189): osvěžovače, difuzéry a vonné svíčky „s vůní manga“ patří jen
        // k hlídání osvěžovačů, svíček a perliček
        'home_fragrance' => [
            'categories' => [],
            'offer_words' => ['air wick', 'airwick', 'ambi pur', 'glade ', 'osvezovac', 'difuz', 'vonn', 'yankee candle'],
            // I produkty, ke kterým vonné zboží patří: čistič WC (Ambi Pur WC), dezinfekce (Sanytol osvěžovač),
            // aviváž (Lenor vonné perličky), myčka (osvěžovač myčky), sezónní výzdoba (halloweenská svíčka)
            'rule_words' => [
                'osvezovac', 'glade', 'wick', 'ambi', 'difuz', 'svick', 'perlick', 'vonn', 'wc', 'toalet',
                'dezinf', 'avivaz', 'lenor', 'myck', 'cistic', 'halloween', 'vanoc', 'advent',
            ],
        ],
    ],

    /*
    | Zmínky v letácích bez ceny (R27). Stránky s receptem vyjmenovávají suroviny („vejce“,
    | „máslo“), které v akci nejsou — poznají se podle těchto frází (bez ohledu na diakritiku).
    */
    'mentions' => [
        'excluded_page_phrases' => ['postup přípravy', 'nákupní seznam', 'recept na'],
        // Vyloučené slovo položky do tolika slov před hledaným slovem nebo za ním zmínku vyřadí
        // („Orion Kofila Banány v čokoládě“ u Banánů, R107); dál na stránce už patří jinému produktu
        'exclude_window_words' => 4,
    ],

    /*
    | Hlídané položky (R18, R31) — produkt z katalogu, nebo vlastní slova (zápis viz
    | App\Domain\Matching\WatchRule). Výchozí produkty katalogu jsou v Database\Seeders\CatalogSeeder.
    */
    'watch' => [
        'max_items_per_user' => 50,
        'name_max_length' => 100,
        // = délka sloupců pravidel v products a watch_items (R135, víno podle odrůd)
        'keywords_max_length' => 500,
        // Nejdelší hledané slovo aspoň takhle dlouhé — jedno písmeno nebo číslice by pustily
        // do předvýběru skoro všechny nabídky (R54, App\Rules\SearchableKeywords); „wc“ projde
        'min_search_word_length' => 2,
        // „Tohle ne“ (R125): kolik slov z názvu akce nabídnout k vyloučení a nejkratší takové
        // slovo — krátké („bez“, „s“) by skrylo i akce, které uživatel chce
        'exclusion_suggestions' => 6,
        'exclusion_min_length' => 3,
        'exclusion_word_max_length' => 40,
    ],

    /*
    | Hlídání na e-mail bez hesla (R202, App\Domain\EmailWatch): nepřihlášený zadá e-mail u produktu
    | katalogu a hlídání potvrdí odkazem z e-mailu. Vypnutí (LETAKY_EMAIL_WATCH=false) skryje formulář
    | — „Hlídat“ pak vede na registraci; správa a zrušení z odeslaných e-mailů fungují dál.
    | Limity brání zasypání cizí adresy a vyčerpání limitu schránky (300 e-mailů za hodinu);
    | adresa je v počítadle jen jako otisk.
    */
    'email_watch' => [
        'enabled' => (bool) env('LETAKY_EMAIL_WATCH', true),
        // Nabízené četnosti (DigestFrequency) a předvybraná
        'frequencies' => ['weekly', 'daily'],
        'default_frequency' => 'weekly',
        // Platnost odkazu pro potvrzení hlídání a odkazu na dokončení účtu
        'confirm_link_hours' => 48,
        'account_link_minutes' => 60,
        // Potvrzovacích e-mailů a odkazů na účet na jednu adresu za den a všem dohromady za hodinu
        'emails_per_address_per_day' => 5,
        'emails_per_hour_total' => 60,
        // Vyčerpaný společný limit ohlásí adminům (R203) nejvýš jednou za tolik hodin
        'limit_alert_repeat_hours' => 6,
    ],

    /*
    | Návrhy, co hlídat (R148, App\Domain\Shopping\WatchSuggestions): co si uživatel opakovaně
    | dává do nákupního seznamu. Zásah se počítá nejvýš jednou za hit_interval_hours, po
    | window_days bez zásahu se počítá znovu (úklid takový návrh smaže); návrh se ukáže od
    | min_hits zásahů, nejvýš max_shown najednou. Zavřený návrh úklid smaže po dismiss_days
    | (pak se může vrátit). Stejné min_hits a window_days platí i pro opakované hledání,
    | které se počítá jen v prohlížeči (resources/js/lib/search.js). Doby jsou v zásadách (kap. 3).
    */
    /*
    | Odběr akcí přes RSS (R149, App\Domain\Offers\OfferFeed): kolik nejnovějších akcí kanál
    | obchodu nebo produktu nese a jak dlouho smí čtečka a cache odpověď držet (stažení
    | akcí běží několikrát denně, častější dotazy by nic nového nepřinesly).
    */
    'feed' => [
        'items' => 50,
        'cache_seconds' => 3600,
    ],

    /*
    | Hledání bez výsledků (R171, App\Domain\Catalog\SearchMisses): ve Všech akcích a v Hlídám
    | se souhrnně počítá, co nic nenašlo — admin to vidí v katalogu jako podklad pro nové produkty.
    | Jeden člověk (relace) se u stejného textu započítá nejvýš jednou za dedupe_hours; admin vidí
    | jen hledání od min_hits výš (jedno hledání nic neříká a mohlo by prozradit konkrétního člověka).
    */
    'search_misses' => [
        // Kratší text se nezapíše — při psaní by se počítalo každé písmeno
        'min_length' => 3,
        'min_hits' => 2,
        'dedupe_hours' => 24,
        'retention_days' => 90,
        // Kolik hledání admin v katalogu vidí (nejčastější)
        'shown' => 50,
        // Z kolika posledních řádků se přehled skládá (sloučení začátků slov při psaní)
        'scan_rows' => 2000,
    ],

    'watch_suggestions' => [
        'min_hits' => 2,
        'hit_interval_hours' => 12,
        'window_days' => 60,
        'dismiss_days' => 180,
        'max_shown' => 3,
    ],

    /*
    | Průvodce prvním nastavením nového účtu (R153, App\Domain\Account\Onboarding): produkty
    | katalogu na výběr v prvním kroku (podle názvu, seskupené po odděleních) — běžný nákup,
    | ne nejvíc akcí (podle počtu akcí by nahoře byly LEGO a spotřebiče). Od min_items vybraných
    | položek už průvodce nepobízí, ať vybere víc. Odkaz z ukázky na úvodní stránce předá do
    | registrace nejvýš max_prefill produktů (?hlidat=1,2,3).
    */
    'onboarding' => [
        'min_items' => 3,
        'max_prefill' => 8,
        'products' => [
            'Polotučné mléko', 'Máslo', 'Jogurt', 'Tvaroh', 'Eidam', 'Mozzarella', 'Vejce',
            'Kuřecí prsa', 'Vepřové maso', 'Hovězí maso', 'Šunka',
            'Rohlíky', 'Chléb',
            'Banány', 'Jablka', 'Rajčata', 'Brambory',
            'Pivo', 'Minerální voda', 'Coca-Cola', 'Mletá káva', 'Zrnková káva',
            'Těstoviny', 'Rýže', 'Čokoláda', 'Chipsy',
            'Prací prostředek', 'Toaletní papír', 'Zubní pasta', 'Šampon',
            'Krmivo pro kočky', 'Krmivo pro psy',
        ],
    ],

    // Hlášení chyb v akcích od uživatelů (R125)
    'offer_reports' => [
        'note_max_length' => 500,
        // Nejvíc hlášení od jednoho uživatele za den — ochrana proti zahlcení fronty admina
        'max_per_user_per_day' => 30,
        // Kolik znaků popisu od uživatele se vejde do upozornění adminům v telefonu
        'push_note_length' => 120,
    ],

];
