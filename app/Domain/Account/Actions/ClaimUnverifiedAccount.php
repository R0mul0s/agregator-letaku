<?php

/**
 * Převzetí účtu s neověřeným e-mailem majitelem adresy (R96, R170, R185) — prokázal ji přihlášením
 * u poskytovatele nebo odkazem z e-mailu (hlídání na e-mail, R202).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\Account\Actions;

use App\Domain\Account\UserSessions;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class ClaimUnverifiedAccount
{
    public function __construct(private UserSessions $sessions) {}

    /**
     * Účet s neověřeným e-mailem mohl založit kdokoli, kdo adresu znal (předem obsazený účet) —
     * heslo zakladatele se zahodí, jeho přihlášení se zruší a zmizí i účty u poskytovatelů, které
     * si k účtu propojil (jinak by se jimi přihlašoval dál, R170), jeho upozornění v telefonu
     * a odkaz na sdílený nákupní seznam (R185); kdo heslo chce, nastaví si ho obnovou hesla
     * nebo v Mém účtu.
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->sessions->logoutEverywhere($user);
            $user->socialAccounts()->delete();
            $user->forceFill([
                'password' => null,
                'email_verified_at' => $user->freshTimestamp(),
                'remember_token' => Str::random(60),
                'shopping_share_token' => null,
            ])->save();
        });
    }
}
