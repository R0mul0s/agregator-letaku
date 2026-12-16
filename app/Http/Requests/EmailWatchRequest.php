<?php

/**
 * Formulář hlídání na e-mail (R202, EmailWatchSheet.vue): adresa, produkt katalogu a četnost.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\EmailWatch\EmailWatchForm;
use App\Domain\EmailWatch\EmailWatchToken;
use App\Enums\DigestFrequency;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmailWatchRequest extends FormRequest
{
    /** Délka sloupce `users.email`. */
    private const EMAIL_MAX_LENGTH = 255;

    /**
     * E-mail malými písmeny a bez mezer okolo (našeptávač telefonu je rád přidá).
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim($this->string('email')->toString()))]);
    }

    /**
     * Pravidla validace.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:'.self::EMAIL_MAX_LENGTH],
            'product_id' => ['required', 'integer', Rule::exists(Product::class, 'id')],
            'frequency' => ['required', Rule::in(EmailWatchForm::frequencies())],
        ];
    }

    /**
     * Žádost pro potvrzovací odkaz.
     */
    public function token(): EmailWatchToken
    {
        return new EmailWatchToken(
            $this->string('email')->toString(),
            $this->integer('product_id'),
            DigestFrequency::from($this->string('frequency')->toString()),
        );
    }
}
