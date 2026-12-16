<?php

/**
 * Kontroly hlídání (R115): stahování akcí obchodů (`/health/imports`) a ostatní úlohy cronu
 * (`/health/tasks`) — seznamy akcí prodejen, kanály upozornění, úklid a kategorie. Sdílí je
 * odpovědi pro monitoring a upozornění adminům na výpadek (RecordHealthAlerts, R126).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-10
 */

declare(strict_types=1);

namespace App\Support;

use App\Domain\Offers\LocalCalendar;
use App\Domain\Sources\SourceRegistry;
use App\Enums\Chain;
use App\Enums\CronTask;
use App\Models\Offer;
use App\Models\ScrapeRun;
use App\Models\Store;
use App\Models\TaskHeartbeat;
use Carbon\CarbonImmutable;

final readonly class HealthChecks
{
    public function __construct(
        private SourceRegistry $sources,
        private LocalCalendar $calendar,
    ) {}

    /**
     * Každý obchod se zdrojem: úspěšné stažení novější než limit a aspoň jedna akce platná dnes
     * (R200) — po konci letáku by obchod bez nového byl prázdný a stažení by přitom ještě nebylo staré.
     */
    public function imports(): HealthReport
    {
        $report = new HealthReport;
        $withoutOffers = $this->chainsWithoutOffers();
        foreach ($this->sources->chainsWithOffers() as $chain) {
            $isEmpty = in_array($chain, $withoutOffers, true);
            $report->check(
                $chain->label(),
                ScrapeRun::lastFinishedAt(chain: $chain),
                config()->integer('letaky.health.max_import_age_hours'),
                $isEmpty ? 'app.health.no_offers' : 'app.health.outage',
                failing: $isEmpty,
            );
        }

        return $report;
    }

    /**
     * Obchody bez jediné dnes platné akce. Před `missing_offers_from_hour` žádné — leták mohl
     * skončit o půlnoci a nový se stahuje až ráno.
     *
     * @return list<Chain>
     */
    private function chainsWithoutOffers(): array
    {
        $now = CarbonImmutable::now()->setTimezone(config()->string('letaky.display_timezone'));
        if ($now->hour < config()->integer('letaky.health.missing_offers_from_hour')) {
            return [];
        }

        $today = $this->calendar->today();
        $withOffers = Offer::query()
            ->active()
            ->notExpired($today)
            ->where('valid_from', '<=', $today->toDateString())
            ->toBase()
            ->distinct()
            ->pluck('chain')
            ->all();

        return array_values(array_filter($this->sources->chainsWithOffers(), fn (Chain $chain): bool => ! in_array($chain->value, $withOffers, true)));
    }

    /**
     * Seznamy akcí prodejen (R49, podle podílu čerstvých `stores.offer_keys_fetched_at`, R170) a úlohy cronu podle
     * `task_heartbeats`: úspěšný běh novější než limit úlohy.
     */
    public function tasks(): HealthReport
    {
        $report = new HealthReport;
        foreach ($this->sources->chainsWithStores() as $chain) {
            $report->check(
                __('app.health.store_lists', ['chain' => $chain->label()]),
                Store::lastListFetchedAt($chain),
                config()->integer("letaky.sources.{$chain->value}.store_lists_health_hours"),
                'app.health.outage',
            );
        }

        $heartbeats = TaskHeartbeat::query()->get()->keyBy(fn (TaskHeartbeat $heartbeat): string => $heartbeat->task->value);
        foreach (CronTask::cases() as $task) {
            $heartbeat = $heartbeats->get($task->value);
            $report->check($task->label(), $heartbeat?->succeeded_at, $task->maxAgeHours(), 'app.health.task_outage', $heartbeat?->failed_at);
        }

        return $report;
    }
}
