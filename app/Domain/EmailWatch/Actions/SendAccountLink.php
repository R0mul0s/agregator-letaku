<?php

/**
 * Pošle účtu jen na e-mail (R202) odkaz, kterým si z něj udělá plný účet — jméno a heslo. Žádá
 * o něj ze správy hlídání, registrací nebo obnovou hesla na stejnou adresu.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\EmailWatch\Actions;

use App\Domain\EmailWatch\EmailWatchMailer;
use App\Domain\EmailWatch\EmailWatchUrls;
use App\Mail\EmailAccountLinkMail;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final readonly class SendAccountLink
{
    public function __construct(
        private EmailWatchMailer $mailer,
        private EmailWatchUrls $urls,
    ) {}

    /**
     * Pošle odkaz na dokončení účtu.
     *
     * @throws ValidationException Vyčerpaný limit e-mailů nebo výpadek odesílání
     */
    public function handle(User $user): void
    {
        $this->mailer->send($user->email, new EmailAccountLinkMail($this->urls->finishAccount($user)));
    }

    /**
     * Pošle odkaz, když to limit dovolí — obnova hesla a přihlášení přes poskytovatele, kde chybu
     * ukázat nejde nebo se nesmí (R170). Nad limitem adresa odkaz už dnes dostala.
     */
    public function handleQuietly(User $user): void
    {
        try {
            $this->handle($user);
        } catch (ValidationException) {
            // Záměrně bez hlášení
        }
    }
}
