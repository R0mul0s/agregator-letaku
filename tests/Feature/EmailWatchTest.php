<?php

/**
 * Hlídání na e-mail bez hesla (R202): žádost s potvrzovacím odkazem, potvrzení pro novou adresu,
 * účet jen na e-mail i plný účet, správa a zrušení podepsaným odkazem, dokončení účtu a souhrn.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

use App\Domain\Account\MailingSubscriptions;
use App\Domain\Account\RegistrationGuard;
use App\Domain\Digest\Actions\SendDigests;
use App\Domain\EmailWatch\EmailWatchToken;
use App\Domain\EmailWatch\EmailWatchUrls;
use App\Domain\Notifications\Actions\RecordNewOffers;
use App\Domain\Notifications\Actions\SendAnnouncement;
use App\Enums\AnnouncementCategory;
use App\Enums\Chain;
use App\Enums\DigestFrequency;
use App\Enums\LoyaltyProgram;
use App\Enums\MailingList;
use App\Enums\MatchStatus;
use App\Enums\NotificationKind;
use App\Enums\ScrapeStatus;
use App\Http\Controllers\EmailWatchAccountController;
use App\Http\Controllers\EmailWatchController;
use App\Http\Controllers\EmailWatchManageController;
use App\Http\Requests\UsersIndexRequest;
use App\Mail\DigestMail;
use App\Mail\EmailAccountLinkMail;
use App\Mail\EmailWatchConfirmMail;
use App\Models\Offer;
use App\Models\OfferProduct;
use App\Models\Product;
use App\Models\ScrapeRun;
use App\Models\User;
use App\Models\WatchItem;
use App\Support\AnalyticsEvents;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/** Adresa, která si nechává hlídat akce. */
const WATCHER_EMAIL = 'lovec@example.com';

beforeEach(function (): void {
    Mail::fake();
    $this->travelTo('2026-12-16 10:00:00');
    $this->beer = Product::factory()->create(['name' => 'Pivo', 'keywords' => 'pivo']);
    $this->butter = Product::factory()->create(['name' => 'Máslo', 'keywords' => 'máslo']);
});

/**
 * Údaje okna hlídání na e-mail jako od člověka (token načtení formuláře před chvílí).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function emailWatchInput(Product $product, array $overrides = []): array
{
    return [
        'email' => WATCHER_EMAIL,
        'product_id' => $product->id,
        'frequency' => 'weekly',
        RegistrationGuard::TOKEN_FIELD => app(RegistrationGuard::class)->token(CarbonImmutable::now()->subMinute()),
        RegistrationGuard::TRAP_FIELD => '',
        ...$overrides,
    ];
}

/**
 * Adresa potvrzení z e-mailu.
 */
function confirmUrl(Product $product, DigestFrequency $frequency = DigestFrequency::Weekly, string $email = WATCHER_EMAIL): string
{
    return app(EmailWatchUrls::class)->confirm(new EmailWatchToken($email, $product->id, $frequency));
}

/**
 * Účet jen na e-mail, jak ho založí potvrzení.
 */
function emailOnlyUser(Product $product): User
{
    test()->post(confirmUrl($product));
    // Relace si potvrzenou adresu pamatuje — test začíná jako v jiném prohlížeči
    test()->flushSession();

    return User::query()->where('email', WATCHER_EMAIL)->firstOrFail();
}

