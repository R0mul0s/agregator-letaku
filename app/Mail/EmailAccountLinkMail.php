<?php

/**
 * E-mail s odkazem na dokončení účtu (R202) pro adresu, která zatím jen hlídá akce e-mailem —
 * Markdown šablona resources/views/mail/email-account-link.blade.php.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EmailAccountLinkMail extends Mailable
{
    public function __construct(public readonly string $accountUrl) {}

    /**
     * Předmět e-mailu.
     */
    public function envelope(): Envelope
    {
        return new Envelope(subject: __('app.email_watch.account.subject'));
    }

    /**
     * Obsah: tlačítko k dokončení účtu a jak dlouho odkaz platí.
     */
    public function content(): Content
    {
        $minutes = config()->integer('letaky.email_watch.account_link_minutes');

        return new Content(markdown: 'mail.email-account-link', with: [
            'expiry' => trans_choice('app.email_watch.account.expiry', $minutes, ['count' => $minutes]),
        ]);
    }
}
