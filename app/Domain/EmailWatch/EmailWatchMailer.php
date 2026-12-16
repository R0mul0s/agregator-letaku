<?php

/**
 * Odesílá e-maily hlídání na e-mail (R202) s limity: jeden návštěvník (IP) za hodinu jako
 * u ostatních formulářů s e-mailem (R67), na jednu adresu za den (formulář by šel zneužít
 * k zasypání cizí schránky) a všem dohromady za hodinu (hosting pustí 300 e-mailů ze schránky
 * a souhrny, ověření i obnova hesla se musí vejít taky). Vyčerpaný společný limit ohlásí
 * adminům EmailWatchLimitAlert (R203).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\EmailWatch;

use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class EmailWatchMailer
{
    private const ADDRESS_KEY = 'email-watch|address|';

    private const TOTAL_KEY = 'email-watch|total';

    private const CLIENT_KEY = 'email-watch|ip|';

    private const SECONDS_PER_DAY = 86400;

    private const SECONDS_PER_HOUR = 3600;

    public function __construct(
        private readonly Request $request,
        private readonly EmailWatchLimitAlert $limitAlert,
    ) {}

    /**
     * Pošle e-mail, nebo skončí chybou u pole e-mailu (vyčerpaný limit, výpadek odesílání).
     *
     * @throws ValidationException
     */
    public function send(string $email, Mailable $mail): void
    {
        // Adresa jen jako otisk — počítadlo leží v cache a e-mail bez potvrzení ukládat nechceme
        $addressKey = self::ADDRESS_KEY.hash('sha256', Str::lower($email));
        $clientKey = self::CLIENT_KEY.$this->request->ip();
        if (RateLimiter::tooManyAttempts($clientKey, config()->integer('letaky.rate_limits.emails_per_hour'))) {
            $this->refuse('client_limit');
        }
        if (RateLimiter::tooManyAttempts($addressKey, config()->integer('letaky.email_watch.emails_per_address_per_day'))) {
            $this->refuse('address_limit');
        }
        if (RateLimiter::tooManyAttempts(self::TOTAL_KEY, config()->integer('letaky.email_watch.emails_per_hour_total'))) {
            $this->limitAlert->send();
            $this->refuse('total_limit');
        }
        RateLimiter::hit($clientKey, self::SECONDS_PER_HOUR);
        RateLimiter::hit($addressKey, self::SECONDS_PER_DAY);
        RateLimiter::hit(self::TOTAL_KEY, self::SECONDS_PER_HOUR);

        try {
            Mail::to($email)->send($mail);
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            $this->refuse('send_failed');
        }
    }

    /**
     * Chyba formuláře u e-mailu (lang: ui.email_watch.errors).
     *
     * @throws ValidationException
     */
    private function refuse(string $reason): never
    {
        throw ValidationException::withMessages(['email' => __('app.ui.email_watch.errors.'.$reason)]);
    }
}
