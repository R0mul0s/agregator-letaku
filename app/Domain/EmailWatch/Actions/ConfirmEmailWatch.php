<?php

/**
 * Potvrzení hlídání na e-mail (R202) — majitel adresy ji prokázal odkazem z e-mailu. Nová adresa
 * dostane účet jen na e-mail (bez jména a hesla), účet jen na e-mail další položku a plný účet
 * taky; plnému se souhrn zapne, jen když ho má vypnutý — jeho vlastní nastavení se nemění.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\EmailWatch\Actions;

use App\Domain\Account\Actions\ClaimUnverifiedAccount;
use App\Domain\Account\Actions\SetUpNewAccount;
use App\Domain\EmailWatch\ConfirmedEmailWatch;
use App\Domain\EmailWatch\EmailWatchToken;
use App\Domain\Matching\Actions\AddWatchItem;
use App\Enums\DigestFrequency;
use App\Enums\LoyaltyProgram;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ConfirmEmailWatch
{
    /** Klíč chyby, když hlídání přidat nejde (EmailWatchConfirm.vue). */
    public const ERROR_KEY = 'watch';

    public function __construct(
        private SetUpNewAccount $setUp,
        private ClaimUnverifiedAccount $claim,
        private AddWatchItem $addWatchItem,
    ) {}

    /**
     * Začne hlídat produkt pro majitele adresy. Opakované potvrzení nic nezdvojí.
     *
     * @param  User|null  $current  Přihlášený v prohlížeči, kde se potvrzuje
     *
     * @throws ValidationException Plný počet hlídaných položek
     */
    public function handle(EmailWatchToken $token, Product $product, ?User $current = null): ConfirmedEmailWatch
    {
        $user = User::query()->where('email', $token->email)->first() ?? $this->createAccount($token);
        $claimed = $this->verifyOwner($user, $current);
        $this->ensureRoom($user, $product);

        DB::transaction(function () use ($user, $product, $token): void {
            $item = ($this->addWatchItem)($user, [
                'name' => $product->name,
                'product_id' => $product->id,
                'keywords' => null,
                'variant_keywords' => null,
                'exclude_keywords' => null,
            ]);

            if ($user->is_email_only) {
                $user->forceFill([
                    'digest_frequency' => $token->frequency,
                    // Nová položka: první e-mail s tím, co je v akci teď, přijde hned s dalším cronem
                    ...($item->wasRecentlyCreated ? ['digest_sent_at' => null] : []),
                ])->save();
            } elseif ($user->digest_frequency === DigestFrequency::Off) {
                $user->forceFill(['digest_frequency' => $token->frequency])->save();
            }
        });

        return new ConfirmedEmailWatch($user, $product, $claimed);
    }

    /**
     * Založí účet jen na e-mail. Všechny věrnostní karty: nevíme, které člověk má, a bez nich
     * by akce jen s kartou vůbec nepřišly — e-mail u ceny uvede, že platí s kartou. Souběžné
     * potvrzení (dvojklik, dvě karty) narazí na jedinečnou adresu a vezme už založený účet.
     */
    private function createAccount(EmailWatchToken $token): User
    {
        try {
            return DB::transaction(function () use ($token): User {
                $user = new User(['name' => '', 'email' => $token->email, 'loyalty_programs' => LoyaltyProgram::cases()]);
                $user->forceFill([
                    'is_email_only' => true,
                    'email_verified_at' => $user->freshTimestamp(),
                    'digest_frequency' => $token->frequency,
                ])->save();
                // Souhlas s podmínkami je v textu u tlačítka potvrzení; obchodní sdělení ne
                $this->setUp->handle($user, false);

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            return User::query()->where('email', $token->email)->firstOrFail();
        }
    }

    /**
     * Neověřený účet mohl založit kdokoli (R170) — majitel adresy ho převezme. Když je do něj
     * v tomhle prohlížeči přihlášený, založil ho sám a stačí adresu ověřit; heslo mu zůstane.
     */
    private function verifyOwner(User $user, ?User $current): bool
    {
        if ($user->hasVerifiedEmail()) {
            return false;
        }
        if ($current !== null && $current->is($user)) {
            $user->markEmailAsVerified();

            return false;
        }
        $this->claim->handle($user);

        return true;
    }

    /**
     * Limit hlídaných položek platí i tady; produkt, který už hlídá, projde.
     *
     * @throws ValidationException
     */
    private function ensureRoom(User $user, Product $product): void
    {
        $limit = config()->integer('letaky.watch.max_items_per_user');
        if ($user->watchItems()->count() >= $limit && ! $user->watchItems()->where('product_id', $product->id)->exists()) {
            throw ValidationException::withMessages([self::ERROR_KEY => __('app.ui.watch.limit', ['count' => $limit])]);
        }
    }
}
