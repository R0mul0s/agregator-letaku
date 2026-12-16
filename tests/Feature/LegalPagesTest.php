<?php

/**
 * Právní stránky, patička a české chybové stránky (R51).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-03
 */

declare(strict_types=1);

use App\Enums\ScrapeStatus;
use App\Http\Responses\ErrorToast;
use App\Models\ScrapeRun;
use App\Models\User;
use App\Support\Legal\LegalDocuments;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;

it('ukáže právní stránku s údaji provozovatele z konfigurace', function (string $route, string $title): void {
    config(['letaky.operator' => [
        'name' => 'Jan Novák',
        'company_id' => '12345678',
        'address' => ['Hlavní 1', '110 00 Praha'],
        'email' => 'info@example.com',
    ]]);

    $this->get(route($route))
        ->assertOk()
        // Veřejná, ale ne ve výsledcích hledání (R121)
        ->assertSee('<meta name="robots" content="noindex, follow">', escape: false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Legal')
            ->where('title', $title)
            ->where('html', fn (string $html): bool => str_contains($html, 'Jan Novák, IČO 12345678, se sídlem Hlavní 1, 110 00 Praha')
                && str_contains($html, 'info@example.com')
                && ! str_contains($html, '{operator}')
                && ! str_contains($html, '<!--')));
})->with([
    'podmínky' => ['legal.terms', 'Podmínky užití'],
    'zásady' => ['legal.privacy', 'Zásady zpracování osobních údajů'],
]);

it('chybějící údaj provozovatele na právní stránce označí k doplnění', function (): void {
    config(['letaky.operator.company_id' => null]);

    $this->get(route('legal.privacy'))
        ->assertInertia(fn (Assert $page) => $page->where('html', fn (string $html): bool => str_contains($html, 'IČO [doplnit]')));
});

it('sdílí patičku s obchody, časem posledního stažení a odkazy, bez adresy provozovatele (R92)', function (): void {
    $this->travelTo('2026-10-06 11:05:00');
    ScrapeRun::factory()->create(['status' => ScrapeStatus::Succeeded, 'finished_at' => '2026-10-06 11:00:00']);
    ScrapeRun::factory()->create(['status' => ScrapeStatus::Failed, 'finished_at' => '2026-10-06 11:04:00']);

    $this->get(route('offers'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('siteFooter.chains.0', ['chain' => 'kaufland', 'url' => '/akce/kaufland'])
            ->has('siteFooter.chains', 10)
            ->where('siteFooter.lastImportAt', '2026-10-06T11:00:00+00:00')
            ->where('siteFooter.contactUrl', '/kontakt')
            ->missing('siteFooter.addressLines')
            ->missing('siteFooter.email')
            ->where('siteFooter.termsUrl', '/podminky')
            ->where('siteFooter.privacyUrl', '/ochrana-udaju'));
});

it('právní stránky nejsou v sitemap — jsou noindex (R121)', function (): void {
    $this->get(route('sitemap'))
        ->assertDontSee('<loc>'.route('legal.terms').'</loc>', false)
        ->assertDontSee('<loc>'.route('legal.privacy').'</loc>', false);
});

it('neexistující stránku ukáže česky', function (): void {
    $this->get('/tahle-stranka-neni')
        ->assertNotFound()
        ->assertSee(__('app.errors.404.title'))
        ->assertSee(__('app.errors.home'));
});

it('vypršelou relaci a limit požadavků u Inertie vrátí zpět s toastem, ostatní chyby nechá', function (): void {
    $inertia = Request::create('/ucet', 'PUT', server: ['HTTP_X_INERTIA' => 'true']);

    $expired = ErrorToast::respond(response('', 419), $inertia);
    expect($expired->getStatusCode())->toBe(302)
        ->and(session('status'))->toBe('session-expired');

    expect(ErrorToast::respond(response('', 429), $inertia)->getStatusCode())->toBe(302)
        ->and(session('status'))->toBe('too-many-requests');
    expect(ErrorToast::respond(response('', 404), $inertia)->getStatusCode())->toBe(404);
    expect(ErrorToast::respond(response('', 419), Request::create('/ucet', 'PUT'))->getStatusCode())->toBe(419);
});

it('sdílí nastavení souhlasu s cookies; ID Google Analytics a Clarity jen na produkci (R52, R103)', function (): void {
    config([
        'letaky.cookie_consent.google_measurement_id' => 'G-TEST123',
        'letaky.cookie_consent.clarity_project_id' => 'clarity123',
    ]);

    $this->get(route('offers'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('cookieConsent.measurementId', null)
            ->where('cookieConsent.clarityProjectId', null)
            ->where('cookieConsent.version', config('letaky.cookie_consent.version'))
            // Odkaz z cookie lišty vede rovnou na kapitolu o cookies (R69)
            ->where('cookieConsent.privacyUrl', '/ochrana-udaju#'.LegalDocuments::COOKIES_SECTION)
            ->where('cookieConsent.redactedPaths', ['/nove-heslo', '/overeni-emailu', '/odhlaseni', '/seznam/s', '/hlidani-emailem']));

    $this->app['env'] = 'production';
    $this->get(route('offers'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('cookieConsent.measurementId', 'G-TEST123')
            ->where('cookieConsent.clarityProjectId', 'clarity123')
            ->where('cookieConsent.measure', true));

    // Admina se neměří (R157), běžného přihlášeného ano
    $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('offers'))
        ->assertInertia(fn (Assert $page) => $page->where('cookieConsent.measure', false));
    $this->actingAs(User::factory()->create())->get(route('offers'))
        ->assertInertia(fn (Assert $page) => $page->where('cookieConsent.measure', true));
});

it('z kapitol dokumentu sestaví obsah a nadpisům dá id pro odkazy', function (): void {
    $this->get(route('legal.privacy'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sections.0', ['id' => '1-kdo-vase-udaje-zpracovava', 'title' => '1. Kdo vaše údaje zpracovává'])
            // Cíl odkazu z cookie lišty (R69) — přejmenování nadpisu by ho rozbilo
            ->where('sections.4.id', LegalDocuments::COOKIES_SECTION)
            ->where('html', fn (string $html): bool => str_contains($html, '<h2 id="1-kdo-vase-udaje-zpracovava">1. Kdo vaše údaje zpracovává</h2>')));
});
