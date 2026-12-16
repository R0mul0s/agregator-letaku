<?php

/**
 * Dokončení účtu z hlídání na e-mail (R202) — odkaz poslaný na adresu otevře formulář se jménem
 * a heslem; dál se pokračuje jako po registraci (průvodce prvním nastavením, R153).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Fortify\PasswordValidationRules;
use App\Actions\Fortify\ProfileValidationRules;
use App\Domain\Account\Actions\UpgradeEmailAccount;
use App\Domain\Account\AuthShowcase;
use App\Domain\EmailWatch\EmailWatchSession;
use App\Http\Responses\RegisterResponse;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class EmailWatchAccountController extends Controller
{
    use PasswordValidationRules, ProfileValidationRules;

    /** Kód stavu: odkaz na dokončení účtu už neplatí — toast (lang: ui.toast.messages). */
    public const STATUS_LINK_EXPIRED = 'email-watch-link-expired';

    /** Způsob registrace v události sign_up (R134). */
    private const SIGN_UP_METHOD = 'email_watch';

    /**
     * Formulář se jménem a heslem. Propadlý nebo už použitý odkaz vede na registraci — ta
     * na stejnou adresu pošle nový.
     */
    public function show(Request $request, User $user, AuthShowcase $showcase): Response|RedirectResponse
    {
        if (! $this->isUsable($request, $user)) {
            return to_route('register')->with('status', self::STATUS_LINK_EXPIRED);
        }

        return Inertia::render('Auth/FinishRegister', [
            'email' => $user->email,
            'passwordMinLength' => config()->integer('letaky.auth.password.min_length'),
            'urls' => [
                'submit' => $request->fullUrl(),
                'terms' => route('legal.terms', absolute: false),
                'privacy' => route('legal.privacy', absolute: false),
            ],
            // Panel vedle formuláře jako u registrace (R56)
            'showcase' => fn (): array => $showcase->toArray(),
        ]);
    }

    /**
     * Udělá z adresy plný účet, přihlásí ho a pokračuje jako po registraci.
     */
    public function store(Request $request, User $user, UpgradeEmailAccount $upgrade, EmailWatchSession $session): SymfonyResponse
    {
        if (! $this->isUsable($request, $user)) {
            return to_route('register')->with('status', self::STATUS_LINK_EXPIRED);
        }

        $data = $request->validate([
            'name' => $this->nameRules(),
            'password' => $this->registrationPasswordRules(),
            'terms' => ['accepted'],
            'marketing' => ['boolean'],
        ], ['terms.accepted' => __('app.ui.auth.register.terms_required')]);

        $upgrade->handle($user, $data['name'], $data['password'], (bool) ($data['marketing'] ?? false));
        $session->forget($request);

        // Registrace přihlášení vždy zapamatuje (R151)
        Auth::guard('web')->login($user, remember: true);
        $request->session()->regenerate();
        $request->attributes->set(RegisterResponse::METHOD_ATTRIBUTE, self::SIGN_UP_METHOD);

        return app(RegisterResponse::class)->toResponse($request);
    }

    /**
     * Platí odkaz a je účet pořád jen na e-mail? Podpis se kontroluje tady, ne middlewarem
     * `signed` — propadlý odkaz má skončit radou, ne chybou 403.
     */
    private function isUsable(Request $request, User $user): bool
    {
        return $request->hasValidSignature() && $user->is_email_only;
    }
}
