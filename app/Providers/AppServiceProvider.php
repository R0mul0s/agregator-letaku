<?php

/**
 * Globální nastavení aplikace.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Account\Social\SeznamProvider;
use App\Domain\Catalog\CategoryPaths;
use App\Domain\Offers\OfferPages;
use App\Domain\Push\PushSender;
use App\Domain\Push\WebPushSender;
use App\Domain\Sources\DnsHostResolver;
use App\Domain\Sources\HostResolver;
use App\Enums\SocialProvider;
use App\Models\User;
use App\Support\MailMarkdown;
use App\Support\RateLimits;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Registrace služeb: odeslání upozornění v telefonu (R66) přes push služby prohlížečů,
     * čisté adresy výpisu akcí (R94) a strom kategorií jednou za požadavek, šablony e-mailů.
     */
    public function register(): void
    {
        $this->app->singleton(PushSender::class, WebPushSender::class);
        // Kontrola adres ke stažení přes DNS (R186) — testy ho podvrhnou (TestCase)
        $this->app->singleton(HostResolver::class, DnsHostResolver::class);
        // Čisté adresy výpisu akcí (R94) — produkty katalogu se načtou jednou za požadavek
        $this->app->scoped(OfferPages::class);
        // Strom kategorií (~1 700 řádků) jednou za požadavek — Všechny akce ho potřebují
        // ve validaci, filtrech i nabídce oddělení (R113)
        $this->app->scoped(CategoryPaths::class);
        // Šablony e-mailů po nasazení vždy v aktuální verzi (PASTI.md bod 75); extend, protože
        // služba Laravelu se registruje až při prvním použití a vlastní registraci by přepsala
        $this->app->extend(Markdown::class, fn (Markdown $markdown, Application $app): Markdown => new MailMarkdown($app->make(ViewFactory::class), [
            'theme' => config()->string('mail.markdown.theme', 'default'),
            'paths' => config()->array('mail.markdown.paths', []),
            'extensions' => config()->array('mail.markdown.extensions', []),
        ]));
    }

    /**
     * Přísnější Eloquent při vývoji a v testech, jednotný zápis čísel v JSON, adresy z APP_URL,
     * oprávnění admina, limity požadavků, síla hesla a ovladač přihlášení přes Seznam.
     */
    public function boot(): void
    {
        // Nejkratší zápis desetinných čísel v JSON (9.2, ne 9.1999…) nezávisle
        // na php.ini hostingu (zkušenost z Počasí, R47 tamtéž)
        ini_set('serialize_precision', '-1');

        // N+1 dotazy, přiřazení mimo $fillable a čtení nenačtených atributů
        // jsou při vývoji chyba, na produkci jen ne
        Model::shouldBeStrict(! $this->app->isProduction());

        // Absolutní adresy (odkazy v e-mailech, canonical, sitemap) vždy z APP_URL (R67), ne
        // z požadavku — s kořenovým .htaccess by jinak nesly /public a hlavičky od klienta
        // by mohly změnit adresu v odkazu na obnovu hesla
        URL::forceRootUrl(config()->string('app.url'));

        // Katalog produktů spravuje jen admin (R29)
        Gate::define('manage-catalog', fn (User $user): bool => $user->is_admin);
        // Zprávy od nás do centra upozornění (R74, etapa 11d) posílá admin
        Gate::define('send-announcements', fn (User $user): bool => $user->is_admin);
        // Přehled uživatelů s poslední aktivitou a nastavením (R84) vidí admin
        Gate::define('view-users', fn (User $user): bool => $user->is_admin);
        // Hlášení chyb v akcích a co uživatelé skrývají u produktů katalogu (R125) vidí admin
        Gate::define('review-reports', fn (User $user): bool => $user->is_admin);
        // Přehled kvality stažených dat — akce a ověřené ceny po letácích (R129) vidí admin
        Gate::define('view-data-quality', fn (User $user): bool => $user->is_admin);

        // Omezení počtu požadavků (R45)
        RateLimits::register();

        // Síla hesla (R53) — Password::default() v registraci, změně a obnově hesla
        Password::defaults(fn (): Password => $this->passwordRule());

        // Přihlášení přes Seznam (R98) — Socialite ho nezná, ovladač je vlastní
        Socialite::extend(SocialProvider::Seznam->value, fn (): AbstractProvider => Socialite::buildProvider(
            SeznamProvider::class,
            config()->array('services.'.SocialProvider::Seznam->value),
        ));
    }

    /**
     * Pravidlo nového hesla: nejmenší délka a (mimo testy) kontrola proti únikům Have I Been
     * Pwned. Když služba neodpoví, Laravel heslo propustí — výpadek nezablokuje registraci.
     */
    private function passwordRule(): Password
    {
        $rule = Password::min(config()->integer('letaky.auth.password.min_length'));

        return config()->boolean('letaky.auth.password.uncompromised') ? $rule->uncompromised() : $rule;
    }
}
