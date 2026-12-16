<!--
  Slevohlídka — nasazení na webhosting
  @author Roman Hlaváček
  @created 2026-10-02
-->

# Nasazení na webhosting

Postup pro shared hosting **Websupport** a doménu `slevohlidka.cz` (R20, R38). Do přestěhování
(R93, viz *Přestěhování na slevohlidka.cz*) běžela aplikace na zkušební subdoméně `slevohlidka.rhsoft.cz`.
Vychází z nasazení projektu Počasí.

> **Na hostingu nejdou spouštět příkazy** — není tam SSH ani composer. Nic
> z `php artisan …` se na produkci nepouští: schéma a data katalogu se zakládají
> SQL skripty v phpMyAdminu, `vendor/` a assety se sestaví lokálně, stahování akcí
> spouští cron WebAdminu voláním URL.

## Obsah `deploy/`
| Soubor | K čemu |
|---|---|
| `build-upload.ps1` | sestaví nahrávací balíček do `deploy/upload/` |
| `.env.production.example` | šablona `.env` pro hosting |
| `migrations-*.sql` | změny schématu pro produkci (verzované) |
| `data-*.sql` | data pro produkci (verzované) — kategorie a produkty katalogu |
| `root-htaccess-fallback` | nouzové řešení, když nejde nasměrovat document root do `public/` |
| `coming-soon/` | stránka „Brzy spouštíme“ pro `slevohlidka.cz` do přestěhování aplikace (R79) — viz níž |
| `hosting-check.php` | jednorázová kontrola hostingu (PHP, rozšíření, limity, `pdftotext`, odchozí HTTPS) — nahrát, přečíst, smazat |
| `subdomain-redirect/` | `.htaccess` a „samozničující“ `sw.js` pro starou subdoménu po přestěhování (R93) |

## Předpoklady na hostingu
- **PHP 8.4** s `pdo_mysql`, `mbstring`, `intl`, `dom` (vektorová vrstva letáku Penny, výstup pdftotext), `openssl`
- **`pdftotext` (Poppler) a povolené `proc_open`** — text s polohou z PDF letáků Lidlu a Albertu (R86). Ověřeno
  2026-10-06 na hostingu subdomény (`hosting-check.php`; nový hosting ověřit stejně): `/usr/bin/pdftotext` 22.02, `memory_limit` 512M, `max_execution_time` 600,
  žádné `disable_functions`, `open_basedir` dovoluje `/tmp/` (dočasný soubor s PDF), rozšíření GD i Imagick
- **MariaDB 11.4**
- **Document root** domény nasměrovaný do `public/` (WebAdmin → Web → Služby → Upravit)
- **Odchozí HTTPS** k obchodům (prodejny.kaufland.cz, xapi.tesco.com, api.prod.retail.tesco.com,
  www.lidl.cz, endpoints.leaflets.schwarz, assets.leaflets.schwarz (PDF), www.penny.cz, files.rewe.co.at, www.albert.cz,
  letaky.albert.cz, view.publitas.com (PDF), www.globus.cz, gapi.globus.cz (PDF), www.billa.cz) — Websupport ho povoluje
- `mod_rewrite` a `mod_headers` — na HTTPS přesměrovává a bezpečnostní hlavičky nastavuje
  `public/.htaccess` (TLS končí na proxy hostingu, schéma je v `X-Forwarded-Proto`)

---

## 1) Sestav balíček

V rootu repa, s běžícím `docker compose`:

```powershell
powershell -ExecutionPolicy Bypass -File deploy\build-upload.ps1
```

Vznikne **`deploy/upload/`** (~50 MB) — jen to, co aplikace potřebuje za běhu (`app`,
`bootstrap`, `config`, `database`, `lang`, `public` se sestavenými assety,
`resources/views`, `routes`, `vendor` bez dev balíčků). Ze `storage/` jde jen
prázdná kostra adresářů — lokální logy se na hosting nedostanou.

Skript balí jen **commitnutý** stav — s necommitnutými změnami skončí chybou
(pro zkoušku přepínač `-AllowDirty`). Hash commitu zapíše do `public/version.txt`.

> Skript musí mít kódování **UTF-8 s BOM** — Windows PowerShell 5.1 čte soubor bez BOM
> jako ANSI a česká diakritika mu rozbije uvozovky.

## 2) Připrav databázi (jen první nasazení)

