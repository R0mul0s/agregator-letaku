<?php

/**
 * Upozornění adminům na vyčerpaný společný limit e-mailů hlídání na e-mail (R203): další zájemce
 * už odkaz nedostal. Buď je o hlídání velký zájem, nebo formulář zneužívají roboti z mnoha adres —
 * jiné limity ani ochrana formuláře je nezastaví. Trvající stav se ozve jednou za
 * `limit_alert_repeat_hours`, ne při každém odmítnutém pokusu.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\EmailWatch;

use App\Domain\Notifications\AdminAlerts;
use App\Enums\NotificationKind;
use Illuminate\Support\Facades\Cache;
use Throwable;

final readonly class EmailWatchLimitAlert
{
    /** Cache: admini o vyčerpaném limitu vědí. */
    private const CACHE_KEY = 'email-watch.limit-alerted';

    public function __construct(private AdminAlerts $alerts) {}

    /**
     * Upozorní adminy (centrum upozornění a hned telefon), pokud o limitu ještě nevědí. Chyba
     * upozornění návštěvníkovi formulář nepokazí — zapíše se do logu.
     */
    public function send(): void
    {
        try {
            if (! Cache::add(self::CACHE_KEY, true, now()->addHours(config()->integer('letaky.email_watch.limit_alert_repeat_hours')))) {
                return;
            }

            $this->alerts->send(
                NotificationKind::SystemAlert,
                __('app.notifications.email_watch_limit.title'),
                __('app.notifications.email_watch_limit.body', ['limit' => config()->integer('letaky.email_watch.emails_per_hour_total')]),
                null,
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
