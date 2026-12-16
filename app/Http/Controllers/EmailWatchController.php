<?php

/**
 * Hlídání na e-mail bez hesla (R202): formulář u produktu pošle odkaz k potvrzení, odkaz ukáže
 * stránku s tlačítkem a hlídat se začne až po jeho stisknutí — odkazy v e-mailech otevírají
 * i antivirové skenery.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Account\RegistrationGuard;
use App\Domain\EmailWatch\Actions\ConfirmEmailWatch;
use App\Domain\EmailWatch\Actions\RequestEmailWatch;
use App\Domain\EmailWatch\EmailWatchForm;
use App\Domain\EmailWatch\EmailWatchSession;
use App\Domain\EmailWatch\EmailWatchToken;
use App\Domain\EmailWatch\EmailWatchUrls;
use App\Domain\Offers\OfferPages;
use App\Enums\AnalyticsEvent;
use App\Http\Requests\EmailWatchRequest;
use App\Models\Product;
use App\Models\User;
use App\Support\AnalyticsEvents;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EmailWatchController extends Controller
{
    /** Kód stavu: další produkt přidaný rovnou, adresa je v relaci potvrzená — toast (lang: ui.toast.messages). */
    public const STATUS_ADDED = 'email-watch-added';

    /** Kód stavu po potvrzení nového hlídání — toast. */
    public const STATUS_CONFIRMED = 'email-watch-confirmed';

    /** Kód stavu: adresa patří plnému účtu, položka přibyla v něm — toast. */
    public const STATUS_ACCOUNT = 'email-watch-account';

    /** Kód stavu: adresa patřila neověřenému účtu, majitel ho převzal a heslo si nastaví znovu — toast. */
    public const STATUS_CLAIMED = 'email-watch-claimed';

    public function __construct(
        private readonly ConfirmEmailWatch $confirm,
        private readonly EmailWatchSession $session,
        private readonly EmailWatchUrls $urls,
    ) {}

    /**
     * Žádost z formuláře: pošle odkaz k potvrzení. Adresu potvrzenou v téhle relaci už
     * nepotvrzuje a produkt přidá rovnou.
     *
     * @throws ValidationException Formulář neodeslal člověk, vyčerpaný limit e-mailů
     */
    public function store(EmailWatchRequest $request, RegistrationGuard $guard, RequestEmailWatch $send): RedirectResponse
    {
        abort_unless(EmailWatchForm::enabled(), 404);
        if (! $guard->passes($request->all())) {
            throw ValidationException::withMessages([RegistrationGuard::TOKEN_FIELD => __('app.ui.email_watch.errors.bot_check')]);
        }

        $token = $request->token();
        if ($this->session->user($request)?->email === $token->email) {
            $this->confirm->handle($token, Product::query()->findOrFail($token->productId));
            $this->track($request, AnalyticsEvent::EmailWatchConfirm, $token);

            return back()->with('status', self::STATUS_ADDED);
        }

        $send->handle($token);
        $this->track($request, AnalyticsEvent::EmailWatchRequest, $token);

        return back();
    }

    /**
     * Stránka z odkazu v e-mailu — co se začne hlídat a tlačítko. Propadlý odkaz nabídne
     * začít znovu.
     */
    public function show(Request $request): Response
    {
        $token = $this->token($request);
        $product = $token === null ? null : Product::query()->find($token->productId);

        return Inertia::render('EmailWatchConfirm', [
            'watch' => $token === null || $product === null ? null : [
                'email' => $token->email,
                'productName' => $product->name,
                'frequency' => __('app.email_watch.frequency.'.$token->frequency->value),
            ],
            'urls' => [
                'submit' => $request->fullUrl(),
                'offers' => route('offers', absolute: false),
                'terms' => route('legal.terms', absolute: false),
                'privacy' => route('legal.privacy', absolute: false),
            ],
        ]);
    }

    /**
     * Začne hlídat. Účet jen na e-mail pokračuje na správu hlídání, plný účet na stránku
     * produktu — přihlásit se musí sám, odkaz v e-mailu přihlášení nenahrazuje.
     */
    public function confirm(Request $request, OfferPages $pages): RedirectResponse
    {
        $token = $this->token($request);
        $product = $token === null ? null : Product::query()->find($token->productId);
        if ($token === null || $product === null) {
            // Odkaz mezitím propadl — stránka to řekne
            return redirect()->to($request->fullUrl());
        }

        $current = $request->user();
        $confirmed = $this->confirm->handle($token, $product, $current instanceof User ? $current : null);
        $this->track($request, AnalyticsEvent::EmailWatchConfirm, $token);

        if ($confirmed->user->is_email_only) {
            $this->session->remember($request, $confirmed->user);

            return redirect()->to($this->urls->manage($confirmed->user))->with('status', self::STATUS_CONFIRMED);
        }

        return redirect()->to($pages->productUrl($product->id))
            ->with('status', $confirmed->claimedAccount ? self::STATUS_CLAIMED : self::STATUS_ACCOUNT);
    }

    /**
     * Stránka po zrušení hlídání — i pro odkaz ze starého e-mailu, když už účet neexistuje.
     */
    public function cancelled(): Response
    {
        return Inertia::render('EmailWatchCancelled', ['offersUrl' => route('offers', absolute: false)]);
    }

    /**
     * Žádost z parametru adresy, null = propadlá nebo podvržená.
     */
    private function token(Request $request): ?EmailWatchToken
    {
        $token = $request->query(EmailWatchUrls::TOKEN_PARAMETER);

        return is_string($token) ? EmailWatchToken::decode($token) : null;
    }

    /**
     * Událost pro Google Analytics s četností — bez adresy a produktu.
     */
    private function track(Request $request, AnalyticsEvent $event, EmailWatchToken $token): void
    {
        AnalyticsEvents::flash($request, $event, ['frequency' => $token->frequency->value]);
    }
}
