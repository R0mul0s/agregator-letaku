<?php

/**
 * E-mail se souhrnem nových akcí hlídaných položek (R42) — Markdown šablona
 * resources/views/mail/digest.blade.php, styly dodá Laravel (inline do HTML e-mailu).
 * Odhlášení jedním klepnutím (R51): odkaz v patičce a hlavičky List-Unsubscribe
 * a List-Unsubscribe-Post (RFC 8058, vyžaduje je Gmail i Yahoo). Hlídání na e-mail (R202) nemá
 * jméno ani Moje slevy: odkazy vedou na stránky produktů a patička na správu hlídání.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

namespace App\Mail;

use App\Domain\Account\MailingSubscriptions;
use App\Domain\EmailWatch\EmailWatchUrls;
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
    /** Předpona názvu kampaně u hlídání na e-mail (`utm_campaign=email-weekly`). */
    private const EMAIL_ONLY_CAMPAIGN = 'email-';

    /** První souhrn uživatele — nese všechno, co je v akci teď. */
    private readonly bool $isFirst;

    /**
     * @param  list<array{name: string, url?: string, offers: list<array{name: string, chain: string, price: int|null, discountPercent: int|null, validFrom: CarbonImmutable|null, validTo: CarbonImmutable, cardNote?: string|null}>}>  $groups  Hlídané položky s novými akcemi; validFrom jen u akce, která ještě nezačala (R76), url a cardNote jen u hlídání na e-mail (R202)
     */
    public function __construct(
        public readonly User $user,
        public readonly array $groups,
    ) {
        // Hned při vytvoření — po odeslání se čas souhrnu zapíše do stejného modelu
        $this->isFirst = $user->digest_sent_at === null;
    }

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
            'greeting' => $this->greeting(),
            'intro' => $this->intro(),
            // V prvním e-mailu hlídání na e-mail je všechno, co je v akci — „nových“ by mátlo
            'countKey' => $this->user->is_email_only && $this->isFirst ? 'app.digest.count_first' : 'app.digest.count',
            'items' => array_map(fn (array $item): array => [
                'name' => $item['name'],
                'url' => isset($item['url']) ? $this->campaignUrl($item['url']) : null,
                'offers' => array_map(fn (array $offer): array => [
                    'name' => $offer['name'],
                    'chain' => $offer['chain'],
                    'price' => $offer['price'] === null ? null : $prices->format($offer['price']),
                    'discountPercent' => $offer['discountPercent'],
                    'cardNote' => $offer['cardNote'] ?? null,
                    'validity' => $offer['validFrom'] === null
                        ? __('app.digest.valid_to', ['date' => $dates->format($offer['validTo'])])
                        : __('app.digest.valid_range', ['from' => $dates->format($offer['validFrom']), 'to' => $dates->format($offer['validTo'])]),
                ], array_slice($item['offers'], 0, $limit)),
                'total' => count($item['offers']),
                'more' => max(0, count($item['offers']) - $limit),
            ], $this->groups),
            // Odkazy do aplikace s UTM (R192) — odhlášení a správa hlídání ne, jsou podepsané
            'button' => $this->button(),
            'footer' => $this->footer(),
            'unsubscribeUrl' => $this->unsubscribeUrl(),
        ]);
    }

    /**
     * Pozdrav v 5. pádě („Ahoj, Romane!“, R47); hlídání na e-mail jméno nemá.
     */
    private function greeting(): string
    {
        return $this->user->is_email_only
            ? __('app.digest.greeting_plain')
            : __('app.digest.greeting', ['name' => app(CzechVocative::class)->firstName($this->user->name)]);
    }

    /**
     * Úvodní věta; první e-mail hlídání na e-mail nese všechno, co je v akci teď, ne jen nové.
     */
    private function intro(): string
    {
        return match (true) {
            ! $this->user->is_email_only => __('app.digest.intro'),
            $this->isFirst => __('app.digest.intro_email_first'),
            default => __('app.digest.intro_email'),
        };
    }

    /**
     * Hlavní tlačítko: Moje slevy, u hlídání na e-mail stránka produktu (s více produkty Všechny akce).
     *
     * @return array{label: string, url: string}
     */
    private function button(): array
    {
        if (! $this->user->is_email_only) {
            return ['label' => __('app.digest.button'), 'url' => $this->campaignUrl(route('home'))];
        }
        $productUrl = count($this->groups) === 1 ? $this->groups[0]['url'] ?? null : null;

        return ['label' => __('app.digest.button_email'), 'url' => $this->campaignUrl($productUrl ?? route('offers'))];
    }

    /**
     * Patička: proč e-mail chodí, odhlášení a nastavení (u hlídání na e-mail jeho správa).
     *
     * @return array{text: string, unsubscribeLabel: string, settingsLabel: string, settingsUrl: string}
     */
    private function footer(): array
    {
        $frequency = ['frequency' => mb_strtolower($this->user->digest_frequency->label())];

        return $this->user->is_email_only
            ? [
                'text' => __('app.digest.footer_email', $frequency),
                'unsubscribeLabel' => __('app.digest.unsubscribe_link_email'),
                'settingsLabel' => __('app.digest.settings_link_email'),
                'settingsUrl' => app(EmailWatchUrls::class)->manage($this->user),
            ]
            : [
                'text' => __('app.digest.footer', $frequency),
                'unsubscribeLabel' => __('app.digest.unsubscribe_link'),
                'settingsLabel' => __('app.digest.settings_link'),
                'settingsUrl' => $this->campaignUrl(route('account').'#souhrn'),
            ];
    }

    /**
     * Odkaz do aplikace s UTM souhrnu (R192), kampaň = frekvence souhrnu; hlídání na e-mail
     * s předponou, ať jde v GA4 porovnat s plnými účty.
     */
    private function campaignUrl(string $url): string
    {
        $frequency = $this->user->digest_frequency->value;

        return CampaignUrl::tag($url, Campaign::Digest, $this->user->is_email_only ? self::EMAIL_ONLY_CAMPAIGN.$frequency : $frequency);
    }

    /**
     * Podepsaná adresa odhlášení souhrnu bez přihlášení.
     */
    private function unsubscribeUrl(): string
    {
        return app(MailingSubscriptions::class)->unsubscribeUrl($this->user, MailingList::Digest);
    }
}
