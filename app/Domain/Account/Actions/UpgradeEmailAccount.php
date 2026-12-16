<?php

/**
 * Udělá z účtu jen na e-mail (R202) plný účet: jméno, heslo (nebo přihlášení přes Google, pak bez
 * hesla), souhlasy. Hlídané položky a četnost souhrnu zůstanou. Věrnostní karty se vymažou —
 * účet na e-mail měl všechny, protože jsme nevěděli, které člověk má; vybere je v průvodci.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\Account\Actions;

use App\Models\User;
use SensitiveParameter;

final readonly class UpgradeEmailAccount
{
    public function __construct(private SetUpNewAccount $setUp) {}

    /**
     * Povýší účet; adresu majitel prokázal odkazem z e-mailu nebo u poskytovatele přihlášení.
     */
    public function handle(User $user, string $name, #[SensitiveParameter] ?string $password, bool $marketing): void
    {
        $user->forceFill([
            'is_email_only' => false,
            'name' => $name,
            'password' => $password,
            'loyalty_programs' => null,
        ])->save();
        $this->setUp->handle($user, $marketing);
    }
}
