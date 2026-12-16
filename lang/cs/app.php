<?php

/**
 * Texty aplikace Slevohlídka.
 *
 * Skupina `ui` se sdílí do Vue přes Inertia (HandleInertiaRequests) a čte se
 * helperem `t()` z resources/js/lib/i18n.js.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

return [

    'meta' => [
        'description' => 'Slevohlídka — rychlý lovec slev. Hlídá akce z letáků obchodů Kaufland, Tesco, Albert, Lidl, Penny, Globus, Billa, Hruška, Norma a COOP.',
    ],

    // Hlavička HTML pro vyhledávače a sdílení (R45, App\Support\Seo\SeoMeta). Titulek do 60 znaků,
    // popis do 160 (delší Google zkrátí, R68). Titulek veřejných stránek dostává i Vue (seoTitle).
    'seo' => [
        'pages' => [
            'home' => [
                'title' => 'Slevohlídka — akce z letáků Kauflandu, Tesca, Lidlu a dalších',
                'heading' => 'Slevy z letáků na to, co opravdu kupujete',
                'description' => 'Akce z letáků Kauflandu, Tesca, Albertu, Lidlu, Penny, Globusu, Billy, Hrušky, Normy a COOP. Hlídáme, co kupujete, a ukážeme cenu za kilo nebo litr. Zdarma.',
            ],
            'offers' => [
                'title' => 'Všechny akce z letáků · Slevohlídka',
                'heading' => 'Všechny akce z letáků',
                'description' => 'Aktuální akce z letáků Kauflandu, Tesca, Albertu, Lidlu, Penny, Globusu, Billy, Hrušky, Normy a COOP — s cenou za kilo nebo litr a cenou s kartou.',
            ],
            'offers_chain' => [
                'title' => 'Akce z letáku :chain tento týden · Slevohlídka',
                'heading' => 'Akce z letáku :chain',
                'description' => 'Aktuální akce :chain na jednom místě — s cenou za kilo nebo litr a cenou s věrnostní kartou. Přehled od Slevohlídky.',
            ],
            // Akce produktu katalogu na čisté adrese /akce/pivo (R94)
            'offers_product' => [
                'title' => ':product v akci — kde je nejlevněji · Slevohlídka',
                'heading' => ':product v akci',
                'description' => ':product v akci: kde je nejlevněji a za kolik. Ceny z letáků Kauflandu, Tesca, Albertu, Lidlu, Penny, Globusu, Billy, Hrušky, Normy a COOP, i za kilo nebo litr.',
                // S dnes platnou akcí (R158, R195, ProductOfferSummary): cena nejvýhodnější akce
                // za kilo, litr nebo kus („69,90 Kč/kg“) a počet akcí, v popisu ta akce a další obchody
                'title_offers' => ':product v akci od :price — :count akce · Slevohlídka|:product v akci od :price — :count akce · Slevohlídka|:product v akci od :price — :count akcí · Slevohlídka',
                'description_offers' => ':product v akci: nejvýhodněji teď :chain za :price:unit_price, platí do :date:others',
                'description_unit_price' => ' (:price za :unit)',
                'description_others' => ' Dál v akci: :chains.',
            ],
            // Stránka prodejny /akce/kaufland/trutnov (R172) — „Kaufland Trutnov leták“ se hledá často
            'offers_store' => [
                'title' => ':chain_name :store — akce z letáku tento týden · Slevohlídka',
                'heading' => 'Akce :chain :store',
                'description' => 'Akce z letáku :chain v prodejně :store, které tu tento týden platí — i ty, které nejsou ve všech prodejnách. S cenou za kilo nebo litr a cenou s věrnostní kartou.',
            ],
            'terms' => [
                'title' => 'Podmínky užití · Slevohlídka',
                'heading' => 'Podmínky užití',
                'description' => 'Podmínky užití služby Slevohlídka — co služba dělá a co ne, správnost cen převzatých z letáků, uživatelský účet, e-maily a upozornění.',
            ],
            'privacy' => [
                'title' => 'Zásady zpracování osobních údajů · Slevohlídka',
                'heading' => 'Zásady zpracování osobních údajů',
                'description' => 'Jaké osobní údaje Slevohlídka zpracovává, proč a jak dlouho, komu je předává, jaké používá cookies a jaká máte práva.',
            ],
            'contact' => [
                'title' => 'Kontakt · Slevohlídka',
                'heading' => 'Kontakt',
                'description' => 'Kdo Slevohlídku provozuje a jak se nám ozvat — chybná cena, nápad, spolupráce s obchody nebo dotaz k osobním údajům.',
            ],
            // Nejlepší slevy týdne (R128) — :number a :year ISO týdne, :range dny („5.–11. 10. 2026“)
            'weekly' => [
                'title' => 'Nejlepší slevy :number. týdne :year · Slevohlídka',
                'heading' => 'Nejlepší slevy týdne :range',
                'description' => 'Nejvyšší slevy z letáků Kauflandu, Tesca, Albertu, Lidlu, Penny, Globusu, Billy, Hrušky, Normy a COOP v týdnu :range — žebříček obchodů.',
            ],
            // Kam na nákup (R204) — stránka bez výběru v adrese
            'shopping_trip' => [
                'title' => 'Kam na nákup? Kde je dnes nejvíc slev · Slevohlídka',
                'heading' => 'Kam dnes na nákup?',
                'description' => 'Naťukejte, co potřebujete koupit, a Slevohlídka řekne, do kterého obchodu jet: kde je toho dnes v akci nejvíc a nejlevněji za kilo nebo litr.',
            ],
            // Přihlášení a registrace (noindex) — titulek a nadpis i pro roboty bez JS (R123)
            'login' => [
                'title' => 'Přihlášení · Slevohlídka',
                'heading' => 'Přihlášení',
                'description' => 'Přihlaste se do Slevohlídky — uvidíte akce z letáků na to, co hlídáte, a kde je to nejlevněji za kilo nebo litr.',
            ],
            'register' => [
                'title' => 'Registrace · Slevohlídka',
                'heading' => 'Začněte hlídat slevy',
                'description' => 'Registrace je zdarma. Řeknete, co kupujete, a my pohlídáme akce z letáků Kauflandu, Tesca, Albertu, Lidlu, Penny, Globusu, Billy, Hrušky, Normy a COOP.',
            ],
            'default' => [
                'title' => 'Slevohlídka',
                'heading' => 'Slevohlídka',
                'description' => 'Slevohlídka — rychlý lovec slev. Hlídá akce z letáků obchodů Kaufland, Tesco, Albert, Lidl, Penny, Globus, Billa, Hruška, Norma a COOP.',
            ],
        ],
        // Obsah stránky pro roboty bez JavaScriptu (R94, resources/views/seo/content.blade.php) —
        // Vue ho po načtení odstraní, lidé ho nevidí
        'content' => [
            'offers_title' => 'Aktuální akce',
            'trip_stop' => 'Co dnes koupit v akci: :chain',
            'offers_empty' => 'Teď tu žádná akce není — Slevohlídka hlídá dál.',
            'with_card' => 's kartou :program',
            'discount' => 'sleva :percent %',
            'unit_price' => ':price za :unit',
            'valid' => 'platí :from – :to',
            'next_page' => 'Další stránka',
            'chains_title' => 'Akce podle obchodů',
            'products_title' => 'Akce podle produktů',
            'chain_link' => 'Akce z letáku :chain',
            'product_link' => ':product v akci',
            'faq_title' => 'Časté otázky',
            'operator_title' => 'Kdo Slevohlídku provozuje',
        ],
        'og_image_alt' => 'Slevohlídka — rychlý lovec slev. Maskot s nákupním košíkem a cenovkou.',
        // Poslední oddělovač výčtu („Kaufland, Tesco a Billa“, R158)
        'list_last_separator' => ' a ',
        'organization_description' => 'Slevohlídka hlídá akce z letáků obchodů Kaufland, Tesco, Albert, Lidl, Penny, Globus, Billa, Hruška, Norma a COOP.',
    ],

    // App\Enums\Chain
    'chains' => [
        'kaufland' => 'Kaufland',
        'tesco' => 'Tesco',
        'albert' => 'Albert',
        'lidl' => 'Lidl',
        'penny' => 'Penny',
        'globus' => 'Globus',
        'billa' => 'Billa',
        'hruska' => 'Hruška',
        'norma' => 'Norma',
        'coop' => 'COOP',
        'kosik' => 'Košík.cz',
        'rohlik' => 'Rohlik.cz',
    ],

    // Názvy obchodů ve 2. pádě (Chain::genitive) — „Aktuální akce Kauflandu“
    'chains_genitive' => [
        'kaufland' => 'Kauflandu',
        'tesco' => 'Tesca',
        'albert' => 'Albertu',
        'lidl' => 'Lidlu',
        'penny' => 'Penny',
        'globus' => 'Globusu',
        'billa' => 'Billy',
        'hruska' => 'Hrušky',
        'norma' => 'Normy',
        'coop' => 'COOP',
        'kosik' => 'Košíku.cz',
        'rohlik' => 'Rohlíku.cz',
    ],

    // App\Enums\StoreFormat
    'store_formats' => [
        'hypermarket' => 'Hypermarket',
        'supermarket' => 'Supermarket',
    ],

    // Artisan příkazy importu
    'import' => [
        'offers_done' => ':chain — uloženo nabídek: :count',
        'offers_partial' => ':chain — uloženo nabídek: :count, ale chybějící akce se neoznačily jako stažené (:error)',
        'failed' => ':chain — chyba: :error',
        // Záznam stažení, které hosting ukončil dřív, než se uzavřelo (R57)
        'stuck' => 'Stažení nedoběhlo — proces nejspíš ukončil hosting (časový limit nebo paměť).',
        'unknown_chain' => 'Neznámý obchod nebo obchod bez zdroje „:chain“. Dostupné: :available',
        'categories_done' => 'Kategorie — uloženo: :count',
        'categories_failed' => 'Kategorie — chyba: :error',
        'stores_done' => ':chain — prodejen: :stores, seznamů akcí: :lists',
        // Obchod vypnutý v .env (R155) — cron URL odpoví 200, ať WebAdmin nehlásí chybu
        'chain_disabled' => 'Obchod :chain je vypnutý (LETAKY_DISABLED_CHAINS) — nic se nestáhlo.',
    ],

    // Společné pro všechny e-maily (resources/views/vendor/mail)
    'mail' => [
        'footer' => 'Slevohlídka — rychlý lovec slev',
    ],

    // Právní stránky (R51, resources/legal) — titulky; chybějící údaj provozovatele v textu
    'legal' => [
        'terms' => 'Podmínky užití',
        'privacy' => 'Zásady zpracování osobních údajů',
        'missing' => '[doplnit]',
    ],

    // České chybové stránky (R51, resources/views/errors) — podle kódu, jinak obecné 4xx / 5xx
    'errors' => [
        'home' => 'Zpět na úvodní stránku',
        '403' => ['title' => 'Sem je vstup jen pro zasvěcené', 'text' => 'Na tuhle stránku nemáte oprávnění. Jestli si myslíte, že sem patříte, zkuste se přihlásit.'],
        '404' => ['title' => 'Tahle stránka nám utekla', 'text' => 'Hledali jsme všude, i v letácích z minulého týdne. Možná zmizela, možná tu nikdy nebyla.'],
        '419' => ['title' => 'Stránka nám trochu vystydla', 'text' => 'Byla otevřená moc dlouho. Načtěte ji znovu a zkuste to ještě jednou.'],
        '429' => ['title' => 'Pomalu, lovče slev!', 'text' => 'Tolik požadavků najednou nestíháme. Dejte nám chvilku na nádech a zkuste to znovu.'],
        '500' => ['title' => 'Tohle se nám nepovedlo', 'text' => 'Na naší straně se něco zadrhlo. Zkuste to prosím za chvilku znovu.'],
        '503' => ['title' => 'Na chvilku jsme zavřeli', 'text' => 'Doplňujeme regály — Slevohlídka bude za pár minut zpátky.'],
        '4xx' => ['title' => 'Tudy cesta nevede', 'text' => 'Požadavek se nepodařilo zpracovat. Zkuste to prosím znovu nebo jinou cestou.'],
        '5xx' => ['title' => 'Tohle se nám nepovedlo', 'text' => 'Na naší straně se něco zadrhlo. Zkuste to prosím za chvilku znovu.'],
    ],

    // llms.txt (R45) — popis webu pro jazykové modely
    'llms' => [
        'summary' => 'Slevohlídka je česká webová aplikace, která každý den stahuje akční nabídky z letáků a e-shopů obchodů Kaufland, Tesco, Albert, Lidl, Penny, Globus, Billa, Hruška, Norma a COOP a ukazuje je přehledně na jednom místě.',
        'about' => 'Přihlášený uživatel si vybere obchody, věrnostní karty a položky, které chce hlídat (produkt z katalogu nebo vlastní slova). Slevohlídka mu pak ukáže jen akce na tyto položky, seřazené podle ceny za kilogram, litr nebo kus, a u akce řekne, jestli je to opravdu sleva oproti dřívějším cenám. Akce si uživatel přidá do nákupního seznamu rozděleného podle obchodů a v obchodě („Jsem v obchodě“) je vidí jako kompaktní seznam. O nových akcích ho Slevohlídka upozorní e-mailem nebo v telefonu. Jde přidat na plochu telefonu jako aplikace; Moje slevy a nákupní seznam fungují i bez signálu. Přehled všech aktuálních akcí je veřejný.',
        'pages_title' => 'Veřejné stránky',
        'home' => 'Úvodní stránka',
        'home_description' => 'co Slevohlídka umí a ukázka akcí s nejvyšší slevou',
        'offers' => 'Všechny akce',
        'offers_description' => 'aktuální akce všech obchodů s hledáním, filtrem obchodu, cenou za jednotku a cenou s věrnostní kartou',
        'chain' => 'Akce :chain',
        'weekly' => 'Nejlepší slevy týdne',
        'products_description' => 'stránka produktu na adrese /akce/<produkt> (třeba /akce/maslo) ukazuje, kde je dnes v akci nejlevněji, nejnižší cenu za posledních 12 týdnů, obvyklou cenu v akci a jak často ho mají jednotlivé obchody v akci',
        'products' => 'Akce a vývoj cen produktu',
        'weekly_description' => 'akce s nejvyšší slevou v aktuálním týdnu napříč obchody i po obchodech, s archivem předchozích týdnů',
        'notes_title' => 'Poznámky k datům',
        'note_prices' => 'Ceny jsou v českých korunách včetně DPH, převzaté z letáků a e-shopů obchodů; závazná je vždy cena v obchodě.',
        'note_validity' => 'U každé akce je uvedena platnost (místní datum, Europe/Prague) a odkaz na zdroj u obchodu.',
        'note_private' => 'Hlídané položky, nastavení a účty uživatelů jsou soukromé a nejsou veřejně dostupné.',
        'note_contact' => 'Kontakt na provozovatele: :email',
        'terms' => 'Podmínky užití',
        'privacy' => 'Zásady zpracování osobních údajů',
        'contact' => 'Kontakt',
        'shopping_trip' => 'Kam na nákup — do kterého obchodu jet s vybranými položkami podle dnešních akcí',
    ],

    // Propady kvality dat v upozornění adminům (R129, DataQuality) — klíč bez čísel pozná, že propad trvá
    'data_quality' => [
        'alert' => [
            'leaflet' => ':chain – :leaflet',
            'key_offers' => ':name: málo akcí',
            'key_verified' => ':name: málo ověřených cen',
            'line_offers' => ':name: :current akcí (předtím až :baseline)',
            'line_verified' => ':name: ověřeno :current % cen (obvykle :baseline %)',
        ],
    ],

    // Úklid osobních údajů po vypršení (R53, PruneExpiredSessions)
    // Odběr akcí přes RSS (R149, App\Domain\Offers\OfferFeed)
    'feed' => [
        'chain_title' => 'Akce z letáku :chain · Slevohlídka',
        'chain_description' => 'Nově zveřejněné akce :chain — s cenou, slevou a platností. Odebírá Slevohlídka.',
        'product_title' => ':product v akci · Slevohlídka',
        'product_description' => ':product: nové akce ve všech obchodech, které sledujeme — s cenou, slevou a platností.',
        'item_title' => ':name — :price',
        'item_title_chain' => ':name — :price (:chain)',
        'item_discount' => 'sleva :percent % z :original',
        'item_loyalty' => 's kartou :program :price',
        'item_validity' => 'platí :from – :to',
        'item_chain' => ':chain',
    ],

    'maintenance' => [
        'sessions_pruned' => 'Úklid — smazáno vypršelých relací: :count',
        'offer_raw_pruned' => 'Úklid — vyprázdněno surových odpovědí starých akcí: :count',
        'leaflet_stats_pruned' => 'Úklid — smazáno starých statistik letáků: :count',
        'watch_suggestions_pruned' => 'Úklid — smazáno starých návrhů, co hlídat: :count',
        'search_misses_pruned' => 'Úklid — smazáno starých hledání bez výsledků: :count',
        'history_refreshed' => 'Úklid — přepočítaná historie cen produktů se změněnými pravidly: :count',
    ],

    // E-mailový souhrn nových akcí (R42, App\Mail\DigestMail)
    'digest' => [
        'subject' => 'Slevohlídka: :count nová akce na hlídané zboží|Slevohlídka: :count nové akce na hlídané zboží|Slevohlídka: :count nových akcí na hlídané zboží',
        'greeting' => 'Ahoj, :name!',
        // Hlídání na e-mail bez hesla (R202) — jméno neznáme
        'greeting_plain' => 'Máme úlovek!',
        'count_first' => ':count akce|:count akce|:count akcí',
        'intro_email_first' => 'Díky, že s námi lovíte slevy. Tohle je v akci právě teď — příště už pošleme jen to, co přibude:',
        'intro_email' => 'Od posledního e-mailu jsme našli tyhle nové akce:',
        'intro' => 'Máme úlovek! Od posledního souhrnu jsme ve vašich obchodech našli tyhle akce:',
        'no_price' => 'cena v letáku',
        'valid_to' => 'do :date',
        // Akce, která ještě nezačala (R76)
        'valid_range' => 'od :from do :to',
        'more' => 'a :count další akce v Mých slevách|a :count další akce v Mých slevách|a :count dalších akcí v Mých slevách',
        'count' => ':count nová|:count nové|:count nových',
        'button' => 'Otevřít Moje slevy',
        // Hlídání na e-mail (R202): cena jen s kartou — kartu uživatele neznáme
        'card_price' => 's kartou :card, bez ní :price',
        'card_only' => 'jen s kartou :card',
        'more_email' => 'a :count další akce na stránce produktu|a :count další akce na stránce produktu|a :count dalších akcí na stránce produktu',
        'button_email' => 'Porovnat všechny akce',
        'footer_email' => 'Tenhle e-mail vám posíláme, protože jste si na slevohlidka.cz nechali hlídat akce — chodí :frequency. Ať se vám nákup vydaří!',
        'unsubscribe_link_email' => 'Zrušit hlídání',
        'settings_link_email' => 'Spravovat hlídání',
        'footer' => 'Tenhle e-mail vám posíláme, protože máte ve Slevohlídce zapnutý souhrn akcí — chodí :frequency. Ať se vám nákup vydaří!',
        'unsubscribe_link' => 'Vypnout souhrn',
        'settings_link' => 'Nastavení účtu',
        'done' => 'Souhrny — odesláno: :count',
        'failed' => 'Souhrny — chyba: :error',
    ],

    // Hlídání na e-mail bez hesla (R202, EmailWatchConfirmMail, EmailAccountLinkMail)
    'email_watch' => [
        // DigestFrequency ve větě („pošleme e-mail jednou týdně“)
        'frequency' => [
            'weekly' => 'jednou týdně',
            'daily' => 'jednou denně',
        ],
        'confirm' => [
            'subject' => 'Potvrďte hlídání: :name',
            'heading' => 'Máme hlídat: :name?',
            'intro' => 'Někdo — nejspíš vy — si na slevohlidka.cz nechal hlídat akce na **:name**. Stačí to potvrdit a nejvýš :frequency vám na tuhle adresu pošleme nové akce z letáků. Když nic nového není, nepíšeme.',
            'button' => 'Potvrdit hlídání',
            'expiry' => 'Odkaz platí :count hodinu.|Odkaz platí :count hodiny.|Odkaz platí :count hodin.',
            'ignore' => 'Nebyli jste to vy? Nic nedělejte — bez potvrzení vám žádné akce posílat nebudeme a adresu si neuložíme.',
        ],
        'account' => [
            'subject' => 'Dokončete si účet ve Slevohlídce',
            'heading' => 'Zbývá jméno a heslo',
            'intro' => 'Na tuhle adresu vám už hlídáme akce e-mailem. Vyberte si jméno a heslo a máte celou Slevohlídku: nákupní seznam, své prodejny a karty i upozornění v telefonu. Co hlídáte, zůstane.',
            'button' => 'Dokončit účet',
            'expiry' => 'Odkaz platí :count minutu.|Odkaz platí :count minuty.|Odkaz platí :count minut.',
            'ignore' => 'Nechtěli jste účet? Nic nedělejte, hlídání běží dál.',
        ],
    ],

    // Centrum upozornění (R74, RecordNewOffers, NotificationPresenter) — nadpisy i pro upozornění v telefonu
    'notifications' => [
        'new_offers' => [
            // Bez slovesa — název hlídané položky bývá i v množném čísle („Sušenky je v akci“, R157)
            'title_one' => 'V akci: :name',
            // Akce je nejlevnější za sledované období (PriceHistory, R59; etapa 11c)
            'title_lowest' => 'Nejlevněji za :weeks týdnů: :name',
            'title_many' => ':count nová akce na hlídané zboží|:count nové akce na hlídané zboží|:count nových akcí na hlídané zboží',
        ],
        'ending_soon' => [
            'title' => 'Zítra končí :count akce z vašeho seznamu|Zítra končí :count akce z vašeho seznamu|Zítra končí :count akcí z vašeho seznamu',
        ],
        // Akce, které dnes začínají a známe je dopředu (R76, RecordStartingOffers)
        'starting_today' => [
            'title' => 'Od dneška platí :count akce, na kterou čekáte|Od dneška platí :count akce, na které čekáte|Od dneška platí :count akcí, na které čekáte',
            'shopping_list' => 'Nákupní seznam',
        ],
        // Jen adminům: nové hlášení chyby v akci (R125, NotifyAdminsOfReport)
        'offer_report' => [
            'title' => 'Nové hlášení chyby v akci',
            'body' => ':reason — :offer (:chain)',
            'note' => '„:note“',
        ],
        // Jen adminům: výpadek stahování nebo úlohy cronu (R126, RecordHealthAlerts)
        'system_alert' => [
            'title' => 'Výpadek: :count věc nefunguje|Výpadek: :count věci nefungují|Výpadek: :count věcí nefunguje',
            'recovered_title' => 'Všechno zase běží',
            'recovered_body' => 'Stahování, úlohy cronu i kvalita dat jsou zase v pořádku. Výpadek měly: :names.',
        ],
        // Jen adminům: vyčerpaný společný limit e-mailů hlídání na e-mail (R203, EmailWatchLimitAlert)
        'email_watch_limit' => [
            'title' => 'Hlídání na e-mail: limit je vyčerpaný',
            'body' => "Během hodiny odešlo :limit e-mailů a další zájemci teď musí počkat. Je o hlídání velký zájem, nebo formulář zkoušejí roboti?\nKolik hlídání přibylo, ukáže filtr „Jen hlídání na e-mail“ v Uživatelích. Formulář vypne LETAKY_EMAIL_WATCH=false v .env, limit je letaky.email_watch.emails_per_hour_total.",
        ],
        // Chyba aplikace z logu (R154, ErrorAlerts) — stejná chyba jednou za den
        'error_alert' => [
            'title' => 'Chyba: :class',
            'location' => 'Místo: :location',
            'request' => 'Požadavek: :method :path',
            'console' => 'Příkaz: :command',
            'query' => 'Chyba databáze SQLSTATE :sqlstate (kód :code)',
        ],
        'done' => 'Centrum upozornění — zapsáno: :count',
        'failed' => 'Centrum upozornění — chyba: :error',
    ],

    // Upozornění adminům na výpadek (R126, RecordHealthAlerts) — výstup cronu
    'health_alerts' => [
        'done' => 'Upozornění adminům na výpadek — upozorněno: :count',
        'failed' => 'Upozornění adminům na výpadek — chyba: :error',
    ],

    // Cron URL a artisan příkazy úloh — souběžné spuštění (R57, R113)
    'cron' => [
        'already_running' => 'Úloha už běží, souběžné spuštění se přeskočilo.',
    ],

    // Končící akce z nákupního seznamu v centru upozornění (R74, RecordEndingOffers) — výstup cronu
    'ending_soon' => [
        'done' => 'Končící akce ze seznamu — zapsáno: :count',
        'failed' => 'Končící akce ze seznamu — chyba: :error',
    ],

    // Dnes začínající akce v centru upozornění (R76, RecordStartingOffers) — výstup cronu
    'starting_today' => [
        'done' => 'Dnes začínající akce — zapsáno: :count',
        'failed' => 'Dnes začínající akce — chyba: :error',
    ],

    // Upozornění v telefonu — web push (R66, SendPushNotifications)
    'push' => [
        'line' => ':name — :price, :chain',
        // Akce nejlevnější za sledované období (etapa 11c)
        'line_lowest' => ':name — :price, :chain · nejlevněji za :weeks týdnů',
        // Dovětek akce, která ještě nezačala (R76)
        'starts' => ':line · od :date',
        'more' => 'a :count další…|a :count další…|a :count dalších…',
        'test_title' => 'Upozornění fungují',
        'test_body' => 'Přesně takhle vám zaťukáme, až bude hlídané zboží v akci.',
        'done' => 'Upozornění v telefonu — odesláno: :count',
        'failed' => 'Upozornění v telefonu — chyba: :error',
        'keys_generated' => 'Klíče VAPID — vložte je do .env (na produkci do .env na hostingu):',
    ],

    // Hlídání stahování (/health/imports) a úloh cronu (/health/tasks, R115) — prostý text pro monitoring
    'health' => [
        'ok' => ':name — OK, naposledy :at',
        'outage' => ':name — VÝPADEK: poslední úspěšné stažení :at',
        'no_offers' => ':name — VÝPADEK: žádná dnes platná akce, poslední úspěšné stažení :at',
        'task_outage' => ':name — VÝPADEK: poslední úspěšný běh :at',
        'failed_after' => ':line (poté chyba :at)',
        'never' => 'nikdy',
        'store_lists' => 'Prodejny :chain',
        // Úlohy cronu na /health/tasks (R115), klíče = App\Enums\CronTask
        'tasks' => [
            'notifications' => 'Centrum upozornění — nové akce',
            'ending_soon' => 'Centrum upozornění — končící akce',
            'starting_today' => 'Centrum upozornění — dnes začínající akce',
            'digest' => 'E-mailové souhrny',
            'push' => 'Upozornění v telefonu',
            'health_alerts' => 'Upozornění adminům na výpadek',
            'maintenance' => 'Denní úklid',
            'categories' => 'Kategorie katalogu',
        ],
    ],

    'admin' => [
        'unknown_user' => 'Účet s e-mailem :email neexistuje.',
        'granted' => ':email teď spravuje katalog produktů.',
        'revoked' => ':email už katalog produktů nespravuje.',
    ],

    'ui' => [
        'app_name' => 'Slevohlídka',
        // Název v hlavičce ve dvou barvách jako v logu (resources/js/Layouts/AppLayout.vue)
        'brand' => [
            'first' => 'Slevo',
            'second' => 'hlídka',
            'tagline' => 'Rychlý lovec slev',
        ],
        'skip_to_content' => 'Přeskočit na obsah',
        'back_to_top' => 'Nahoru na začátek stránky',
        // Šipky posuvného řádku (ScrollRow.vue, R141)
        'scroll_row' => [
            'back' => 'Posunout zpět',
            'forward' => 'Posunout dál',
        ],

        'nav' => [
            'label' => 'Hlavní navigace',
            'open' => 'Otevřít menu',
            'close' => 'Zavřít menu',
            'home' => 'Moje slevy',
            'watch_items' => 'Hlídám',
            'shopping_list' => 'Seznam',
            'preferences' => 'Obchody',
            'offers' => 'Všechny akce',
            'weekly' => 'Slevy týdne',
            'shopping_trip' => 'Kam na nákup',
            'catalog' => 'Katalog',
            // Spodní lišta záložek na telefonu (R66, TabBar.vue) — krátké názvy, ať se jich pět vejde
            'tabs_label' => 'Hlavní stránky',
            'tabs' => [
                'home' => 'Moje slevy',
                'watch_items' => 'Hlídám',
                'shopping_list' => 'Seznam',
                'preferences' => 'Obchody',
                'offers' => 'Akce',
            ],
        ],

        // Aplikace v telefonu (R66): přidání na plochu, offline režim (InstallPrompt, OfflineBar, PhoneAppSettings)
        'pwa' => [
            'install_title' => 'Slevohlídka jako aplikace',
            // Karta výzvy (R139, InstallPrompt.vue): štítek, nadpis, tři výhody, kroky na iPhonu
            'install_eyebrow' => 'Aplikace do telefonu',
            'install_heading' => 'Mějte slevy vždycky po ruce',
            'install_benefits' => [
                'tap' => ['title' => 'Jedním klepnutím', 'text' => 'Ikona na ploše jako každá aplikace'],
                'offline' => ['title' => 'Seznam i bez signálu', 'text' => 'V obchodě odškrtáte nákup offline'],
                'notify' => ['title' => 'Ozve se sama', 'text' => 'Upozornění na nové akce, co hlídáte'],
            ],
            'install_ios_share' => 'Dole v Safari klepněte na Sdílet',
            'install_ios_add' => 'Zvolte Přidat na plochu',
            'install_close' => 'Zavřít — připomeneme později',
            // Ukázka upozornění v ilustraci telefonu
            'install_demo_app' => 'Slevohlídka · teď',
            'install_demo_text' => 'Pivo, které hlídáte, je ve slevě ve 3 obchodech.',
            'install_text' => 'Mějte Slevohlídku po ruce na ploše telefonu — otevře se jedním klepnutím, nákupní seznam funguje i v obchodě bez signálu a o nových akcích vám dá vědět sama.',
            'install' => 'Přidat na plochu',
            'install_later' => 'Teď ne',
            'install_ios_steps' => 'V Safari klepněte dole na Sdílet (čtverec se šipkou) a pak na Přidat na plochu.',
            'install_browser_menu' => 'V menu prohlížeče zvolte Přidat na plochu nebo Nainstalovat aplikaci.',
            'installed' => 'Slevohlídku máte na ploše — lov může začít.',
            'settings_title' => 'Aplikace v telefonu',
            'refreshing' => 'Načítáme stránku znovu…',
            'offline' => 'Jste offline — ukazujeme, co jsme si uložili.',
            'stale' => 'Signál zlobí — ukazujeme uloženou verzi.',
            'fetched_at' => 'Stav z :at.',
            'offline_navigation' => 'Jste offline a tahle stránka není uložená. Moje slevy a nákupní seznam fungují i bez signálu.',
            // Nová verze po nasazení (R78, UpdateBar.vue, PhoneAppSettings.vue)
            'update_available' => 'Máme pro vás novou verzi Slevohlídky.',
            'update_apply' => 'Načíst',
            'version' => 'Verze aplikace :version',
            'update_check' => 'Zkontrolovat aktualizace',
            'update_checking' => 'Kontrolujeme…',
            'update_current' => 'Máte nejnovější verzi, nic čerstvějšího zatím nemáme.',
            'update_found' => 'Našli jsme novou verzi — hned ji načteme.',
        ],

        // Stránka bez připojení (R66, resources/views/pwa/offline.blade.php)
        'offline' => [
            'title' => 'Jste offline',
            'text' => 'Bez signálu tahle stránka nejde. Moje slevy a nákupní seznam ale máte uložené v telefonu — ty fungují i teď.',
            'retry' => 'Zkusit znovu',
        ],

        // Upozornění v telefonu — web push (R66, PhoneAppSettings.vue)
        'push' => [
            'title' => 'Upozornění v telefonu',
            'hint' => 'Jakmile bude hlídané zboží v akci, telefon vám to oznámí — po stažení letáků, nejvýš jednou za hodinu a jen přes den.',
            'enable' => 'Posílat upozornění na toto zařízení',
            'test' => 'Poslat zkušební upozornění',
            'other_devices' => 'Upozornění chodí také na: :devices.',
            'unsupported' => 'Tenhle prohlížeč upozornění bohužel neumí. Zkuste Chrome, Edge, Firefox nebo Samsung Internet.',
            'ios_install_first' => 'Na iPhonu upozornění fungují, jen když máte Slevohlídku přidanou na plochu — pak je zapnete tady v aplikaci.',
            'denied' => 'Upozornění máte pro Slevohlídku v prohlížeči zakázaná. Povolte je v nastavení webu (ikona zámku u adresy) nebo v nastavení telefonu.',
            'failed' => 'Upozornění se nepodařilo nastavit. Zkusíte to ještě jednou?',
            'invalid_endpoint' => 'Upozornění tohoto prohlížeče nepodporujeme.',
        ],

        'catalog' => [
            'title' => 'Katalog produktů',
            // Hledání bez výsledků (R171)
            'search_misses' => [
                'title' => 'Co lidé hledají a nenašli',
                'intro' => 'Hledání ve Všech akcích a v Hlídám, která nenašla nic — od :hits hledání výš, za posledních :days dní. Podklad pro nové produkty katalogu i další obchody.',
                'empty' => 'Zatím nic — všechno, co lidé hledali, se našlo.',
                'hits' => 'hledáno :count×',
                'last_seen' => 'naposledy :date',
                'sources' => [
                    'offers' => 'Všechny akce',
                    'watch' => 'Hlídám',
                ],
                'create' => 'Vytvořit produkt',
                'dismiss' => 'Skrýt',
                'dismiss_confirm_title' => 'Skrýt hledání?',
                'dismiss_confirm' => '„:text“ zmizí z přehledu a další hledání ho nevrátí.',
            ],
            'intro' => 'Produkty, které jde hlídat. Akce se k nim přiřazují podle slov při každém stažení; přiřazení jde ručně opravit v detailu produktu.',
            'empty' => 'Katalog je zatím prázdný.',
            'close_form' => 'Zavřít formulář',
            'search' => 'Hledat v katalogu',
            'search_placeholder' => 'název, kategorie nebo slovo',
            'department' => 'Oddělení',
            'all_departments' => 'Všechna oddělení',
            'count' => ':count produkt|:count produkty|:count produktů',
            'no_results' => 'Hledání neodpovídá žádný produkt.',
            'load_more' => 'Načíst další :count produkt|Načíst další :count produkty|Načíst dalších :count produktů',
            'columns' => [
                'name' => 'Produkt',
                'category' => 'Kategorie',
                'keywords' => 'Hledaná slova',
                'offers' => 'Akce',
                'watchers' => 'Hlídá',
            ],
            'exclude_count' => 'vylučuje :count slovo|vylučuje :count slova|vylučuje :count slov',
            'name' => 'Název',
            'name_hint' => 'Co člověk hledá, bez ohledu na obchod: „Polotučné mléko“, „Coca-Cola Zero“.',
            'category' => 'Kategorie',
            'category_hint' => 'Nepovinné. Strom kategorií e-shopu Tesco.',
            'category_filter' => 'Zúžit kategorie…',
            'no_category' => '— bez kategorie —',
            'match_count' => ':count akce|:count akce|:count akcí',
            'maybe_count' => '+ :count možná|+ :count možná|+ :count možná',
            'add_title' => 'Nový produkt',
            'add' => 'Přidat',
            'edit_title' => 'Pravidla produktu',
            'edit_hint' => 'Po uložení se akce k produktu přiřadí znovu; ruční opravy zůstanou.',
            'save' => 'Uložit',
            'delete' => 'Smazat produkt',
            'delete_confirm_title' => 'Smazat produkt?',
            'delete_confirm' => 'Produkt „:name“ se smaže i s přiřazením akcí. Kdo ho hlídá, dostane jeho pravidla jako vlastní slova.',
            'back' => '← Katalog',
            'assigned' => 'Přiřazené akce',
            'assigned_empty' => 'K produktu teď nepatří žádná akce.',
            'manual' => 'Ručně',
            'exclude' => 'Sem nepatří',
            'excluded' => 'Vyřazené akce',
            'restore' => 'Vrátit',
            'add_offer' => 'Přiřadit akci ručně',
            'include' => 'Sem patří',
            // Co u produktu skrývají uživatelé („Tohle ne“, R125)
            'hidden_by_users' => 'Skryto uživateli: :count',
            'user_words' => 'Uživatelé vylučují',
            'user_words_hint' => 'Kandidáti na vyloučená slova produktu, v závorce počet lidí.',
            'user_word' => ':word (:count)',
        ],

        // Okno s detailem akce po klepnutí na fotku nebo název (R159, OfferDetailSheet)
        'offer_detail' => [
            // Graf cen v akcích (R163, PriceHistoryChart)
            'history_title' => 'Ceny v akcích za posledních :weeks týdnů',
            'history_now' => 'teď',
            'guest_text' => 'Chcete vědět, až bude zase v akci?',
            'guest_cta' => 'Hlídat zdarma',
        ],
        // „Tohle ne“ u akce v Mých slevách a tři tečky na kartě akce (R125)
        'offer_actions' => [
            'menu' => 'Další možnosti akce',
            'dismiss' => 'Tohle ne',
            'title_watch' => 'Tohle ne',
            'title_report' => 'Nahlásit chybu v akci',
            'lead' => 'Akce se ukazuje u „:name“. Co s ní uděláme?',
            'hide_offer' => 'Skrýt jen tuhle akci',
            'similar_title' => 'Skrýt i podobné',
            'similar_hint' => 'Klepněte na slovo, které k „:name“ nepatří — akce s ním už u téhle položky neukážeme.',
            'exclude_word' => 'Skrýt akce se slovem „:word“',
            'report_toggle' => 'Je v akci chyba? Dejte nám vědět',
            'word_not_allowed' => 'Přes tohle slovo položku hledáme, vyloučit ho nejde. Zkuste jiné.',
            // Potvrzení v okně — okno zůstane otevřené, jde pokračovat dalším slovem nebo hlášením
            'offer_hidden' => 'Skryto',
            'offer_hidden_status' => 'Akci jsme u „:name“ skryli.',
            'offer_restored_status' => 'Akce je u „:name“ zpátky.',
            'word_excluded_status' => 'Akce se slovem „:word“ už u „:name“ neukážeme.',
            'word_restored_status' => 'Akce se slovem „:word“ se zase ukážou.',
            'excluded_word' => 'Vyloučeno slovo „:word“ — klepnutím vrátit',
            'report_sent' => 'Díky! Hlášení máme a podíváme se na něj.',
            'words_full' => 'Vyloučených slov je u položky už moc. Některá vraťte v přehledu skrytých.',
            'hidden_title' => 'Skryté akce a slova',
            'hidden_label' => 'Skryté u „:name“: :count',
            'hidden_sheet_title' => 'Skryté u „:name“',
            'hidden_hint' => 'Tohle u položky neukazujeme v Mých slevách, souhrnech ani upozorněních.',
            'hidden_offers' => 'Akce',
            'hidden_words' => 'Slova',
            'restore' => 'Vrátit',
        ],

        // Hlášení chyby v akci (R125)
        'offer_reports' => [
            'intro' => 'Ceny čteme z letáků automaticky a sem tam se spleteme. Díky, že pomáháte.',
            'reason' => 'Co nesedí?',
            'reasons' => [
                'wrong_price' => 'Cena je jiná',
                'wrong_validity' => 'Platí jindy',
                'not_on_sale' => 'Není to akce, nebo v obchodě není',
                'wrong_product' => 'Název, obrázek nebo balení nesedí',
                'other' => 'Něco jiného',
            ],
            'note' => 'Popis (nepovinné)',
            'note_hint' => 'Třeba „v letáku je 39,90 Kč“.',
            'submit' => 'Odeslat hlášení',
            'limit' => 'Dnes od vás máme hlášení opravdu hodně — díky! Další prosím až zítra.',
        ],

        // Hlášení pro admina (R125)
        'reports' => [
            'title' => 'Hlášení',
            'intro' => 'Chyby v akcích, které nahlásili uživatelé, a co u produktů katalogu skrývají.',
            'open_title' => 'Nahlášené chyby',
            'open_count' => ':count akce|:count akce|:count akcí',
            'open_empty' => 'Žádné otevřené hlášení. Paráda.',
            'resolve' => 'Vyřešeno',
            'resolve_hint' => '„Vyřešeno“ jen uzavře hlášení akce, akci samotnou nemění — špatně přiřazenou akci vyřaďte v detailu produktu katalogu. Nové hlášení stejné akce ji sem vrátí.',
            'hidden_title' => 'Skryté akce u produktů katalogu',
            'hidden_hint' => 'Akci, kterou skrylo víc lidí, nejspíš chytají pravidla produktu omylem — v detailu produktu ji vyřaďte, nebo doplňte vyloučené slovo.',
            'hidden_empty' => 'Nikdo zatím u produktu katalogu nic neskryl.',
            'words_title' => 'Vyloučená slova u produktů katalogu',
            'words_hint' => 'Slovo, které vylučuje víc lidí, nejspíš patří mezi vyloučená slova produktu.',
            'words_empty' => 'Nikdo zatím u produktu katalogu žádné slovo nevyloučil.',
            'columns' => [
                'product' => 'Produkt',
                'offer' => 'Akce',
                'word' => 'Slovo',
                'users' => 'Lidí',
            ],
        ],

        // Průvodce prvním nastavením nového účtu (R153, Onboarding.vue)
        'onboarding' => [
            'title' => 'Vítejte',
            'greeting' => 'Vítejte, :name! Nastavíme to za minutu.',
            'greeting_plain' => 'Vítejte! Nastavíme to za minutu.',
            'skip' => 'Přeskočit',
            'progress_label' => 'Postup nastavení',
            'step_done' => 'hotovo',
            'steps' => [
                'items' => 'Co kupujete',
                'chains' => 'Obchody',
                'cards' => 'Karty',
                'notifications' => 'Upozornění',
            ],
            'items_title' => 'Co běžně kupujete?',
            'items_lead' => 'Klepněte na všechno, co se vám hodí. Budeme to hlídat ve všech letácích a ukážeme, kde je to nejlevnější.',
            'picked_label' => 'Vybráno',
            'remove' => 'Odebrat :name',
            'departments_label' => 'Oddělení',
            'tile_none' => 'teď bez akce · hlídáme',
            'chains_title' => 'Kde nakupujete?',
            'chains_lead' => 'Hlídáme všechny obchody. Vypněte ty, kam nechodíte — nebudou vám v Mých slevách překážet.',
            'chain_offers' => ':number akce dnes|:number akce dnes|:number akcí dnes',
            'chains_stores_hint' => 'Konkrétní prodejnu si můžete vybrat později v Mých obchodech — u některých obchodů se nabídka po prodejnách mírně liší.',
            'chains_none' => 'Vyberte aspoň jeden obchod, jinak vám nebudeme mít co ukázat.',
            'cards_title' => 'Máte věrnostní karty?',
            'cards_lead' => 'S kartou nebo aplikací obchodu bývá cena nižší. Ukážeme vám ceny, které opravdu zaplatíte.',
            'cards_hidden' => 'Bez karty vám neukážeme :number akci jen pro členy.|Bez karty vám neukážeme :number akce jen pro členy.|Bez karty vám neukážeme :number akcí jen pro členy.',
            'card_gain' => '+ :number akce jen pro členy|+ :number akce jen pro členy|+ :number akcí jen pro členy',
            'card_price' => 'nižší ceny s kartou',
            'cards_hint' => 'Nemáte žádnou? Nevadí, klidně pokračujte. Karty změníte kdykoli v Mých obchodech.',
            'cards_no_chains' => 'Nejdřív zapněte v předchozím kroku aspoň jeden obchod.',
            'notify_title' => 'Jak vám dáme vědět?',
            'notify_lead' => 'Když se to, co hlídáte, objeví v akci. Nepovinné — Moje slevy uvidíte i bez toho.',
            'digest_title' => 'Souhrn e-mailem',
            'digest_hint' => 'Nové akce na to, co hlídáte, v jednom e-mailu na :email.',
            'digest_label' => 'Jak často posílat souhrn',
            'digest_short' => [
                'off' => 'Vypnuto',
                'instant' => 'Hned',
                'daily' => 'Denně',
                'weekly' => 'Týdně',
            ],
            'push_title' => 'Upozornění v telefonu',
            'push_hint' => 'Pípne, jakmile je něco z vašeho seznamu v akci.',
            'push_enable' => 'Zapnout upozornění',
            'push_enabled' => 'Upozornění jsou zapnutá',
            'install_title' => 'Aplikace na plochu',
            'install_badge' => 'doporučujeme',
            'install_hint' => 'Slevy jedním klepnutím a nákupní seznam i bez signálu.',
            'back' => 'Zpět',
            'next' => 'Pokračovat',
            'finish' => 'Dokončit',
            'count' => ':number akce pro vás|:number akce pro vás|:number akcí pro vás',
            'count_none' => 'Zatím nic',
            'count_items' => ':count položka|:count položky|:count položek',
            'count_chains' => 'v :count obchodě|v :count obchodech|v :count obchodech',
            'count_pick_more' => 'Vyberte aspoň :count věc — čím víc, tím víc slev|Vyberte aspoň :count věci — čím víc, tím víc slev|Vyberte aspoň :count věcí — čím víc, tím víc slev',
            'done_title' => 'Hotovo, :name! Lov začíná.',
            'done_title_plain' => 'Hotovo! Lov začíná.',
            'done_items' => 'Hlídáte :count položku|Hlídáte :count položky|Hlídáte :count položek',
            'done_chains' => 'v :count obchodě|v :count obchodech|v :count obchodech',
            'done_offers' => 'teď v akci :number akce|teď v akci :number akce|teď v akci :number akcí',
            'done_show' => 'Ukázat moje slevy',
            'done_edit' => 'Upravit',
            'done_chains_all' => 'všech :count',
            'done_cards_none' => 'žádná',
            'done_notify_off' => 'vypnutá',
            'done_notify_digest' => 'souhrn :frequency',
            'done_notify_push' => 'v telefonu',
            'done_later' => 'Všechno najdete i později v Hlídám, Mých obchodech a Mém účtu.',
            'done_empty' => 'Zatím nic nehlídáte — bez toho vám Moje slevy nic neukážou.',
            'done_empty_link' => 'Vybrat, co hlídat',
        ],

        'watch' => [
            'title' => 'Hlídám',
            'intro' => 'Co tady zadáte, to pro vás hlídáme. Úlovky pak najdete v Mých slevách.',
            // Štítky v červeném pruhu (R144)
            'hero_items' => ':count hlídaná položka|:count hlídané položky|:count hlídaných položek',
            'hero_with_offers' => ':count právě v akci|:count právě v akci|:count právě v akci',
            'add_label' => 'Co chcete hlídat?',
            // Tlačítko v poli (R147): vybraný produkt, jinak vlastní slova
            'add_submit' => 'Hlídat',
            // Příklady, které se střídají v prázdném poli (R71, lib/placeholder.js)
            'examples' => ['máslo', 'pivo', 'Coca-Cola Zero', 'káva', 'banány', 'jogurt'],
            'add_hint' => 'Vyberte produkt z katalogu. Co v katalogu chybí, pohlídáme podle vašich slov.',
            'own_option' => 'Hlídat „:text“ vlastními slovy',
            'own_meta' => 'Pro věc, která v katalogu není',
            'did_you_mean' => 'Přesně tohle nemáme — nemysleli jste:',
            'no_offers_now' => 'teď bez akce',
            // Náhled vlastních slov (R71) — co by položka teď našla
            'preview_loading' => 'Prohledáváme akce…',
            'preview_none' => 'Teď by nenašlo nic — ale hlídáme dál a dáme vědět, až se něco objeví.',
            'preview_count' => 'Teď by našlo :count akci|Teď by našlo :count akce|Teď by našlo :count akcí',
            'preview_hint' => 'Chytá i něco jiného? Doplňte slovo do pole Vyloučit.',
            // Teď nic, ale co historie (R104) — poslední akce z kteréhokoli obchodu, nebo od kdy hledáme
            'preview_last_seen' => 'Teď v akci není. Naposledy jsme na to akci viděli do :date:',
            'preview_last_seen_short' => 'teď bez akce · naposledy do :date',
            'preview_last_seen_hint' => 'Hlídáme dál a dáme vědět, až se zase objeví.',
            'preview_never' => 'Od :date, co procházíme letáky, jsme na tohle žádnou akci neviděli.',
            'preview_never_short' => 'zatím jsme v akci neviděli',
            'preview_never_hint' => 'Nevzdáváme to — dáme vědět, jakmile se nějaká objeví.',
            'own_link' => 'Hlídat vlastními slovy',
            'watching' => 'Hlídáte',
            'list_title' => 'Hlídané položky',
            'source_own' => 'Vlastní slova',
            'offers_count' => ':count akce|:count akce|:count akcí',
            'lowest_price' => 'od :price',
            // Akce, které ještě nezačaly, v hlavičce skupiny Mých slev (R76)
            'upcoming_count' => '+ :count brzy',
            // „Vyplatí se počkat“ (R76, WaitAdvice)
            'wait_tip' => 'Vyplatí se počkat',
            // Rada v Mých slevách (R138): krátká věta a lístek budoucí akce vedle ní; text lístku pro čtečky
            'wait_tip_short' => 'Brzy bude o :percent % levněji než nejlevnější akce dnes.',
            'wait_tip_offer' => ':chain od :date za :price (:unit_price), ukázat v sekci Brzy',
            'no_offers' => 'Teď v akci není',
            // Dlaždice bez akce (R152) — poslední akce z kteréhokoli obchodu za okno historie
            'last_seen' => 'Naposledy v akci do :date — :chain za :price',
            'last_seen_no_price' => 'Naposledy v akci do :date — :chain',
            'mentions_count' => ':count zmínka v letáku|:count zmínky v letáku|:count zmínek v letáku',
            'show_offers' => 'Zobrazit v Mých slevách',
            'browse_title' => 'Procházet katalog',
            'browse_count' => ':count produkt|:count produkty|:count produktů',
            'browse_hint' => 'Vyberte oddělení a klepnutím na produkt ho začněte hlídat.',
            'browse_back' => 'Všechna oddělení',
            'watched_count' => 'hlídáte :count',
            'other_department' => 'Ostatní',
            'own_title' => 'Vlastní hledání',
            'own_hint' => 'Pro věc, která v katalogu není. Položka najde akce, ve kterých jsou všechna hledaná slova; diakritika ani velká písmena nehrají roli a slovo stačí jako začátek („vejce“ najde i „vejcem“).',
            'name' => 'Název',
            'name_hint' => 'Jak se položka ukáže v Mých slevách.',
            'keywords' => 'Hledaná slova',
            'keywords_hint' => 'Všechna musí být v názvu nebo popisu akce. Alternativy oddělte svislítkem: „mléko polotučné|1,5“.',
            'variant_keywords' => 'Varianta',
            'variant_keywords_hint' => 'Nepovinné. Když ji akce neuvádí, ale je na „různé druhy“, ukáže se jako MOŽNÁ.',
            'exclude_keywords' => 'Vyloučit',
            'exclude_keywords_hint' => 'Nepovinné. Akce s kterýmkoli z těchto slov se neukáže.',
            'product' => 'Produkt z katalogu',
            'keywords_or_product' => 'Zadejte hledaná slova, nebo vyberte produkt z katalogu.',
            'keywords_too_short' => 'Aspoň jedno hledané slovo musí mít :min znaky nebo víc (jedno písmeno najde skoro všechno).',
            'already_watched' => 'Tenhle produkt už hlídáte.',
            'from_catalog' => 'Z katalogu',
            'add' => 'Přidat',
            'save' => 'Uložit',
            'cancel' => 'Zrušit',
            'edit' => 'Upravit',
            'delete' => 'Smazat',
            'stop' => 'Přestat hlídat',
            'delete_confirm_title' => 'Přestat hlídat?',
            'delete_confirm' => '„:name“ zmizí z Hlídám i z Mých slev a slevy na to vám už hlásit nebudeme.',
            'empty' => 'Zatím nic nehlídáte. Napište nahoře, na co máte chuť, nebo se projděte katalogem.',
            // Návrat do průvodce prvním nastavením z prázdného stavu (R153)
            'empty_onboarding' => 'Pomozte mi s nastavením',
            'limit' => 'Hlídat jde nejvýš :count položek.',
            // Návrhy, co hlídat (R148, WatchSuggestions.vue): z nákupního seznamu a z opakovaného hledání
            'suggestions' => [
                'title' => 'Nechcete tohle hlídat?',
                'hint' => 'Často to kupujete nebo hledáte. Pohlídáme to za vás a ozveme se, až to bude ve slevě.',
                'reason_shopping' => 'V nákupním seznamu už :count×',
                'reason_search' => 'Hledali jste to :count×',
                'watch' => 'Hlídat',
                'watch_label' => 'Hlídat „:name“',
                'dismiss' => 'Ne, díky',
                'dismiss_label' => 'Nenavrhovat „:name“',
            ],
        ],

        'preferences' => [
            'title' => 'Moje obchody',
            'intro' => 'Vyberte obchody, kde nakupujete, a karty nebo aplikace, které nosíte v peněžence. Akce jen s kartou, kterou nemáte, vás pak nebudou zbytečně lákat.',
            'follow' => 'Sledovat :chain',
            'followed' => 'Sledujete',
            'not_followed' => 'Akce z tohoto obchodu vám neukážeme.',
            'followed_count' => 'Sledujete :count z :total obchodů|Sledujete :count z :total obchodů|Sledujete :count z :total obchodů',
            'coming_soon' => 'Připravujeme',
            'store_format' => 'Typ prodejny',
            'all_formats' => 'Všechny',
            // Přidá akce platné jen při nákupu online (R4) — ostatní akce jsou vidět vždy
            'include_online_only' => 'Ukazovat i akce jen pro e-shop',
            // Výběr prodejen (R49, StoreSelect.vue)
            'stores' => 'Moje prodejny',
            // Proč vybírat prodejny, podle obchodu (R49, R131)
            'stores_hints' => [
                'kaufland' => 'Pultové maso, ryby a pár dalších akcí se liší po prodejnách. Bez výběru uvidíte akce všech prodejen.',
                'globus' => 'Část akcí má v některých hypermarketech jinou cenu a pár jich platí jen někde. Bez výběru uvidíte akce všech hypermarketů.',
                // Prodejny COOP mají různé letáky podle družstva (R169) — stačí najít svou prodejnu
                'coop' => 'Které letáky v prodejně COOP platí, záleží na družstvu, které ji provozuje — najděte svou prodejnu a uvidíte jen akce, které v ní platí. Bez výběru uvidíte akce všech prodejen.',
            ],
            // Poznámka k nabídce obchodu pod hlavičkou karty (ChainCatalog::note); :area = oblast z konfigurace
            'chain_notes' => [
                // Rohlík má nabídku po oblastech doručení (sklady, R190) — stahujeme jednu
                'rohlik' => 'Akce ukazujeme pro oblast doručení :area (třeba Praha 8). V jiné oblasti může část doprodejů chybět nebo stát jinak.',
            ],
            'stores_search' => 'Hledat prodejnu nebo město',
            // Pole výběru prodejen (StoreSelect, R168) — klepnutí rozbalí seznam, psaní ho filtruje
            'stores_pick' => 'Vyberte nebo hledejte prodejnu',
            // Prodejna COOP bez sledovaného letáku (R169) — druhý řádek ve výběru
            'store_without_leaflet' => 'žádný z letáků, které sledujeme',
            'stores_all' => 'Všechny prodejny',
            'stores_remove' => 'Odebrat prodejnu :store',
            'stores_none_found' => 'Žádná prodejna neodpovídá.',
            'stores_max' => 'Vybrat jde nejvýš :count prodejen.',
            'loyalty' => 'Mám :program',
            // Ukládání hned po každé změně (R64)
            'autosave' => 'Změny se ukládají hned.',
            'saving' => 'Ukládáme…',
        ],

        // App\Enums\OfferType
        'offer_types' => [
            'discount' => 'Sleva',
            'promo_price' => 'Akční cena',
            'loyalty_only' => 'Jen s kartou',
            'multibuy' => 'Akce na více kusů',
        ],

        // App\Enums\OffersSort — řazení v Mých slevách (R41)
        'offers_sort' => [
            'unit_price' => 'nejnižší ceny za jednotku',
            'discount' => 'nejvyšší slevy',
            'ending_soon' => 'konce platnosti',
        ],

        // App\Enums\OffersSort samostatně — výběr řazení v Mých slevách (R102), jako Všechny akce
        'offers_sort_short' => [
            'unit_price' => 'Nejlevnější za kg, l, ks',
            'discount' => 'Největší sleva',
            'ending_soon' => 'Končí nejdřív',
        ],

        // App\Enums\OfferListSort — řazení Všech akcí (R100)
        'offer_list_sort' => [
            'doporucene' => 'Doporučené',
            'relevance' => 'Nejlépe odpovídá',
            'sleva' => 'Největší sleva',
            'cena' => 'Nejlevnější za kg, l, ks',
            'konci' => 'Končí nejdřív',
        ],

        // App\Enums\DigestFrequency — e-mailový souhrn (R42)
        'digest_frequency' => [
            'off' => 'Neposílat',
            'instant' => 'Hned, jak akce přibude',
            'daily' => 'Denně',
            'weekly' => 'Jednou týdně',
        ],

        // App\Enums\LoyaltyProgram
        'loyalty_programs' => [
            // Kaufland kartu propaguje jako „Kaufland XTRA“ (web „Tvoje cena s Kaufland XTRA“, R161)
            'kaufland_card' => 'Kaufland XTRA',
            'clubcard' => 'Clubcard',
            'muj_albert' => 'Můj Albert',
            'lidl_plus' => 'Lidl Plus',
            'penny_karta' => 'PENNY karta',
            'muj_globus' => 'Můj Globus',
            'billa_klub' => 'BILLA Klub',
            'hruska_klub' => 'Hruška klub',
            // Kupóny v aplikaci COOP Česko (R167)
            'coop_cesko' => 'COOP Česko',
        ],

        // App\Enums\PackageUnit::unitPriceKey()
        'unit_price_units' => [
            'kg' => 'kg',
            'l' => 'l',
            'ks' => 'ks',
        ],

        // Jednotky balení (App\Enums\PackageUnit) a větší jednotky od tisíce (resources/js/lib/format.js)
        'package_units' => [
            'g' => 'g',
            'kg' => 'kg',
            'ml' => 'ml',
            'l' => 'l',
            'ks' => 'ks',
        ],

        // Hledání s našeptávačem (R71, SearchSuggest.vue, Offers.vue)
        'search' => [
            // Příklady, které se střídají v prázdném poli (lib/placeholder.js)
            'examples' => ['máslo', 'Coca-Cola Zero', 'pivo', 'káva', 'banány', 'pizza'],
            'try' => 'Zkuste „:example“',
            'back' => 'Zpět',
            'recent' => 'Poslední hledání',
            'clear_recent' => 'Smazat',
            'forget' => 'Zapomenout toto hledání',
            'popular' => 'Teď nejvíc v akci',
            'products' => 'Produkty z katalogu',
            'offers' => 'Akce',
            'product_offers' => ':count akce|:count akce|:count akcí',
            'from' => 'od :price',
            'show_all' => 'Zobrazit :count výsledek pro „:text“|Zobrazit všechny :count výsledky pro „:text“|Zobrazit všech :count výsledků pro „:text“',
            'corrected' => 'Výsledky pro „:text“',
            'nothing' => 'Pro „:text“ jsme v akcích teď nic neulovili.',
            'keys_move' => 'vybrat',
            'keys_choose' => 'potvrdit',
            'keys_close' => 'zavřít',
            'keys_forget' => 'smazat hledání',
            // Pro čtečky obrazovky (R99): počet návrhů a jak smazat poslední hledání z klávesnice
            'status' => ':count návrh|:count návrhy|:count návrhů',
            'forget_hint' => 'Vybrané poslední hledání smažete klávesou Delete, všechna najednou Shift + Delete.',
            // Jen akce, které ještě nezačaly (R76)
            'upcoming_only' => 'Brzy začnou',
            // Bez akcí jen z e-shopu (R82)
            'without_eshop' => 'Bez e-shopu',
            // Filtry Všech akcí (R101): skupina štítků pro čtečky, nové, končí brzy, sleva od
            'filters' => 'Filtry akcí',
            'fresh' => 'Nové za :count den|Nové za :count dny|Nové za :count dní',
            'ending_soon' => 'Končí do :count dne|Končí do :count dnů|Končí do :count dnů',
            'min_discount_label' => 'Jen slevy od',
            'min_discount_any' => 'Sleva od…',
            'min_discount' => 'Sleva od :percent %',
            'clear_filters' => 'Zrušit filtry',
            // Zapnuté filtry na telefonu (ActiveFilters.vue, R144): nadpis, zrušení a vybrané obchody
            'active_filters' => 'Zapnuto (:count)',
            'clear_all' => 'Zrušit vše',
            'chains_selected' => ':count obchod|:count obchody|:count obchodů',
            // Vybrané prodejny nepřihlášeného (R164)
            'stores_selected' => ':count prodejna|:count prodejny|:count prodejen',
            // Štítek prodejny na širokém displeji (R172)
            'store_chip_one' => 'Prodejna: :name',
            // Oddělení katalogu (R102) — akce přiřazené k produktům katalogu
            'department_label' => 'Kategorie',
            'department_any' => 'Kategorie…',
            // Nastavení Mých obchodů přihlášeného — prodejny, karty, e-shop (R100)
            'shopping_preferences' => 'Podle Mých obchodů',
            'shopping_preferences_hidden' => 'Podle Mých obchodů (vaše prodejny, karty a e-shopy) jsme schovali :count akci.|Podle Mých obchodů (vaše prodejny, karty a e-shopy) jsme schovali :count akce.|Podle Mých obchodů (vaše prodejny, karty a e-shopy) jsme schovali :count akcí.',
            'shopping_preferences_show_all' => 'Ukázat všechny',
            'shopping_preferences_edit' => 'Upravit Moje obchody',
            'product_filter' => 'Produkt: :name',
            'remove_filter' => 'Zrušit filtr',
            'correction' => '„:original“ jsme nenašli, tak ukazujeme „:corrected“. Prsty někdy kliknou vedle.',
            'empty_text' => '„:text“ teď v akci není. Pohlídejte si to — dáme vědět, jakmile se objeví.',
        ],

        'offers' => [
            'title' => 'Všechny akce',
            'search' => 'Hledat',
            'search_placeholder' => 'např. vejce, mléko, Coca-Cola',
            'chain' => 'Obchod',
            'all_chains' => 'Všechny obchody',
            // Červený pruh Všech akcí (R141): věta pod nadpisem, tlačítko hledání, obchody, slevy týdne
            'hero_lead' => 'Akce ze :chains obchodů na jednom místě. Hledejte, vyberte obchod nebo oddělení a řaďte podle ceny za kilo.',
            'hero_lead_chain' => 'Akce z letáku a webu obchodu :chain. Hledejte, vyberte oddělení a řaďte podle ceny za kilo.',
            // Stránka prodejny (R172)
            'store_hero' => [
                'lead' => 'Jen akce, které v téhle prodejně platí — :count z nich není ve všech prodejnách.|Jen akce, které v téhle prodejně platí — :count z nich nejsou ve všech prodejnách.|Jen akce, které v téhle prodejně platí — :count z nich není ve všech prodejnách.',
                'lead_all' => 'Akce, které v téhle prodejně tento týden platí.',
                'change' => 'Změnit prodejnu',
                'all_stores' => 'Akce všech prodejen',
            ],
            // Prodejny pod výpisem obchodu (R172)
            'stores' => [
                'title' => 'Akce podle prodejny',
                'lead' => 'Některé akce platí jen v části prodejen. Vyberte tu svou a uvidíte jen akce, které v ní opravdu jsou.',
            ],
            // Stránka produktu (R158): shrnutí v červeném pruhu a „Hlídat“
            'product_hero' => [
                'best' => 'Nejvýhodněji teď :chain za :price.',
                'best_unit' => 'Nejvýhodněji teď :chain za :price (:unit_price).',
                'count' => 'Celkem :count akce.|Celkem :count akce.|Celkem :count akcí.',
                'note' => 'Zdarma. Dáme vědět, až bude :name znovu v akci.',
            ],
            // Historie cen produktu napříč obchody (R198) — i v obsahu pro roboty (seo/history.blade.php)
            'product_history' => [
                'title' => 'Vývoj cen: :name',
                'lowest_now' => 'Teď je nejlevněji za :weeks týdnů.',
                'lowest_before' => 'Nejníž za :weeks týdnů: :price — :chain do :date:offer',
                // Bez tečky — datum jí končí; název akce, když je jiný než produkt („nakládaný camembert“ u Camembertu)
                'lowest_offer' => ' (:offer).',
                'usual' => 'Nejlevnější akce týdne bývá kolem :price.',
                'offered' => 'V akci byl produkt :count z posledních :weeks týdnů.',
                'eyebrow' => 'Posledních :weeks týdnů',
                // Cenovka u dnešní ceny: kde je proti nejnižší a obvyklé
                'sticker_lowest' => 'Nejlevněji!',
                'sticker_good' => 'Levněji než obvykle',
                'sticker_usual' => 'Obvyklá cena',
                'sticker_high' => 'Dráž než obvykle',
                // Bez změny ceny za celé období není co porovnávat
                'steady' => 'Cena v akci se za :weeks týdnů nezměnila.',
                // Přihlášený, kterému výpis pod kartou omezují sledované obchody
                'all_chains' => 'Počítáme všechny obchody, výpis níže má jen ty vaše.',
                'now_label' => 'Teď od',
                'not_now' => 'Teď v akci není',
                'above_lowest' => 'o :percent % víc než nejníž',
                // Stupnice, po které maskot dojede na dnešní cenu
                'scale_lowest' => 'Nejníž',
                'scale_usual' => 'Obvykle',
                'scale_highest' => 'Nejvýš',
                'chart_label' => 'Nejnižší cena v akci po týdnech',
                'chart_week' => ':range: :price — :chain, :offer',
                'chart_week_none' => ':range: žádná akce',
                'chart_none' => 'Žádná akce',
                // Týden, ne dnešek: počítají se i akce, které v něm už skončily
                'chart_now' => 'tento týden',
                'chart_ended' => 'skončilo :date',
                'chart_week_ended' => ':week, skončilo :date',
                'chains_toggle' => 'Jak často to mají obchody v akci',
                'chains_title' => 'Akce po obchodech',
                'column_chain' => 'Obchod',
                'column_weeks' => 'Týdny v akci',
                'column_now' => 'Teď',
                'weeks_of' => ':weeks z :of týdnů',
                'chain_lowest' => 'nejníž :price',
                'chain_none' => 'není v akci',
                'chain_line_now' => 'teď od :price',
                'chain_line_last' => 'naposledy do :date',
                'chain_line' => ':chain: v akci :weeks z :of týdnů, nejníž :price, :last',
                'note' => 'Ceny z letáků a e-shopů, které sledujeme od října 2026. Běžné ceny mimo akci neznáme.',
            ],
            'search_submit' => 'Najít',
            // Odběr akcí obchodu nebo produktu ve čtečce RSS (R149)
            'feed' => 'Odebírat přes RSS',
            'chains_label' => 'Obchody',
            'weekly_ticket' => 'Nejlepší slevy týdne',
            // Štítek u odkazu na Nejlepší slevy týdne (jen ozdoba, čtečka ho přeskočí)
            'weekly_ticket_badge' => 'TOP',
            'weekly_ticket_more' => 'Výběr týdne →',
            'departments_label' => 'Oddělení',
            // Víc vybraných obchodů (R82): loga, která se do tlačítka nevešla
            'more_chains' => '+:count',
            'submit' => 'Hledat',
            'count' => ':count nabídka|:count nabídky|:count nabídek',
            // Výběr řazení (R100)
            'sort' => 'Řadit',
            'empty' => 'Tentokrát jsme nic neulovili. Zkuste jiné slovo nebo jiný obchod.',
            'with_card' => 's kartou :program',
            'regular_price' => 'běžně :price',
            // Druhá cena pod hlavní v řádku akce (R161) — krátce, obchod je v řádku
            'without_card' => 'bez karty :price',
            'row_with_card' => 's kartou :price',
            'row_card_only' => 's kartou',
            'row_card_only_regular' => 's kartou, běžně :price',
            // Před přeškrtnutou cenou jen pro čtečky (R99) — přeškrtnutí neohlásí
            'original_price_label' => 'původně',
            'unit_price' => ':price / :unit',
            'valid' => 'Platí :from – :to',
            // Akce, která ještě nezačala (R76) — štítek; :date jako „st 8. 10.“
            'starts_tomorrow' => 'Od zítra',
            'starts_on' => 'Od :date',
            'online_only' => 'Jen e-shop',
            // Akce, která neplatí ve všech prodejnách (R49)
            'only_in_stores' => 'Jen :stores',
            'only_in_count' => 'Jen v :count prodejně|Jen ve :count prodejnách|Jen v :count prodejnách',
            'only_in_title' => 'Akce platí jen v některých prodejnách — klepnutím jejich seznam',
            'not_in_my_stores' => 'Není ve vašich prodejnách',
            'stores_dialog_title' => 'Kde akce platí',
            'stores_dialog_count' => ':chain — :count prodejna|:chain — :count prodejny|:chain — :count prodejen',
            'stores_dialog_mine' => 'vaše prodejna',
            'stores_dialog_close' => 'Zavřít',
            'stores_dialog_loading' => 'Načítáme prodejny…',
            'stores_dialog_failed' => 'Seznam prodejen se teď nepodařilo načíst. Zkuste to prosím, až budete mít signál.',
            'maybe' => 'Možná',
            'maybe_hint' => 'Akce je na více druhů a hledanou variantu neuvádí — ověřte u obchodu.',
            // „Je to opravdu sleva?“ (R59) — srovnání s dřívějšími akcemi stejné položky u obchodu
            // „Hlídat“ z karty ve Všech akcích (R60, WatchOfferButton.vue)
            'watch' => [
                'product' => '+ Hlídat :name',
                'own' => '+ Hlídat',
                'watched' => '✓ Hlídáte :name',
            ],
            'history' => [
                'lowest' => 'Nejlevněji za :weeks týdnů',
                'same' => 'Stejně levně jako před týdnem|Stejně levně jako před :count týdny|Stejně levně jako před :count týdny',
                'cheaper_before' => 'Před týdnem stálo :price|Před :count týdny stálo :price|Před :count týdny stálo :price',
            ],
            'source' => 'Do obchodu',
            'source_leaflet' => 'Do letáku',
            // Sdílení akce z karty (R130, OfferShareButton)
            'share' => 'Poslat akci',
            'share_text' => ':name — :price v :chain, platí do :date.',
            'share_copied' => 'Akce je zkopírovaná — vložte ji do zprávy.',
            'share_failed' => 'Akci se nepodařilo zkopírovat.',
            'pagination' => 'Stránkování',
            'previous' => 'Předchozí',
            'next' => 'Další',
            'load_more' => 'Načíst další :count akci|Načíst další :count akce|Načíst dalších :count akcí',
            'shown' => 'Zobrazeno :from–:to z :total',
        ],

        // Řazení a filtry na telefonu v okně zespodu (R102, BottomSheet, FilterBar, SortSheet)
        'sheet' => [
            'close' => 'Zavřít',
            'sort' => 'Seřadit',
            'filters' => 'Filtry',
            'period' => 'Platnost',
            'discount' => 'Sleva',
            'place' => 'Kde koupit',
            'show' => 'Zobrazit :count akci|Zobrazit :count akce|Zobrazit :count akcí',
            'chains_hint' => 'Když nevyberete žádný, ukážeme všechny obchody.',
            'department_hint' => 'Jen akce, které jsme přiřadili k produktu z katalogu — některé akce v žádné kategorii nejsou.',
            'shopping_preferences_hint' => 'Vaše prodejny, věrnostní karty a e-shopy z Mých obchodů.',
            // Prodejna bez přihlášení (R164) — přihlášený ji má v Mých obchodech
            'store' => 'Prodejna',
            'store_format_hint' => 'Typ prodejny rozlišují :chains — ostatní obchody mají akce stejné ve všech prodejnách.',
            'list_and' => ' a ',
            'stores_of' => 'Prodejny :chain',
            // Přihlášený (R164): předvyplněno z Mých obchodů, změna jen pro tento výpis
            'store_choice_preferences' => 'Podle vašich Mých obchodů.',
            'store_choice_edit' => 'Změnit natrvalo',
            'store_choice_listing' => 'Jen pro tento výpis, Moje obchody zůstávají.',
            'store_choice_reset' => 'Zpět na Moje obchody',
            'all_store_formats' => 'Všechny prodejny',
        ],

        // Přepínač zobrazení akcí: karty, nebo kompaktní řádky (R82)
        'view' => [
            'label' => 'Zobrazení akcí',
            'cards' => 'Karty',
            'rows' => 'Řádky',
        ],

        'theme' => [
            'label' => 'Vzhled',
            'light' => 'Světlý',
            'dark' => 'Tmavý',
            'system' => 'Podle systému',
        ],

        'auth' => [
            // Panel vedle přihlášení a registrace (AuthShowcase.vue)
            // Skutečné akce místo obecných slibů (R56); počet akcí bere landing.stats.offers
            'showcase' => [
                'headline' => 'Letáky projdeme za vás.',
                'lead' => 'Řeknete, co kupujete, a Slevohlídka vám ukáže, kde je to právě nejlevnější.',
                'deals_title' => 'Právě teď ulovené',
            ],
            'logout' => 'Odhlásit se',
            'name' => 'Jméno',
            'email' => 'E-mail',
            'password' => 'Heslo',
            'password_confirmation' => 'Heslo znovu',
            'password_show' => 'Ukázat heslo',
            'remember' => 'Zapamatovat si mě',

            'login' => [
                'title' => 'Přihlášení',
                'submit' => 'Přihlásit se',
                'forgot' => 'Zapomenuté heslo',
                'no_account' => 'Ještě nemáte účet?',
                'register' => 'Zaregistrujte se',
            ],

            'register' => [
                'title' => 'Registrace',
                // Karta formuláře (R56): cesta ve třech krocích, nadpis s přínosem, co čekat
                'steps_label' => 'Kroky registrace',
                'steps' => [
                    'account' => 'Účet',
                    'watch' => 'Co kupujete',
                    'hunt' => 'Slevy hlídáme my',
                ],
                'heading' => 'Začněte hlídat slevy',
                'intro' => 'Zdarma a za minutu. Pak už nám jen řeknete, co kupujete.',
                'password_hint' => 'Aspoň :min znaků.',
                'trust' => [
                    'free' => 'Zdarma',
                    'no_ads' => 'Žádné reklamy',
                    'cancel' => 'Účet zrušíte kdykoli',
                ],
                'submit' => 'Začít hlídat slevy',
                'has_account' => 'Už máte účet?',
                'login' => 'Přihlaste se',
                // Souhlasy (R51): podmínky povinné, obchodní sdělení dobrovolná a nezaškrtnutá
                'terms_before' => 'Souhlasím s',
                'terms_link' => 'podmínkami užití',
                'privacy_before' => 'Jak Slevohlídka zachází s vašimi údaji, popisují',
                'privacy_link' => 'zásady zpracování osobních údajů',
                'terms_required' => 'Bez souhlasu s podmínkami užití účet založit nejde.',
                // Ochrana proti botům (R53): skryté pole a chyba podezřelého odeslání
                'trap' => 'Nevyplňujte',
                // Adresa zatím jen hlídá akce e-mailem (R202, CreateNewUser)
                'email_watched' => 'Na tuhle adresu už vám hlídáme akce e-mailem. Poslali jsme na ni odkaz, kterým si účet dokončíte — co hlídáte, zůstane.',
                'bot_check' => 'Registraci jsme nedokázali ověřit — skoro to vypadalo na robota. Načtěte prosím stránku znovu a zkuste to ještě jednou.',
                'marketing' => 'Chci dostávat e-mailem novinky o Slevohlídce a vybrané nabídky partnerů. Souhlas můžu kdykoli odvolat v účtu nebo odkazem v každém e-mailu.',
            ],

            // Lišta pro neověřený e-mail (R51, EmailVerificationBar.vue)
            'verify' => [
                'text' => 'Ještě jedna věc: potvrďte prosím e-mail :email odkazem, který jsme vám poslali. Do té doby vám souhrn akcí posílat nemůžeme.',
                'resend' => 'Poslat odkaz znovu',
            ],

            'forgot' => [
                'title' => 'Zapomenuté heslo',
                'intro' => 'Zadejte e-mail účtu a pošleme vám odkaz pro nastavení nového hesla.',
                'submit' => 'Poslat odkaz',
                'back' => 'Zpět na přihlášení',
            ],

            'reset' => [
                'title' => 'Nové heslo',
                'submit' => 'Nastavit heslo',
            ],

            // Dokončení účtu z hlídání na e-mail (R202, FinishRegister.vue)
            'finish' => [
                'title' => 'Dokončení účtu',
                'heading' => 'Ještě jméno a heslo',
                'intro' => 'Co hlídáte, zůstane. K tomu získáte nákupní seznam, výběr prodejen a karet i upozornění v telefonu.',
                'email_hint' => 'Adresa, na kterou už vám akce posíláme.',
                'submit' => 'Dokončit účet',
            ],

            // Přihlášení přes Google, Seznam a Facebook (R96, R98, SocialButtons.vue, SocialRegister.vue)
            'social' => [
                'providers' => [
                    'google' => 'Google',
                    'seznam' => 'Seznam',
                    'facebook' => 'Facebook',
                ],
                // Text tlačítka — Seznam ho má předepsaný v manuálu tlačítka (R98)
                'buttons' => [
                    'google' => 'Pokračovat přes Google',
                    'seznam' => 'Přihlásit přes Seznam',
                    'facebook' => 'Pokračovat přes Facebook',
                ],
                'divider' => 'nebo e-mailem',
                'register' => [
                    'title' => 'Dokončení registrace',
                    'heading' => 'Ještě krůček a hlídáme',
                    'intro' => 'Přihlásili jste se přes :provider. Zkontrolujte, jak vás máme oslovovat, a potvrďte podmínky.',
                    'email_verified' => 'E-mail z vašeho účtu :provider.',
                    'email_unverified' => 'E-mail z vašeho účtu :provider. Pošleme vám na něj odkaz k ověření.',
                    'other' => 'Chcete se zaregistrovat jinak?',
                    'other_link' => 'Zpět na registraci',
                ],
                // SocialLoginRefused — na stránce přihlášení nebo v toastu v Mém účtu
                'refused' => [
                    'email_missing' => 'Účet u poskytovatele nám neposlal e-mail — a bez něj vám nemůžeme posílat upozornění. Zaregistrujte se prosím e-mailem.',
                    'email_taken' => 'Účet s tímto e-mailem už u nás máte. Přihlaste se e-mailem a heslem a propojení zapněte v Mém účtu v sekci Zabezpečení.',
                    'email_watched' => 'Na tuhle adresu už vám hlídáme akce e-mailem. Poslali jsme na ni odkaz, kterým si účet dokončíte — pak půjde propojit v Mém účtu.',
                    'email_unverified' => 'Propojit účet půjde, až ověříte svůj e-mail — odkaz najdete v e-mailu, který jsme vám poslali po registraci.',
                    'already_linked_elsewhere' => 'Tenhle účet už je propojený s jiným účtem Slevohlídky.',
                    'other_account_linked' => 'U tohoto poskytovatele už máte propojený jiný účet. Nejdřív ho odpojte v Mém účtu.',
                    'last_login_method' => 'Tohle je jediný způsob, jak se přihlásit. Nejdřív si nastavte heslo, pak půjde odpojit.',
                    'confirmation_mismatch' => 'Potvrdili jste to jiným účtem, než který je propojený. Zkuste to prosím znovu se správným účtem.',
                    'cancelled' => 'Přihlášení jste zrušili. Nevadí — zkuste to znovu, nebo se přihlaste e-mailem.',
                    'failed' => 'Přihlášení se nepovedlo dokončit. Zkuste to prosím znovu.',
                ],
            ],
        ],

        // Úvodní stránka pro nepřihlášené (R44, R90, nový vzhled R137; Landing.vue, WatchDemo.vue,
        // PriceQuiz.vue, MascotHunt.vue)
        'landing' => [
            // :number je počet s mezerou po tisících, :count jen pro tvar slova
            'live' => ':number akce právě teď ze :chains obchodů|:number akce právě teď ze :chains obchodů|:number akcí právě teď ze :chains obchodů',
            // Nadpis hlavního pruhu — druhá část je podtržená žlutě
            'headline_start' => 'Slevy z letáků na to, co',
            'headline_highlight' => 'opravdu kupujete',
            'lead' => 'Řekněte nám, co kupujete. Každý den projdeme letáky a ukážeme, kde je to ve slevě a kde nejlevněji za kilo nebo litr.',
            'search_label' => 'Co kupujete?',
            'search_submit' => 'Najít slevy',
            'popular' => 'Často hledané:',
            'register' => 'Začít zdarma',
            'browse' => 'Prohlédnout akce',
            // „nebo projít všechny akce“ — na telefonu jen „všechny akce“
            'browse_prefix' => 'nebo projít',
            'browse_all' => 'všechny akce',
            'stats' => [
                'offers' => 'akce právě teď|akce právě teď|akcí právě teď',
            ],
            'chains_label' => 'Čteme letáky',
            'top_eyebrow' => 'Právě teď',
            'top_title' => 'Nejvyšší slevy z dnešních letáků',
            'top_more' => 'Všechny akce',
            'top_weekly' => 'Nejlepší slevy týdne',
            'steps_eyebrow' => 'Jak to funguje',
            'steps_title' => 'Tři kroky a slevy hlídáme za vás',
            'steps_lead' => 'Vyzkoušejte si to hned — bez registrace a bez e-mailu.',
            'steps' => [
                'chains' => ['title' => 'Vyberte obchody', 'text' => 'Klepněte na obchody, kde nakupujete.'],
                'watch' => ['title' => 'Řekněte, co hlídat', 'text' => 'Vyberte pár věcí, které kupujete. Po registraci přidáte cokoli z katalogu nebo vlastní slova.'],
                'hunt' => ['title' => 'Slevohlídka loví', 'text' => 'Každý den pročešeme letáky a ukážeme jen to, co vás zajímá — nejlevnější za kilo nebo litr.'],
            ],
            'demo' => [
                // Ukázka nesmí vypadat jako nastavení účtu (R90) — štítek a věta nad ní, poznámka u tlačítka
                'badge' => 'Živá ukázka',
                'sandbox' => 'Klikejte, jak chcete — je to jen na zkoušku a nic se neukládá.',
                'cta_note' => 'Doopravdy si obchody a hlídané věci nastavíte po registraci. Zabere to minutu.',
                'chains_label' => 'Obchody v ukázce',
                'products_label' => 'Co hlídat v ukázce',
                'count_lead' => 'Právě teď bychom vám hlídali',
                'count_unit' => 'akci|akce|akcí',
                'cheapest' => 'Nejlevnější za jednotku',
                'pick_hint' => 'Vyberte aspoň jeden obchod a jednu věc, ať máme co lovit.',
                'nothing' => 'Na tohle teď ve vybraných obchodech akce není. Slevohlídka ale hlídá dál a ozve se, až bude.',
                'cta' => 'Hlídat to za mě',
            ],
            'features_eyebrow' => 'Co Slevohlídka umí',
            'features_title' => 'Méně listování, víc ušetřeno',
            'features' => [
                'watch' => ['title' => 'Hlídá, co kupujete', 'text' => 'Vyberte z katalogu máslo, pivo nebo Coca-Colu Zero, nebo napište vlastní slova. Ostatní akce vás rušit nebudou — slibujeme.'],
                'unit_price' => ['title' => 'Cena za kilo a litr', 'text' => 'Řadíme podle ceny za jednotku, takže vás obří balení s velkým nápisem AKCE neoblafne.'],
                'cards' => ['title' => 'Běžná cena i cena s kartou', 'text' => 'Clubcard, Lidl Plus, Kaufland XTRA, PENNY karta… U akce vidíte obě ceny vedle sebe. Řekněte nám, které karty máte, a akce jen pro držitele jiných karet vám nebudou překážet.'],
                'upcoming' => ['title' => 'Akce dřív, než začnou', 'text' => 'Leták na příští týden přečteme hned, jak vyjde. Uvidíte, jestli se vyplatí s nákupem pár dní počkat.'],
                'history' => ['title' => 'Je to opravdu sleva?', 'text' => 'Cenu porovnáme s dřívějšími akcemi, takže poznáte, kdy je opravdu nejnižší.'],
                'shopping' => ['title' => 'Nákupní seznam do obchodu', 'text' => 'Akce si odložíte do seznamu rozděleného podle obchodů a v obchodě je jen odškrtáváte — i bez signálu.'],
                'notify' => ['title' => 'Upozornění e-mailem i v telefonu', 'text' => 'Nové akce na to, co hlídáte, ohlásíme hned, denně nebo jednou týdně — jen když je co hlásit.'],
                'mentions' => ['title' => 'I to, co je v letáku bez ceny', 'text' => 'Když leták zmíní, co hlídáte, ale cenu z něj přečíst nejde, dostanete odkaz přímo na stránku letáku.'],
                'free' => ['title' => 'Zdarma a bez reklam', 'text' => 'Žádné blikající bannery, měření návštěvnosti jen s vaším souhlasem.'],
            ],
            // Ukázky nad hlavními výhodami (R137): hlídané produkty jsou skutečné, ceny jsou ilustrace
            'preview' => [
                'watch_count' => ':count akce|:count akce|:count akcí',
                'unit_price' => [
                    'promo' => ['name' => 'Akční balení 3 × 400 g', 'price' => '159,90 Kč', 'unit' => '133,25 Kč/kg'],
                    'regular' => ['name' => 'Běžné balení 1 kg', 'price' => '119,90 Kč', 'unit' => '119,90 Kč/kg'],
                ],
                'cards' => [
                    'regular_label' => 'Běžná cena',
                    'regular_price' => '39,90 Kč',
                    'card_label' => 'S kartou',
                    'card_price' => '29,90 Kč',
                ],
            ],
            'quiz' => [
                'eyebrow' => 'Hra',
                'title' => 'Co je levnější?',
                'lead' => 'Velký nápis AKCE umí oblafnout. Tipněte si, co vyjde levněji za kilo nebo litr — jsou to skutečné akce z dnešních letáků.',
                'round' => 'Kolo :current z :total',
                'question' => ':product: co vyjde levněji za 1 :unit?',
                'cheaper' => 'Levněji za :unit',
                'correct' => 'Trefa! Tohle vyjde levněji.',
                'wrong' => 'Tady by vás balení oblafnulo.',
                'next' => 'Další kolo',
                'results' => 'Ukázat výsledek',
                'score' => 'Uhodli jste :score z :total.',
                'verdict' => [
                    'perfect' => 'Lovec slev každým coulem. Ale proč to v obchodě počítat ručně?',
                    'good' => 'Slušný lov! Zbytek za vás dopočítáme.',
                    'poor' => 'Ceny za kilo jsou zrádné — proto je počítáme za vás.',
                ],
                'again' => 'Hrát znovu',
                'cta' => 'Ať to počítá Slevohlídka',
            ],
            // Maskot vykukující u výhod (R137) — po klepnutí „uloví“ akci z ukázky; text bez rodu
            'hunt' => [
                'hint' => 'Psst! Klepněte na mě a skočím vám ulovit slevu.',
                'found' => 'Mám to! :name za :price (:discount), :chain. Ještě jednou?',
                'found_plain' => 'Mám to! :name za :price, :chain. Ještě jednou?',
                'button' => 'Poslat Slevohlídku na lov slev',
            ],
            'cta_title' => 'Ať slevy loví Slevohlídka, ne vy',
            'cta_text' => 'Registrace zabere minutu a nestojí ani korunu.',
        ],

        // Výzva k registraci nad Všemi akcemi pro nepřihlášené (R44)
        // Karta pro nepřihlášené uprostřed výpisu Všech akcí (R44, vzhled R141)
        'offers_guest' => [
            'eyebrow' => 'Zdarma a bez reklam',
            'text' => 'Chcete vidět jen akce na to, co kupujete?',
            'points' => ['Hlídáme za vás :chains obchodů', 'Řazení podle ceny za kilo', 'Upozornění, jen když je co hlásit'],
            'register' => 'Začít zdarma',
            'note' => 'Registrace zabere minutu',
        ],

        // Čerstvost dat podle posledního stažení (úvodní stránka, Všechny akce; lib/updated.js)
        'updated' => [
            'today' => 'Aktualizováno dnes v :time',
            'yesterday' => 'Aktualizováno včera v :time',
            'date' => 'Aktualizováno :date v :time',
        ],

        // Kam na nákup (R204, ShoppingTrip.vue) — do kterého obchodu s tím, co je potřeba koupit
        'trip' => [
            'intro' => 'Naťukejte, co potřebujete. Řekneme vám, do kterého obchodu s tím dnes jet — a jestli se vyplatí zastavit ještě v jednom.',
            'pill_stores' => 'Nejvýš dva obchody',
            'pill_unit_price' => 'Srovnáváme cenu za kilo a litr',
            // Výběr položek (TripPicker.vue)
            'add_label' => 'Co potřebujete koupit?',
            'add_submit' => 'Přidat',
            'add_empty' => 'Tohle v katalogu zatím nemáme. Zkuste obecnější název, třeba „sýr“ nebo „pečivo“.',
            'add_chosen' => 'Vybráno',
            'picked_label' => 'Co chcete koupit',
            'remove' => 'Odebrat: :name',
            'clear' => 'Začít znovu',
            'browse_open' => 'Vybrat z běžného nákupu',
            'browse_close' => 'Schovat nabídku',
            'watched_group' => 'Co hlídáte',
            'in_stores' => 'v akci v :count obchodě|v akci ve :count obchodech|v akci v :count obchodech',
            'not_in_stores' => 'dnes bez akce',
            'limit' => 'Víc než :count položek najednou nespočítáme. Nejdřív něco odeberte.',
            'sample_note' => 'Na ukázku jsme vyplnili běžný nákup. Upravte si ho podle sebe.',
            // Předvyplněný výběr přihlášeného
            'watched_note' => 'Vyplnili jsme to, co hlídáte. Přidejte nebo odeberte, co potřebujete.',
            'empty' => 'Zatím prázdný košík. Přidejte, co potřebujete koupit, a hned řekneme, kam pro to jet.',
            'none' => 'Nic z toho dnes v akci není. Zkuste přidat další položky — nebo si je nechte pohlídat.',
            // Výsledek (TripVerdict.vue); :chain je ve 2. pádě
            'result_eyebrow' => 'Dnes to vychází takhle',
            'result_one' => 'Jeďte do :chain',
            'result_two' => 'Jeďte do :first a pak do :second',
            'coverage' => 'V akci je :count z :total položek|V akci jsou :count z :total položek|V akci je :count z :total položek',
            'coverage_all' => 'V akci je všechno, co potřebujete',
            'stop_count' => ':count položka v akci|:count položky v akci|:count položek v akci',
            'stop_cheapest' => ':count nejlevněji ze všech obchodů',
            'stop_saving' => 'ušetříte :price',
            'stop_offers' => 'Všechny akce :chain',
            // Přepínání obchodů
            'main_label' => 'Kam pojedete',
            'main_count' => ':count z :total',
            'second_label' => 'Ještě jedna zastávka',
            'second_none' => 'Stačí mi jeden obchod',
            'second_added' => '+:count položka|+:count položky|+:count položek',
            'second_saving' => '−:price',
            'saving_hint' => 'Úspora je proti 1. zastávce na stejném množství zboží.',
            // Řádek položky (TripStop.vue)
            'cheapest' => 'Nejlevněji',
            'with_card' => 's kartou',
            'item_saving' => 'o :price levněji',
            'swap' => 'Jiný výrobek',
            'swap_label' => 'Jiný výrobek: :name',
            'swap_title' => ':name — co vezmete?',
            'swap_hint' => 'Všechno z dnešních akcí téhož obchodu, od nejlevnějšího za kilo, litr nebo kus.',
            // Co v akci není
            'missing_title' => 'Tohle kupte za běžnou cenu',
            'missing_text' => 'Ve zvolených obchodech to dnes v akci není.',
            'missing_elsewhere' => 'V akci jinde:',
            // Uložení a sdílení
            'save' => 'Uložit do nákupního seznamu',
            'share' => 'Poslat nákup',
            'share_copy' => 'Zkopírovat nákup',
            'share_copied' => 'Nákup je zkopírovaný — vložte ho třeba do zprávy.',
            'share_failed' => 'Nákup se nepodařilo zkopírovat.',
            'share_line' => '– :item (:offer), :price',
            'share_missing' => 'Bez akce:',
            'guest_note' => 'S účtem zdarma si nákup uložíte a v obchodě odškrtáváte. A počítáme jen s vašimi obchody, prodejnami a kartami.',
            'guest_register' => 'Založit účet',
            'scope_all' => 'Počítáme se všemi obchody a akcemi, které platí ve všech prodejnách, i s cenami s kartou.',
            'scope_own' => 'Počítáme s vašimi obchody, prodejnami a kartami.',
            'scope_change' => 'Změnit obchody',
            'scope_choose' => 'Vybrat obchody',
            // Jak to počítáme
            'how_title' => 'Jak to počítáme',
            'how' => [
                ['title' => 'Jen dnešní akce', 'text' => 'Bereme akce z letáků, které platí dnes a v kamenných prodejnách. Ceny s kartou označíme.'],
                ['title' => 'Cena za kilo, litr a kus', 'text' => 'Velké balení vypadá draze, malé levně. Proto srovnáváme cenu za jednotku, ne nápis na cenovce.'],
                ['title' => 'Nejvýš dvě zastávky', 'text' => 'Druhý obchod doporučíme, jen když v něm něco dokoupíte nebo opravdu ušetříte. Objíždět pět obchodů kvůli rohlíku se nevyplatí.'],
            ],
            'how_note' => 'Cenu celého nákupu neukazujeme schválně — nevíme, kolik čeho koupíte, a zboží mimo akci v letácích není.',
            // Odkazy na stránku odjinud
            'link' => 'Kam na nákup?',
            'link_text' => 'Spočítáme, ve kterém obchodě je dnes nejvíc toho, co potřebujete, v akci.',
        ],

        // Nákupní seznam (R61, ShoppingList.vue, ShoppingToggle.vue)
        'shopping' => [
            'title' => 'Nákupní seznam',
            'intro' => 'Akce i další zboží, které chcete koupit, rozdělené podle obchodu. V obchodě je jen odškrtávejte.',
            // Štítek v červeném pruhu (R144): co zbývá koupit
            'hero_to_buy' => ':count položka ke koupi|:count položky ke koupi|:count položek ke koupi',
            'empty' => 'Seznam zeje prázdnotou. Napište nahoru, co chcete koupit, nebo akce přidejte tlačítkem „Do seznamu“ v Mých slevách či ve Všech akcích.',
            // Přidání akce nebo vlastní položky bez akce (R130, ShoppingAdd.vue)
            'add_field' => 'Co koupit',
            // Tlačítko v poli (R147): vybraný návrh, jinak vlastní položka
            'add_submit' => 'Přidat',
            'add_placeholder' => 'Třeba Almette, mléko, pivo…',
            'add_own' => 'Přidat „:name“',
            'add_own_meta' => 'vlastní položka, i když není v akci',
            'add_chain' => 'Kde koupit',
            'add_hint' => 'Našeptáme akce, které teď běží. Co ve slevě není, přidejte jako vlastní položku. Množství napište k názvu, třeba „2x mléko“.',
            'anywhere' => 'Kdekoli',
            'custom_item' => 'vlastní položka',
            // Množství položky (R133): štítek před názvem a −/+ po klepnutí na název
            'quantity_badge' => ':count×',
            'quantity_unit' => 'ks',
            'quantity_label' => 'Množství: :name',
            'quantity_less' => 'Méně: :name',
            'quantity_more' => 'Víc: :name',
            'share_line_custom' => '– :name',
            // Úklid skončených akcí (R130)
            'clear_expired' => 'Smazat skončené akce',
            'clear_expired_confirm_title' => 'Smazat skončené akce?',
            'clear_expired_confirm' => 'Akce, které už skončily, zmizí ze seznamu. Vlastní položky zůstanou.',
            'clear_expired_confirm_label' => 'Smazat',
            // Sdílení odkazem (R130): kdo odkaz má, seznam vidí a odškrtává
            'share_link' => 'Sdílet odkaz',
            'share_link_text' => 'Nákupní seznam ze Slevohlídky — odškrtávej, co koupíš:',
            'share_link_copied' => 'Odkaz na seznam je zkopírovaný — pošlete ho, komu chcete.',
            'share_link_failed' => 'Odkaz se nepodařilo zkopírovat.',
            'share_hint' => 'Kdo má odkaz, vidí seznam a odškrtává, co koupil — i bez účtu. Přidávat a mazat můžete jen vy.',
            'share_renew' => 'Zrušit odeslané odkazy',
            'share_renew_confirm_title' => 'Zrušit odeslané odkazy?',
            'share_renew_confirm' => 'Odkazy, které jste dosud poslali, přestanou fungovat. Komu chcete seznam dál sdílet, pošlete nový odkaz.',
            'share_renew_confirm_label' => 'Zrušit odkazy',
            'add' => '+ Do seznamu',
            'added' => '✓ V seznamu',
            // Kompaktní řádek (R62): tlačítko jen s ikonou, stav nese aria-pressed
            'add_label' => 'Nákupní seznam',
            'remove' => 'Odebrat :name ze seznamu',
            'check' => 'Koupeno: :name',
            'expired' => 'akce skončila',
            // Akci obchod stáhl dřív, než skončila (R16, R170)
            'withdrawn' => 'obchod akci stáhl',
            'valid_to' => 'do :date',
            // Akce, která ještě nezačala (R76): odškrtnutí se potvrzuje
            'starts' => 'platí až od :date',
            'upcoming_confirm_title' => 'Akce ještě neplatí',
            'upcoming_confirm' => '„:name“ bude v akci až od :date — do té doby za akční cenu v obchodě nebude. Odškrtnout i tak?',
            'upcoming_confirm_label' => 'Odškrtnout',
            'share_line_upcoming' => '– :name, :price (od :date)',
            'remaining' => 'zbývá :count|zbývají :count|zbývá :count',
            'clear_checked' => 'Smazat odškrtnuté',
            'clear_checked_confirm_title' => 'Smazat odškrtnuté?',
            'clear_checked_confirm' => 'Odškrtnuté položky zmizí ze seznamu.',
            'clear_checked_confirm_label' => 'Smazat',
            'limit' => 'Do seznamu se vejde nejvýš :count položek.',
            // V obchodě (R66): odškrtnutí bez signálu, poslání seznamu, nezhasínání displeje
            'pending' => 'Odškrtnutí bez signálu jsou uložená v telefonu — odešleme je, až budete online.',
            'share' => 'Poslat jako text',
            'share_line' => '– :name, :price',
            'share_empty' => 'Všechno nakoupeno — v seznamu už nic nezbývá.',
            'share_copied' => 'Seznam je zkopírovaný — vložte ho do zprávy.',
            'share_failed' => 'Seznam se nepodařilo zkopírovat.',
            'wake_lock' => 'Nezhasínat displej',
            // Karta sdílení a nadpis seznamu (R146)
            'wake_lock_hint' => 'V obchodě zůstane displej rozsvícený, dokud máte seznam otevřený.',
            'share_title' => 'Sdílet seznam',
            'share_copy' => 'Zkopírovat text',
            'list_title' => 'Na seznamu',
        ],

        // Nákupní seznam sdílený odkazem (R130, SharedShoppingList.vue) — vidí ho i partner bez účtu
        'shared_shopping' => [
            'title' => 'Nákupní seznam',
            'intro' => ':name s vámi sdílí nákupní seznam. Odškrtávejte, co koupíte — :name to uvidí taky.',
            'empty' => 'Seznam je prázdný — teď není co nakupovat.',
            'cta_title' => 'Chcete taky vlastní seznam ze slev?',
            'cta_text' => 'Slevohlídka hlídá akce deseti obchodů a ukáže, kde je to, co kupujete, zrovna v akci.',
            'cta_button' => 'Začít zdarma',
            'check_failed' => 'Odškrtnutí se nepodařilo uložit — zkontrolujte připojení a zkuste to znovu.',
        ],

        // Zprávy od nás pro admina (R74, etapa 11d, Announcements.vue)
        'announcements' => [
            'title' => 'Zprávy uživatelům',
            'intro' => 'Zpráva se objeví v centru upozornění pod zvonkem. Zpráva o službě jde všem, propagační jen těm, kdo souhlasí s novinkami.',
            'title_field' => 'Nadpis',
            'body' => 'Text',
            'url' => 'Odkaz',
            'url_hint' => 'Nepovinný. Cesta v aplikaci (/akce) nebo adresa začínající https://.',
            'url_invalid' => 'Odkaz musí být cesta v aplikaci (/akce) nebo adresa začínající https://.',
            // Odkazy v textu zprávy (R175)
            'link_add' => 'Vložit odkaz',
            'link_url' => 'Adresa odkazu',
            'link_url_hint' => 'Cesta v aplikaci (/obchody) nebo adresa začínající https://.',
            'link_insert' => 'Vložit',
            'link_cancel' => 'Zrušit',
            'link_text' => 'text odkazu',
            'link_hint' => 'Odkaz v textu: označte slova a klepněte na Vložit odkaz.',
            'body_link_invalid' => 'Odkaz v textu musí vést na cestu v aplikaci (/akce) nebo na adresu začínající https://.',
            'preview' => 'Náhled',
            'category' => 'Druh zprávy',
            'categories' => [
                'service' => 'O službě',
                'marketing' => 'Propagační',
            ],
            'category_hints' => [
                'service' => 'Nový obchod, změna podmínek, výpadek — dostanou všichni (:count).',
                'marketing' => 'Novinky a nabídky partnerů — jen se souhlasem s novinkami (:count), do telefonu ne.',
            ],
            'push' => 'Poslat i do telefonu',
            'push_hint' => 'Upozornění přijde s dalším během cronu souhrnů těm, kdo mají upozornění v telefonu zapnutá.',
            'push_marketing' => 'Propagační zprávu do telefonu poslat nejde — souhlas s novinkami platí jen pro e-mail.',
            'chars' => ':count / :max znaků',
            'submit' => 'Odeslat zprávu',
            'confirm_title' => 'Odeslat zprávu?',
            'confirm' => 'Zprávu dostane :count uživatel do centra upozornění. Odeslanou zprávu už nejde vzít zpět.|Zprávu dostanou :count uživatelé do centra upozornění. Odeslanou zprávu už nejde vzít zpět.|Zprávu dostane :count uživatelů do centra upozornění. Odeslanou zprávu už nejde vzít zpět.',
            'confirm_label' => 'Odeslat',
            'sent_title' => 'Odeslané zprávy',
            'sent_empty' => 'Zatím jsme nic neposlali.',
            'recipients' => ':count příjemce|:count příjemci|:count příjemců',
            'with_push' => 'i do telefonu',
        ],

        // Přehled uživatelů pro admina (R84, Users.vue, App\Domain\Account\UserDirectory)
        'users' => [
            'title' => 'Uživatelé',
            'intro' => 'Kdo Slevohlídku používá, kdy u nás byl naposledy a jak si ji nastavil. Online je, kdo u nás byl za posledních :minutes minut.',
            'search' => 'Hledat',
            'search_placeholder' => 'Jméno nebo e-mail',
            'sort' => 'Řadit',
            'sorts' => [
                'last_seen' => 'Naposledy online',
                'registered' => 'Nejnovější registrace',
                'name' => 'Podle jména',
                'watch_items' => 'Nejvíc hlídaných',
            ],
            'count' => ':count uživatel|:count uživatelé|:count uživatelů',
            'activity_title' => 'Aktivita',
            'settings_title' => 'Nastavení',
            'filters' => [
                'all' => 'Všichni',
                'online' => 'Teď online',
                'active' => 'Za poslední den|Za poslední :count dny|Za posledních :count dní',
                'telefon' => 'Upozornění v telefonu',
                'souhrn' => 'E-mailový souhrn',
                'novinky' => 'Souhlas s novinkami',
                'neovereni' => 'Neověřený e-mail',
                'jen-email' => 'Jen hlídání na e-mail',
            ],
            // Hlídání na e-mail bez hesla (R202) — jméno nemá
            'no_name' => 'Bez jména',
            'email_only' => 'Jen e-mail',
            'filter_label' => 'Filtr :name',
            'clear_filter' => 'Zrušit filtr',
            'online' => 'Online',
            'last_seen' => 'Naposledy :time',
            'never' => 'Zatím bez aktivity',
            'registered' => 'Registrace :date',
            'admin' => 'Admin',
            'unverified' => 'Neověřený e-mail',
            'no_chains' => 'Nesleduje žádný obchod',
            'stores' => ':count prodejna|:count prodejny|:count prodejen',
            'without_eshop' => 'bez e-shopu',
            'watch_items' => ':count hlídaná položka|:count hlídané položky|:count hlídaných položek',
            'shopping_list' => ':count v seznamu|:count v seznamu|:count v seznamu',
            'push' => 'Telefon: :count zařízení',
            'no_push' => 'Bez upozornění v telefonu',
            'digest' => 'E-maily: :frequency',
            'marketing' => 'Novinky: ano',
            'no_marketing' => 'Novinky: ne',
            'offers_sort' => 'Řadí od :sort',
            'min_discount' => 'slevy od :percent %',
            'empty' => 'Nikoho takového jsme nenašli.',
            'load_more' => 'Načíst dalšího :count uživatele|Načíst další :count uživatele|Načíst dalších :count uživatelů',
        ],

        // Centrum upozornění (R74, Notifications.vue, NotificationDetail.vue, NotificationBell.vue)
        'notifications' => [
            'title' => 'Upozornění',
            'intro' => 'Všechno, na co jsme vás za posledních :days dní upozornili — i když máte upozornění v telefonu a e-mailem vypnutá.',
            'bell' => 'Upozornění',
            'bell_unread' => 'Upozornění, :count nepřečtené|Upozornění, :count nepřečtená|Upozornění, :count nepřečtených',
            'unread' => 'Nové',
            // Přečtený je záznam až po otevření (R127) — všechny najednou
            'mark_all_read' => 'Označit vše jako přečtené',
            'today' => 'Dnes',
            'yesterday' => 'Včera',
            'empty_title' => 'Zatím je tu ticho',
            'empty' => 'Jakmile bude hlídané zboží v akci, najdete to tady. Hlídáme za vás každé stažení letáků.',
            'empty_link' => 'Co hlídám',
            'back' => 'Všechna upozornění',
            'ended' => 'Skončila',
            'all_ended' => 'Tyhle akce už skončily — příště buďte rychlejší než ostatní lovci slev.',
            'open_shopping_list' => 'Otevřít nákupní seznam',
            // Zpráva od nás (11d): tlačítko s odkazem ze zprávy
            'open_link' => 'Více',
        ],

        'home' => [
            'title' => 'Moje slevy',
            'hello' => 'Ahoj, :name!',
            // Věta pod pozdravem v červeném pruhu (R138) — :number s mezerou po tisících, :count pro tvar
            'hero_lead' => 'Dnes pro vás hlídáme :number akci.|Dnes pro vás hlídáme :number akce.|Dnes pro vás hlídáme :number akcí.',
            'hero_lead_fresh' => 'Nových je :fresh.',
            'shopping_link' => 'Nákupní seznam (:count)',
            'shopping_link_empty' => 'Nákupní seznam',
            // Maskot s nejvyšší slevou dne v pruhu (R138) — klepnutí skočí na skupinu
            'best_ticket' => 'Nejvyšší sleva dnes',
            'best_ticket_label' => 'Nejvyšší sleva dnes: :name, :price',
            'items_title' => 'Hlídané položky',
            'stat_items' => 'hlídaná položka|hlídané položky|hlídaných položek',
            'stat_offers' => 'akce|akce|akcí',
            // Čísla v úvodním pruhu jsou zkratky (R102): nové akce, skok na nejvyšší slevu
            'stat_fresh' => 'nová|nové|nových',
            'stat_best_item' => 'nejvyšší sleva — :name',
            // Pohled Podle položek, nebo Podle obchodů — kam jet nakoupit (R102)
            'view_label' => 'Seskupit akce podle položek, nebo podle obchodů',
            'view_items' => 'Položky',
            'view_chains' => 'Obchody',
            'by_chain_summary' => 'nejlevněji :cheapest z :count hlídané položky|nejlevněji :cheapest z :count hlídaných položek|nejlevněji :cheapest z :count hlídaných položek',
            'cheapest_here' => 'Nejlevněji',
            // Okno Filtry na telefonu (R102)
            'filter_offers' => 'Akce',
            'filter_none' => 'Teď není podle čeho filtrovat.',
            'filter_stores' => 'Prodejny',
            'my_stores_hint' => 'Vypnutím uvidíte dočasně akce všech prodejen — třeba na cestách. Moje obchody se nezmění.',
            'all_stores' => 'Všechny prodejny',
            'no_chains' => 'Nejdřív vyberte obchody, které chcete sledovat.',
            'no_chains_link' => 'Vybrat obchody',
            'no_watch_items' => 'Zatím nic nehlídáte.',
            'no_watch_items_link' => 'Přidat hlídanou položku',
            // Karta „Dokončete nastavení“ (R153, SetupChecklist.vue), dokud průvodce není dokončený
            'setup_lead' => 'Ještě nic nehlídáte — dokončete nastavení a ukážeme vám, co je ve slevě.',
            'setup' => [
                'title' => 'Dokončete nastavení',
                'progress' => 'Hotovo :done ze :total — chybí pár klepnutí.',
                'dismiss' => 'Skrýt kartu',
                'steps' => [
                    'items' => [
                        'title' => 'Co kupujete',
                        'todo' => 'Vyberte, co hlídat — bez toho tu nic neuvidíte',
                        'done' => 'Hlídáte :count položku|Hlídáte :count položky|Hlídáte :count položek',
                        'action' => 'Vybrat',
                    ],
                    'chains' => [
                        'title' => 'Obchody',
                        'todo' => 'Vyberte obchody, kde nakupujete',
                        'done' => 'Hlídáme :count obchod|Hlídáme :count obchody|Hlídáme :count obchodů',
                        'action' => 'Vybrat',
                    ],
                    'cards' => [
                        'title' => 'Věrnostní karty',
                        'todo' => 'Ukážeme :number akci jen pro členy|Ukážeme :number akce jen pro členy|Ukážeme :number akcí jen pro členy',
                        'done' => 'Nastaveno',
                        'action' => 'Nastavit',
                    ],
                    'notifications' => [
                        'title' => 'Upozornění',
                        'todo' => 'E-mail nebo telefon, až bude něco v akci',
                        'done' => 'Zapnutá',
                        'action' => 'Nastavit',
                    ],
                ],
            ],
            'no_offers_digest_on' => 'Dáme vědět i e-mailem, souhrn chodí :frequency.',
            'no_offers_digest_off' => 'Můžeme vám to poslat i e-mailem v denním nebo týdenním souhrnu.',
            'no_offers_digest_link' => 'Zapnout v účtu',
            'count' => ':count akce|:count akce|:count akcí',
            'edit_watch_items' => 'Upravit hlídané',
            'chain_filter' => 'Jsem v obchodě',
            'expand_all' => 'Rozbalit vše',
            'collapse_all' => 'Sbalit vše',
            // Řazení přímo na stránce, ukládá se do účtu (R100)
            'sort' => 'Řadit',
            'min_discount_filter' => 'Ukazujeme jen slevy od :percent %',
            'change_preferences' => 'Změnit',
            // Štítky filtrů (R101): bez shod „možná“ a jen vybrané prodejny (vypnutím dočasně všechny)
            'filter_sure' => 'Jen jisté shody',
            // Další štítky filtrů (R145): nejnižší cena za poslední týdny, akce bez e-shopu, sleva od
            'filter_lowest' => 'Nejlevněji za poslední týdny',
            'filter_discount' => 'Sleva',
            'my_stores' => 'Jen moje prodejny (:count)',
            // Položky, které teď v akci nejsou — sbalená sekce pod ostatními (R100)
            'waiting_title' => 'Zatím bez akce',
            'waiting_hint' => 'Tyhle položky teď v akci nejsou. Hlídáme dál — jakmile se některá objeví, přesune se nahoru.',
            // Nadpis sekce a stav dlaždice (R138)
            'waiting_heading' => ':count položka čeká na slevu|:count položky čekají na slevu|:count položek čeká na slevu',
            'waiting_status' => 'Hlídáme dál',
            'mentions_title' => 'V letáku, ale bez ceny',
            'mentions_hint' => 'Leták o tom píše, ale cenu z něj přečíst neumíme — mrkněte přímo na stránku letáku.',
            'mention_maybe_hint' => 'Stránka hledanou variantu neuvádí — ověřte v letáku.',
            'mention_page' => 'Stránka :page',
            'mention_leaflet' => 'Akční leták',
            // Akce, které ještě nezačaly (R76) — sbalená sekce pod hlídanými položkami
            'upcoming_title' => 'Brzy',
            'upcoming_summary' => ':count akce, první od :date|:count akce, první od :date|:count akcí, první od :date',
            'upcoming_hint' => 'Obchody už tyhle akce zveřejnily, ale začnou až v příštích dnech — v obchodě zatím neplatí. Ráno v den začátku vám připomeneme.',
            // Modrý pruh „Brzy“ (R138): nadpis, nejbližší začátek a tlačítko sbalení
            'upcoming_heading' => ':count akce začne v příštích dnech|:count akce začnou v příštích dnech|:count akcí začne v příštích dnech',
            'upcoming_first' => 'První začíná :date',
            'upcoming_show' => 'Ukázat :count akci|Ukázat :count akce|Ukázat :count akcí',
            'upcoming_hide' => 'Sbalit Brzy',
            // Odkaz pod akcemi skupiny do sekce Brzy (R140)
            'upcoming_link' => ':count další akce začne od :date|:count další akce začnou od :date|:count dalších akcí začne od :date',
            'upcoming_link_action' => 'Ukázat v sekci Brzy',
        ],

        // Menu pod avatarem vpravo nahoře (UserMenu.vue, R40)
        'user_menu' => [
            'label' => 'Účet a nastavení',
            // Jen admin (R74, 11d)
            'announcements' => 'Zprávy uživatelům',
            'users' => 'Uživatelé',
            // Hlášení chyb a co uživatelé skrývají (R125)
            'reports' => 'Hlášení',
            // Přehled kvality stažených dat (R129)
            'data_quality' => 'Kvalita dat',
        ],

        'account' => [
            'title' => 'Můj účet',
            // Sekce stránky s navigací (R63) — nadpis a vysvětlení vlevo, pole vpravo
            'nav_label' => 'Sekce účtu',
            'sections' => [
                'profile' => ['title' => 'Profil', 'hint' => 'Jak vás máme oslovovat a kam posílat e-maily.'],
                'notifications' => ['title' => 'Upozornění', 'hint' => 'Kdy vám dáme vědět o nových akcích na hlídané zboží.'],
                'offers' => ['title' => 'Moje slevy', 'hint' => 'Jak řadit akce u každé hlídané položky a které ukazovat.'],
                'security' => ['title' => 'Zabezpečení', 'hint' => 'Heslo, přihlášení přes Google, Seznam nebo Facebook a zařízení, na kterých jste přihlášeni.'],
                'delete' => ['title' => 'Zrušení účtu', 'hint' => 'Smaže účet, hlídané položky, nákupní seznam i nastavení obchodů. Vrátit to nepůjde — a bude nám smutno.'],
            ],
            'autosave' => 'Změny se ukládají hned.',
            'cancel' => 'Zpět',
            'password' => 'Změna hesla',
            'password_submit' => 'Změnit heslo',
            'current_password' => 'Současné heslo',
            'email_change_password_hint' => 'Změnu e-mailu potvrďte heslem. Na novou adresu pošleme odkaz k ověření.',
            'new_password' => 'Nové heslo',
            'save' => 'Uložit',
            'offers_sort' => 'Řadit od',
            'min_discount' => 'Ukazovat',
            'min_discount_all' => 'Všechny akce',
            'min_discount_option' => 'Jen slevy od :percent %',
            'min_discount_hint' => 'Akční ceny bez uvedené původní ceny a akce na více kusů slevu v procentech nemají — s hranicí se neukážou.',
            'digest_title' => 'E-mailový souhrn',
            'digest_hint' => 'Nové akce na hlídané zboží pošleme na :email — jen když nějaké přibudou. První e-mail ukáže všechny aktuální akce.',
            // Vysvětlení u každé volby (R63)
            'digest_options' => [
                'off' => 'Akce uvidíte jen v Mých slevách.',
                'instant' => 'Do hodiny po stažení letáků, nejvýš jednou za hodinu.',
                'daily' => 'Jeden souhrn ráno po stažení letáků.',
                'weekly' => 'Jeden souhrn za týden.',
            ],
            'digest_frequency' => 'Posílat',
            'digest_unverified' => 'Souhrn začne chodit, až potvrdíte e-mail.',
            'marketing_title' => 'Novinky a nabídky',
            'marketing_hint' => 'Občas vám pošleme novinky o Slevohlídce a vybrané nabídky partnerů. Váš e-mail nikomu nepředáme.',
            'marketing_label' => 'Chci dostávat novinky a nabídky e-mailem',
            'privacy_link' => 'Zásady zpracování osobních údajů',
            'avatar' => 'Profilový obrázek',
            'avatar_hint' => 'Obrázek se ořízne na čtverec. Bez obrázku se ukazují iniciály.',
            'avatar_upload' => 'Nahrát obrázek',
            'avatar_change' => 'Změnit obrázek',
            'avatar_remove' => 'Odebrat',
            'avatar_unreadable' => 'Obrázek se nepodařilo načíst — zkuste JPG nebo PNG.',
            'devices' => 'Přihlášená zařízení',
            'devices_hint' => 'Kde jste teď přihlášeni. Když jste se přihlásili na cizím počítači, odhlaste ostatní zařízení — přestanou jim chodit i upozornění.',
            'devices_empty' => 'Seznam přihlášení teď není k dispozici.',
            'this_device' => 'Toto zařízení',
            'last_active' => 'naposledy :at',
            'confirm_password' => 'Heslo pro potvrzení',
            'logout_others' => 'Odhlásit ostatní zařízení',
            'logout_others_start' => 'Odhlásit ostatní zařízení…',
            'devices_only_this' => 'Jste přihlášeni jen na tomto zařízení.',
            'unknown_device' => 'Neznámé zařízení',
            'delete_submit' => 'Zrušit účet',
            'delete_start' => 'Zrušit účet…',
            'delete_confirm_title' => 'Zrušit účet?',
            'delete_confirm' => 'Účet, hlídané položky i nastavení se smažou a nepůjde to vrátit.',
            // Přihlášení přes Google, Seznam a Facebook (R96, R98) — propojení a účet bez hesla
            'social' => [
                'title' => 'Přihlášení přes účty',
                'hint' => 'S propojeným účtem se přihlásíte jedním klepnutím. Poskytovatel nám pošle jen jméno a e-mail, heslo k němu se k nám nedostane.',
                'linked' => 'Propojeno',
                'not_linked' => 'Nepropojeno',
                'link' => 'Propojit',
                'unlink' => 'Odpojit',
                'no_password' => 'Účet nemá heslo — přihlašujete se přes propojený účet.',
                'confirm_hint' => 'Změnu e-mailu, nastavení hesla, odhlášení zařízení a zrušení účtu nejdřív potvrďte přihlášením u poskytovatele.',
                'confirm' => 'Potvrdit přes :provider',
                'confirmed' => 'Potvrzeno — teď můžete pokračovat.',
                'confirm_required' => 'Nejdřív potvrďte, že jste to vy — tlačítkem „Potvrdit přes…“.',
                'set_password' => 'Nastavení hesla',
                'set_password_hint' => 'S heslem se přihlásíte i e-mailem, bez propojeného účtu.',
                'set_password_submit' => 'Nastavit heslo',
            ],
        ],

        // Patička (R51, R92, AppFooter.vue) — upozornění, odkazy, obchody a čerstvost akcí
        'footer' => [
            'about' => 'Každý den za vás prolistujeme letáky a e-shopy velkých obchodů a ukážeme, kde je to, co kupujete, zrovna ve slevě — a kde nejlevněji za kilo nebo litr.',
            'nav_title' => 'Slevohlídka',
            'info_title' => 'Informace',
            'chains_title' => 'Hlídáme letáky',
            // „před 2 hodinami“ skládá Intl.RelativeTimeFormat
            'updated' => 'Akce aktualizované :when',
            'start' => 'Začít zdarma',
            'made' => 'Vyrobeno v Česku, s láskou ke slevám.',
            'disclaimer' => 'Slevohlídka není oficiálním webem žádného obchodu. Názvy a loga obchodů jsou ochranné známky jejich vlastníků. Ceny jsou orientační, závazná je vždy cena v obchodě.',
            'copyright' => '© :year Slevohlídka',
            'weekly' => 'Nejlepší slevy týdne',
            'shopping_trip' => 'Kam na nákup',
            'terms' => 'Podmínky užití',
            'privacy' => 'Ochrana osobních údajů',
            'contact' => 'Kontakt',
            'cookies' => 'Nastavení cookies',
        ],

        // Souhlas s cookies (R52, CookieConsent.vue) — odmítnout stejně snadno jako přijmout
        'cookies' => [
            'title' => 'Dáte si cookies?',
            'intro' => 'Bez nezbytných cookies by web nefungoval. S vaším souhlasem použijeme i analytické (Google Analytics a Microsoft Clarity), abychom věděli, co na webu používáte a kde se v něm ztrácíte, a marketingové pro měření reklamy. Volbu můžete kdykoli změnit v patičce.',
            'more' => 'Více o cookies',
            'settings' => 'Nastavení',
            'accept_all' => 'Přijmout vše',
            'reject_all' => 'Odmítnout vše',
            'save' => 'Uložit výběr',
            'settings_title' => 'Nastavení cookies',
            'settings_intro' => 'Vyberte, které cookies smíme použít. Nezbytné jsou zapnuté vždy, ostatní jen s vaším souhlasem.',
            'always_on' => 'Vždy zapnuté',
            'necessary_title' => 'Nezbytné',
            'necessary_text' => 'Přihlášení, ochrana formulářů, vaše volba cookies a vzhled webu. Bez nich web nefunguje.',
            'analytics_title' => 'Analytické',
            'analytics_text' => 'Google Analytics — statistiky návštěvnosti (které stránky se čtou, z jakého zařízení). Microsoft Clarity — záznam, kam na stránce klepete a jak se posouváte, bez toho, co píšete do polí. Podle obojího Slevohlídku vylepšujeme.',
            'marketing_title' => 'Marketingové',
            'marketing_text' => 'Dovolí Googlu použít data z návštěvy pro měření a cílení reklamy. Reklamu zatím nezobrazujeme.',
        ],

        // Kvalita dat pro admina (R129, DataQuality.vue)
        'data_quality' => [
            'title' => 'Kvalita dat',
            'intro' => 'Jak dopadla poslední stažení: kolik akcí každý leták přinesl a u letáků z PDF kolik nalezených cen jsme ověřili. Propad proti obvyklému stavu přijde adminům i do centra upozornění.',
            'last_run' => 'Staženo :when · :offers akcí · staženo obchodem :withdrawn',
            'never' => 'Zatím žádné stažení.',
            'no_stats' => 'Statistiky letáků zatím nemáme — objeví se po dalším stažení.',
            'statuses' => [
                'succeeded' => 'V pořádku',
                'partial' => 'Částečně',
                'failed' => 'Chyba',
                'running' => 'Běží',
            ],
            'columns' => [
                'leaflet' => 'Leták',
                'offers' => 'Akcí',
                'offers_trend' => 'Akce za :count stažení',
                'verified' => 'Ověřeno',
                'verified_trend' => 'Ověřeno za :count stažení',
            ],
            'source_pdf' => 'PDF / SVG',
            'source_api' => 'API / web',
            'verified_value' => ':percent %',
            'verified_counts' => ':verified z :candidates',
            // Akce letáku, které nese i web obchodu a uložily se odtud (Lidl, R136)
            'covered' => 'z toho :count na webu',
            'not_applicable' => '—',
            'issues' => [
                'offers' => 'Propad akcí: :current (předtím až :baseline)',
                'verified' => 'Propad ověřených: :current % (obvykle :baseline %)',
            ],
            'chart_label' => 'Vývoj za posledních :count stažení: :values',
            'chart_gap' => 'nestaženo',
            // Ceny za jednotku, které se liší od ostatních akcí produktu (R196)
            'outliers' => [
                'title' => 'Podezřelé ceny',
                'intro' => 'Akce, které mají cenu za kilo, litr nebo kus výrazně jinou než ostatní akce téhož produktu. Bývá za tím špatně přečtená cena nebo balení, případně cizí zboží v produktu — to vyřadíte v katalogu. Některé ceny jsou v pořádku, třeba šafrán mezi kořením.',
                'empty' => 'Žádné podezřelé ceny jsme nenašli.',
                'kinds' => [
                    'cheap' => 'Podezřele levné (:count)',
                    'expensive' => 'Podezřele drahé (:count)',
                ],
                'shown' => 'Zobrazujeme :shown s největším rozdílem.',
                'columns' => [
                    'offer' => 'Akce',
                    'product' => 'Produkt',
                    'price' => 'Cena',
                    'unit_price' => 'Za jednotku',
                    'usual' => 'Obvykle',
                    'ratio' => 'Rozdíl',
                ],
                'package' => 'za :package',
                'similar' => 'a :count další se stejnou cenou|a :count další se stejnou cenou|a :count dalších se stejnou cenou',
                'ratio' => [
                    'cheap' => ':ratio× levnější',
                    'expensive' => ':ratio× dražší',
                ],
            ],
        ],

        // Nejlepší slevy týdne (R128, Weekly.vue) — ISO týden po–ne, archiv po týdnech
        'weekly' => [
            'eyebrow' => ':number. týden :year',
            'current' => 'Tento týden',
            'intro_current' => 'Akce s nejvyšší slevou z letáků tohoto týdne — kde a na čem ušetříte nejvíc. Každé pondělí nový žebříček.',
            'intro_past' => 'Akce s nejvyšší slevou, které v tomhle týdnu platily. Týden už skončil, takže akce níž většinou už neplatí.',
            'to_current' => 'Slevy tohoto týdne',
            'top_title' => 'Nejvyšší slevy napříč obchody',
            // Nový vzhled (R143): pruh s týdnem, stupně vítězů, zkratky na obchody, žebříček, archiv
            'hero_title' => 'Nejlepší slevy týdne',
            'week_label' => ':number. týden',
            'podium_label' => 'Tři nejvyšší slevy týdne',
            'jump_label' => 'Nejlepší slevy obchodů',
            'jump_up_to' => 'až :discount',
            'ranking_eyebrow' => 'Žebříček týdne',
            'ranking_lead' => ':count akce s nejvyšší skutečnou slevou ze všech obchodů|:count akce s nejvyšší skutečnou slevou ze všech obchodů|:count akcí s nejvyšší skutečnou slevou ze všech obchodů',
            'rank' => ':rank.',
            'chains_eyebrow' => 'Po obchodech',
            'chains_title' => 'Nejlepší slevy každého obchodu',
            'archive_eyebrow' => 'Archiv',
            'archive_open' => 'Žebříček →',
            'chain_title' => ':chain — nejlepší slevy',
            'chain_more' => 'Všechny akce :chain',
            'older' => 'Předchozí týden',
            'newer' => 'Další týden',
            'pager_label' => 'Přechod mezi týdny',
            'archive_title' => 'Předchozí týdny',
            'archive_item' => ':number. týden :year (:range)',
            'share' => 'Sdílet žebříček',
            'share_text' => 'Nejlepší slevy týdne :range',
            'share_copied' => 'Odkaz jsme zkopírovali, můžete ho vložit kamkoli.',
            'share_failed' => 'Odkaz se nepodařilo zkopírovat.',
            'empty' => 'Tenhle týden zatím žádné slevy nemáme. Letáky stahujeme každý den, tak se sem brzy vraťte.',
        ],

        // Stránka Kontakt (R72, R91, Contact.vue) — předmět i osnova e-mailu se u témat předvyplní
        'contact' => [
            'title' => 'Kontakt',
            // „pošlete holuba“ je tlačítko s letícím holubem (R91) — věta je rozdělená kolem něj
            'lead_before' => 'Napište nám, zavolejte, nebo',
            'pigeon' => 'pošlete holuba',
            'lead_after' => '. O slevách si povídáme moc rádi — a o chybách v cenách ještě raději, protože je pak můžeme opravit.',
            'pigeon_lost' => 'Holub bohužel zabloudil — naposledy ho viděli u pečiva. Zkuste radši e-mail.',
            'reply_sticker' => 'Do 2 dnů',
            'operator_title' => 'Kdo Slevohlídku provozuje',
            'company_id' => 'IČO :id',
            'registered_office' => 'se sídlem :address',
            'trade_register' => 'Fyzická osoba zapsaná v živnostenském rejstříku (:office)',
            'email' => 'E-mail',
            'phone' => 'Telefon',
            'copy' => 'Zkopírovat',
            'copy_email' => 'Zkopírovat e-mail',
            'copy_phone' => 'Zkopírovat telefon',
            'copied_email' => 'E-mail je zkopírovaný.',
            'copied_phone' => 'Telefon je zkopírovaný.',
            'copied_template' => 'Text je zkopírovaný — vložte ho do e-mailu na :email.',
            'copy_failed' => 'Zkopírovat se to nepodařilo. Označte text a zkopírujte ho ručně.',
            'reply' => 'Odpovídáme zpravidla do dvou pracovních dnů. Rychleji, když nesháníme slevy na kafe.',
            'topics_title' => 'S čím se ozvat',
            'topics_label' => 'Téma zprávy',
            'template_label' => 'Co nám napsat',
            'write' => 'Napsat e-mail',
            'copy_template' => 'Zkopírovat text',
            'topics' => [
                'price' => [
                    'title' => 'Cena nesedí',
                    'text' => 'V obchodě je to jinak než u nás? Pošlete nám pár údajů — podíváme se na to a opravíme.',
                    'subject' => 'Slevohlídka: cena nesedí',
                    'template' => "Obchod (a prodejna):\nNázev akce:\nCena u vás:\nCena v obchodě:\nDatum nákupu:",
                ],
                'idea' => [
                    'title' => 'Nápad nebo chyba webu',
                    'text' => 'Něco nefunguje, něco by šlo udělat líp, nebo vám chybí obchod? Každý nápad si přečteme.',
                    'subject' => 'Slevohlídka: nápad',
                    'template' => "Co se stalo, nebo co by šlo líp:\nNa jaké stránce:\nTelefon, nebo počítač (a prohlížeč):",
                ],
                'chains' => [
                    'title' => 'Obchody a partneři',
                    'text' => 'Zastupujete obchod nebo značku? Rádi se domluvíme na spolupráci — a když nesouhlasíte se zobrazením svého obsahu, vyřídíme to bez zbytečného odkladu.',
                    'subject' => 'Slevohlídka: obchody a partneři',
                    'template' => "Obchod nebo značka:\nO co jde:\nKontakt na vás:",
                ],
                'privacy' => [
                    'title' => 'Osobní údaje',
                    'text' => 'Chcete vědět, co o vás víme, nebo údaje smazat? Žádost vyřídíme nejpozději do měsíce.',
                    'subject' => 'Slevohlídka: osobní údaje',
                    'template' => "Co chcete (výpis údajů, oprava, nebo smazání):\nE-mail účtu:",
                    'link' => 'Zásady zpracování osobních údajů',
                ],
                'security' => [
                    'title' => 'Bezpečnost',
                    'text' => 'Našli jste ve Slevohlídce bezpečnostní chybu? Napište nám dřív, než o ní řeknete světu — rádi poděkujeme.',
                    'subject' => 'Slevohlídka: bezpečnost',
                    'template' => "Co jste našli:\nJak to zopakovat:\nJak vás uvést v poděkování (nebo vůbec):",
                ],
            ],
            'faq_title' => 'Časté otázky',
            'faq' => [
                'free' => [
                    'question' => 'Je Slevohlídka opravdu zdarma?',
                    'answer' => 'Ano. Žádné předplatné, žádné skryté poplatky, žádný háček.',
                ],
                'source' => [
                    'question' => 'Odkud berete ceny?',
                    'answer' => 'Z veřejných letáků a e-shopů obchodů. Stahujeme je dvakrát denně, takže máte přehled dřív, než doběhnete do schránky pro leták.',
                ],
                'upcoming' => [
                    'question' => 'Kdy uvidím leták na příští týden?',
                    'answer' => 'Hned, jak ho obchod zveřejní a my ho stáhneme. Akce, které ještě nezačaly, mají štítek s datem začátku, takže poznáte, jestli se vyplatí s nákupem počkat.',
                ],
                'cards' => [
                    'question' => 'Ukazujete i ceny s kartou?',
                    'answer' => 'Ano. U akce vidíte běžnou cenu i cenu s kartou (Clubcard, Lidl Plus, Kaufland XTRA, PENNY karta…). V Mých obchodech si zaškrtnete, které karty máte, a akce jen pro držitele jiných karet vám nebudou překážet.',
                ],
                'stores' => [
                    'question' => 'Platí akce ve všech prodejnách?',
                    'answer' => 'Většinou ano. Kaufland a Globus mají některé akce jen v části prodejen a Globus u některých i jinou cenu, COOP má vedle celostátního letáku regionální — u takové akce to uvidíte a v Mých obchodech si vyberete prodejny nebo region, kam chodíte.',
                ],
                'app' => [
                    'question' => 'Funguje Slevohlídka v telefonu jako aplikace?',
                    'answer' => 'Ano. V prohlížeči zvolte „Přidat na plochu“ a Slevohlídka se otevře jako aplikace — s upozorněními na nové akce a s nákupním seznamem, který funguje i bez signálu. Na iPhonu chodí upozornění jen do aplikace přidané na plochu.',
                ],
                'different' => [
                    'question' => 'Proč v obchodě stojí zboží jinak?',
                    'answer' => 'Ceny přebíráme automaticky a obchody je občas změní, nebo platí jen v některých prodejnách či s kartou. Závazná je vždy cena v obchodě — a když nám nesrovnalost pošlete, opravíme ji.',
                ],
                'chains' => [
                    'question' => 'Patříte k některému obchodu?',
                    'answer' => 'Ne. Slevohlídka je nezávislá služba a s obchody nijak nespolupracuje. Názvy a loga obchodů patří jejich vlastníkům.',
                ],
                'delete' => [
                    'question' => 'Jak zruším účet?',
                    'answer' => 'V Můj účet → Zrušení účtu. Smaže se hned i se vším, co k němu patří.',
                ],
            ],
            'documents' => 'Podrobnosti najdete v dokumentech',
        ],

        // Právní stránky (R51, Legal.vue)
        'legal' => [
            'effective_from' => 'Účinné od :date',
            'toc' => 'Obsah',
        ],

        // E-maily, ze kterých se jde odhlásit (R51, App\Enums\MailingList)
        'mailing_lists' => [
            'souhrn' => 'souhrn akcí',
            'novinky' => 'novinky a nabídky',
        ],

        // Odhlášení z e-mailů bez přihlášení (R51, Unsubscribe.vue)
        'unsubscribe' => [
            'title' => 'Odhlášení z e-mailů',
            'confirm' => 'Opravdu už nechcete dostávat :list na :email?',
            'submit' => 'Odhlásit',
            'done' => 'Hotovo — na :email už :list neposíláme. Kdyby se vám zastesklo, zapnete si to v nastavení účtu.',
            'home' => 'Na úvodní stránku',
            // Hlídání na e-mail bez hesla (R202): zrušení smaže i adresu
            'email_only_title' => 'Zrušit hlídání',
            'email_only_confirm' => 'Přestaneme hlídat akce a smažeme adresu :email i všechno, co k ní patří.',
            'email_only_submit' => 'Zrušit hlídání',
            'email_only_manage' => 'Jen změnit, co a jak často',
        ],

        // Hlídání na e-mail bez hesla (R202; EmailWatchSheet.vue, EmailWatchConfirm.vue,
        // EmailWatchManage.vue, EmailWatchCancelled.vue)
        'email_watch' => [
            'sheet' => [
                'title' => 'Hlídat :name',
                'lead' => 'Až se :name objeví v akci, pošleme vám e-mail s cenami ze všech obchodů. Bez hesla a registrace.',
                'email' => 'Váš e-mail',
                'frequency' => 'Jak často smíme psát?',
                'frequency_hints' => [
                    'weekly' => 'Jeden přehled nových akcí za týden',
                    'daily' => 'Ráno, když přibude nová akce',
                ],
                'submit' => 'Hlídat zdarma',
                'note' => 'Zrušíte jedním klepnutím v každém e-mailu. Co děláme s adresou, popisují',
                'privacy_link' => 'zásady zpracování osobních údajů',
                'account' => 'Chcete i nákupní seznam a upozornění v telefonu?',
                'account_link' => 'Založte si účet',
                'sent_title' => 'Koukněte do e-mailu',
                'sent' => 'Na :email jsme poslali odkaz. Klepněte na něj a začneme hlídat.',
                'sent_hint' => 'Nic nedorazilo? Nahlédněte do spamu nebo hromadné pošty.',
                'close' => 'Rozumím',
            ],
            'errors' => [
                'bot_check' => 'Formulář jsme nedokázali ověřit — skoro to vypadalo na robota. Načtěte prosím stránku znovu a zkuste to ještě jednou.',
                'client_limit' => 'Moc pokusů najednou. Zkuste to prosím za hodinu.',
                'address_limit' => 'Na tuhle adresu jsme dnes poslali několik e-mailů. Potvrďte prosím některý z nich, nebo to zkuste zítra.',
                'total_limit' => 'Teď je na nás moc lovců najednou. Zkuste to prosím za hodinu.',
                'send_failed' => 'E-mail se nepodařilo odeslat. Zkuste to prosím za chvíli.',
            ],
            'confirm' => [
                'title' => 'Potvrzení hlídání',
                'heading' => 'Máme hlídat: :name?',
                'text' => 'Nové akce z letáků vám pošleme na :email, nejvýš :frequency. Když nic nového není, nepíšeme.',
                'submit' => 'Ano, hlídejte',
                'consent_before' => 'Potvrzením souhlasíte se zasíláním akcí na e-mail a s',
                'consent_terms' => 'podmínkami užití',
                'consent_after' => 'Zrušit to můžete kdykoli odkazem v každém e-mailu. Jak s údaji zacházíme, popisují',
                'consent_privacy' => 'zásady zpracování osobních údajů',
                'expired_title' => 'Odkaz už neplatí',
                'expired' => 'Potvrzovací odkaz platí dva dny. Najděte si produkt znovu a pošleme vám nový.',
                'expired_link' => 'Najít produkt',
            ],
            'manage' => [
                'title' => 'Hlídání na e-mail',
                'lead' => 'Nové akce posíláme na :email.',
                'items_title' => 'Co hlídáme',
                'remove' => 'Přestat hlídat :name',
                'remove_short' => 'Nehlídat',
                'add' => 'Hlídat něco dalšího',
                'add_hint' => 'U produktu klepněte na „Hlídat“ — v tomhle prohlížeči už nic potvrzovat nemusíte.',
                'frequency_title' => 'Jak často píšeme',
                'account_title' => 'Chcete víc?',
                'account_text' => 'S účtem získáte nákupní seznam, výběr svých prodejen a karet i upozornění v telefonu. Co hlídáte, zůstane.',
                'account_submit' => 'Poslat odkaz k dokončení účtu',
                'cancel_title' => 'Zrušit hlídání',
                'cancel_text' => 'Přestaneme psát a smažeme vaši adresu i všechno, co k ní patří.',
                'cancel_submit' => 'Zrušit hlídání',
                'cancel_confirm' => 'Přestaneme hlídat všechno a adresu :email smažeme.',
                'last_confirm' => ':name je poslední, co hlídáme. Hlídání tím skončí a adresu :email smažeme.',
            ],
            'cancelled' => [
                'title' => 'Hlídání je zrušené',
                'text' => 'Adresu jsme smazali a žádné další e-maily vám nepošleme. Kdyby se vám zastesklo, stačí u produktu znovu klepnout na „Hlídat“.',
                'offers' => 'Prohlédnout akce',
            ],
        ],

        // Potvrzovací okno nevratné akce (R47, ConfirmDialog.vue) — „Zpět“, ne „Zrušit“: vedle
        // „Zrušit účet“ by bylo matoucí
        'confirm' => [
            'cancel' => 'Zpět',
        ],

        // Potvrzení po uložení jako toast (R47, Toaster.vue): kód stavu ze session('status') => text.
        // Stav, který tu není (věta od Fortify, „Účet je zrušený…“), se ukáže tak, jak je.
        'toast' => [
            'close' => 'Zavřít zprávu',
            // Tlačítko v toastu po přidání hlídané položky (R71)
            'undo' => 'Vrátit',
            'messages' => [
                // Fortify a AccountController / AvatarController
                'profile-information-updated' => 'Osobní údaje jsou uložené.',
                'password-updated' => 'Heslo je změněné.',
                'avatar-updated' => 'Profilový obrázek je uložený.',
                'other-devices-logged-out' => 'Ostatní zařízení jsou odhlášená.',
                'offers-preferences-saved' => 'Předvolby Mých slev jsou uložené.',
                'digest-saved' => 'Nastavení souhrnu je uložené.',
                'marketing-saved' => 'Nastavení novinek je uložené.',
                'account-deleted' => 'Účet je zrušený. Díky, že jste to se Slevohlídkou zkusili — kdyby se vám zastesklo, víte, kde nás najdete.',
                // SocialLoginController (R96)
                'social-linked' => 'Hotovo, účet je propojený. Příště stačí jedno klepnutí.',
                'social-unlinked' => 'Účet je odpojený.',
                'identity-confirmed' => 'Díky, je to potvrzené. Teď můžete pokračovat.',
                'announcement-sent' => 'Zpráva je odeslaná do centra upozornění.',
                // Ověření e-mailu (R51, Fortify a VerifyEmailResponse)
                'verification-link-sent' => 'Odkaz pro potvrzení e-mailu je na cestě.',
                'email-verified' => 'E-mail je potvrzený. Díky!',
                // UnsubscribeController (R51)
                'unsubscribed' => 'Hotovo, e-maily už vám posílat nebudeme.',
                // Hlídání na e-mail (R202; EmailWatchController, EmailWatchManageController, EmailWatchAccountController)
                'email-watch-added' => 'Hotovo, hlídáme i tohle.',
                'email-watch-confirmed' => 'Hotovo, hlídáme! První e-mail přijde, jakmile bude co poslat.',
                'email-watch-account' => 'Hotovo, hlídáme to ve vašem účtu.',
                'email-watch-claimed' => 'Hotovo, hlídáme to. Na tuhle adresu už existoval nepotvrzený účet — heslo si nastavíte přes Zapomenuté heslo.',
                'email-watch-saved' => 'Uloženo.',
                'email-watch-account-link' => 'Odkaz k dokončení účtu je na cestě do vaší schránky.',
                'email-watch-link-expired' => 'Odkaz už neplatí. Zaregistrujte se stejným e-mailem a pošleme vám nový.',
                // Chyby u formuláře (R51, ErrorToast)
                'session-expired' => 'Stránka byla otevřená moc dlouho. Zkuste to prosím znovu.',
                'too-many-requests' => 'Moc pokusů najednou. Dejte tomu chvilku a zkuste to znovu.',
                // ShoppingPreferencesController
                'preferences-saved' => 'Nastavení obchodů je uložené.',
                // RegisterResponse (R55)
                'registered' => 'Vítejte na palubě! Nastavíme to spolu — zabere to minutu.',
                // WatchItemController
                'watch-item-added' => 'Hotovo, hlídáme to pro vás.',
                'watch-item-updated' => 'Hlídaná položka je uložená.',
                'watch-item-removed' => 'Už to nehlídáme.',
                // ShoppingTripController (R204)
                'shopping-trip-saved' => 'Nákup je v seznamu. Stačí odškrtávat.',
                // ShoppingListController (R61)
                'shopping-added' => 'Přidáno do nákupního seznamu.',
                'shopping-removed' => 'Odebráno z nákupního seznamu.',
                'shopping-cleared' => 'Odškrtnuté položky jsme uklidili.',
                // Nový odkaz ke sdílení seznamu (R130)
                'shopping-expired-cleared' => 'Skončené akce jsme ze seznamu uklidili.',
                'shopping-share-renewed' => 'Hotovo — dřív poslané odkazy už nefungují. Komu chcete, pošlete nový.',
                // PushSubscriptionController (R66)
                'push-enabled' => 'Upozornění na tomto zařízení jsou zapnutá.',
                'push-disabled' => 'Upozornění na tomto zařízení jsou vypnutá.',
                'push-test-sent' => 'Zkušební upozornění je na cestě.',
                'push-test-failed' => 'Zkušební upozornění se nepodařilo poslat. Zkuste upozornění vypnout a znovu zapnout.',
                // CatalogController
                'product-saved' => 'Produkt je uložený.',
                'product-deleted' => 'Produkt je smazaný.',
                'search-miss-dismissed' => 'Hledání jsme z přehledu skryli.',
                'assignment-changed' => 'Přiřazení akce je opravené.',
                // WatchItemExclusionController („Tohle ne“, R125)
                'offer-hidden' => 'Akci jsme u položky skryli.',
                'offer-restored' => 'Akce je zpátky.',
                'word-excluded' => 'Podobné akce už u položky neukážeme.',
                'word-restored' => 'Slovo je zpátky — akce s ním se zase ukážou.',
                // OfferReportController (R125)
                'offer-reported' => 'Díky! Podíváme se na to.',
                'offer-report-resolved' => 'Hlášení je vyřešené.',
            ],
        ],
    ],

];
