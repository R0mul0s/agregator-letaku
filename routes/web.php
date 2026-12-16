<?php

/**
 * Webové routy aplikace. Přihlášení, registraci a obnovu hesla registruje Fortify (R12).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

use App\Domain\Offers\IsoWeek;
use App\Domain\Offers\OfferFeed;
use App\Domain\Offers\OfferPages;
use App\Domain\Offers\WeeklyDeals;
use App\Enums\Chain;
use App\Enums\SocialProvider;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CrawlerFilesController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\DataQualityController;
use App\Http\Controllers\EmailWatchAccountController;
use App\Http\Controllers\EmailWatchController;
use App\Http\Controllers\EmailWatchManageController;
use App\Http\Controllers\HealthImportsController;
use App\Http\Controllers\HealthTasksController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegacyAuthRedirectController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfferFeedController;
use App\Http\Controllers\OfferPriceHistoryController;
use App\Http\Controllers\OfferReportController;
use App\Http\Controllers\OffersController;
use App\Http\Controllers\OfferStoreOptionsController;
use App\Http\Controllers\OfferStoresController;
use App\Http\Controllers\OfferSuggestionsController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ServiceWorkerController;
use App\Http\Controllers\SharedShoppingListController;
use App\Http\Controllers\ShoppingListController;
use App\Http\Controllers\ShoppingPreferencesController;
use App\Http\Controllers\ShoppingTripController;
use App\Http\Controllers\SocialLoginController;
use App\Http\Controllers\SocialRegistrationController;
use App\Http\Controllers\UnsubscribeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WatchDemoController;
use App\Http\Controllers\WatchItemController;
use App\Http\Controllers\WatchItemExclusionController;
use App\Http\Controllers\WatchSuggestionController;
use App\Http\Controllers\WeeklyDealsController;
use App\Http\Middleware\ReadOnlySession;
use App\Support\RateLimits;
use App\Support\Seo\IndexNow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

// Cron WebAdminu umí jen zavolat URL (R20, R38) — chráněné tokenem, bez něj 404;
// limit požadavků brání zkoušení tokenu (R45). Relaci nezapisuje — každé volání by jinak
// založilo řádek v sessions (R113)
Route::middleware(['throttle:'.RateLimits::CRON, ReadOnlySession::class])->group(function (): void {
    Route::get('/cron/import-offers', [CronController::class, 'importOffers'])->name('cron.import-offers');
    Route::get('/cron/import-stores', [CronController::class, 'importStores'])->name('cron.import-stores');
    Route::get('/cron/import-categories', [CronController::class, 'importCategories'])->name('cron.import-categories');
    Route::get('/cron/send-digests', [CronController::class, 'sendDigests'])->name('cron.send-digests');
    Route::get('/cron/prune-sessions', [CronController::class, 'pruneSessions'])->name('cron.prune-sessions');
});

Route::middleware('throttle:'.RateLimits::PUBLIC)->group(function (): void {
    // Soubory pro roboty (R45) — z rout kvůli doméně z APP_URL a zákazu indexace mimo produkci
    Route::get('/robots.txt', [CrawlerFilesController::class, 'robots'])->name('robots');
    Route::get('/sitemap.xml', [CrawlerFilesController::class, 'sitemap'])->name('sitemap');
    Route::get('/llms.txt', [CrawlerFilesController::class, 'llms'])->name('llms');
    // Kontakt pro hlášení bezpečnostních chyb (RFC 9116, R68)
    Route::get('/.well-known/security.txt', [CrawlerFilesController::class, 'securityTxt'])->name('security-txt');
    // Klíč IndexNow (R105) — vyhledávač si podle něj ověří, že ohlášení stránek posílá web sám
    Route::get('/{key}.txt', [CrawlerFilesController::class, 'indexNowKey'])
        ->where('key', IndexNow::KEY_PATTERN)
        ->name('indexnow-key');

    // Manifest pro přidání na plochu telefonu (R55)
    Route::get('/manifest.webmanifest', ManifestController::class)->name('manifest');
    // Service worker a stránka bez připojení (R66) — service worker musí být v kořeni webu,
    // aby obsloužil celou aplikaci; seznam souborů k uložení skládá server z buildu
    Route::get('/sw.js', [ServiceWorkerController::class, 'script'])->name('service-worker');
    Route::get('/offline', [ServiceWorkerController::class, 'offline'])->name('offline');

    // Monitoring stahování a ostatních úloh cronu (UptimeRobot, R115) — veřejné, jen stav
    Route::get('/health/imports', HealthImportsController::class)->name('health.imports');
    Route::get('/health/tasks', HealthTasksController::class)->name('health.tasks');

    // Veřejné (R44): úvodní stránka pro nepřihlášené (přihlášený tu má Moje slevy) a Všechny akce
    Route::get('/', HomeController::class)->name('home');
    Route::get('/akce', OffersController::class)->name('offers');
    // Čisté adresy pro vyhledávače (R94): obchod /akce/lidl, produkt katalogu /akce/pivo (OfferPages).
    // Našeptávač /akce/naseptavac a prodejny /akce/prodejny jsou registrované až níž — tady se z části adresy vylučují
    Route::get('/akce/{slug}', OffersController::class)
        ->where('slug', '(?!naseptavac$|prodejny$)[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name(OfferPages::PAGE_ROUTE);
    // Odběr akcí obchodu nebo produktu přes RSS (R149) — čtečky se ptají často a bez cookies,
    // relace by každým dotazem založila řádek v sessions
    Route::get('/akce/{slug}/'.OfferFeed::PATH_SUFFIX, OfferFeedController::class)
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->middleware(ReadOnlySession::class)
        ->name(OfferFeed::ROUTE);
    // Stránka prodejny pro vyhledávače (R172): /akce/kaufland/trutnov — obchod a jedna prodejna;
    // „rss“ je kanál obchodu výš. Jen název obchodu — /akce/{id akce}/prodejny a /historie jsou níž
    Route::get('/akce/{slug}/{store}', OffersController::class)
        ->whereIn('slug', array_map(fn (Chain $chain): string => $chain->value, Chain::cases()))
        ->where('store', '(?!'.implode('$|', OfferPages::RESERVED_STORE_SLUGS).'$)[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name(OfferPages::STORE_ROUTE);

    // Kam na nákup (R204): výběr položek je v adrese, veřejné i bez přihlášení
    Route::get('/kam-na-nakup', [ShoppingTripController::class, 'show'])->name(ShoppingTripController::ROUTE);

    // Nejlepší slevy týdne s archivem po týdnech (R128): /tyden přesměruje na aktuální týden
    Route::get('/tyden', [WeeklyDealsController::class, 'current'])->name(WeeklyDeals::INDEX_ROUTE);
    Route::get('/tyden/{'.WeeklyDeals::WEEK_PARAMETER.'}', [WeeklyDealsController::class, 'show'])
        ->where(WeeklyDeals::WEEK_PARAMETER, IsoWeek::ROUTE_PATTERN)
        ->name(WeeklyDeals::ROUTE);

    // Nákupní seznam sdílený odkazem (R130) — partner bez účtu ho vidí a odškrtává
    Route::get('/seznam/s/{token}', [SharedShoppingListController::class, 'show'])
        ->where('token', SharedShoppingListController::TOKEN_PATTERN)
        ->name('shopping-list.shared');
    Route::patch('/seznam/s/{token}/{item}', [SharedShoppingListController::class, 'update'])
        ->where('token', SharedShoppingListController::TOKEN_PATTERN)
        ->whereNumber('item')
        ->name('shopping-list.shared.update');

    // Právní stránky (R51)
    Route::get('/podminky', [LegalController::class, 'terms'])->name('legal.terms');
    Route::get('/ochrana-udaju', [LegalController::class, 'privacy'])->name('legal.privacy');
    // Kontakt na provozovatele (R72)
    Route::get('/kontakt', ContactController::class)->name('contact');

    // Staré anglické adresy Fortify (do R73) — záložky, vyhledávače a odkazy na obnovu hesla
    // z odeslaných e-mailů. Odkaz na ověření e-mailu přesměrovat nejde (podpis kryje i cestu),
    // platí ale jen hodinu a jde poslat znovu.
    foreach ([
        '/login' => 'login',
        '/register' => 'register',
        '/forgot-password' => 'password.request',
        '/reset-password/{token}' => 'password.reset',
        '/email/verify' => 'verification.notice',
    ] as $legacyPath => $target) {
        Route::get($legacyPath, LegacyAuthRedirectController::class)->defaults(LegacyAuthRedirectController::TARGET, $target);
    }

    // Odhlášení z e-mailů bez přihlášení (R51) — podepsaný odkaz; POST i od poštovního klienta (bez CSRF, bootstrap/app.php)
    // Smazaný účet (zrušené hlídání na e-mail, R202) ukáže potvrzení místo 404
    $cancelled = fn (): RedirectResponse => to_route('email-watch.cancelled');
    Route::middleware('signed')->group(function () use ($cancelled): void {
        Route::get('/odhlaseni/{user}/{list}', [UnsubscribeController::class, 'show'])->missing($cancelled)->name('unsubscribe');
        Route::post('/odhlaseni/{user}/{list}', [UnsubscribeController::class, 'store'])->missing($cancelled)->name('unsubscribe.store');
    });

    // Hlídání na e-mail bez hesla (R202): žádost, potvrzení odkazem z e-mailu, správa a zrušení
    // podepsaným odkazem a dokončení účtu. Potvrzení i dokončení kontrolují platnost odkazu samy
    Route::post('/hlidani-emailem', [EmailWatchController::class, 'store'])->middleware('guest')->name('email-watch.request');
    Route::get('/hlidani-emailem/potvrzeni', [EmailWatchController::class, 'show'])->name('email-watch.confirm');
    Route::post('/hlidani-emailem/potvrzeni', [EmailWatchController::class, 'confirm'])->name('email-watch.confirm.store');
    Route::get('/hlidani-emailem/zruseno', [EmailWatchController::class, 'cancelled'])->name('email-watch.cancelled');
    Route::middleware('signed')->group(function () use ($cancelled): void {
        Route::get('/hlidani-emailem/sprava/{user}', [EmailWatchManageController::class, 'show'])->missing($cancelled)->name('email-watch.manage');
        Route::put('/hlidani-emailem/sprava/{user}', [EmailWatchManageController::class, 'update'])->missing($cancelled)->name('email-watch.manage.update');
        Route::delete('/hlidani-emailem/sprava/{user}', [EmailWatchManageController::class, 'destroy'])->missing($cancelled)->name('email-watch.manage.destroy');
        Route::delete('/hlidani-emailem/sprava/{user}/polozky/{watchItem}', [EmailWatchManageController::class, 'destroyItem'])->missing($cancelled)->name('email-watch.items.destroy');
        Route::post('/hlidani-emailem/sprava/{user}/ucet', [EmailWatchManageController::class, 'sendAccountLink'])->missing($cancelled)->name('email-watch.account-link');
    });
    Route::middleware('guest')->group(function () use ($cancelled): void {
        Route::get('/hlidani-emailem/ucet/{user}', [EmailWatchAccountController::class, 'show'])->missing($cancelled)->name('email-watch.account');
        Route::post('/hlidani-emailem/ucet/{user}', [EmailWatchAccountController::class, 'store'])->missing($cancelled)->name('email-watch.account.store');
    });
});

// Přihlášení přes Google a Facebook (R96). Odchod k poskytovateli a dokončení registrace jen
// pro nepřihlášené; návrat má jednu adresu pro přihlášení, propojení i potvrzení (zapsanou
// u poskytovatele), záměr nese relace
Route::middleware('throttle:'.RateLimits::PUBLIC)->group(function (): void {
    $providers = array_column(SocialProvider::cases(), 'value');

    Route::middleware('guest')->group(function () use ($providers): void {
        Route::get('/prihlaseni/{provider}', [SocialLoginController::class, 'redirect'])->whereIn('provider', $providers)->name('social.redirect');
        Route::get('/registrace/dokonceni', [SocialRegistrationController::class, 'show'])->name('social.register');
        Route::post('/registrace/dokonceni', [SocialRegistrationController::class, 'store'])->name('social.register.store');
    });
    Route::get('/prihlaseni/{provider}/navrat', [SocialLoginController::class, 'callback'])->whereIn('provider', $providers)->name('social.callback');

    Route::middleware('auth')->group(function () use ($providers): void {
        Route::get('/ucet/propojit/{provider}', [SocialLoginController::class, 'link'])->whereIn('provider', $providers)->name('social.link');
        Route::get('/ucet/potvrdit/{provider}', [SocialLoginController::class, 'confirm'])->whereIn('provider', $providers)->name('social.confirm');
        Route::delete('/ucet/propojeni/{provider}', [SocialLoginController::class, 'unlink'])->whereIn('provider', $providers)->name('social.unlink');
    });
});

Route::get('/akce/naseptavac', OfferSuggestionsController::class)
    // Relace jen pro čtení — dotaz při psaní nesmí přepsat zprávu souběžného uložení (R71)
    ->middleware(['throttle:'.RateLimits::SUGGESTIONS, ReadOnlySession::class])
    ->name('offers.suggestions');

// Prodejny k výběru v okně Filtry (R164) — až po otevření okna, COOP jich má ~1 450 (R169)
Route::get('/akce/prodejny', OfferStoreOptionsController::class)
    ->middleware(['throttle:'.RateLimits::SUGGESTIONS, ReadOnlySession::class])
    ->name('offers.store-options');

// Prodejny akce pro okno „Kde akce platí“ (R49) — až po otevření okna, ne s každou akcí (R106)
Route::get('/akce/{offer}/prodejny', OfferStoresController::class)
    ->whereNumber('offer')
    ->middleware(['throttle:'.RateLimits::SUGGESTIONS, ReadOnlySession::class])
    ->name('offers.stores');

// Historie cen položky pro graf v okně s detailem akce (R163) — až po otevření okna
Route::get('/akce/{offer}/historie', OfferPriceHistoryController::class)
    ->whereNumber('offer')
    ->middleware(['throttle:'.RateLimits::SUGGESTIONS, ReadOnlySession::class])
    ->name('offers.price-history');

// Živá ukázka hlídání na úvodní stránce (R90) — dotaz po každé změně výběru, limit jako našeptávač
Route::get('/ukazka-hlidani', WatchDemoController::class)
    ->middleware(['throttle:'.RateLimits::SUGGESTIONS, ReadOnlySession::class])
    ->name('watch-demo');

Route::middleware('auth')->group(function (): void {
    Route::get('/hlidam', [WatchItemController::class, 'index'])->name('watch-items.index');
    Route::post('/hlidam', [WatchItemController::class, 'store'])->name('watch-items.store');
    // Náhled vlastních slov při psaní (R71) — dotaz při každé pauze v psaní, limit jako našeptávač,
    // relace jen pro čtení (souběžné „Přidat“ by jinak přišlo o toast)
    Route::get('/hlidam/nahled', [WatchItemController::class, 'preview'])
        ->middleware(['throttle:'.RateLimits::SUGGESTIONS, ReadOnlySession::class])
        ->name('watch-items.preview');
    // Návrh, co hlídat, z nákupního seznamu (R148) — „Ne, díky“; registrovaný před /hlidam/{watchItem}
    Route::delete('/hlidam/navrhy/{suggestion}', [WatchSuggestionController::class, 'destroy'])->whereNumber('suggestion')->name('watch-suggestions.destroy');
    Route::put('/hlidam/{watchItem}', [WatchItemController::class, 'update'])->name('watch-items.update');
    Route::delete('/hlidam/{watchItem}', [WatchItemController::class, 'destroy'])->name('watch-items.destroy');
    // „Tohle ne“ (R125): skrýt akci u položky, vyloučit slovo z názvu akce, a obojí vrátit
    Route::post('/hlidam/{watchItem}/skryte-akce', [WatchItemExclusionController::class, 'hideOffer'])->name('watch-items.hidden-offers.store');
    Route::delete('/hlidam/{watchItem}/skryte-akce/{offer}', [WatchItemExclusionController::class, 'restoreOffer'])
        ->whereNumber('offer')
        ->name('watch-items.hidden-offers.destroy');
    Route::post('/hlidam/{watchItem}/vyloucena-slova', [WatchItemExclusionController::class, 'excludeWord'])->name('watch-items.excluded-words.store');
    Route::delete('/hlidam/{watchItem}/vyloucena-slova/{word}', [WatchItemExclusionController::class, 'restoreWord'])->name('watch-items.excluded-words.destroy');

    // Hlášení chyby v akci z karty (R125)
    Route::post('/nahlasit-chybu', [OfferReportController::class, 'store'])->name('offer-reports.store');

    // Nákupní seznam (R61): přidat / odebrat z karty akce, odškrtnout v obchodě, uklidit po nákupu
    Route::get('/seznam', [ShoppingListController::class, 'index'])->name('shopping-list.index');
    Route::post('/seznam', [ShoppingListController::class, 'toggle'])->name('shopping-list.toggle');
    // Odškrtnutí udělaná bez připojení najednou, až je zase signál (R66)
    Route::patch('/seznam', [ShoppingListController::class, 'sync'])->name('shopping-list.sync');
    Route::delete('/seznam/odskrtnute', [ShoppingListController::class, 'clearChecked'])->name('shopping-list.clear-checked');
    // Úklid skončených akcí, vlastní položka bez akce a nový odkaz ke sdílení (R130)
    Route::delete('/seznam/skoncene', [ShoppingListController::class, 'clearExpired'])->name('shopping-list.clear-expired');
    Route::post('/seznam/vlastni', [ShoppingListController::class, 'storeCustom'])->name('shopping-list.custom');
    // Nákup z „Kam na nákup“ (R204) do seznamu
    Route::post('/kam-na-nakup/seznam', [ShoppingTripController::class, 'save'])->name('shopping-trip.save');
    Route::post('/seznam/sdileni', [ShoppingListController::class, 'renewShare'])->name('shopping-list.share.renew');
    Route::patch('/seznam/{item}', [ShoppingListController::class, 'update'])->whereNumber('item')->name('shopping-list.update');
    Route::delete('/seznam/{item}', [ShoppingListController::class, 'destroy'])->whereNumber('item')->name('shopping-list.destroy');
    // Množství položky (R133)
    Route::patch('/seznam/{item}/mnozstvi', [ShoppingListController::class, 'quantity'])->whereNumber('item')->name('shopping-list.quantity');

    // Centrum upozornění (R74): záznamy, detail (cíl upozornění v telefonu), přečtení po zobrazení
    Route::get('/upozorneni', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/upozorneni/precteno', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('/upozorneni/{notification}', [NotificationController::class, 'show'])->whereUuid('notification')->name('notifications.show');

    // Průvodce prvním nastavením (R153): krok v adrese, volby se ukládají hned po klepnutí
    Route::get('/vitejte', [OnboardingController::class, 'show'])->name('onboarding');
    Route::post('/vitejte/polozky', [OnboardingController::class, 'storeItem'])->name('onboarding.items.store');
    Route::delete('/vitejte/polozky/{watchItem}', [OnboardingController::class, 'destroyItem'])->name('onboarding.items.destroy');
    Route::put('/vitejte/obchody', [OnboardingController::class, 'updateChains'])->name('onboarding.chains');
    Route::put('/vitejte/karty', [OnboardingController::class, 'updateCards'])->name('onboarding.cards');
    Route::post('/vitejte/hotovo', [OnboardingController::class, 'finish'])->name('onboarding.finish');

    Route::get('/obchody', [ShoppingPreferencesController::class, 'show'])->name('preferences');
    Route::put('/obchody', [ShoppingPreferencesController::class, 'update'])->name('preferences.update');

    Route::get('/ucet', [AccountController::class, 'show'])->name('account');
    Route::delete('/ucet', [AccountController::class, 'destroy'])->name('account.destroy');
    Route::put('/ucet/souhrn', [AccountController::class, 'updateDigest'])->name('account.digest');
    Route::put('/ucet/novinky', [AccountController::class, 'updateMarketing'])->name('account.marketing');
    Route::put('/ucet/moje-slevy', [AccountController::class, 'updateOffersPreferences'])->name('account.offers-preferences');
    Route::delete('/ucet/zarizeni', [AccountController::class, 'logoutOtherDevices'])->name('account.devices.logout');
    // Upozornění v telefonu (R66): zapnout / vypnout na tomto zařízení, zkušební upozornění
    Route::post('/ucet/upozorneni', [PushSubscriptionController::class, 'store'])->name('account.push.store');
    Route::delete('/ucet/upozorneni', [PushSubscriptionController::class, 'destroy'])->name('account.push.destroy');
    Route::post('/ucet/upozorneni/zkouska', [PushSubscriptionController::class, 'test'])->name('account.push.test');
    Route::get('/ucet/obrazek', [AvatarController::class, 'show'])->name('account.avatar');
    Route::post('/ucet/obrazek', [AvatarController::class, 'update'])->name('account.avatar.update');
    Route::delete('/ucet/obrazek', [AvatarController::class, 'destroy'])->name('account.avatar.destroy');

    // Zprávy od nás do centra upozornění posílá admin (R74, etapa 11d)
    Route::middleware('can:send-announcements')->group(function (): void {
        Route::get('/zpravy', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/zpravy', [AnnouncementController::class, 'store'])->name('announcements.store');
    });

    // Přehled uživatelů s poslední aktivitou a nastavením vidí admin (R84)
    Route::middleware('can:view-users')->group(function (): void {
        Route::get('/uzivatele', [UserController::class, 'index'])->name('users.index');
        Route::get('/uzivatele/{user}/obrazek', [UserController::class, 'avatar'])->name('users.avatar');
    });

    // Hlášení chyb v akcích a co uživatelé skrývají u produktů katalogu vidí admin (R125)
    Route::middleware('can:review-reports')->group(function (): void {
        Route::get('/hlaseni', [OfferReportController::class, 'index'])->name('reports.index');
        Route::patch('/hlaseni/{offer}', [OfferReportController::class, 'resolve'])->whereNumber('offer')->name('reports.resolve');
    });

    // Přehled kvality stažených dat vidí admin (R129)
    Route::get('/kvalita-dat', DataQualityController::class)->middleware('can:view-data-quality')->name('data-quality');

    // Katalog produktů spravuje admin (R29)
    Route::middleware('can:manage-catalog')->prefix('katalog')->name('catalog.')->group(function (): void {
        Route::get('/', [CatalogController::class, 'index'])->name('index');
        Route::post('/', [CatalogController::class, 'store'])->name('store');
        // Hledání bez výsledků (R171) — před /{product}, jinak by adresu vzal produkt
        Route::delete('/hledani-bez-vysledku', [CatalogController::class, 'dismissSearchMiss'])->name('search-misses.dismiss');
        Route::get('/{product}', [CatalogController::class, 'show'])->name('show');
        Route::put('/{product}', [CatalogController::class, 'update'])->name('update');
        Route::delete('/{product}', [CatalogController::class, 'destroy'])->name('destroy');
        Route::post('/{product}/nabidky/{offer}', [CatalogController::class, 'includeOffer'])->name('offers.include');
        Route::delete('/{product}/nabidky/{offer}', [CatalogController::class, 'excludeOffer'])->name('offers.exclude');
        Route::delete('/{product}/vyrazene/{offer}', [CatalogController::class, 'restoreOffer'])->name('offers.restore');
    });
});
