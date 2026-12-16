<?php

/**
 * Výsledek potvrzení hlídání na e-mail (R202): komu patří, co hlídá a jestli se přitom převzal
 * účet s neověřeným e-mailem (majitel adresy si pak nastaví nové heslo).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\EmailWatch;

use App\Models\Product;
use App\Models\User;

final readonly class ConfirmedEmailWatch
{
    public function __construct(
        public User $user,
        public Product $product,
        public bool $claimedAccount,
    ) {}
}
