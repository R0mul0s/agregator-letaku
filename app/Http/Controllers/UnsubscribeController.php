<?php

/**
 * Odhlášení z e-mailů jedním klepnutím bez přihlášení (R51) — podepsaný odkaz v patičce
 * e-mailu a hlavička List-Unsubscribe (RFC 8058). GET jen ukáže stránku s tlačítkem:
 * odkazy v e-mailech otevírají i antivirové skenery a odhlásit nesmí. Odhlásí až POST —
 * z tlačítka, nebo přímo od poštovního klienta (proto bez CSRF tokenu, chrání ho podpis).
 * U hlídání na e-mail (R202) odhlášení účet smaže — bez e-mailů k ničemu není.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-03
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Account\Actions\DeleteAccount;
use App\Domain\Account\MailingSubscriptions;
use App\Domain\EmailWatch\EmailWatchUrls;
use App\Enums\MailingList;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UnsubscribeController extends Controller
{
    /** Kód stavu po odhlášení — toast (R47, lang: ui.toast.messages). */
    public const STATUS_UNSUBSCRIBED = 'unsubscribed';

    public function __construct(
        private readonly MailingSubscriptions $subscriptions,
        private readonly EmailWatchUrls $emailWatchUrls,
        private readonly DeleteAccount $deleteAccount,
    ) {}

    /**
     * Stránka s potvrzením odhlášení, nebo informací, že už je odhlášený.
     */
    public function show(Request $request, User $user, MailingList $list): Response
    {
        return Inertia::render('Unsubscribe', [
            'list' => $list->label(),
            'email' => $user->email,
            'subscribed' => $this->subscriptions->isSubscribed($user, $list),
            'submitUrl' => $request->fullUrl(),
            // Hlídání na e-mail (R202): zrušení smaže i adresu, nebo jde jen změnit, co a jak často
            'manageUrl' => $user->is_email_only ? $this->emailWatchUrls->manage($user) : null,
        ]);
    }

    /**
     * Odhlásí a vrátí se na stránku odhlášení (poštovnímu klientovi stačí úspěšná odpověď).
     */
    public function store(Request $request, User $user, MailingList $list): RedirectResponse
    {
        if ($user->is_email_only) {
            $this->deleteAccount->handle($user);

            return to_route('email-watch.cancelled');
        }
        $this->subscriptions->unsubscribe($user, $list);

        return redirect()->to($request->fullUrl())->with('status', self::STATUS_UNSUBSCRIBED);
    }
}
