<?php

/**
 * Žádost o hlídání na e-mail (R202) zabalená do odkazu v potvrzovacím e-mailu: adresa, produkt,
 * četnost a konec platnosti, šifrované klíčem aplikace. Před potvrzením se tak o adrese nic
 * neukládá — kdo ji zadal omylem nebo za někoho jiného, žádnou stopu nezanechá.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\EmailWatch;

use App\Enums\DigestFrequency;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

final readonly class EmailWatchToken
{
    public function __construct(
        public string $email,
        public int $productId,
        public DigestFrequency $frequency,
    ) {}

    /**
     * Text do parametru adresy — base64 bez znaků, které by adresa musela kódovat.
     */
    public function encode(): string
    {
        $expiresAt = CarbonImmutable::now()->addHours(config()->integer('letaky.email_watch.confirm_link_hours'))->getTimestamp();
        $payload = json_encode([$this->email, $this->productId, $this->frequency->value, $expiresAt], JSON_THROW_ON_ERROR);

        return rtrim(strtr(Crypt::encryptString($payload), '+/', '-_'), '=');
    }

    /**
     * Žádost z odkazu; null = propadlý, poškozený nebo podvržený.
     */
    public static function decode(string $token): ?self
    {
        try {
            $payload = json_decode(Crypt::decryptString(strtr($token, '-_', '+/')), true);
        } catch (DecryptException) {
            return null;
        }

        // Jiný text zašifrovaný klíčem aplikace (čas načtení formuláře) žádost není
        if (! is_array($payload) || count($payload) !== 4) {
            return null;
        }
        [$email, $productId, $frequencyValue, $expiresAt] = $payload;
        $frequency = is_string($frequencyValue) ? DigestFrequency::tryFrom($frequencyValue) : null;
        if (! is_string($email) || ! is_int($productId) || ! is_int($expiresAt) || $frequency === null) {
            return null;
        }

        return $expiresAt >= CarbonImmutable::now()->getTimestamp() ? new self($email, $productId, $frequency) : null;
    }
}
