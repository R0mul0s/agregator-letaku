<?php

/**
 * Ke komu patří přihlášení přes Google nebo Facebook (R96). Nejdřív podle propojeného účtu
 * (ID u poskytovatele), pak podle e-mailu — ale k existujícímu účtu se připojí jen e-mail,
 * za který poskytovatel ručí (Google). Bez účtu vrátí null a uživatel dokončí registraci;
 * stejně účet jen na e-mail (R202), ze kterého dokončení registrace udělá plný.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-06
 */

declare(strict_types=1);

namespace App\Domain\Account\Actions;

use App\Domain\Account\Social\SocialIdentity;
use App\Domain\Account\Social\SocialLoginRefused;
use App\Domain\EmailWatch\Actions\SendAccountLink;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ResolveSocialLogin
{
    public function __construct(
        private readonly ClaimUnverifiedAccount $claim,
        private readonly SendAccountLink $sendAccountLink,
    ) {}

    /**
     * Uživatel, kterého přihlásit, nebo null, když účet ještě nemá.
     *
     * @throws SocialLoginRefused
     */
    public function handle(SocialIdentity $identity): ?User
    {
        $account = SocialAccount::query()
            ->where('provider', $identity->provider)
            ->where('provider_user_id', $identity->id)
            ->with('user')
            ->first();
        if ($account !== null) {
            return $account->user;
        }

        if ($identity->email === null) {
            throw new SocialLoginRefused(SocialLoginRefused::EMAIL_MISSING);
        }

        $user = User::query()->where('email', $identity->email)->first();
        if ($user === null) {
            return null;
        }

        // Hlídání na e-mail (R202): s ověřeným e-mailem dokončí registraci (RegisterSocialUser účet
        // povýší), jinak musí adresu prokázat odkazem — stejně jako registrace heslem
        if ($user->is_email_only) {
            if ($identity->emailVerified) {
                return null;
            }
            $this->sendAccountLink->handleQuietly($user);

            throw new SocialLoginRefused(SocialLoginRefused::EMAIL_WATCHED);
        }

        // Neověřený e-mail od poskytovatele by dovolil převzít cizí účet: stačilo by
        // u poskytovatele uvést cizí adresu. Propojit jde po přihlášení heslem v Mém účtu.
        if (! $identity->emailVerified) {
            throw new SocialLoginRefused(SocialLoginRefused::EMAIL_TAKEN);
        }
        if ($user->socialAccounts()->where('provider', $identity->provider)->exists()) {
            throw new SocialLoginRefused(SocialLoginRefused::OTHER_ACCOUNT_LINKED);
        }

        DB::transaction(function () use ($user, $identity): void {
            if (! $user->hasVerifiedEmail()) {
                $this->claim->handle($user);
            }
            $user->socialAccounts()->create(['provider' => $identity->provider, 'provider_user_id' => $identity->id]);
        });

        return $user;
    }
}
