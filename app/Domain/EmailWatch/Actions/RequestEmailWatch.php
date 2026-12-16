<?php

/**
 * Žádost nepřihlášeného o hlídání na e-mail (R202): pošle na adresu odkaz k potvrzení. Nic se
 * neukládá a odpověď je pro každou adresu stejná — formulář neprozradí, kdo u nás účet má.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\EmailWatch\Actions;

use App\Domain\EmailWatch\EmailWatchMailer;
use App\Domain\EmailWatch\EmailWatchToken;
use App\Domain\EmailWatch\EmailWatchUrls;
use App\Mail\EmailWatchConfirmMail;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

final readonly class RequestEmailWatch
{
    public function __construct(
        private EmailWatchMailer $mailer,
        private EmailWatchUrls $urls,
    ) {}

    /**
     * Pošle potvrzovací e-mail.
     *
     * @throws ValidationException Vyčerpaný limit e-mailů nebo výpadek odesílání
     */
    public function handle(EmailWatchToken $token): void
    {
        $product = Product::query()->findOrFail($token->productId);

        $this->mailer->send($token->email, new EmailWatchConfirmMail($product->name, $token->frequency, $this->urls->confirm($token)));
    }
}
