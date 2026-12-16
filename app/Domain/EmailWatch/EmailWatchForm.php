<?php

/**
 * Data formuláře hlídání na e-mail (R202, EmailWatchSheet.vue) pro stránky s tlačítkem „Hlídat“:
 * adresa odeslání, ochrana proti robotům, odkazy na podmínky a zásady, nabízené četnosti a adresa
 * zapamatovaná v relaci.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\EmailWatch;

use App\Domain\Account\RegistrationGuard;
use App\Enums\DigestFrequency;
use Illuminate\Http\Request;

final readonly class EmailWatchForm
{
    public function __construct(
        private RegistrationGuard $guard,
        private EmailWatchSession $session,
    ) {}

    /**
     * Je hlídání na e-mail zapnuté (letaky.email_watch.enabled)?
     */
    public static function enabled(): bool
    {
        return config()->boolean('letaky.email_watch.enabled');
    }

    /**
     * Data formuláře; null = přihlášený nebo vypnutá funkce, „Hlídat“ funguje po staru.
     *
     * @return array<string, mixed>|null
     */
    public function toArray(Request $request): ?array
    {
        if (! self::enabled() || $request->user() !== null) {
            return null;
        }

        $known = $this->session->user($request);

        return [
            'submitUrl' => route('email-watch.request', absolute: false),
            'guard' => [
                'tokenField' => RegistrationGuard::TOKEN_FIELD,
                'token' => $this->guard->token(),
                'trapField' => RegistrationGuard::TRAP_FIELD,
            ],
            'termsUrl' => route('legal.terms', absolute: false),
            'privacyUrl' => route('legal.privacy', absolute: false),
            'frequencies' => self::frequencyOptions(),
            'email' => $known->email ?? '',
            'frequency' => $known?->digest_frequency->value ?? config()->string('letaky.email_watch.default_frequency'),
        ];
    }

    /**
     * Nabízené četnosti e-mailů (letaky.email_watch.frequencies).
     *
     * @return list<string>
     */
    public static function frequencies(): array
    {
        /** @var list<string> $frequencies */
        $frequencies = config()->array('letaky.email_watch.frequencies');

        return $frequencies;
    }

    /**
     * Četnosti s názvy pro výběr.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function frequencyOptions(): array
    {
        return array_map(
            fn (string $value): array => ['value' => $value, 'label' => DigestFrequency::from($value)->label()],
            self::frequencies(),
        );
    }
}