Ve WebAdminu založ databázi **MariaDB 11.4** a v phpMyAdminu spusť **všechny skripty
z tabulky [Historie SQL skriptů](#historie-sql-skriptů) v pořadí, v jakém jsou v tabulce** —
`init` založí tabulky k 2. 10. 2026, další skripty k nim přidávají sloupce, tabulky a data.
Pořadí podle názvu souboru nestačí: `…-nakupni-seznam-mnozstvi.sql` přidává sloupec za `chain`,
který založí až `…-nakupni-seznam-sdileni.sql` (abecedně za ním) — ověřeno na prázdné databázi
25. 10. 2026 (R170). `data-2026-10-02-katalog.sql` patří jen na prázdnou databázi (`REPLACE` podle
`id` by na produkci přepsal produkty upravené adminem).

Akce zatím v databázi nejsou — stáhne je cron (krok 6). Přiřazení akcí k produktům
katalogu se dopočítá při každém stažení samo.

## 3) Nahraj soubory

Obsah `deploy/upload/` nahraj přes FTP do kořene aplikace (např. `/slevohlidka.cz/web/`).
Document root má mířit do `.../public`.

> **Nejde změnit docroot?** Nahraj do kořene aplikace `deploy/root-htaccess-fallback`
> přejmenovaný na `.htaccess` (stejně běží Počasí). Chrání `.env`, `vendor`, `storage`
> atd. i bez `mod_rewrite`.

## 4) Vytvoř `.env`

Zkopíruj `deploy/.env.production.example` na hosting jako **`.env`** (bez BOM)
a vyplň místa `<…>`:

- **`APP_KEY`** — `docker compose exec app php artisan key:generate --show`, vlož i s prefixem `base64:`
- `DB_*` — z detailu databáze ve WebAdminu
- `MAIL_*` — schránka založená ve WebAdminu (odkazy na obnovu hesla)
- `TESCO_API_KEY` — veřejný klíč e-shopu Tesco, stejný jako lokálně (`mangoApiKey`, viz ZDROJE_DAT.md)
- `LETAKY_CRON_TOKEN` — náhodný řetězec: `docker compose exec app php -r "echo bin2hex(random_bytes(24));"`
- `LETAKY_VAPID_PUBLIC_KEY` a `LETAKY_VAPID_PRIVATE_KEY` — klíče pro upozornění v telefonu (R66):
  `docker compose exec app php artisan letaky:push-keys`, vygenerovat **jednou** a neměnit (nové klíče
  zneplatní všechny odběry); prázdné = upozornění vypnutá
- volitelně `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` a `FACEBOOK_CLIENT_ID` / `FACEBOOK_CLIENT_SECRET` —
  přihlášení přes Google a Facebook (R96, kapitola *Přihlášení přes Google, Seznam a Facebook*); prázdné = tlačítko se neukáže
- volitelně `LETAKY_GA_MEASUREMENT_ID` (Google Analytics po souhlasu s cookies, R52) a `LETAKY_USER_AGENT`
  (User-Agent stahování — **bez `https://`**, jinak Albert vrací 400, R65; konfigurace není v cache,
  změna v `.env` platí hned bez nasazení)
- volitelně `LETAKY_EMAIL_WATCH=false` — vypne nové hlídání na e-mail bez registrace (R202), třeba při zneužití
  formuláře; „Hlídat“ pak vede na registraci, odeslané odkazy na správu a zrušení fungují dál

> **Ladění bez SSH:** chyby jsou v `storage/logs/laravel-RRRR-MM-DD.log` —
> stáhni ho přes FTP. `APP_DEBUG=true` na produkci nezapínej ani dočasně.

## 5) Účet a správce katalogu

1. Na `https://slevohlidka.cz/registrace` si založ účet.
2. Správu katalogu (`/katalog`, R29) mu dej v phpMyAdminu — `letaky:admin` na hostingu nejde:
   ```sql
   UPDATE `users` SET `is_admin` = 1 WHERE `email` = '<tvůj e-mail>';
   ```

## 6) Cron: stahování akcí

WebAdmin → Cron → *Vytvořit CRON úkol*, **každý obchod zvlášť** (všechny najednou trvají
~1,5 minuty a nemusí se vejít do limitu požadavku, O8). Typ **Návštěva na URL adresy (wget)**,
pole *Opakovat* je zápis cronu (`minuta hodina den měsíc den_v_týdnu`). URL vždy s `https://`
(HTTP by se přesměrovalo). Dvakrát denně, s odstupem 10 minut:

| Poznámka | Opakovat | URL |
|---|---|---|
| Slevohlídka – Kaufland prodejny | `45 4,12 * * *` | `https://slevohlidka.cz/cron/import-stores?chain=kaufland&token=<LETAKY_CRON_TOKEN>` (~1,5 min; seznam prodejen a jejich akcí, R49 — před stažením Kauflandu) |
| Slevohlídka – Kaufland | `0 5,13 * * *` | `https://slevohlidka.cz/cron/import-offers?chain=kaufland&token=<LETAKY_CRON_TOKEN>` |
| Slevohlídka – Tesco | `50 6,14 * * *` | `…/cron/import-offers?chain=tesco&token=…` (~45 s, nejdelší; v 6:50, ne 5:10 — při výměně týdne se e-shop v 5:10 ještě přepínal, R178) |
| Slevohlídka – Lidl | `20 5,13 * * *` | `…/cron/import-offers?chain=lidl&token=…` (~30 s) |
| Slevohlídka – Penny | `30 5,13 * * *` | `…/cron/import-offers?chain=penny&token=…` (~25 s) |
| Slevohlídka – Albert | `40 5,13 * * *` | `…/cron/import-offers?chain=albert&token=…` |
| Slevohlídka – Globus | `50 5,13 * * *` | `…/cron/import-offers?chain=globus&token=…` (~25 s) |
| Slevohlídka – Billa | `0 6,14 * * *` | `…/cron/import-offers?chain=billa&token=…` (~50 s; celý katalog, po ranní výměně akcí) |
| Slevohlídka – Hruška | `10 6,14 * * *` | `…/cron/import-offers?chain=hruska&token=…` (~10 s; PDF aktuálního letáku a letáku dalšího týdne, R165) |
| Slevohlídka – Norma | `20 6,14 * * *` | `…/cron/import-offers?chain=norma&token=…` (~15 s; PDF letáků tohoto a příštího týdne po ~30 MB, R166) |
| Slevohlídka – COOP | `30 6,14 * * *` | `…/cron/import-offers?chain=coop&token=…` (~20 s; RSS a PDF celostátního a regionálních letáků Čech, R167) |
| ~~Slevohlídka – Košík~~ | `40 6,14 * * *` | `…/cron/import-offers?chain=kosik&token=…` (~30 s; ~70 stránek JSON API e-shopu po odděleních akcí, R179) — **vypnout ve WebAdminu**, obchod je vypnutý (R191) |
| ~~Slevohlídka – Rohlík~~ | `50 6,14 * * *` | `…/cron/import-offers?chain=rohlik&token=…` (~75 s; ID akcí po odděleních, ceny a detaily po dávkách, R180; zapnuto po souhlasu obchodu R189) — **vypnout ve WebAdminu**, obchod je vypnutý (R191) |
| Slevohlídka – COOP prodejny | `40 */3 * * *` | `…/cron/import-stores?chain=coop&token=…` (~1,5 min; seznam prodejen a letáky 120 nejdéle neobnovených prodejen, R169 — obnova všech ~1,5 dne; po nasazení pustit ručně asi 13× za sebou) |
| Slevohlídka – kategorie | `0 4 1 * *` | `…/cron/import-categories?token=…` — strom kategorií (stačí občas) |
| Slevohlídka – souhrn | `30 6-22 * * *` | `…/cron/send-digests?token=…` — e-mailové souhrny a okamžitá upozornění nových akcí (R42, R58) a upozornění v telefonu (R66); jedno volání = dávka 100 uživatelů na e-mail a 200 na telefon, kterým je čas a od jejichž souhrnu doběhlo stažení (R54) |
| Slevohlídka – úklid | `15 3 * * *` | `…/cron/prune-sessions?token=…` — smaže vypršelé relace (IP, prohlížeč) a propadlé odkazy na obnovu hesla (R53; zásady slibují průběžné mazání) |

Hned po nasazení zavolej URL stažení ručně v prohlížeči (kategorie první), ať se nečeká
na ranní běh. *Posílat výsledky e-mailem* stačí zapnout na první dny, pak hlídá `/health/imports`.

Odpověď je prostý text, např. `Tesco — uloženo nabídek: 5139` (200), při chybě
`Tesco — chyba: …` (500); každé stažení je i v tabulce `scrape_runs`. Špatný nebo
chybějící token vrací **404**. Akce, které obchod mezi dvěma staženími stáhl, se označí
a z výpisů zmizí (R16). Když jich chybí víc než 40 % neskončených (rozbitý parser, chybějící
leták), neoznačí se žádná a odpověď je `Lidl — uloženo nabídek: …, ale chybějící akce se neoznačily
jako stažené (…)` (200, stav `partial` v `scrape_runs`, R54) — zdroj je potřeba prověřit.

**Limit požadavku (O8):** cron URL si prodlouží `max_execution_time` na 180 s
(`letaky.cron.time_limit_seconds`); timeout proxy hostingu to ale přebít může. Když Tesco
v `scrape_runs` končí bez dokončení nebo cron hlásí timeout, ověř limit u Websupportu.
Záložní řešení: cron typu **Spuštění PHP 8.4 souboru** běží v CLI bez limitu požadavku
i proxy — potřeboval by malý PHP skript, který stažení spustí (zatím neexistuje).

## 7) Ověř

```bash
curl -I  "http://slevohlidka.cz/prihlaseni"
curl -I  "https://slevohlidka.cz/prihlaseni"
curl -s  "https://slevohlidka.cz/version.txt?v=$(date +%s)"
curl -s  "https://slevohlidka.cz/health/imports"
curl -si "https://slevohlidka.cz/cron/import-offers?chain=kaufland&token=spatny" | head -1
```
1. HTTP vrací **301** na `https://…`.
2. HTTPS odpověď obsahuje `Strict-Transport-Security` a `Content-Security-Policy`
   (obrázky z CDN obchodů povoluje `img-src https:`).
3. `version.txt` vrací nasazený commit (bez unikátního `?v=` může proxy vrátit starou verzi).
4. `/health/imports` po prvních stáženích vrací **200** a u každého obchodu `OK`.
5. Cron URL se špatným tokenem vrací **404**.
6. Asset z `/build/assets/` má `Cache-Control: … immutable`.
7. Soubory pro roboty (R45) — `APP_ENV=production`, jinak `robots.txt` zakáže celý web:
   ```bash
   curl -s "https://slevohlidka.cz/robots.txt"     # Allow: /, Disallow soukromých cest, Sitemap: https://…
   curl -s "https://slevohlidka.cz/sitemap.xml"    # adresy s https:// (jinak nefunguje trustProxies)
   curl -s "https://slevohlidka.cz/llms.txt"
   curl -s "https://slevohlidka.cz/" | grep -E 'canonical|og:image'   # https://, ne http://
   ```
8. Náhled odkazu: sdílet adresu v chatu, nebo ověřit v [opengraph.xyz](https://www.opengraph.xyz).

## Vyhledávače (jednou po prvním nasazení)

1. [Google Search Console](https://search.google.com/search-console): přidat vlastnost
   `https://slevohlidka.cz/` (ověření DNS záznamem TXT ve WebAdminu), odeslat
   `https://slevohlidka.cz/sitemap.xml`.
2. [Bing Webmaster Tools](https://www.bing.com/webmasters): import ze Search Console (založeno 2026-10-07).
   Ohlášení stránek přes IndexNow (R105) jsou v *IndexNow* — posílá je stažení obchodu samo, klíč
   z `letaky.indexnow.key` je na `https://slevohlidka.cz/<klíč>.txt` (jiný `LETAKY_INDEXNOW_KEY`, prázdný vypne).
3. [Seznam Webmaster](https://webmaster.seznam.cz): ověření značkou `seznam-wmt` v hlavičce — kód je
   v `letaky.site_verification.seznam` (jiný jde nastavit `LETAKY_SEZNAM_WMT` v `.env`); pak odeslat sitemap.
4. Kontrola strukturovaných dat: [Rich Results Test](https://search.google.com/test/rich-results)
   na úvodní stránku (Organization, WebSite).

## Doména `slevohlidka.cz`: stránka „Brzy spouštíme“ (R79)

Do přestěhování aplikace ze zkušební subdomény běží na `slevohlidka.cz` statická stránka
z `deploy/coming-soon/` (HTML, CSS, JS, bez PHP a databáze).

1. Ve WebAdminu: doména `slevohlidka.cz` (i `www`) s certifikátem Let's Encrypt.
2. Nahrát **celý obsah** `deploy/coming-soon/` do kořene domény — včetně skrytého `.htaccess`
   (HTTPS, `www` → bez `www`, bezpečnostní hlavičky, cache).
3. Ověřit: `https://slevohlidka.cz/` (i v tmavém režimu a na telefonu), `http://` a `www.`
   přesměrují, neexistující adresa ukáže stránku se stavem 404.
4. Změna textu: upravit `index.html`; změna stylu nebo skriptu: zvýšit `?v=` v `index.html`
   (proxy hostingu cachuje statické soubory). Odpočet do spuštění: datum do `LAUNCH_AT`
   v `js/main.js` (`null` = bez odpočtu).

Po přestěhování aplikace na doménu se obsah složky na hostingu smaže a nahradí aplikací;
složku `deploy/coming-soon/` pak jde z repozitáře odstranit.

**Kontakt a User-Agent (R80):** kontaktní e-mail `info@slevohlidka.cz` je v kódu
(`letaky.operator.email`) a projeví se nasazením. Výchozí User-Agent je `Slevohlidka/1.0 (+slevohlidka.cz)`
— řádek `LETAKY_USER_AGENT` se starou adresou v `.env` na hostingu (oprava R65) ho přebije,
při nasazení ho smaž nebo přepiš na novou hodnotu.

## Přestěhování na `slevohlidka.cz` (R93)

Aplikace se stěhuje ze zkušební subdomény `slevohlidka.rhsoft.cz` (hosting účtu rhsoft.cz) na
vlastní hosting domény `slevohlidka.cz`, kde zatím běží stránka „Brzy“. **V databázi se nic
nemění** — adresa webu v ní není, odkazy se skládají z `APP_URL` (ověřeno 2026-10-06 na výpisu
vývojové databáze). Mění se jen `.env`, cron a soubory na obou hostinzích.

**Co uživatelé po přesunu poznají:** musí se znovu přihlásit (cookie relace patří ke staré
adrese), upozornění v telefonu zapnout znovu v Můj účet a aplikaci z plochy přidat znovu (stará
se otevře a přesměruje, „samozničující“ service worker na staré adrese smaže její uložená data).
Volby v prohlížeči (vzhled, poslední hledání) se nepřenesou.

### Příprava (kdykoli předem)

1. **Ověř nový hosting:** nahraj `deploy/hosting-check.php` pod náhodným jménem do kořene
   `slevohlidka.cz`, otevři ho v prohlížeči a **hned smaž**. Žádný řádek `CHYBA` — hlavně PHP 8.4,
   `proc_open` a `pdftotext` (bez nich spadne stažení Lidlu, Albertu, Globusu a Billy z PDF).
   Jiný výsledek než na starém hostingu zapiš do *Předpoklady na hostingu*.
2. **WebAdmin nového hostingu:** PHP **8.4**, databáze **MariaDB 11.4** (zapiš si host, název,
   uživatele a heslo), schránka `info@slevohlidka.cz` (heslo do `.env`). Cron zatím nezakládej.
3. **Sestav balíček** z commitnutého stavu (`deploy\build-upload.ps1`, krok 1).
4. **Připrav `.env`:** stáhni přes FTP `.env` ze starého hostingu a změň v něm jen:
   - `APP_URL=https://slevohlidka.cz`
   - `DB_*` — údaje nové databáze
   - `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` — schránka `info@slevohlidka.cz`
     (pro doménu jsou v DNS SPF, DKIM a DMARC; odesílatel z jiné domény by padal do spamu)
   - řádek `LETAKY_USER_AGENT` se starou adresou smaž (výchozí je `+slevohlidka.cz`, R80)

   **Beze změny nech** `APP_KEY` (šifruje relace a tokeny), `LETAKY_VAPID_*` (klíče upozornění
   v telefonu), `TESCO_API_KEY`, `LETAKY_CRON_TOKEN` a `LETAKY_GA_MEASUREMENT_ID`.

### Den přesunu

5. **Na starém hostingu vypni všechny crony** Slevohlídky (WebAdmin → Cron). Jinak by během
   přesunu stahovaly a posílaly e-maily do staré databáze a po přesunu by běžely dvakrát —
   dvojí stažení a dvojité souhrny.
6. **Export celé databáze** ze starého hostingu: phpMyAdmin → *Exportovat* → *Vlastní*, **všechny
   tabulky** (včetně `migrations`), SQL, gzip, *Přidat příkaz
   DROP TABLE*. Přes FTP stáhni i profilové obrázky `storage/app/private/avatars/`.
7. **Nový hosting:**
   1. smaž obsah stránky „Brzy“ (i skrytý `.htaccess`) a nahraj `deploy/upload/` (krok 3) a `.env`
   2. document root domény nasměruj do `public/` (WebAdmin → Web → Služby → Upravit);
      `www.slevohlidka.cz` přesměruje na adresu bez `www` `public/.htaccess` (R93)
   3. avatary nahraj do `storage/app/private/avatars/`
   4. v phpMyAdminu importuj export z kroku 6 a pak vyprázdni přihlášení a cache staré adresy:
      ```sql
      TRUNCATE TABLE `sessions`;
      TRUNCATE TABLE `cache`;
      TRUNCATE TABLE `cache_locks`;
      ```
8. **Ověř** podle kroku 7 *Ověř* (adresy `https://slevohlidka.cz/…`), navíc:
   - `curl -I https://www.slevohlidka.cz/akce` → **301** na `https://slevohlidka.cz/akce`
   - přihlášení, Moje slevy, profilový obrázek v Můj účet
   - obnova hesla nebo zkušební souhrn → e-mail dorazí od `info@slevohlidka.cz`; jednou ho pošli
     na [mail-tester.com](https://www.mail-tester.com) (SPF, DKIM a DMARC v pořádku)
9. **Cron na novém hostingu** podle tabulky v kroku 6 (adresy `https://slevohlidka.cz/cron/…`)
   a hned jednou ručně kategorie, prodejny Kauflandu a stažení všech obchodů. `/health/imports`
   musí vrátit **200**.
10. **Stará subdoména:** smaž přes FTP celou aplikaci včetně `.env` (hesla k databázi a e-mailu)
    a do document rootu subdomény nahraj obsah `deploy/subdomain-redirect/` (`.htaccess`
    a `sw.js`). Ověř:
    ```bash
    curl -sI "https://slevohlidka.rhsoft.cz/akce?chain=lidl" | grep -i location   # https://slevohlidka.cz/akce?chain=lidl
    curl -s  "https://slevohlidka.rhsoft.cz/sw.js" | head -3                         # „samozničující“ service worker
    ```
    Starou databázi nech pár týdnů jako zálohu a pak ji smaž (zásady slibují zálohy nejdéle
    6 měsíců). Chybu certifikátu `www.slevohlidka.rhsoft.cz` vyřeší smazání záznamu DNS `www`.

### Po přesunu

11. **Search Console:** přidej vlastnost domény `slevohlidka.cz` (záznam TXT v DNS), odešli
    `https://slevohlidka.cz/sitemap.xml` a ve staré vlastnosti `https://slevohlidka.rhsoft.cz/`
    spusť *Nastavení → Změna adresy* na novou doménu. Bing: import ze Search Console.
12. **UptimeRobot** na `https://slevohlidka.cz/health/imports` (a `/up`); **Google Analytics:**
    adresu datového streamu změň na `https://slevohlidka.cz` (ID měření zůstává).
13. **Testovacím uživatelům** napiš (Zprávy od nás, `/zpravy`): nová adresa, znovu se přihlásit,
    zapnout upozornění v telefonu a přidat aplikaci na plochu.
14. **Repozitář:** adresa produkce v `README.md` a `CLAUDE.md`, řádek v *Nasazené verze*, složku
    `deploy/coming-soon/` smaž, odškrtni bod v `docs/ZVEREJNENI.md`.

## Přihlášení přes Google, Seznam a Facebook (R96, R98)

Tlačítka se ukážou, až budou v `.env` klíče aplikace u poskytovatele. Adresa návratu je pro
přihlášení, propojení účtu i potvrzení totožnosti jedna — **`https://slevohlidka.cz/prihlaseni/google/navrat`**
a **`https://slevohlidka.cz/prihlaseni/facebook/navrat`** (doména z `APP_URL`). Nastaveno 2026-10-06,
Google aplikaci ověřil (značka i název na přihlašovací obrazovce).

**Google** ([console.cloud.google.com](https://console.cloud.google.com) → *Google Auth Platform*), projekt „Slevohlidka“:

1. *Branding*: název Slevohlídka, e-mail podpory, home page `https://slevohlidka.cz/`, zásady `/ochrana-udaju`,
   podmínky `/podminky`, autorizovaná doména `slevohlidka.cz`. Logo jen s vědomím, že spustí ověření značky.
   **Ověření značky** kontroluje stránky bez JavaScriptu — úvodní stránka musí v obsahu ze serveru (R94)
   vysvětlovat účel a odkazovat na zásady, zásady musí popsat údaje od Googlu a prohlásit Limited Use
   (Google API Services User Data Policy). Doména musí být ověřená v Search Console pod účtem vlastníka projektu.
2. *Data Access*: jen `openid`, `…/auth/userinfo.email`, `…/auth/userinfo.profile` (nevyžadují bezpečnostní posouzení).
3. *Audience*: **In production** (v režimu Testing se přihlásí jen zapsaní testeři).
4. *Clients* → Web application „Slevohlídka web“, *Authorized redirect URIs* **jen** produkční adresa návratu.
   **Žádný `http://localhost`** — Project Checkup pak hlásí „Use secure flows“ (loopback redirect v produkčním
   klientovi). Tajemství klienta Google ukáže jen při vytvoření. ID a tajemství do `.env` na hostingu.
5. **Vývoj má vlastní projekt** „Slevohlidka vyvoj“: *Audience* v režimu **Testing** se svým Gmailem jako
   testerem, klient s redirect URI `http://localhost:54720/prihlaseni/google/navrat`; jeho klíče jen do lokálního `.env`.

**Seznam** ([vyvojari.seznam.cz/oauth/admin](https://vyvojari.seznam.cz/oauth/admin), R98), přihlásit se účtem Seznam:

1. Nová služba „Slevohlídka“: ikona čtvercová (zobrazí se 32×32, stačí `public/images/brand/icon-192.png`), odkaz
   na web `https://slevohlidka.cz/`, zásady `/ochrana-udaju`.
2. *Adresy pro přesměrování* (každá na řádek, za doménou cesta): `https://slevohlidka.cz/prihlaseni/seznam/navrat`
   a pro vývoj `http://localhost:54720/prihlaseni/seznam/navrat` (localhost Seznam pouští i přes http).
   Ne `/prihlaseni/seznam` — to je odchod k Seznamu, Seznam vrací na `…/navrat`.
3. *Client ID* a *OAuth secret* do `SEZNAM_CLIENT_ID` a `SEZNAM_CLIENT_SECRET` (stejné lokálně i na produkci).
4. Rozsah je jen `identity` (posílá ho `SeznamProvider`). Tlačítko je podle manuálu Seznamu
   („Přihlásit přes Seznam“, červené „esko“, na tmavém bílé) — barvy ani text neměnit (zakázaná použití v manuálu).

**Facebook** ([developers.facebook.com](https://developers.facebook.com)), aplikace „Slevohlídka“ (App ID `2052716665448427`):

1. *Create app* → případ použití **Authenticate and request data from users with Facebook Login**, bez firmy.
2. *Případy použití* → Facebook Login → *Customize*: oprávnění `email` přidat (`public_profile` je tam);
   *Settings*: Client a Web OAuth login ano, Enforce HTTPS ano, Strict Mode ano, *Valid OAuth Redirect URIs*
   = produkční adresa návratu (potvrdit Enterem), JavaScript SDK ne. Localhost se nezapisuje — v režimu
   vývoje ho Meta povoluje sama.
3. *App settings* → *Basic*: *App domains* jen `slevohlidka.cz` (bez `https://`; doména mimo Site URL platformy
   Website uložení zablokuje), *Privacy Policy URL* `/ochrana-udaju`, *Terms of Service URL* `/podminky`,
   *User data deletion* → *Data deletion instructions URL* `/ochrana-udaju` (bez kotvy), ikona 1024×1024
   **s průhledným pozadím** (bílé Meta odmítne; zmenšené `resources/brand/slevohlidka-logo.png`), kategorie
   Nakupování, platforma *Website* `https://slevohlidka.cz/`. Sekce *Data Protection Officer* zůstává prázdná
   (pověřence nemáme, zásady kap. 1). Červený rámeček „Currently ineligible for submission“ se po uložení
   přepočítá se zpožděním.
4. Dokud aplikace není **Live** (*Zveřejnit*), přihlásí se jen lidé s rolí v *App roles*. Live může chtít
   ověření firmy (výpis z živnostenského rejstříku, ověření domény nebo `info@slevohlidka.cz`).
5. *App ID* a *App secret* do `FACEBOOK_CLIENT_ID` a `FACEBOOK_CLIENT_SECRET` (stejné lokálně i na produkci).

**Ověř:** na `/prihlaseni` jsou tlačítka; přihlášení novým účtem vede na *Dokončení registrace*; v Mém účtu
v sekci Zabezpečení jde propojit a odpojit. **Na iPhonu z plochy** (R66) ověř, že se po přihlášení přes
poskytovatele vrátíš do aplikace přihlášený — přesměrování mimo web se otevře v Safari, které má vlastní cookies.

## Monitoring: hlídání stahování

URL **`https://slevohlidka.cz/health/imports`** (veřejná, bez tokenu) vrací **200**,
když má každý obchod úspěšné stažení za posledních 26 hodin (`letaky.health.max_import_age_hours`),
jinak **503**. Na každém řádku jeden obchod, např. `Tesco — VÝPADEK: poslední úspěšné stažení 30. 9. 12:00`.
Od 8:00 je výpadek i obchod bez jediné dnes platné akce (R200, `letaky.health.missing_offers_from_hour`):
`Hruška — VÝPADEK: žádná dnes platná akce, …`. Ozve se i tehdy, když obchod opravdu nic nemá — třeba mezi
letáky o svátcích; pak stačí ověřit web obchodu.

V [UptimeRobot](https://uptimerobot.com) (zdarma, stejně jako Počasí): *Add New Monitor* → HTTP(s),
URL `/health/imports`, interval 1 hodina, upozornění e-mailem. Ozve se při výpadku cronu,
změně odpovědi obchodu (`SourceResponseChanged`) i neplatném klíči Tesca. Částečné stažení (`partial`, R54)
se za úspěch nepočítá — když trvá 26 hodin, obchod je na `/health/imports` jako výpadek.

**Ostatní úlohy cronu (R115):** `https://slevohlidka.cz/health/tasks` ve stejném tvaru — druhý monitor
v UptimeRobotu (interval 1 hodina). Výpadek, když poslední úspěšný běh je starší než limit:

| Řádek | Úloha | Limit |
|---|---|---|
| Prodejny Kaufland | `import-stores?chain=kaufland` — čerstvý seznam akcí aspoň u `store_lists_min_share` (90 %) prodejen (R170) | 18 h |
| Prodejny COOP | `import-stores?chain=coop` — čerstvý seznam letáků aspoň u 90 % prodejen (obnova po dávkách 120, celá ~1,5 dne, R169, R170) | 60 h |
| Centrum upozornění — nové / končící / dnes začínající akce, E-mailové souhrny, Upozornění v telefonu | `send-digests`, každý kanál zvlášť | 9 h (přes noc pauza 8 h) |
| Denní úklid | `prune-sessions` | 26 h |
| Kategorie katalogu | `import-categories` | 32 dní |

Selhání po posledním úspěchu se připíše „(poté chyba …)“, výpadek je až po limitu. Běhy jsou v tabulce
`task_heartbeats` (prodejny v `stores.offer_keys_fetched_at`); text chyby je v logu a v odpovědi cron URL.
Po prvním nasazení zavolej úklid a kategorie ručně, jinak hlásí „nikdy“ až do svého cronu.

**Chyby aplikace (R154):** každá výjimka z logu přijde adminům do centra upozornění a hned do telefonu
(„Chyba: RuntimeException“ se zprávou, souborem a řádkem) — stejná chyba jednou za den, nejvýš 5 za
hodinu. Celý záznam s trasou volání je dál v `storage/logs/laravel-<datum>.log` (FTP).

## Vypnutí a zapnutí obchodu (R155, R180)

Když obchod požádá, ať ho nezobrazujeme (O6, [ZVEREJNENI.md](../docs/ZVEREJNENI.md#5-právo-k-obsahu-obchodů-o6--podklady-pro-advokáta)):
do `.env` na hostingu přidej `LETAKY_DISABLED_CHAINS=tesco` (víc obchodů čárkou). Nasazení ani SQL
není potřeba — obchod se přestane stahovat a jeho akce zmizí ze všech výpisů hned, z úvodní
stránky, týdne a našeptávače do hodiny (cache). Cron URL obchodu odpoví 200 „Obchod … je vypnutý“,
cron ve WebAdminu pak vypni. Data zůstávají; odebráním hodnoty z proměnné se obchod vrátí.

**Zapnutí obchodu vypnutého ve výchozím stavu (R180):** obchod s `enabled_by_default` false u zdroje
(nový obchod do písemného souhlasu, jako do R189 Rohlík) zapne `LETAKY_ENABLED_CHAINS=<obchod>` v `.env` (víc obchodů čárkou),
pak založ jeho cron z tabulky výše. `LETAKY_DISABLED_CHAINS` má přednost.

## Limit odesílání e-mailů

Websupport (ochrana proti spamu, ověřeno 2026-10-03): **300 e-mailů za hodinu z jedné
schránky, 2 000 za hodinu z celé domény**; počítá se každý příjemce. Po překročení jde
60 minut odeslat nic a zprávy z té doby se nedoručí. Limit se netýká schránek u Websupportu.

Souhrny (`/cron/send-digests`) jdou po dávkách (R54): jedno volání zpracuje nejvýš
`letaky.digest.users_per_run` (100) uživatelů, od nejdéle čekajících, a jen ty, od jejichž
posledního souhrnu doběhlo stažení akcí (R58) — bez nových stažení je volání skoro zadarmo.
Volá se každou hodinu 6:30–22:30: okamžitá upozornění (nejvýš jednou za hodinu) přijdou do
hodiny po stažení, denní souhrn ráno po prvním stažení. Hodina nepřesáhne 100 e-mailů. Uživatel,
kterému se souhrn neodeslal (chyba SMTP), ho dostane při dalším volání. Při víc uživatelích
zvětšit dávku nejvýš do limitu 300 e-mailů za hodinu.

---

## Aktualizace už nasazené verze

1. **Ruční export celé databáze**, pokud jdou na produkci SQL skripty — viz *Záloha databáze*
2. Spusť nové skripty `deploy/migrations-*.sql` z tabulky níž (v pořadí, **před** nahráním kódu)
3. `build-upload.ps1` a nahraj obsah `deploy/upload/` přes FTP (`.env` na hostingu nepřepisuj —
   v balíčku není). Když se nezměnil `composer.lock`, `vendor/` nahrávat nemusíš —
   **`bootstrap/cache/packages.php` ale ano**: Laravel ho na hostingu přegeneruje jen tehdy,
   když chybí
4. Soubory, které z repa zmizely, FTP samo nesmaže — smaž je ručně
   (`git diff --name-status --diff-filter=D <nasazený commit> HEAD`)
5. Nové proměnné v `deploy/.env.production.example` doplň do `.env` na hostingu
6. Ověř `version.txt?v=<cokoli>` a zapiš verzi do tabulky *Nasazené verze*

**Každá nová migrace potřebuje SQL skript** `deploy/migrations-<datum>-<popis>.sql`
(opakovatelný: `CREATE TABLE IF NOT EXISTS`, `ADD COLUMN IF NOT EXISTS`) včetně zápisu do
tabulky `migrations` — ve stejném commitu jako migrace. Nové produkty katalogu jdou na
produkci přidat ve správě katalogu, nebo skriptem `deploy/data-<datum>-katalog-<popis>.sql`
s `INSERT … ON DUPLICATE KEY UPDATE` podle jedinečného názvu a kategorií přes `source_id`
(jako `data-2026-10-04-katalog-rozsireni.sql`) — `REPLACE` podle `id` by přepsal produkty,
které admin na produkci přidal sám.

Co bylo zvláštní na jednotlivých dřívějších nasazeních (SQL skripty, nové proměnné, ruční kroky),
je v [HISTORIE_NASAZENI.md](HISTORIE_NASAZENI.md). Poznámky k nasazení, které se teprve chystá,
patří sem pod tenhle postup; po nasazení se přesunou tam (R106).

---

## Záloha databáze

**Hlavní záloha je hosting:** Websupport zálohuje celou databázi denně a drží zálohy 14 dní
(v souladu se zásadami, kap. 3 — nejdéle 6 měsíců). Obnova jde z administrace hostingu;
zatím nevyzkoušená (TODO).

**Ruční export jen před SQL skriptem** — denní záloha je z noci, obnova z ní by po pokažené
migraci ztratila změny od té doby (registrace, hlídané položky, nákupní seznamy):

1. phpMyAdmin → databáze → *Exportovat* → metoda *Vlastní*, **všechny tabulky** (i `migrations`),
   formát SQL, komprese **gzip**, zaškrtnout *Přidat příkaz DROP TABLE*. Výběr tabulek ne —
   účty, propojení s Googlem a Seznamem, seznamy, upozornění i ruční opravy katalogu jsou
   v různých tabulkách a každá nová tabulka by v seznamu chyběla
2. Soubor ulož mimo hosting jako `slevohlidka-RRRR-MM-DD.sql.gz` — na vlastní disk, ne do cloudového
   úložiště (to by byl další příjemce údajů, zásady kap. 4)
3. **Zálohy starší než 6 měsíců smaž** — zásady (kap. 3) slibují nejdéle 6 měsíců (R69)

## Historie SQL skriptů

| Skript | Obsah | Nasazeno |
|---|---|---|
| `migrations-2026-10-02-init.sql` | výchozí schéma — všechny tabulky k 2026-10-02 a záznamy v `migrations` | 2026-10-02 |
| `data-2026-10-02-katalog.sql` | strom kategorií e-shopu Tesco (1 728) a 164 produktů katalogu (R28, R37), `REPLACE` podle `id` — **jen na prázdnou databázi**, opakování přepíše produkty upravené adminem a pravidla z R135 (R170); až po init | 2026-10-02 |
| `migrations-2026-10-03-prodejny.sql` | prodejny Kauflandu (R49): tabulky `stores` a `offer_stores`, `followed_chains.store_codes`; opakovatelný, pustit **před** nahráním kódu | 2026-10-03 |
| `migrations-2026-10-02-ucet.sql` | nastavení účtu: `users.avatar_path` (R40), `users.offers_sort` a `min_discount_percent` (R41), `users.digest_frequency` a `digest_sent_at` (R42); opakovatelný, pustit **před** nahráním kódu | 2026-10-02 |
| `migrations-2026-10-03-souhlasy.sql` | souhlasy (R51): `users.terms_accepted_at`, `terms_version`, `marketing_consent_at`, `marketing_consent_version`, `marketing_consent_withdrawn_at`; dosavadní účty označí jako ověřené (`email_verified_at`); opakovatelný, pustit **před** nahráním kódu | 2026-10-03 |
| `migrations-2026-10-04-nakupni-seznam.sql` | nákupní seznam (R61): tabulka `shopping_list_items`; opakovatelný, pustit **před** nahráním kódu | 2026-10-04 |
| `migrations-2026-10-04-upozorneni-v-telefonu.sql` | upozornění v telefonu (R66): tabulka `push_subscriptions`, `users.push_sent_at`; opakovatelný, pustit **před** nahráním kódu | 2026-10-04 |
| `data-2026-10-04-katalog-rozsireni.sql` | rozšíření katalogu (R70): 42 nových produktů a nová pravidla šesti (Minerální voda, Džus, Prací prostředek, Salám, Ovesné vločky, Nealkoholické pivo); podle názvu, opakovatelný, nezávisí na kódu | 2026-10-04 |
| `migrations-2026-10-05-centrum-upozorneni.sql` | centrum upozornění (R74): tabulky `notifications` a `announcements`, `users.notified_at`; opakovatelný, pustit **před** nahráním kódu | 2026-10-05 |
| `migrations-2026-10-05-posledni-aktivita.sql` | poslední aktivita (R84): `users.last_seen_at` s indexem, dosavadním účtům doplní z relací; opakovatelný, pustit **před** nahráním kódu | 2026-10-05 |
| `migrations-2026-10-06-prihlaseni-pres-google.sql` | přihlášení přes Google a Facebook (R96): tabulka `social_accounts`, `users.password` nepovinné; opakovatelný, pustit **před** nahráním kódu | 2026-10-06 |
| `migrations-2026-10-09-indexy.sql` | indexy pro rostoucí historii (R113): `offers.valid_from`, `created_at`, `withdrawn_at`, `scrape_runs (status, finished_at)`; opakovatelný, pustit kdykoli (stará verze kódu s ním běží) | 2026-10-09 |
| `migrations-2026-10-09-hlidani-uloh.sql` | hlídání úloh cronu (R115): tabulka `task_heartbeats`; opakovatelný, pustit **před** nahráním kódu | 2026-10-09 |
| `migrations-2026-10-09-tohle-ne.sql` | „Tohle ne“ a hlášení chyb (R125): tabulky `watch_item_offer_exclusions` a `offer_reports`; opakovatelný, pustit **před** nahráním kódu | 2026-10-10 |
| `migrations-2026-10-10-kvalita-dat.sql` | přehled kvality dat (R129): tabulka `leaflet_stats` se statistikou letáků za každé stažení; opakovatelný, pustit **před** nahráním kódu | 2026-10-10 |
| `migrations-2026-10-10-nakupni-seznam-sdileni.sql` | nákupní seznam (R130): `shopping_list_items.offer_id` nepovinné, `custom_name` a `chain` vlastní položky, `users.shopping_share_token`; opakovatelný, pustit **před** nahráním kódu | 2026-10-10 |
| `migrations-2026-10-10-nakupni-seznam-mnozstvi.sql` | množství položky nákupního seznamu (R133): `shopping_list_items.quantity`; opakovatelný, pustit **před** nahráním kódu | 2026-10-10 |
| `migrations-2026-10-10-globus-prodejny.sql` | hypermarkety Globusu jako prodejny (R131): 16 řádků v `stores` (jen data); opakovatelný, pustit **před** nahráním kódu | 2026-10-10 |
| `migrations-2026-10-11-delsi-pravidla.sql` | delší pravidla (R135): `keywords`, `variant_keywords`, `exclude_keywords` v `products` a `watch_items` na 500 znaků; opakovatelný, pustit **před** nahráním kódu a před `data-2026-10-11-katalog-rozsireni.sql` | 2026-10-11 |
| `data-2026-10-11-katalog-rozsireni.sql` | rozšíření katalogu (R135): 48 nových produktů včetně nepotravinového zboží a nová pravidla sedmi (Zmrzlina, Bílé víno, Červené víno, Rum, Čaj, Sprchový gel, Polévka); podle názvu, opakovatelný, nezávisí na kódu, ale až **po** `migrations-2026-10-11-delsi-pravidla.sql` | 2026-10-11 |
| `migrations-2026-10-12-kvalita-dat-web.sql` | akce letáku převzaté webem (R136): `leaflet_stats.covered_offers`; opakovatelný, pustit **před** nahráním kódu | 2026-10-12 |
| `migrations-2026-10-13-navrhy-hlidani.sql` | návrhy, co hlídat (R148): tabulka `watch_suggestions`; opakovatelný, pustit **před** nahráním kódu | 2026-10-13 |
| `migrations-2026-10-18-pruvodce.sql` | průvodce prvním nastavením (R153): `users.onboarded_at`, dosavadním účtům čas registrace (jen při prvním spuštění); opakovatelný, pustit **před** nahráním kódu | 2026-10-18 |
| `migrations-2026-10-25-delsi-kod-prodejny.sql` | delší kód prodejny (R169): `stores.code` a `offer_stores.store_code` na 80 znaků kvůli prodejnám COOP; opakovatelný, pustit **před** nahráním kódu | 2026-10-25 |
| `migrations-2026-10-25-indexy-upozorneni.sql` | indexy pro cron upozornění a úklid (R170): `users.push_sent_at`, `digest_sent_at`, `notified_at`, `notifications.created_at`; opakovatelný, pustit kdykoli (stará verze kódu s ním běží) | 2026-10-25 |
| `migrations-2026-10-25-hledani-bez-vysledku.sql` | hledání bez výsledků (R171): tabulka `search_misses`; opakovatelný, pustit **před** nahráním kódu (komentář sloupce `source` na produkci bez zpětných lomítek, opraveno ve skriptu po nasazení — jen kosmetika) | 2026-10-25 |
| `data-2026-10-25-katalog-rozsireni.sql` | rozšíření katalogu (R174): 32 nových produktů, nová pravidla 28 a kategorie 12 nepotravinových z oddělení „Domov a zábava“; kategorie, na které produkty odkazují, založí s nadřazenými (`INSERT IGNORE` podle `source_id`), produkty podle názvu; opakovatelný, nezávisí na kódu ani na cronu kategorií | 2026-10-25 |
| `data-2026-11-24-katalog-vylouceni.sql` | vyloučená slova 21 produktů katalogu proti chybným shodám drogerie a domácnosti u potravin (R189: Varta Energy, vatové polštářky, „s vůní hrušky“, „Rohlik.cz …“ u Rohlíků, Fanta „fantasy“) — `UPDATE` podle jedinečného názvu, opakovatelný, pustit kdykoli (přepíše ruční úpravy vyloučených slov těchto produktů) | |
| `data-2026-11-25-katalog-kvalita-dat.sql` | kontrola kvality dat po Rohlíku a Košíku (R190): hledaná a vyloučená slova 59 produktů — omalovánky „Veselá pastelka“ u Taveného sýra (hledá teď „kráva“), ledový salát u Ledového čaje, „Rohlíkův nanuk“ u Rohlíků, „Vanilka Bourbon“ u Whisky, punčocháče „tělové“ u Tělového mléka… — `UPDATE` podle jedinečného názvu, opakovatelný, pustit kdykoli (přepíše ruční úpravy pravidel těchto produktů) | 2026-11-25 |
| `data-2026-12-15-katalog-prirazeni.sql` | přiřazení zboží v katalogu (R195): hledaná a vyloučená slova 161 produktů — koření „Krkovička“ u Vepřové krkovice, sklenice u Dětského šampaňského, hermelínový salát u Hermelínu… (`UPDATE` podle jedinečného názvu, přepíše ruční úpravy pravidel těchto produktů); dřívější ceny váženého zboží Billy za 100 g na cenu za kilogram. Opakovatelný, pustit **po** nahrání kódu | 2026-12-15 |
| `data-2026-12-15-katalog-podezrele-ceny.sql` | vyloučená slova 8 produktů katalogu podle přehledu podezřelých cen (R196): prací prášek v Aviváži, šalotka v Cibuli, batáty v Bramborách, tekuté koření v Koření, šampaňské v Bílém víně, sady s parfémem ve Sprchovém gelu… — `UPDATE` podle jedinečného názvu, opakovatelný, pustit kdykoli (přepíše ruční úpravy vyloučených slov těchto produktů) | 2026-12-15 |
| `data-2026-12-15-katalog-podezrele-ceny-2.sql` | vyloučená slova dalších 6 produktů katalogu (R197): slipové vložky, instantní čaj, pudinkové dezerty, elektrické kartáčky, perníkové těsto a sýr ementálského typu — `UPDATE` podle jedinečného názvu, opakovatelný, pustit **po** `data-2026-12-15-katalog-podezrele-ceny.sql` (přepíše ruční úpravy vyloučených slov těchto produktů) | 2026-12-15 |
| `migrations-2026-12-15-historie-cen-produktu.sql` | historie cen produktu (R198): sloupec `products.history_assigned_at`; opakovatelný, pustit **před** nahráním kódu. Po nahrání jednou ručně `/cron/prune-sessions` — přepočítá přiřazení skončených akcí (minuta až dvě), jinak to udělá noční úklid | 2026-12-16 |
| `data-2026-12-16-katalog-historie-cen.sql` | vyloučená slova 5 produktů katalogu (R199): marinády značky „Avokádo“, sirup a aroma v Rumu, Milka jen tabulkové čokolády, gordon bleu v Bramborách, džus v Rajčatech — `UPDATE` podle jedinečného názvu, opakovatelný, pustit kdykoli (přepíše ruční úpravy vyloučených slov těchto produktů). Skončené akce pak přepočítá `/cron/prune-sessions`, platné další stažení obchodů | 2026-12-16 |
| `data-2026-12-16-katalog-camembert-rum.sql` | vyloučená slova Camembertu (tavený sýr, bageta) a Rumu (míchané nápoje, svařené víno, R200) — `UPDATE` podle jedinečného názvu, opakovatelný, pustit **po** `data-2026-12-16-katalog-historie-cen.sql` (přepíše ruční úpravy vyloučených slov těchto produktů). Skončené akce pak přepočítá `/cron/prune-sessions`, platné další stažení obchodů | 2026-12-16 |
| `migrations-2026-12-16-hlidani-na-email.sql` | `users.is_email_only` pro hlídání na e-mail bez hesla (R202); pustit **před** nahráním kódu | 2026-12-16 |
| `data-2026-12-16-role-papiru.sql` | počet rolí toaletního papíru a utěrek u uložených akcí včetně skončených (R205) — `UPDATE` jen akcí bez balení, opakovatelný, pustit **po** nahrání kódu (starší verze by ho při stažení platným akcím zase smazala) | 2026-12-16 |
| `data-2026-12-16-katalog-uterky.sql` | vyloučená slova Kuchyňských utěrek (R206): prachovky, mikrovlákno, vlhčené a dětské utěrky, mopy — `UPDATE` podle jedinečného názvu, opakovatelný, pustit kdykoli (přepíše ruční úpravu vyloučených slov tohoto produktu). Skončené akce pak přepočítá `/cron/prune-sessions`, platné další stažení obchodů | — |

## Nasazené verze

Co běží na produkci — pro `git log <commit>..HEAD` při dalším nasazení
(nové SQL skripty, změněné složky, nové proměnné v `.env`).

| Datum | Commit | Co |
|---|---|---|
| 2026-10-02 | `c5d45d7` + `config/inertia.php` z `a17fbae` | první nasazení: balíček, schéma a katalog, crony stahování |
| 2026-10-02 | `20ef035` | druhé nasazení: účet a e-mailový souhrn (R39–R45), Globus (R46), vzhled (R47), Billa (R48); SQL `migrations-2026-10-02-ucet.sql`, crony Globus, Billa a souhrn. První stažení: Globus 656, Billa 3 421 nabídek |
| 2026-10-03 | `ae88b48` | třetí nasazení: Kaufland po prodejnách (R49); SQL `migrations-2026-10-03-prodejny.sql`, cron `import-stores` (45 4,12) |
| 2026-10-03 | `aed786f` | čtvrté nasazení: krmivo pro zvířata (R50), zveřejnění (R51) — podmínky a zásady, patička, souhlasy při registraci, ověření e-mailu, odhlášení z e-mailů, české chybové stránky; cookie lišta a Google Analytics 4 po souhlasu (R52, CSP v `public/.htaccess`); SQL `migrations-2026-10-03-souhlasy.sql`. Volitelně `LETAKY_GA_MEASUREMENT_ID` v `.env` |
| 2026-10-03 | `b2996c0` | páté nasazení: ochrana účtů a úklid (R53) — registrace proti botům, kontrola uniklých hesel, limit přihlášení na IP, `favicon.ico`, User-Agent; cron `/cron/prune-sessions` (15 3). Bez SQL skriptu |
| 2026-10-04 | `10072aa` | šesté nasazení: opravy a funkce z revize (R54–R64) — pojistky importu, prodlužování akcí Billy, heslo při změně e-mailu, souhrny po dávkách; nový účet sleduje všechny obchody, „Jsem v obchodě“, manifest; registrace se skutečnými akcemi; zámek stažení; okamžité upozornění (cron souhrnu `30 6-22`); „Je to opravdu sleva?“; „Hlídat“ z karty; nákupní seznam (SQL `migrations-2026-10-04-nakupni-seznam.sql`); kompaktní řádky; Můj účet a Moje obchody s ukládáním hned. Po nasazení Albert opraven `LETAKY_USER_AGENT` v `.env` (R65) |
| 2026-10-04 | `046d8eb` | sedmé nasazení: User-Agent bez `https://` v kódu (R65); aplikace v telefonu (R66) — manifest se zkratkami, úvodní obrazovky iPhonu, spodní lišta záložek, výzva k přidání na plochu, service worker s offline režimem a odškrtáváním bez signálu, upozornění v telefonu (web push); SQL `migrations-2026-10-04-upozorneni-v-telefonu.sql`, klíče `LETAKY_VAPID_*` v `.env`, nový balíček `minishlink/web-push` ve `vendor/` |
| 2026-10-04 | `25a224e` | osmé nasazení: hlavička na telefonu s logem a spodní lišta do 799 px (R66); revize před spuštěním (R67–R69) — adresy z `APP_URL`, odhlášení zařízení po změně hesla, hodinový limit e-mailů, titulky a `noindex` Alberta, `security.txt`, GA bez tokenů v adrese, právní texty s datem účinnosti 2026-10-04; nový kořenový `.htaccess`; katalog 206 produktů (R70, SQL `data-2026-10-04-katalog-rozsireni.sql`). `/public/akce` zatím bez přesměrování (oprava v devátém) |
| 2026-10-04 | `e7f942f` | deváté nasazení: jen `public/.htaccess` — přesměrování `/public/…` na adresu bez něj (R67); `version.txt` zůstává `25a224e` |
| 2026-10-05 | `0068710` | desáté nasazení: hledání s našeptávačem a opravou překlepů (R71), přátelský tón, právní texty jako firma a stránka `/kontakt` (R72), české adresy přihlášení a registrace se 301 ze starých (R73), centrum upozornění se zvonkem — nové a končící akce, nejlevněji za 12 týdnů, zprávy od nás, upozornění v telefonu ze záznamů, mobilní navigace do 829 px (R74), katalog admina v menu pod avatarem (R75); SQL `migrations-2026-10-05-centrum-upozorneni.sql` |
| 2026-10-05 | `4cf9e35` | jedenácté nasazení: akce, které ještě nezačaly (R76) — sekce „Brzy“ v Mých slevách, „Vyplatí se počkat“, štítek „Od …“, filtr „Brzy začnou“, nákupní seznam, upozornění s datem začátku a ráno „Od dneška platí…“; zrušené „Jen slevy“ ve Všech akcích (R77); bez SQL skriptu |
| 2026-10-05 | `400c89b` | dvanácté nasazení: nová verze aplikace v telefonu se po nasazení načte sama nebo lištou „Načíst“, ruční kontrola v Můj účet (R78); kontaktní e-mail `info@slevohlidka.cz` a User-Agent `+slevohlidka.cz` (R80), řádek `LETAKY_USER_AGENT` z `.env` na hostingu smazaný; bez SQL skriptu |
| 2026-10-05 | `d887463` | třinácté nasazení: patička e-mailů jen s mottem, bez údajů provozovatele (R81); nahrané jen `message.blade.php`, `lang/cs/app.php` a `version.txt`, bez SQL skriptu |
| 2026-10-05 | `d22d9ee` | čtrnácté nasazení: Všechny akce s výběrem víc obchodů (přihlášený má předvybrané sledované), štítek „Bez e-shopu“, přepínač karty / řádky i v Mých slevách (R82); neutrální tmavý režim — červená jen tlačítka a cenovky slev (R83); celý balíček, bez SQL skriptu |
| 2026-10-05 | `42479f4` | patnácté nasazení: přehled uživatelů pro admina `/uzivatele` s poslední aktivitou a nastavením (R84), oprava tlačítka na červeném panelu a hrany tlačítek v tmavém režimu (R83, `f43d766`); SQL `migrations-2026-10-05-posledni-aktivita.sql` |
| 2026-10-06 | `d226ba4` | šestnácté nasazení: oprava stažení Kauflandu — stránka má od zveřejnění příštího týdne oba týdny a stažení se stránkami prodejen padalo na paměti (od 5. 10. 13:01 bez nových akcí, „Brzy“ bez Kauflandu); nahrané jen `app/Domain/Sources/Kaufland/`, `config/letaky.php` a `version.txt`, bez SQL skriptu. Ruční stažení po nasazení: 1 465 akcí, 798 od 7. 10. |
| 2026-10-06 | `034fa36` | sedmnácté nasazení: víc cen z letáků bez LLM — leták Penny s novými pravidly (R85), PDF letáků přes `pdftotext` (R86): Lidl s akcemi ze zbytku potravinového letáku a Albert poprvé s akcemi s cenou (R87, `mentions_only` zrušené); bez SQL skriptu. Ruční stažení po nasazení: Penny 519, Lidl 275, Albert 1 393 nabídek |
| 2026-10-06 | `7dbe429` | osmnácté nasazení: akce, které ještě nezačaly, i u Globusu a Billy z PDF letáků příštího týdne (R88, R89; převzetí řádku z PDF akcí z API), oprava letáku Penny se složkou `…_tl2` (`60f0211`); bez SQL skriptu, smazané přesunuté `AlbertBox.php` a `AlbertTile.php`. Ruční stažení: Globus 797, Billa 3 596, Penny 906 nabídek; v „Brzy“ Kaufland 798, Albert 772, Penny 413, Billa 189, Lidl 152, Globus 141 |
| 2026-10-06 | `6d328eb` | devatenácté nasazení: přestěhování na `slevohlidka.cz` (R93, stará subdoména přesměrovává 301), obsah pro roboty a čisté adresy (R94), cache úvodní stránky (R95); doplněno dodatečně podle `version.txt` na produkci |
| 2026-10-06 | `2a4e112` | dvacáté nasazení: přihlášení přes Google a Facebook (R96) — tlačítka, dokončení registrace se souhlasy, propojení v Mém účtu, potvrzení u poskytovatele pro účty bez hesla; zásady s částí o údajích od Googlu a Facebooku (Limited Use), obsah ze serveru viditelný bez JavaScriptu; SQL `migrations-2026-10-06-prihlaseni-pres-google.sql`, klíče `GOOGLE_*` / `FACEBOOK_*` v `.env`, `vendor/` se Socialite. Google aplikaci ověřil, Facebook zatím Unpublished |
| 2026-10-07 | `7b56244` | jednadvacáté nasazení: výkon (R97) — maskot a logo ve WebP, přednačtení kódu stránky, vložený `theme-init.js` s otiskem v CSP, písmo Nunito s českou podmnožinou, obsah pro roboty se zapnutým JavaScriptem `display: none`; doplněno dodatečně podle `version.txt` |
| 2026-10-07 | `6d0e140` | dvacáté druhé nasazení: přihlášení přes Seznam (R98) — tlačítko podle manuálu Seznamu, `SEZNAM_CLIENT_ID` / `SEZNAM_CLIENT_SECRET` v `.env`, bez SQL skriptu a bez `vendor/`; přesměrování na `login.seznam.cz` ověřeno |
| 2026-10-07 | `16b4832` | dvacáté třetí nasazení: audit přístupnosti, SEO a zobrazení (R99) — strukturovaná data v jednom grafu (organizace, drobečková navigace, akce jako `Offer`, `FAQPage` kontaktu), `/index.php` přesměruje 301, texty UI jen při celém načtení (odpověď přechodu na `/akce` 52 kB místo 104 kB), vložený `theme-init.js` bez komentářů s novým otiskem v CSP (ověřeno, že sedí), fokus, kontrasty a čtečky; bez SQL skriptu a bez `vendor/` |
| 2026-10-07 | `9324560` | dvacáté čtvrté nasazení: řazení a nastavení Mých obchodů ve Všech akcích, štítky filtrů, kategorie, Moje slevy podle obchodů a filtry na telefonu v okně (R100–R102); Microsoft Clarity po souhlasu s analytickými cookies, verze souhlasu 2, CSP a zásady (R103); náhled vlastních slov s poslední akcí z historie (R104); čitelná lišta ověření e-mailu, šipka výběrů a seznam selectu v tmavém režimu; bez SQL skriptu a bez `vendor/` |
| 2026-10-07 | `2f60395` | dvacáté páté nasazení: IndexNow (R105) — stažení obchodu ohlásí změněné stránky Bingu, Seznamu a dalším, klíč na `/<klíč>.txt` (ověřeno: 200 s klíčem, jiný název 404); nahraných šest souborů v `app/`, `config/` a `routes/`, bez SQL skriptu, bez `vendor/` a `public/build/` |
| 2026-10-09 | `b75955a` | dvacáté šesté nasazení: kritická revize (R106) — hranice nových akcí při souběhu se stažením, časový rozpočet cronu souhrnů, seznam prodejen po otevření okna, „Načíst další“ jen s novou stránkou, sdílené kontroly parserů letáků; ovoce, zelenina a maso na kg z letáků Albertu a Penny, zmínky bez cizích produktů a prošlých akcí (R107); celý balíček bez `vendor/`, bez SQL skriptu |
| 2026-10-09 | `7e90785` | dvacáté sedmé nasazení: fotky Billy a Penny v menší variantě CDN (R108), odkaz akce Kauflandu na detail akce (R109), popis shodný s balením se neopakuje, „Do letáku“ (R110), schema.org bez `Product` — test rozšířených výsledků bez chyb (R111); nahrané ručně včetně `public/build/`, bez SQL skriptu a `vendor/`; `version.txt` zůstal `b75955a` |
| 2026-10-09 | `1b23d0c` | dvacáté osmé nasazení: „+1 brzy“ otevře sekci Brzy, stažení stránky dolů v aplikaci z plochy (R112), audit technického dluhu (R113) a úklid (R114), hlídání úloh cronu `/health/tasks` (R115); SQL `migrations-2026-10-09-indexy.sql` a `migrations-2026-10-09-hlidani-uloh.sql`, bez `vendor/` (jen `vendor/composer/`), smazaný `ImportFreshness.php` |
| 2026-10-09 | `ff76607` | dvacáté deváté nasazení: přilepené a plovoucí lišty na telefonu (R116, R117, R119, R120), název obchodu klepnutím na logo a výraznější Hlídat / Do seznamu (R118), podmínky a zásady `noindex` a mimo sitemap (R121), `lastmod` v sitemapě podle skutečné změny stránky (R122); `public/build/`, čtyři soubory z `app/` a `vendor/composer/`, bez SQL skriptu |
| 2026-10-10 | `b3ad7d2` | třicáté nasazení: bez posunu rozvržení po načtení, přihlášení a registrace s nadpisem i bez JS (R123), tlačítko Seznamu jednobarevně (R124), „Tohle ne“ a hlášení chyb v akcích (R125), upozornění adminům na hlášení a výpadky v centru upozornění (R126), přečtení záznamu až po otevření a cinkající zvonek (R127); SQL `migrations-2026-10-09-tohle-ne.sql` |
| 2026-10-10 | `3d36522` | třicáté první nasazení: veřejná stránka Nejlepší slevy týdne `/tyden/2026-41` s archivem po týdnech, v sitemapě, `llms.txt` a obsahu bez JS (R128); bez SQL skriptu |
| 2026-10-10 | `1ad9cbd` | třicáté druhé nasazení: přehled kvality dat pro admina `/kvalita-dat` a upozornění na propad akcí nebo ověřených cen (R129), nákupní seznam s vlastními položkami, sdílením odkazem a „Smazat skončené akce“, sdílení akce z karty (R130); SQL `migrations-2026-10-10-kvalita-dat.sql` a `migrations-2026-10-10-nakupni-seznam-sdileni.sql` |
| 2026-10-10 | `5c2fd0a` | třicáté třetí nasazení: Globus po hypermarketech — katalog akcí všech 16 hypermarketů, jiná cena v části hypermarketů jako samostatná akce, PDF budoucích letáků za cenové pásmo, výběr hypermarketů v Mých obchodech (R131); SQL `migrations-2026-10-10-globus-prodejny.sql`; první stažení z cronu uložilo 848 akcí |
| 2026-10-10 | `6b5051e` | třicáté čtvrté nasazení: odkaz z jiné aplikace otevře spuštěnou aplikaci z plochy na své adrese (R132), množství položek nákupního seznamu (R133); SQL `migrations-2026-10-10-nakupni-seznam-mnozstvi.sql` |
| 2026-10-11 | `8dc358f` | třicáté páté nasazení: vlastní události v Google Analytics — registrace, přidání hlídané položky a položky na seznam, sdílení (R134), zásady s účinností 2026-10-11; bez SQL skriptu |
| 2026-10-11 | `469beff` | třicáté šesté nasazení: katalog 254 produktů včetně nepotravinového zboží, oprava zmrzliny, víno podle odrůd, pravidla až 500 znaků (R135); SQL `migrations-2026-10-11-delsi-pravidla.sql` a `data-2026-10-11-katalog-rozsireni.sql` |
| 2026-10-12 | `bce4cdd` | třicáté sedmé nasazení: akce Lidlu z webu převezme řádek uložený dřív z PDF letáku (bez druhého ohlášení jako nové), akce převzaté webem se v kvalitě dat počítají k letáku (R136); SQL `migrations-2026-10-12-kvalita-dat-web.sql` |
| 2026-10-12 | `4e97a6e` | třicáté osmé nasazení (po průběžných nahráních R137–R141 během dne): nová úvodní stránka s červeným pruhem (R137), Moje slevy ve stejném vzhledu (R138), výzva k přidání na plochu jako bílá karta s odkladem 3 → 7 → 14 → 30 dní (R139), sbalitelná sekce Brzy (R140), Všechny akce s logy obchodů, odděleními jako dlaždicemi a posuvným řádkem se šipkami (R141), Albert: cena mezi dvěma dlaždicemi (R142), Nejlepší slevy týdne ve vzhledu Všech akcí (R143), počet nabídek jako nadpis i ve stromu přístupnosti; bez SQL skriptu |
| 2026-10-12 | `db4f369` | třicáté deváté nasazení: červený pruh s nadpisem na všech stránkách a hlavička bez linky, zapnuté filtry v kartě, opravy hledání a spodní lišty (R144), další filtry Mých slev (R145), nákupní seznam s kartou sdílení a přepínačem Nezhasínat, na počítači kopírování místo sdílení (R146), jedno pole hledání SearchField (R147); bez SQL skriptu |
| 2026-10-13 | `529fe55` | čtyřicáté nasazení: návrhy, co hlídat, z nákupního seznamu a opakovaného hledání (R148, SQL `migrations-2026-10-13-navrhy-hlidani.sql`), odběr akcí obchodu nebo produktu přes RSS `/akce/lidl/rss`, `/akce/pivo/rss` (R149); zásady s účinností 2026-10-13 |
| 2026-10-16 | `605be8c` | čtyřicáté první nasazení: Lidl — balení nad cenou v PDF letáku od 19. 10., ID kampaní webu s datem začátku a počet akcí letáku z dávek zdroje (R150); odhlášení jen tohoto zařízení, „Zapamatovat si mě“ po registraci vždy a při přihlášení předvyplněné (R151); bez SQL skriptu |
| 2026-10-16 | `c372815` | dodatek ke 41. nasazení: jen `config/letaky.php` — datum účinnosti zásad 2026-10-16 po změně textu v R151 (`version.txt` zůstává `605be8c`); bez SQL skriptu |
| 2026-10-18 | `704bbb6` | čtyřicáté druhé nasazení: u položky bez akce v Hlídám kdy byla naposledy v akci (R152); průvodce prvním nastavením nového účtu `/vitejte` a karta „Dokončete nastavení“ na Mých slevách, výběr z ukázky na úvodní stránce předaný do registrace (R153, SQL `migrations-2026-10-18-pruvodce.sql`); bez nových proměnných v `.env`, `vendor/` beze změny |
| 2026-10-20 | `05ba4e5` | čtyřicáté třetí nasazení: oprava stažení Kauflandu — balení Persilu s výčtem variant (129 znaků) přesáhlo sloupec `package_text` a shodilo celé stažení (od 20. 10. 03:00 bez nových akcí, běh zůstal „running“, protože ani zpráva chyby se nevešla do `scrape_runs.error`); texty delší než sloupec se zkrátí, popis chyby na 2 000 znaků; bez SQL skriptu. Po nasazení Kaufland opět stahuje |
| 2026-10-25 | `343726a` | čtyřicáté čtvrté nasazení: chyby aplikace hned adminům do centra upozornění a telefonu (R154), vypínač obchodu `LETAKY_DISABLED_CHAINS` v `.env` (R155, na produkci prázdný), zpětný odkaz v červeném pruhu nad nadpisem (`c28ba6f`); pasti v `docs/PASTI.md` (R156, jen dokumentace); bez SQL skriptu a nových povinných proměnných, `composer.lock` beze změny |
| 2026-10-25 | `9023bf7` | čtyřicáté páté nasazení: admin se neměří, IndexNow po 429 stojí 24 h, `/apple-touch-icon.png`, nadpis upozornění „V akci: …“ (R157); stránka produktu se shrnutím a „Hlídat“, titulek s cenou (R158); detail akce po klepnutí na fotku nebo název (R159); Facebook vypnutý — klíče `FACEBOOK_*` z `.env` odebrané, název dlaždice v Hlídám, nápověda seznamu (R160); Kaufland XTRA a obě ceny v řádku (R161); cena s kartou jako hlavní pro držitele karty (R162); ceny podle karet ve Všech akcích, graf cen a tři tečky v detailu (R163); prodejna ve Všech akcích (R164); glyf čárky v názvech Penny; zásady s datem účinnosti 2026-10-25; bez SQL skriptu, `composer.lock` beze změny |
| 2026-10-25 | `44ec6ff` | dodatek ke 45. nasazení: okno zespodu s jedním posuvníkem (`a4941ed`), ceny v akcích v detailu akce jako pruhy po řádcích od nejnovější (R163, `9ce7cd6`, `44ec6ff`); jen `public/build/` a `lang/cs/app.php`, bez SQL skriptu |
| 2026-10-25 | `f33a6b8` | čtyřicáté šesté nasazení: nové obchody z PDF letáků — Hruška (R165), Norma (R166) a COOP pro Čechy (R167) po skutečných prodejnách podle letáků na jejich stránce (R169); výběr prodejen jako pole se seznamem pro všechny obchody, prodejny ve Filtrech Všech akcí až po otevření z `/akce/prodejny` (R168, R169); SQL `migrations-2026-10-25-delsi-kod-prodejny.sql`, crony Hruška, Norma, COOP a COOP prodejny; bez nových povinných proměnných v `.env`, `composer.lock` beze změny. Po nasazení `/health/tasks` OK, prodejny COOP se stahují po dávkách (všech 1 450 v seznamu) |
| 2026-10-25 | `de064c2` | čtyřicáté sedmé nasazení: revize projektu (R170, `862e888`) — převzetí účtu přes předem založený účet, obnova hesla neprozradí účet, Clarity zakrývá texty, stahování jen z https, rezerva intervalu upozornění, pojistky seznamů prodejen a `/health/tasks` podle podílu čerstvých seznamů, historie cen akcí z letáků, nákupní seznam s chtěným stavem a asynchronními požadavky, okna akce a CSS stránek načtené líně; hledání bez výsledků v katalogu (R171) a stránky prodejen Kauflandu a Globusu pro vyhledávače (R172); SQL `migrations-2026-10-25-indexy-upozorneni.sql` a `migrations-2026-10-25-hledani-bez-vysledku.sql`, celý `vendor/` (Symfony 7.4.21 kvůli CVE-2026-108082, Laravel 13.38, Fortify 1.41); zásady s datem účinnosti 2026-10-25; bez nových povinných proměnných v `.env` |
| 2026-10-25 | `6675f4c` | dodatek ke 47. nasazení: výběr prodejny na širokém displeji — štítek „Prodejna ▾“ a v pruhu stránky prodejny „Změnit prodejnu“, výběr jedné prodejny ve Filtrech vede na její stránku (R172); zápis stažení se při deadlocku zopakuje (R173); jen `app/`, `config/letaky.php`, `lang/cs/app.php` a `public/build/`, bez SQL skriptu, `composer.lock` beze změny |
| 2026-10-25 | `22e4cf2` | čtyřicáté osmé nasazení: katalog 286 produktů a nepotravinové zboží v oddělení „Domov a zábava“ (R174) — SQL `data-2026-10-25-katalog-rozsireni.sql` po nahrání kódu a ručně `/cron/import-categories`; odkazy v textu zprávy od nás s náhledem (R175); bez migrace a nových proměnných v `.env`, `composer.lock` beze změny. Ověřeno: `version.txt` = `22e4cf2`, `/health/tasks` OK (kategorie 25. 10. 20:32) |
| 2026-10-28 | `9c1169c` | čtyřicáté deváté nasazení: úpravy po upozorněních z 27. a 28. 10. — kvalita dat porovná katalogy jen samy se sebou a v poslední den platnosti letáku propad akcí nehlásí, stránka prodejny COOP se pozná podle oddílu „Kontakty“ (Konzum Sušice bez družstva), IndexNow ohlásí adresu nejvýš jednou denně a důvod odpovědi 429 zapíše do logu (R176, `44ed51d`); Billa počítá akce letáku převzaté API do `covered_offers` a velký leták pozná podle adresy karty (R177); jen `app/` a `config/letaky.php`, bez SQL skriptu a nových proměnných v `.env`, `composer.lock` beze změny. Ověřeno: `version.txt` = `9c1169c`, `/health/tasks` i `/health/imports` OK |
| 2026-10-29 | `d141b3f` | padesáté nasazení: kvalita dat přičte k počtu akcí letáku akce, které od porovnávaných stažení normálně skončily — e-shop Tesca a akční nabídka Globusu už nehlásí propad po výměně týdne; IndexNow ohlašuje nejdřív Seznamu, při odmítnutí `api.indexnow.org`, pauza po 429 jen pro jeden vyhledávač (R178); cron Tesca ve WebAdminu `50 6,14 * * *`; jen `app/` a `config/letaky.php`, bez SQL skriptu a nových proměnných v `.env`, `composer.lock` beze změny. Ověřeno: `version.txt` = `d141b3f`, `/health/tasks` i `/health/imports` OK |
| do 2026-11-04 | `e862ac3` | padesáté první nasazení: chyba Normy u stránky nabídky bez odkazu na PDF uvádí velikost a titulek stránky; jen `app/`, bez SQL skriptu a nových proměnných v `.env`, `composer.lock` beze změny (přesné datum nezapsané, na produkci ověřeno 4. 11.) |
| 2026-11-04 | `8c00335` | padesáté druhé nasazení: Penny najde odkaz na leták i bez koncového lomítka (`…/04_11_2026_jb`) — stažení 4. 11. v 5:30 a 13:30 kvůli tomu selhala; jen `app/`, bez SQL skriptu a nových proměnných v `.env`, `composer.lock` beze změny. Po nasazení ručně `/cron/import-offers?chain=penny`: uloženo 481 nabídek. Ověřeno: `version.txt` = `8c00335`, `/health/imports` a `/health/tasks` bez výpadku (Penny 4. 11. 17:33) |
| 2026-11-08 | `ec3eae9` | padesáté třetí nasazení: Košík.cz jako jedenáctý obchod (R179, cron `40 6,14`), Rohlik.cz hotový, ale vypnutý do písemného souhlasu a obecné zapnutí obchodu `LETAKY_ENABLED_CHAINS` (R180, cron se nezakládá), erotické pomůcky se neukládají u žádného obchodu (R181), k tomu Penny: platnost katalogu bez dnů v týdnu a Lidl: skončená kampaň s 404 (`64c74ca`); změněné podmínky užití (účinnost 2026-11-08); bez SQL skriptu a nových povinných proměnných v `.env`, `composer.lock` beze změny. V katalogu na produkci ručně doplněná vyloučená slova `bullet bulldog dog` u Energetického nápoje (`f266b41` — „bull“ chytal vibrátor „bullet“); rozšíření o `krém koupel snack` a Fanta `fantas fantai` z dalšího commitu doplnit ručně ve správě katalogu. Stažení Košíku v 17:11 ještě se starým kódem nechalo vibrátory, další v 17:30 je stáhlo. Po nasazení `version.txt` `ec3eae9`, `/akce/kosik` 200, `/akce/rohlik` 404, `/health/imports` OK |
| 2026-11-09 | `398c246` | padesáté čtvrté nasazení: živější pohyb (R182) — křivky přechodů z tokenů, odezva na stisk, nadzvednutí jen s myší, animované zavírání oken, prolnutí při přechodu na jinou stránku (View Transitions), lišta načítání v barvě akcentu, poskočení „Do seznamu“ / „Hlídáte“ a záložky Seznam, pohyb v nákupním seznamu, prolnutí fotek a vjezd karet při posunu; jen frontend, bez SQL skriptu a změn v `.env`. Hlášky v konzoli po nasazení nejsou chyby aplikace: `runtime.lastError` je z rozšíření prohlížeče, „Banner not shown“ je záměrně potlačená nabídka instalace (vlastní výzva R66) |
| 2026-11-12 | `401f85e` | padesáté páté nasazení: Hruška z letáku „-web.pdf“ s novým rozvržením písma (R183); bez SQL skriptu a změn v `.env`. Přesné datum nahrání není zapsané — první úspěšné stažení Hrušky po nasazení 13. 11. 6:10 (access log, ~3,6 s), od té doby každé stažení prošlo |
| 2026-11-15 | `772ebd4` | padesáté šesté nasazení: po odpovědi 429 se opakuje až v čase z `Retry-After` nebo z textu odpovědi (Globus má kvótu po minutách), s rezervou 2 s, bez času po 20 s, nejdéle 70 s (R184); bez SQL skriptu a změn v `.env`. Ráno 15. 11. skončilo stažení Globusu chybou 429 ještě se starým kódem |
| 2026-11-16 | `462ac94` | padesáté sedmé nasazení: bezpečnostní revize — Laravel 13.42 a Symfony 7.4.23 (`composer audit` bez nálezů), upozornění v telefonu jen přihlášeným zařízením, převzatý účet bez odkazu zakladatele na seznam, hlášení chyby upozorní adminy jednou, `trustHosts`, přísný limit potvrzení hesla (R185); šifrovaná historie stránek, stahování jen z veřejných adres a nejvýš 100 MB (R186); nahrán celý `vendor/`, bez SQL skriptu a změn v `.env` (poznámky v HISTORIE_NASAZENI.md) |
| 2026-11-18 | `e4d1d1d` | padesáté osmé nasazení: Hruška najde odkaz na PDF letáku i s příponou s číslicemi (`47_26-kor11.pdf`) — stažení 18. 11. v 6:10 kvůli tomu selhalo; jen `config/letaky.php`, bez SQL skriptu a nových proměnných v `.env`, `composer.lock` beze změny. Ověřeno: `version.txt` = `e4d1d1d`, `/health/imports` a `/health/tasks` bez výpadku ; po nasazení ručně `/cron/import-offers?chain=hruska`: uloženo 170 nabídek |
| 2026-11-23 | `fe71161` | padesáté deváté nasazení: Norma — pojistka „málo ověřených akcí“ zastaví stažení jen u platného letáku, budoucí leták se uloží s ověřenými akcemi a chyba se nahlásí (R187); leták 2026-49 z iLovePDF má menší písmo a parser z něj ověří 28 akcí — úprava parseru do 30. 11. v TODO.md; jen `app/`, bez SQL skriptu a nových proměnných v `.env`, `composer.lock` beze změny. Po nasazení ručně `/cron/import-offers?chain=norma`: uloženo 117 nabídek. Ověřeno: `version.txt` = `fe71161`, `/health/imports` a `/health/tasks` bez výpadku (Norma 23. 11. 12:40) |
| 2026-11-23 | `5157405` | šedesáté nasazení: Norma — parser zkusí celý leták s hranicemi výšek písma 1,0× i 0,89× a vezme to s víc ověřenými akcemi; leták 2026-49 z iLovePDF má menší písmo (R188); jen `app/`, bez SQL skriptu a nových proměnných v `.env`, `composer.lock` beze změny. Po nasazení ručně `/cron/import-offers?chain=norma`: 185 akcí, na `/kvalita-dat` 2026-48 89 z 196 a 2026-49 96 z 194 ověřených (jako v kontejneru, Poppler na hostingu nevadí). Ověřeno: `version.txt` = `5157405`, `/health/*` bez výpadku |
| 2026-11-24 | `329cbd2` | šedesáté první nasazení: Rohlik.cz zapnutý po písemném souhlasu obchodu (R189, cron `50 6,14`), skupiny akcí — dětská výživa a vůně do domácnosti jako krmivo (`OfferGroups` místo `PetFood`, `PetFood.php` na hostingu smazat), vyloučená slova katalogu (SQL `data-2026-11-24-katalog-vylouceni.sql`, spouští se ručně v phpMyAdminu), podmínky užití s Rohlíkem (účinnost 2026-11-24); bez migrace a nových povinných proměnných v `.env`, `composer.lock` beze změny. Po nasazení `version.txt` `329cbd2`, `/health/imports` u Rohlíku OK. Diagnostika `rohlik-check.php` (nahraná a smazaná) ukázala, že hosting dostává sklad Rohlíku podle IP (R190) |
| 2026-11-25 | `61bdbd0` | šedesáté druhé nasazení: e-shopy Košík.cz a Rohlik.cz vypnuté (R191 — ceník a akce podle oblasti z IP serveru, `enabled_by_default` false), předtím pevná oblast Rohlíku a poznámka k obchodu v Mých obchodech (R190); opravy katalogu skriptem `data-2026-11-25-katalog-kvalita-dat.sql` (59 produktů), podmínky užití bez e-shopů (účinnost 2026-11-25); crony Košíku a Rohlíku ve WebAdminu vypnout; bez migrace a nových povinných proměnných v `.env`, `composer.lock` beze změny. Po nasazení `version.txt` `61bdbd0`, `/akce/kosik` i `/akce/rohlik` 404, `/health/imports` 10 obchodů OK, podmínky a llms.txt bez e-shopů |
| 2026-12-01 | `fea2577` | šedesáté třetí nasazení: Albert — dotaz GraphQL na seznam letáků s pojmenovanou operací v těle i v hlavičce `X-Apollo-Operation-Name` (stažení 1. 12. v 5:40 a 13:40 vrátila 400); jen `app/`, bez SQL skriptu a nových proměnných v `.env`, `composer.lock` beze změny. Po nasazení ruční stažení Albertu (14:28). Ověřeno: `version.txt` = `fea2577`, `/health/imports` a `/health/tasks` bez výpadku |
| 2026-12-04 | `8dc4cad` | šedesáté čtvrté nasazení: měření a SEO po rozboru GA4, Search Console, Clarity a Seznam Webmasteru (R192) — UTM v odkazech souhrnu a upozornění v telefonu, událost `watch_intent` (vlastní dimenze `placement` a `result` v GA založené), další stránky výpisu `noindex, follow`, popisy pro vyhledávače se všemi 10 obchody; bez SQL skriptu a nových proměnných v `.env`. Ověřeno: `version.txt` = `8dc4cad`, `/akce/bile-vino?strana=2` má `noindex, follow`, popis úvodní stránky s 10 obchody, `/health/imports` a `/health/tasks` 200 |
| 2026-12-06 | `13ffb9b` | šedesáté páté nasazení: Norma — měřítko výšek písma i 1,14 pro PDF z Adobe PDF Library s větším písmem (leták 2026-51, R193); jen `app/`, bez SQL skriptu a nových proměnných v `.env`, `composer.lock` beze změny. Po nasazení ručně `/cron/import-offers?chain=norma` (8:33). Ověřeno: `version.txt` = `13ffb9b`, `/health/imports` a `/health/tasks` bez výpadku |
| 2026-12-10 | `be6a38e` | šedesáté šesté nasazení: Albert — parser zkusí celý leták s hranicemi výšek písma 1,0× i 0,85× (PDF prošlé Ghostscriptem, leták SM 50/2026, R194); jen `app/`, bez SQL skriptu a nových proměnných v `.env`, `composer.lock` beze změny. Po nasazení ručně `/cron/import-offers?chain=albert`: 1 459 akcí, na `/kvalita-dat` leták 3592241 310 ze 457 ověřených (68 %, dřív 0), ostatní letáky beze změny. Ověřeno: `version.txt` = `be6a38e`, `/health/*` bez výpadku |
| 2026-12-15 | `c2fafda` | šedesáté sedmé nasazení: titulek stránky produktu s cenou nejvýhodnější akce za kilo, litr nebo kus, kontrola přiřazení zboží v katalogu, cena váženého zboží Billy za kilogram místo za 100 g a balení Tesca dopočítané z ceny za jednotku (R195); `app/`, `lang/cs/app.php` a `database/seeders/data/catalog-products.php`, po nahrání kódu SQL `data-2026-12-15-katalog-prirazeni.sql`, bez nových proměnných v `.env`, `composer.lock` beze změny. Po nasazení ručně `/cron/import-offers` pro `billa` a `tesco`; ostatní obchody přepočítají přiřazení při odpoledním stažení. Ověřeno: `version.txt` = `c2fafda`, `/health/*` bez výpadku, `/akce/parky` od 49,90 Kč/kg, Javořické párky Billy 149 Kč/kg se stejnou cenou v historii, u Billy a Tesca žádné saláty a pomazánky u Tuňáka, Hermelínu a Camembertu |
| 2026-12-15 | `164ce65` | šedesáté osmé nasazení: podezřelé ceny na `/kvalita-dat` a opravy balení, které ukázaly — pivo se sklenicí, multipacky Billy a Globusu, zboží na váhu Globusu a Kauflandu, vyloučená slova 8 produktů katalogu (R196); `app/`, `config/`, `lang/`, `database/` a `public/`, SQL `data-2026-12-15-katalog-podezrele-ceny.sql`, bez nových proměnných v `.env`, `composer.lock` beze změny. Po nasazení ručně stažené všechny obchody (13:26–13:28). Ověřeno: `version.txt` = `164ce65`, `/health/imports` a `/health/tasks` bez výpadku, steak Sirloin 499 Kč/kg, Plzeň 6 × 0,33 l 115,66 Kč/l u Billy, Camembert, Hermelín, Aviváž, Cibule i Brambory začínají správným zbožím |
| 2026-12-15 | `517f9cf` | šedesáté deváté nasazení: druhé kolo oprav podle podezřelých cen (R197) — kusy místo gramů a mililitrů u Billy, dárkové sady a útržky utěrek u Tesca, steaky Kauflandu „za 100 g“ bez ceny za kilogram, vyloučená slova 6 produktů katalogu; `app/`, `database/` a `public/`, SQL `data-2026-12-15-katalog-podezrele-ceny-2.sql`, bez nových proměnných v `.env`, `composer.lock` beze změny. Po nasazení ručně stažené všechny obchody (14:01–14:04). Ověřeno: `version.txt` = `517f9cf`, `/health/imports` a `/health/tasks` bez výpadku, Moravia Herold 160 g (436,88 Kč/kg), Rib Eye a utěrky Kleenex „500 ks“ bez ceny za jednotku, sady Pantene a Gillette 1 ks, stránky 6 produktů bez vyloučeného zboží |
| 2026-12-16 | `1b9a71e` | sedmdesáté nasazení: historie cen produktu napříč obchody (R198) — karta „Vývoj cen“ na stránce produktu se stupnicí, sloupci týdnů a pásky obchodů, text pro roboty a `llms.txt`, přepočet přiřazení skončených akcí v denním úklidu; SQL `migrations-2026-12-15-historie-cen-produktu.sql` před nahráním kódu, po nahrání ručně `/cron/prune-sessions` (09:21); bez nových proměnných v `.env`, `composer.lock` beze změny. Ověřeno: `version.txt` = `1b9a71e`, `/health/imports` a `/health/tasks` OK, historie na stránkách 35 produktů, karta bez chyb v konzoli |
| 2026-12-16 | `8cecb3a` | sedmdesáté první nasazení: opravy karty Vývoj cen po kontrole (R199) — dnešní ceny obchodů, „tento týden“, bez doprodejů v pár prodejnách, karta i pro přihlášené; SQL `data-2026-12-16-katalog-historie-cen.sql`, po nahrání stažené všechny obchody (9:52–10:02) a ručně `/cron/prune-sessions` (10:03); bez nových proměnných v `.env`, `composer.lock` beze změny. Ověřeno: `version.txt` = `8cecb3a`, historie 14 produktů a karta na produkci v pořádku. Při kontrole zjištěno, že Hruška od 16. 12. nemá platné akce (nový název PDF `51_26-v2-web.pdf`) — oprava jde dalším nasazením |
| 2026-12-16 | `eb26dc4` | sedmdesáté druhé nasazení: Hruška najde leták s jakoukoli příponou v názvu PDF (`51_26-v2-web.pdf`, stažení od 16. 12. selhávalo) a další leták hledá po konci aktuálního; jen `app/` a `config/`, bez SQL skriptu a nových proměnných v `.env`, `composer.lock` beze změny. Po nahrání ručně stažená Hruška (10:19). Ověřeno: `version.txt` = `eb26dc4`, `/health/imports` a `/health/tasks` OK, `/akce/hruska` má čtyři stránky akcí platných 16.–28. 12. |
| 2026-12-16 | `487ee75` | sedmdesáté třetí nasazení: `/health/imports` a upozornění adminům hlásí od 8:00 výpadek i u obchodu bez jediné dnes platné akce (R200); vyloučená slova Camembertu a Rumu (SQL `data-2026-12-16-katalog-camembert-rum.sql`); `app/`, `config/`, `lang/` a `database/`, bez nových proměnných v `.env`, `composer.lock` beze změny. Po nahrání stažené všechny obchody (10:37–10:40) a `/cron/prune-sessions`. Ověřeno: `version.txt` = `487ee75`, `/health/imports` a `/health/tasks` bez výpadku, ve výpisu a historii cen Rumu a Camembertu žádné míchané nápoje, svařené víno ani tavený sýr |
| 2026-12-16 | `5fc4d83` | sedmdesáté čtvrté nasazení: historie cen produktu nepočítá skončené akce pod 40 % mediánu akcí stejného zboží v obchodě (R201); jen `app/` a `config/`, bez SQL skriptu a nových proměnných v `.env`, `composer.lock` beze změny. Ověřeno: `version.txt` = `5fc4d83`, `/health/imports` a `/health/tasks` bez výpadku, Rum má nejníž 257 Kč/l místo 159,80 Kč/l, historie Camembertu a piva beze změny |
| 2026-12-16 | `7c44d04` | sedmdesáté páté nasazení: hlídání na e-mail bez hesla a registrace (R202), oprava zastaralé textové části e-mailů (`MailMarkdown`), zásady a podmínky s účinností 2026-12-16; `app/`, `config/`, `database/`, `lang/`, `public/`, `resources/` a `routes/`, SQL `migrations-2026-12-16-hlidani-na-email.sql` před nahráním kódu, bez nových povinných proměnných v `.env`, `composer.lock` beze změny. Ověřeno: `version.txt` = `7c44d04`, `/health/imports` a `/health/tasks` bez výpadku, okno „Hlídat Pivo“ na telefonu bez chyb v konzoli, odeslání s vyplněným skrytým polem formulář odmítl, stránky `/hlidani-emailem/…` `noindex` a v `robots.txt` |
| 2026-12-16 | `867d2be` | sedmdesáté šesté nasazení: vyčerpaný společný limit e-mailů hlídání na e-mail hlásí adminům (R203); jen `app/`, `config/` a `lang/`, bez SQL skriptu a nových proměnných v `.env`, `composer.lock` beze změny. Ověřeno: `version.txt` = `867d2be`, `/health/imports` a `/health/tasks` bez výpadku, veřejné stránky 200, okno „Hlídat Pivo“ bez chyb v konzoli, robota formulář odmítl |
| 2026-12-16 | `da1d4dd` | sedmdesáté sedmé nasazení: Kam na nákup (`/kam-na-nakup`, R204) a bezpečnostní aktualizace knihoven (Laravel 13.47, Symfony 7.4.27, Guzzle 8.8 a další, `composer audit` bez upozornění); celý balíček včetně `vendor/`, bez SQL skriptu a nových proměnných v `.env`. Po nahrání stažené všechny obchody (14:56–14:59) a `/cron/prune-sessions`. Ověřeno: `version.txt` = `da1d4dd`, `/health/imports` a `/health/tasks` bez výpadku, 17 veřejných adres 200, Kam na nákup na počítači i telefonu bez chyb v konzoli (výběr, jeden obchod, výměna výrobku), čistá adresa v sitemapě a `index`, s výběrem `noindex`, přesměrování na přihlášení Google a Seznam |
| 2026-12-16 | `651b0a4` | sedmdesáté osmé nasazení: Kam na nákup neporovnává zboží bez známého balení, role papíru jsou kusy (R205); jen `app/`, po nahrání SQL `data-2026-12-16-role-papiru.sql` a `/cron/prune-sessions`. Ověřeno: `version.txt` = `651b0a4`, `/health/imports` a `/health/tasks` bez výpadku, 12 veřejných adres 200, role doplněné uloženým akcím Alberta, COOP a Kauflandu (Zewa „8x19,3 m“ 7,49 Kč / ks), Kam na nákup na počítači i telefonu bez chyb v konzoli, „Nejlevněji“ u toaletního papíru sedí (4,37 Kč / ks). Nalezeno: v historii kuchyňských utěrek jsou i prachovky a utěrky z mikrovlákna, karta pro nepřihlášené píše 12 obchodů místo 10 |
