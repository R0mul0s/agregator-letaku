<?php

/**
 * Zapamatovaná adresa hlídání na e-mail v relaci (R202): kdo hlídání v tomhle prohlížeči potvrdil
 * nebo otevřel jeho správu, přidá další produkt rovnou, bez dalšího potvrzovacího e-mailu.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\EmailWatch;

use App\Models\User;
use Illuminate\Http\Request;

final class EmailWatchSession
{
    /** Klíč relace s ID účtu jen na e-mail. */
    private const SESSION_KEY = 'email_watch_user';

    /**
     * Zapamatuje si účet do konce relace.
     */
    public function remember(Request $request, User $user): void
    {
        $request->session()->put(self::SESSION_KEY, $user->id);
    }

    /**
     * Zapomene účet (zrušené hlídání).
     */
    public function forget(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    /**
     * Zapamatovaný účet; null = žádný, nebo mezitím zrušený či povýšený na plný účet.
     */
    public function user(Request $request): ?User
    {
        $id = $request->session()->get(self::SESSION_KEY);

        return is_int($id) ? User::query()->where('is_email_only', true)->find($id) : null;
    }
}