describe('žádost', function (): void {
    it('pošle odkaz k potvrzení a o adrese nic neuloží', function (): void {
        $this->from(route('offers'))
            ->post(route('email-watch.request'), emailWatchInput($this->beer, ['email' => ' Lovec@Example.com ']))
            ->assertRedirect(route('offers'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas(AnalyticsEvents::SESSION_KEY, [['name' => 'email_watch_request', 'params' => ['frequency' => 'weekly']]]);

        Mail::assertSent(EmailWatchConfirmMail::class, function (EmailWatchConfirmMail $mail): bool {
            $mail->assertHasSubject('Potvrďte hlídání: Pivo');
            $mail->assertSeeInHtml('jednou týdně');
            $mail->assertSeeInHtml('Odkaz platí 48 hodin.');

            return $mail->hasTo(WATCHER_EMAIL);
        });
        expect(User::query()->count())->toBe(0);
    });

    it('odpoví stejně, i když adresa účet má', function (): void {
        User::factory()->create(['email' => WATCHER_EMAIL]);

        $this->from(route('offers'))->post(route('email-watch.request'), emailWatchInput($this->beer))
            ->assertRedirect(route('offers'))
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('status');
        Mail::assertSent(EmailWatchConfirmMail::class, 1);
    });

    it('robota, neznámý produkt a nenabízenou četnost odmítne', function (): void {
        $this->post(route('email-watch.request'), emailWatchInput($this->beer, [RegistrationGuard::TRAP_FIELD => 'https://spam.example']))
            ->assertSessionHasErrors(RegistrationGuard::TOKEN_FIELD);
        $this->post(route('email-watch.request'), emailWatchInput($this->beer, ['product_id' => 999999, 'frequency' => 'instant', 'email' => 'neni-email']))
            ->assertSessionHasErrors(['product_id', 'frequency', 'email']);

        Mail::assertNothingSent();
    });

    it('na jednu adresu pošle jen pár e-mailů za den, jiné adresy to neomezí', function (): void {
        config(['letaky.email_watch.emails_per_address_per_day' => 2]);
        foreach (range(1, 2) as $attempt) {
            $this->post(route('email-watch.request'), emailWatchInput($this->beer))->assertSessionHasNoErrors();
        }

        $this->post(route('email-watch.request'), emailWatchInput($this->beer))->assertSessionHasErrors(['email' => __('app.ui.email_watch.errors.address_limit')]);
        $this->post(route('email-watch.request'), emailWatchInput($this->beer, ['email' => 'jiny@example.com']))->assertSessionHasNoErrors();
        $this->travel(25)->hours();
        $this->post(route('email-watch.request'), emailWatchInput($this->beer))->assertSessionHasNoErrors();
        Mail::assertSent(EmailWatchConfirmMail::class, 4);
    });

    it('všem dohromady pošle jen omezený počet za hodinu', function (): void {
        config(['letaky.email_watch.emails_per_hour_total' => 1]);
        $this->post(route('email-watch.request'), emailWatchInput($this->beer));

        $this->post(route('email-watch.request'), emailWatchInput($this->beer, ['email' => 'jiny@example.com']))
            ->assertSessionHasErrors(['email' => __('app.ui.email_watch.errors.total_limit')]);
    });

    it('vyčerpaný společný limit ohlásí adminům, trvající jednou za pár hodin (R203)', function (): void {
        config(['letaky.email_watch.emails_per_hour_total' => 1, 'letaky.email_watch.limit_alert_repeat_hours' => 6]);
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        $send = function (string ...$emails): void {
            foreach ($emails as $email) {
                $this->post(route('email-watch.request'), emailWatchInput($this->beer, ['email' => $email]));
            }
        };

        // Poslední e-mail v limitu ještě odejde, ozve se až první odmítnutý
        $send('prvni@example.com');
        expect($admin->notifications()->count())->toBe(0);

        $send('druhy@example.com', 'treti@example.com');
        expect($admin->notifications()->pluck('type')->all())->toBe([NotificationKind::SystemAlert->value])
            ->and($admin->notifications()->sole()->data['title'])->toBe(__('app.notifications.email_watch_limit.title'))
            ->and($admin->notifications()->sole()->data['body'])->toStartWith('Během hodiny odešlo 1 e-mailů')
            ->and($user->notifications()->count())->toBe(0);

        $this->travel(7)->hours();
        $send('ctvrty@example.com', 'paty@example.com');
        expect($admin->notifications()->count())->toBe(2);
    });

    it('limit jednoho návštěvníka ani adresy adminům nehlásí (R203)', function (): void {
        config(['letaky.rate_limits.emails_per_hour' => 2, 'letaky.email_watch.emails_per_address_per_day' => 1]);
        $admin = User::factory()->create(['is_admin' => true]);

        foreach (['lovec@example.com', 'lovec@example.com', 'jiny@example.com', 'dalsi@example.com'] as $email) {
            $this->post(route('email-watch.request'), emailWatchInput($this->beer, ['email' => $email]));
        }

        Mail::assertSent(EmailWatchConfirmMail::class, 2);
        expect($admin->notifications()->count())->toBe(0);
    });

    it('jednomu návštěvníkovi odešle jen pár e-mailů za hodinu, přidávání bez e-mailu nezdržuje', function (): void {
        config(['letaky.rate_limits.emails_per_hour' => 1]);
        $this->post(route('email-watch.request'), emailWatchInput($this->beer))->assertSessionHasNoErrors();
        $this->post(route('email-watch.request'), emailWatchInput($this->beer, ['email' => 'jiny@example.com']))
            ->assertSessionHasErrors(['email' => __('app.ui.email_watch.errors.client_limit')]);

        $this->post(confirmUrl($this->beer));
        $this->post(route('email-watch.request'), emailWatchInput($this->butter))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', EmailWatchController::STATUS_ADDED);
    });

    it('vypnuté hlídání na e-mail formulář nenabídne a žádost nepřijme', function (): void {
        $this->get(route('offers'))->assertInertia(fn (Assert $page) => $page
            ->where('watchUrls.emailWatch.submitUrl', '/hlidani-emailem')
            ->where('watchUrls.emailWatch.frequency', 'weekly')
            ->where('watchUrls.emailWatch.email', '')
            ->has('watchUrls.emailWatch.frequencies', 2));

        config(['letaky.email_watch.enabled' => false]);
        $this->get(route('offers'))->assertInertia(fn (Assert $page) => $page->where('watchUrls.emailWatch', null));
        $this->post(route('email-watch.request'), emailWatchInput($this->beer))->assertNotFound();
    });

    it('přihlášenému okno nenabídne', function (): void {
        $this->actingAs(User::factory()->create())->get(route('offers'))
            ->assertInertia(fn (Assert $page) => $page->where('watchUrls.emailWatch', null));
    });
});

describe('potvrzení', function (): void {
    it('otevření odkazu jen ukáže, co se začne hlídat (odkazy otevírají i skenery)', function (): void {
        $this->get(confirmUrl($this->beer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('EmailWatchConfirm')
                ->where('watch', ['email' => WATCHER_EMAIL, 'productName' => 'Pivo', 'frequency' => 'jednou týdně']));

        expect(User::query()->count())->toBe(0);
    });

    it('nové adrese založí účet jen na e-mail a ukáže správu', function (): void {
        $response = $this->post(confirmUrl($this->beer, DigestFrequency::Daily))
            ->assertSessionHas('status', EmailWatchController::STATUS_CONFIRMED);

        $user = User::query()->sole();
        $response->assertRedirect(app(EmailWatchUrls::class)->manage($user));
        expect($user)
            ->email->toBe(WATCHER_EMAIL)
            ->is_email_only->toBeTrue()
            ->name->toBe('')
            ->password->toBeNull()
            ->email_verified_at->not->toBeNull()
            ->terms_accepted_at->not->toBeNull()
            ->digest_frequency->toBe(DigestFrequency::Daily)
            ->and($user->loyalty_programs?->all())->toBe(LoyaltyProgram::cases())
            ->and($user->hasMarketingConsent())->toBeFalse()
            ->and($user->followedChains()->count())->toBeGreaterThan(0)
            ->and($user->watchItems()->sole()->product_id)->toBe($this->beer->id);
        $this->assertGuest();
    });

    it('opakované potvrzení nic nezdvojí, další produkt přidá', function (): void {
        $this->post(confirmUrl($this->beer));
        $user = User::query()->sole();
        $user->forceFill(['digest_sent_at' => now()])->save();

        $this->post(confirmUrl($this->beer));
        expect($user->watchItems()->count())->toBe(1)
            ->and($user->fresh()?->digest_sent_at)->not->toBeNull();

        // S novou položkou přijde přehled hned s dalším cronem
        $this->post(confirmUrl($this->butter));
        expect($user->watchItems()->count())->toBe(2)
            ->and($user->fresh()?->digest_sent_at)->toBeNull()
            ->and(User::query()->count())->toBe(1);
    });

    it('v prohlížeči, kde adresu potvrdil, přidá další produkt bez e-mailu', function (): void {
        $this->post(confirmUrl($this->beer));

        $this->get(route('offers'))->assertInertia(fn (Assert $page) => $page->where('watchUrls.emailWatch.email', WATCHER_EMAIL));
        $this->post(route('email-watch.request'), emailWatchInput($this->butter))->assertSessionHas('status', EmailWatchController::STATUS_ADDED);

        expect(User::query()->sole()->watchItems()->count())->toBe(2);
        Mail::assertNothingSent();
    });

    it('propadlý a podvržený odkaz nic nezaloží', function (): void {
        $url = confirmUrl($this->beer);
        $this->travel(config()->integer('letaky.email_watch.confirm_link_hours') + 1)->hours();

        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component('EmailWatchConfirm')->where('watch', null));
        $this->post($url)->assertRedirect($url);
        $this->post(route('email-watch.confirm.store', [EmailWatchUrls::TOKEN_PARAMETER => 'nesmysl']));
        // Jiný text zašifrovaný aplikací (čas načtení formuláře) žádost není
        $this->post(route('email-watch.confirm.store', [EmailWatchUrls::TOKEN_PARAMETER => app(RegistrationGuard::class)->token()]));
        $this->post(route('email-watch.confirm.store'));

        expect(User::query()->count())->toBe(0);
    });

    it('smazaný produkt v odkazu se ukáže jako propadlý', function (): void {
        $url = confirmUrl($this->beer);
        $this->beer->delete();

        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('watch', null));
    });

    it('plnému účtu přidá položku, vypnutý souhrn zapne a zvolený nechá', function (): void {
        $user = User::factory()->create(['email' => WATCHER_EMAIL, 'name' => 'Roman']);

        $this->post(confirmUrl($this->beer))
            ->assertRedirect('/akce/pivo')
            ->assertSessionHas('status', EmailWatchController::STATUS_ACCOUNT);
        expect($user->fresh())->digest_frequency->toBe(DigestFrequency::Weekly)->is_email_only->toBeFalse()->name->toBe('Roman')
            ->and($user->watchItems()->count())->toBe(1);

        $user->forceFill(['digest_frequency' => DigestFrequency::Instant])->save();
        $this->post(confirmUrl($this->butter));
        expect($user->fresh()?->digest_frequency)->toBe(DigestFrequency::Instant);
        $this->assertGuest();
    });

    it('neověřený účet převezme majitel adresy — heslo zakladatele přestane platit', function (): void {
        $user = User::factory()->create(['email' => WATCHER_EMAIL, 'email_verified_at' => null]);

        $this->post(confirmUrl($this->beer))->assertSessionHas('status', EmailWatchController::STATUS_CLAIMED);

        expect($user->fresh())->password->toBeNull()->email_verified_at->not->toBeNull();
    });

    it('přihlášenému do neověřeného účtu se stejnou adresou heslo zůstane', function (): void {
        $user = User::factory()->create(['email' => WATCHER_EMAIL, 'email_verified_at' => null]);

        $this->actingAs($user)->post(confirmUrl($this->beer))->assertSessionHas('status', EmailWatchController::STATUS_ACCOUNT);

        expect($user->fresh())->password->not->toBeNull()->email_verified_at->not->toBeNull();
    });

    it('nad limit položek nepřidá', function (): void {
        config(['letaky.watch.max_items_per_user' => 1]);
        $this->post(confirmUrl($this->beer));

        $this->post(confirmUrl($this->butter))->assertSessionHasErrors('watch');
        expect(WatchItem::query()->count())->toBe(1);
    });
});

describe('správa a zrušení', function (): void {
    beforeEach(function (): void {
        $this->user = emailOnlyUser($this->beer);
        $this->manageUrl = app(EmailWatchUrls::class)->manage($this->user);
    });

    it('ukáže, co se hlídá, a uloží četnost', function (): void {
        $this->get($this->manageUrl)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('EmailWatchManage')
            ->where('email', WATCHER_EMAIL)
            ->where('frequency', 'weekly')
            ->has('items', 1)
            ->where('items.0.name', 'Pivo')
            ->where('items.0.url', '/akce/pivo'));

        $this->put($this->manageUrl, ['frequency' => 'daily'])->assertSessionHas('status', EmailWatchManageController::STATUS_SAVED);
        $this->put($this->manageUrl, ['frequency' => 'off'])->assertSessionHasErrors('frequency');
        expect($this->user->fresh()?->digest_frequency)->toBe(DigestFrequency::Daily);
    });

    it('bez platného podpisu nic neukáže ani nesmaže', function (): void {
        $this->get(route('email-watch.manage', $this->user))->assertForbidden();
        $this->delete(route('email-watch.manage.destroy', $this->user))->assertForbidden();

        expect($this->user->fresh())->not->toBeNull();
    });

    it('odebere položku a s poslední smaže i adresu', function (): void {
        $this->post(confirmUrl($this->butter));
        $urls = app(EmailWatchUrls::class);
        [$beer, $butter] = [$this->user->watchItems()->firstWhere('product_id', $this->beer->id), $this->user->watchItems()->firstWhere('product_id', $this->butter->id)];

        $this->delete($urls->removeItem($this->user, $beer))->assertRedirect($this->manageUrl);
        expect($this->user->watchItems()->count())->toBe(1);

        $this->delete($urls->removeItem($this->user, $butter))->assertRedirect(route('email-watch.cancelled'));
        expect(User::query()->count())->toBe(0);
    });

    it('cizí položku odebrat nejde', function (): void {
        $foreign = WatchItem::factory()->for(User::factory()->create())->create();

        $this->delete(app(EmailWatchUrls::class)->removeItem($this->user, $foreign))->assertNotFound();
        expect($foreign->fresh())->not->toBeNull();
    });

    it('zrušení smaže účet a odkazy ze starých e-mailů ukážou potvrzení', function (): void {
        $unsubscribeUrl = app(MailingSubscriptions::class)->unsubscribeUrl($this->user, MailingList::Digest);

        $this->delete($this->manageUrl)->assertRedirect(route('email-watch.cancelled'));
        expect(User::query()->count())->toBe(0)->and(WatchItem::query()->count())->toBe(0);

        $this->get($this->manageUrl)->assertRedirect(route('email-watch.cancelled'));
        $this->get($unsubscribeUrl)->assertRedirect(route('email-watch.cancelled'));
        $this->post($unsubscribeUrl)->assertRedirect(route('email-watch.cancelled'));
        $this->get(route('email-watch.cancelled'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('EmailWatchCancelled'));
    });

    it('odhlášení z patičky i z poštovního klienta účet smaže', function (): void {
        $url = app(MailingSubscriptions::class)->unsubscribeUrl($this->user, MailingList::Digest);

        $this->get($url)->assertInertia(fn (Assert $page) => $page->component('Unsubscribe')->where('manageUrl', $this->manageUrl));
        expect(User::query()->count())->toBe(1);

        $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertRedirect(route('email-watch.cancelled'));
        expect(User::query()->count())->toBe(0);
    });

    it('plný účet na adrese správy vede na Hlídám a nic nesmaže', function (): void {
        $this->user->forceFill(['is_email_only' => false])->save();

        $this->get($this->manageUrl)->assertRedirect(route('watch-items.index'));
        $this->delete($this->manageUrl)->assertRedirect(route('watch-items.index'));
        expect($this->user->fresh())->not->toBeNull();
    });
});

describe('dokončení účtu', function (): void {
    beforeEach(function (): void {
        $this->user = emailOnlyUser($this->beer);
        $this->accountUrl = app(EmailWatchUrls::class)->finishAccount($this->user);
    });

    it('odkaz pošle na adresu, ze správy ho neukáže', function (): void {
        $this->post(app(EmailWatchUrls::class)->requestAccountLink($this->user))
            ->assertSessionHas('status', EmailWatchManageController::STATUS_ACCOUNT_LINK);

        Mail::assertSent(EmailAccountLinkMail::class, fn (EmailAccountLinkMail $mail): bool => $mail->hasTo(WATCHER_EMAIL)
            && str_contains($mail->accountUrl, '/hlidani-emailem/ucet/'.$this->user->id));
    });

    it('jméno a heslo z adresy udělají plný účet a přihlásí ho', function (): void {
        $this->get($this->accountUrl)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/FinishRegister')->where('email', WATCHER_EMAIL));
        $this->post($this->accountUrl, ['name' => 'Roman', 'password' => NEW_PASSWORD, 'terms' => false])->assertSessionHasErrors('terms');

        $this->post($this->accountUrl, ['name' => 'Roman', 'password' => NEW_PASSWORD, 'terms' => true, 'marketing' => true])
            ->assertRedirect(route('onboarding'))
            ->assertSessionHas(AnalyticsEvents::SESSION_KEY, [['name' => 'sign_up', 'params' => ['method' => 'email_watch']]]);

        $user = $this->user->fresh();
        expect($user)
            ->is_email_only->toBeFalse()
            ->name->toBe('Roman')
            ->loyalty_programs->toBeNull()
            ->digest_frequency->toBe(DigestFrequency::Weekly)
            ->and(Hash::check(NEW_PASSWORD, (string) $user?->password))->toBeTrue()
            ->and($user?->hasMarketingConsent())->toBeTrue()
            ->and($user?->watchItems()->count())->toBe(1);
        $this->assertAuthenticatedAs($user);
    });

    it('propadlý a použitý odkaz vede na registraci', function (): void {
        $this->travel(config()->integer('letaky.email_watch.account_link_minutes') + 1)->minutes();
        $this->get($this->accountUrl)->assertRedirect(route('register'))->assertSessionHas('status', EmailWatchAccountController::STATUS_LINK_EXPIRED);
        $this->post($this->accountUrl, ['name' => 'X', 'password' => NEW_PASSWORD, 'terms' => true])->assertRedirect(route('register'));

        $fresh = app(EmailWatchUrls::class)->finishAccount($this->user);
        $this->user->forceFill(['is_email_only' => false])->save();
        $this->get($fresh)->assertRedirect(route('register'));
        expect($this->user->fresh()?->password)->toBeNull();
    });

    it('registrace na stejnou adresu pošle odkaz a účet nepřevezme', function (): void {
        $this->post(route('register.store'), registrationInput(['email' => WATCHER_EMAIL]))
            ->assertSessionHasErrors(['email' => __('app.ui.auth.register.email_watched')]);

        Mail::assertSent(EmailAccountLinkMail::class, 1);
        expect($this->user->fresh())->is_email_only->toBeTrue()->password->toBeNull();
    });

    it('obnova hesla pošle odkaz na dokončení účtu místo nového hesla', function (): void {
        Notification::fake();
        $this->post(route('password.email'), ['email' => WATCHER_EMAIL])->assertSessionHasNoErrors();

        Notification::assertNothingSent();
        Mail::assertSent(EmailAccountLinkMail::class, 1);
    });

    it('bez hesla se přihlásit nejde', function (): void {
        $this->post(route('login.store'), ['email' => WATCHER_EMAIL, 'password' => ''])->assertSessionHasErrors();
        $this->post(route('login.store'), ['email' => WATCHER_EMAIL, 'password' => NEW_PASSWORD])->assertSessionHasErrors();
        $this->assertGuest();
    });
});

describe('souhrn a ostatní', function (): void {
    beforeEach(function (): void {
        $this->user = emailOnlyUser($this->beer);
        ScrapeRun::query()->create(['chain' => Chain::Tesco, 'status' => ScrapeStatus::Succeeded, 'started_at' => now(), 'finished_at' => now()]);
    });

    it('pošle akce s odkazem na produkt, poznámkou o kartě a zrušením v patičce', function (): void {
        $card = Offer::factory()->create([
            'chain' => Chain::Tesco, 'name' => 'Pivo Plzeň', 'price' => 3490, 'loyalty_price' => 1990, 'loyalty_program' => LoyaltyProgram::Clubcard,
        ]);
        $plain = Offer::factory()->create(['chain' => Chain::Lidl, 'name' => 'Pivo Argus', 'price' => 1290, 'loyalty_price' => null, 'loyalty_program' => null]);
        foreach ([$card, $plain] as $offer) {
            OfferProduct::query()->create(['offer_id' => $offer->id, 'product_id' => $this->beer->id, 'status' => MatchStatus::Match, 'is_manual' => false]);
        }

        expect(app(SendDigests::class)())->toBe(1);

        Mail::assertSent(DigestMail::class, function (DigestMail $mail): bool {
            $mail->assertSeeInHtml('Máme úlovek!');
            $mail->assertSeeInHtml('Tohle je v akci právě teď');
            $mail->assertSeeInHtml('19,90');
            $mail->assertSeeInHtml('s kartou Clubcard, bez ní 34,90');
            $mail->assertSeeInHtml(route('offers.page', 'pivo').'?utm_source=digest&utm_medium=email&utm_campaign=email-weekly');
            $mail->assertSeeInHtml('Zrušit hlídání');
            $mail->assertSeeInHtml(app(EmailWatchUrls::class)->manage($this->user));
            $mail->assertDontSeeInHtml('Moje slevy');
            $notes = array_column($mail->groups[0]['offers'], 'cardNote', 'name');

            return $mail->hasTo(WATCHER_EMAIL) && $notes['Pivo Argus'] === null;
        });
    });

    it('centrum upozornění ani zprávy od nás nedostane', function (): void {
        $this->user->forceFill(['notified_at' => now()->subDay()])->save();
        $offer = Offer::factory()->create(['chain' => Chain::Tesco, 'name' => 'Pivo Plzeň']);
        OfferProduct::query()->create(['offer_id' => $offer->id, 'product_id' => $this->beer->id, 'status' => MatchStatus::Match, 'is_manual' => false]);

        app(RecordNewOffers::class)();

        expect($this->user->notifications()->count())->toBe(0)
            ->and(app(SendAnnouncement::class)->recipientCount(AnnouncementCategory::Service))->toBe(0);
    });

    it('v přehledu uživatelů má vlastní filtr a štítek', function (): void {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get(route('users.index', [UsersIndexRequest::FILTER => 'jen-email']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('users', 1)
                ->where('users.0.email', WATCHER_EMAIL)
                ->where('users.0.emailOnly', true)
                ->where('counts.jen-email', 1));
    });
});
