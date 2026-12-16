<?php

/**
 * Podepsané adresy hlídání na e-mail (R202): správa a zrušení z patičky e-mailů (trvalé, jako
 * odhlášení R51 — fungují i ze starého e-mailu) a dokončení účtu (dočasné). Účet jen na e-mail
 * se nepřihlašuje, oprávnění nese podpis adresy.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\EmailWatch;

use App\Models\User;
use App\Models\WatchItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\URL;

final class EmailWatchUrls
{
    /** Parametr adresy potvrzení s žádostí — v parametru, ne v cestě: Apache pustí část cesty jen do 255 znaků. */
    public const TOKEN_PARAMETER = 'kod';

    /**
     * Stránka potvrzení hlídání z odkazu v e-mailu.
     */
    public function confirm(EmailWatchToken $token): string
    {
        return route('email-watch.confirm', [self::TOKEN_PARAMETER => $token->encode()]);
    }

    /**
     * Správa hlídání (zobrazení, změna četnosti i zrušení všeho — liší se metodou).
     */
    public function manage(User $user): string
    {
        return URL::signedRoute('email-watch.manage', ['user' => $user->id]);
    }

    /**
     * Odebrání jedné hlídané položky.
     */
    public function removeItem(User $user, WatchItem $item): string
    {
        return URL::signedRoute('email-watch.items.destroy', ['user' => $user->id, 'watchItem' => $item->id]);
    }

    /**
     * Žádost o odkaz na dokončení účtu.
     */
    public function requestAccountLink(User $user): string
    {
        return URL::signedRoute('email-watch.account-link', ['user' => $user->id]);
    }

    /**
     * Dokončení účtu (jméno a heslo) — jen krátce platný odkaz poslaný na adresu. Odkaz na správu
     * stačit nesmí: přeposlaný e-mail by dovolil založit si heslo k cizí adrese.
     */
    public function finishAccount(User $user): string
    {
        return URL::temporarySignedRoute(
            'email-watch.account',
            CarbonImmutable::now()->addMinutes(config()->integer('letaky.email_watch.account_link_minutes')),
            ['user' => $user->id],
        );
    }
}
