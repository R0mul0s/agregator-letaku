<?php

/**
 * E-mail se souhrnem nových akcí hlídaných položek (R42) — Markdown šablona
 * resources/views/mail/digest.blade.php, styly dodá Laravel (inline do HTML e-mailu).
 * Odhlášení jedním klepnutím (R51): odkaz v patičce a hlavičky List-Unsubscribe
 * a List-Unsubscribe-Post (RFC 8058, vyžaduje je Gmail i Yahoo).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

namespace App\Mail;

use App\Domain\Account\MailingSubscriptions;
use App\Enums\Campaign;
use App\Enums\MailingList;
use App\Models\User;
use App\Support\CampaignUrl;
use App\Support\CzechVocative;
use App\Support\PriceFormatter;
use App\Support\ShortDate;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class DigestMail extends Mailable
{
    /**
     * @param  list<array{name: string, offers: list<array{name: string, chain: string, price: int|null, discountPercent: int|null, validFrom: CarbonImmutable|null, validTo: CarbonImmutable}>}>  $groups  Hlídané položky s novými akcemi; validFrom jen u akce, která ještě nezačala (R76)
     */
    public function __construct(
        public readonly User $user,
        public readonly array $groups,
    ) {}

    /**
     * Předmět s počtem nových akcí.
     */
    public function envelope(): Envelope
    {
        $count = array_sum(array_map(fn (array $item): int => count($item['offers']), $this->groups));

        return new Envelope(subject: trans_choice('app.digest.subject', $count, ['count' => $count]));
    }

    /**
     * Hlavičky pro odhlášení přímo z poštovního klienta (RFC 2369, RFC 8058).
     */
    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    /**
     * Obsah: položky s nejvýš `letaky.digest.max_offers_per_item` akcemi, odkaz na Moje slevy a na nastavení.
     */
    public function content(): Content
    {
        $limit = config()->integer('letaky.digest.max_offers_per_item');
        $prices = app(PriceFormatter::class);
        $dates = app(ShortDate::class);

        return new Content(markdown: 'mail.digest', with: [
            // Oslovení v 5. pádě („Ahoj, Romane!“, R47)
            'firstName' => app(CzechVocative::class)->firstName($this->user->name),
            'items' => array_map(fn (array $item): array => [
                'name' => $item['name'],
                'offers' => array_map(fn (array $offer): array => [
                    'name' => $offer['name'],
                    'chain' => $offer['chain'],
                    'price' => $offer['price'] === null ? null : $prices->format($offer['price']),
                    'discountPercent' => $offer['discountPercent'],
                    'validity' => $offer['validFrom'] === null
                        ? __('app.digest.valid_to', ['date' => $dates->format($offer['validTo'])])
                        : __('app.digest.valid_range', ['from' => $dates->format($offer['validFrom']), 'to' => $dates->format($offer['validTo'])]),
                ], array_slice($item['offers'], 0, $limit)),
                'total' => count($item['offers']),
                'more' => max(0, count($item['offers']) - $limit),
            ], $this->groups),
            'frequency' => $this->user->digest_frequency->label(),
            // Odkazy do aplikace s UTM (R192) — odhlášení ne, je podepsané
            'homeUrl' => $this->campaignUrl(route('home')),
            'accountUrl' => $this->campaignUrl(route('account').'#souhrn'),
            'unsubscribeUrl' => $this->unsubscribeUrl(),
        ]);
    }

    /**
     * Odkaz do aplikace s UTM souhrnu (R192), kampaň = frekvence souhrnu.
     */
    private function campaignUrl(string $url): string
    {
        return CampaignUrl::tag($url, Campaign::Digest, $this->user->digest_frequency->value);
    }

    /**
     * Podepsaná adresa odhlášení souhrnu bez přihlášení.
     */
    private function unsubscribeUrl(): string
    {
        return app(MailingSubscriptions::class)->unsubscribeUrl($this->user, MailingList::Digest);
    }
}
