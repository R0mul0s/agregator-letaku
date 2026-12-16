<?php

/**
 * Správa hlídání na e-mail (R202) z podepsaného odkazu v patičce e-mailu: co se hlídá, jak často
 * chodí e-mail, zrušení a odkaz na dokončení účtu. Zrušení účet jen na e-mail rovnou smaže.
 * Adresa už s plným účtem vede na Hlídám (a přes přihlášení).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Account\Actions\DeleteAccount;
use App\Domain\EmailWatch\Actions\SendAccountLink;
use App\Domain\EmailWatch\EmailWatchForm;
use App\Domain\EmailWatch\EmailWatchSession;
use App\Domain\EmailWatch\EmailWatchUrls;
use App\Domain\Offers\OfferPages;
use App\Enums\DigestFrequency;
use App\Models\User;
use App\Models\WatchItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EmailWatchManageController extends Controller
{
    /** Kód stavu po změně četnosti — toast (lang: ui.toast.messages). */
    public const STATUS_SAVED = 'email-watch-saved';

    /** Kód stavu po odeslání odkazu na dokončení účtu — toast. */
    public const STATUS_ACCOUNT_LINK = 'email-watch-account-link';

    public function __construct(
        private readonly EmailWatchUrls $urls,
        private readonly EmailWatchSession $session,
        private readonly DeleteAccount $deleteAccount,
    ) {}

    /**
     * Hlídané položky, četnost a adresy změn. Otevření si adresu zapamatuje pro tuhle relaci —
     * další produkt pak přibude bez potvrzovacího e-mailu.
     */
    public function show(Request $request, User $user, OfferPages $pages): Response|RedirectResponse
    {
        if (! $user->is_email_only) {
            return to_route('watch-items.index');
        }
        $this->session->remember($request, $user);

        return Inertia::render('EmailWatchManage', [
            'email' => $user->email,
            'frequency' => $user->digest_frequency->value,
            'frequencies' => EmailWatchForm::frequencyOptions(),
            'items' => $user->watchItems()->orderBy('name')->get()->map(fn (WatchItem $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'url' => $item->product_id === null ? null : $pages->productUrl($item->product_id),
                'removeUrl' => $this->urls->removeItem($user, $item),
            ])->all(),
            'urls' => [
                // Stejná adresa pro změnu četnosti (PUT) i zrušení všeho (DELETE)
                'manage' => $this->urls->manage($user),
                'accountLink' => $this->urls->requestAccountLink($user),
                'offers' => route('offers', absolute: false),
            ],
        ]);
    }

    /**
     * Změní, jak často e-mail chodí.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        if (! $user->is_email_only) {
            return to_route('watch-items.index');
        }
        $data = $request->validate(['frequency' => ['required', Rule::in(EmailWatchForm::frequencies())]]);
        $user->forceFill(['digest_frequency' => DigestFrequency::from($data['frequency'])])->save();

        return redirect()->to($this->urls->manage($user))->with('status', self::STATUS_SAVED);
    }

    /**
     * Přestane hlídat jednu položku; s poslední zruší hlídání celé — účet bez položek by jen držel
     * adresu, na kterou není co posílat.
     */
    public function destroyItem(Request $request, User $user, WatchItem $watchItem): RedirectResponse
    {
        if (! $user->is_email_only) {
            return to_route('watch-items.index');
        }
        abort_unless($watchItem->user_id === $user->id, 404);
        $watchItem->delete();
        if ($user->watchItems()->doesntExist()) {
            return $this->destroy($request, $user);
        }

        return redirect()->to($this->urls->manage($user))->with('status', WatchItemController::STATUS_REMOVED);
    }

    /**
     * Zruší hlídání a smaže adresu se vším, co k ní patří.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if (! $user->is_email_only) {
            return to_route('watch-items.index');
        }
        $this->deleteAccount->handle($user);
        $this->session->forget($request);

        return to_route('email-watch.cancelled');
    }

    /**
     * Pošle na adresu odkaz na dokončení účtu. Rovnou na formulář pustit nesmí — odkaz na správu
     * může mít i ten, komu majitel e-mail přeposlal.
     *
     * @throws ValidationException Vyčerpaný limit e-mailů nebo výpadek odesílání
     */
    public function sendAccountLink(User $user, SendAccountLink $send): RedirectResponse
    {
        if (! $user->is_email_only) {
            return to_route('watch-items.index');
        }
        $send->handle($user);

        return redirect()->to($this->urls->manage($user))->with('status', self::STATUS_ACCOUNT_LINK);
    }
}
