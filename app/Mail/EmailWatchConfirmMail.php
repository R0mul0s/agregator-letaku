<?php

/**
 * E-mail s odkazem k potvrzení hlídání na e-mail (R202) — Markdown šablona
 * resources/views/mail/email-watch-confirm.blade.php. Bez potvrzení se hlídat nezačne.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Mail;

use App\Enums\DigestFrequency;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EmailWatchConfirmMail extends Mailable
{
    public function __construct(
        public readonly string $productName,
        public readonly DigestFrequency $frequency,
        public readonly string $confirmUrl,
    ) {}

    /**
     * Předmět s názvem produktu.
     */
    public function envelope(): Envelope
    {
        return new Envelope(subject: __('app.email_watch.confirm.subject', ['name' => $this->productName]));
    }

    /**
     * Obsah: co a jak často, tlačítko k potvrzení a jak dlouho odkaz platí.
     */
    public function content(): Content
    {
        $hours = config()->integer('letaky.email_watch.confirm_link_hours');

        return new Content(markdown: 'mail.email-watch-confirm', with: [
            'frequencyText' => __('app.email_watch.frequency.'.$this->frequency->value),
            'expiry' => trans_choice('app.email_watch.confirm.expiry', $hours, ['count' => $hours]),
        ]);
    }
}
