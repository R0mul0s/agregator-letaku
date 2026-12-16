<?php

/**
 * Historie cen produktu katalogu napříč obchody (R198) pro jeho stránku `/akce/maslo`: nejnižší
 * cena za kilo, litr nebo kus v každém z posledních `letaky.price_history.weeks` týdnů, nejnižší
 * cena za celé období, obvyklá cena a jak často má produkt v akci který obchod.
 *
 * Zdrojem jsou akce, které jsme viděli (R10) — běžné ceny mimo akci neznáme. Porovnávají se akce
 * ve stejné jednotce jako v titulku a pruhu stránky (ProductOfferSummary); produkt, u kterého
 * většina akcí balení nemá nebo který je směs různého zboží po kusech, historii nemá. Skončené akce
 * s podezřelou cenou (PriceSpread — starší čtení balení, cizí zboží; nebo zlomek ceny, za kterou
 * obchod totéž zboží dává do akce jindy, R201) a jen v pár prodejnách (doprodej v jednom
 * hypermarketu) se vynechají, dnes platné ne: ty jsou vidět ve výpisu.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-15
 */

declare(strict_types=1);

namespace App\Domain\Offers;

use App\Domain\Matching\TextNormalizer;
use App\Domain\Offers\Quality\PriceSpread;
use App\Enums\Chain;
use App\Enums\PackageUnit;
use App\Enums\ScrapeStatus;
use App\Models\Offer;
use App\Models\ScrapeRun;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use stdClass;

/**
 * @phpstan-type Low array{price: int, chain: string, name: string, to: string}
 * @phpstan-type Week array{from: string, to: string, low: Low|null}
 * @phpstan-type ChainHistory array{chain: string, timeline: list<bool|null>, weeks: int, trackedWeeks: int, now: int|null, lowest: int, lastTo: string}
 * @phpstan-type History array{unitKey: string|null, weeks: list<Week>, offeredWeeks: int, now: int|null, isLowest: bool, isSteady: bool, lowest: Low, usual: int, highest: int, chains: list<ChainHistory>}
 */
final class ProductPriceHistory
{
    public function __construct(
        private readonly ProductOfferSummary $summaries,
        private readonly LocalCalendar $calendar,
        private readonly TextNormalizer $normalizer,
    ) {}

    /**
     * První týden období, které končí týdnem s tímto dnem.
     */
    public static function firstWeek(CarbonImmutable $today): IsoWeek
    {
        return IsoWeek::containing($today->subWeeks(config()->integer('letaky.price_history.weeks') - 1));
    }

    /**
     * Historie produktu; null, když je na ni málo dat (`letaky.price_history.product_min_weeks`
     * týdnů s akcí) nebo se ceny jeho akcí nedají porovnat. Ceny v haléřích za jednotku.
     *
     * @return History|null
     */
    public function for(int $productId): ?array
    {
        $today = $this->calendar->today();
        $trackedSince = $this->trackedSince($today);
        if ($trackedSince === []) {
            return null;
        }
        $offers = $this->offers($productId, $today);

        $summary = $this->summaries->for($productId);
        $group = $summary['group'] ?? self::commonGroup($offers);
        $offers = $offers->where('group', $group)->values();
        $spread = PriceSpread::of($offers->map(fn (stdClass $offer): int => $offer->unit_price));
        if ($offers->isEmpty() || ! self::isComparable($group, $spread)) {
            return null;
        }
        // Dnes platná akce zůstane i s podezřelou cenou — je vidět ve výpisu i v titulku
        $offers = $this->withoutImplausibleDrops($offers)
            ->filter(fn (stdClass $offer): bool => $offer->current || $spread?->isOutlier($offer->unit_price) !== true)
            ->values();

        $weeks = $this->weeks($offers, min($trackedSince), $today);
        $lows = array_values(array_filter(array_map(fn (array $week): ?int => $week['low']['price'] ?? null, $weeks)));
        if (count($lows) < config()->integer('letaky.price_history.product_min_weeks')) {
            return null;
        }

        // Z víc stejně levných ta poslední — „naposledy do 8. 11.“
        $lowest = $offers->sortBy([['unit_price', 'asc'], ['until', 'desc']])->firstOrFail();
        $now = $summary['from']['price'] ?? null;
        // Dnešní cena bývá vyšší než minimum tohoto týdne — levnější akce mohla skončit v úterý
        $highest = max([...$lows, $now ?? 0]);
        $isSteady = $highest === $lowest->unit_price;

        return [
            'unitKey' => $group === UnitPrice::SINGLE_PIECE_GROUP ? null : PackageUnit::from($group)->unitPriceKey(),
            'weeks' => $weeks,
            'offeredWeeks' => count($lows),
            'now' => $now,
            'isLowest' => $now !== null && $now <= $lowest->unit_price && ! $isSteady,
            // Celé období stejná cena — „nejlevněji“ by nic neřeklo
            'isSteady' => $isSteady,
            'lowest' => self::low($lowest),
            'usual' => (int) round((float) collect($lows)->median()),
            'highest' => $highest,
            'chains' => $this->chains($offers, $weeks, $trackedSince, $today),
        ];
    }

    /**
     * Akce produktu, které v období aspoň den platily, s cenou za jednotku. Bez modelů — u čaje
     * jsou jich stovky. Akce platí do `until`: do konce platnosti, nebo do stažení obchodem (R16).
     *
     * @return Collection<int, stdClass>
     */
    private function offers(int $productId, CarbonImmutable $today): Collection
    {
        return Offer::query()
            ->fromEnabledChains()
            ->join('offer_product', 'offer_product.offer_id', '=', 'offers.id')
            ->where('offer_product.product_id', $productId)
            ->where('offers.valid_to', '>=', self::firstWeek($today)->monday()->toDateString())
            ->where('offers.valid_from', '<=', $today->toDateString())
            ->toBase()
            ->selectRaw(
                'offers.name, offers.chain, offers.quantity, offers.unit, offers.valid_from, offers.valid_to, offers.withdrawn_at, '
                .Offer::PUBLIC_PRICE_SQL.' AS public_price, '
                .'(SELECT COUNT(*) FROM offer_stores WHERE offer_stores.offer_id = offers.id) AS store_count',
            )
            ->orderBy('offers.id')
            ->get()
            ->each(function (stdClass $row) use ($today): void {
                $unit = $row->unit === null ? null : PackageUnit::from($row->unit);
                $quantity = $row->quantity === null ? null : (float) $row->quantity;
                $row->group = UnitPrice::comparisonGroup($quantity, $unit);
                $row->unit_price = UnitPrice::of($row->public_price === null ? null : (int) $row->public_price, $quantity, $unit);
                $row->until = $row->withdrawn_at === null
                    ? $row->valid_to
                    : min($row->valid_to, $this->calendar->dateOfInstant(CarbonImmutable::parse($row->withdrawn_at))->toDateString());
                $row->current = $row->withdrawn_at === null && $row->valid_to >= $today->toDateString();
            })
            // Akce stažená dřív, než začala platit, nikdy neplatila
            ->filter(fn (stdClass $row): bool => $row->unit_price > 0 && $row->until >= $row->valid_from)
            ->filter(fn (stdClass $row): bool => $row->current || ! self::isLocal((int) $row->store_count))
            ->values();
    }

    /**
     * Platí akce jen v pár prodejnách? Bez prodejen (0) platí v celém obchodě.
     */
    private static function isLocal(int $storeCount): bool
    {
        return $storeCount > 0 && $storeCount < config()->integer('letaky.price_history.min_stores');
    }

    /**
     * Bez skončených akcí za zlomek ceny, za kterou obchod stejné zboží (název a balení) dává do akce
     * jindy — spíš chyba v datech obchodu než sleva (Heffron Cremoso za 79,90 místo 219,90 Kč, R201).
     *
     * @param  Collection<int, stdClass>  $offers
     * @return Collection<int, stdClass>
     */
    private function withoutImplausibleDrops(Collection $offers): Collection
    {
        $minRatio = config()->float('letaky.price_history.same_item_min_ratio');
        $minOffers = config()->integer('letaky.price_history.same_item_min_offers');

        return $offers
            ->groupBy(fn (stdClass $offer): string => implode('|', [$offer->chain, $offer->quantity, $offer->unit, $this->normalizer->normalize($offer->name)]))
            ->flatMap(function (Collection $sameItem) use ($minRatio, $minOffers): Collection {
                $lowestPlausible = $sameItem->count() < $minOffers ? 0.0 : $minRatio * (float) $sameItem->median('unit_price');

                return $sameItem->filter(fn (stdClass $offer): bool => $offer->current || $offer->unit_price >= $lowestPlausible);
            })
            ->values();
    }

    /**
     * Nejlevnější akce do výstupu: cena za jednotku, obchod, název a do kdy platila.
     *
     * @return Low
     */
    private static function low(stdClass $offer): array
    {
        return ['price' => $offer->unit_price, 'chain' => $offer->chain, 'name' => $offer->name, 'to' => $offer->until];
    }

    /**
     * Nejčastější skupina jednotek — pro produkt bez dnes platné akce.
     *
     * @param  Collection<int, stdClass>  $offers
     */
    private static function commonGroup(Collection $offers): string
    {
        return (string) $offers->countBy('group')->sortDesc()->keys()->first(default: UnitPrice::NO_PACKAGE_GROUP);
    }

    /**
     * Dá se cena za jednotku porovnat v čase? Bez balení ne. Zboží po jednom kusu jen s podobnými
     * cenami: avokádo ano, „Nářadí“ nebo „LEGO“ jsou pokaždé jiné věci.
     */
    private static function isComparable(string $group, ?PriceSpread $spread): bool
    {
        return match ($group) {
            UnitPrice::NO_PACKAGE_GROUP => false,
            UnitPrice::SINGLE_PIECE_GROUP => $spread !== null && $spread->ratio <= config()->float('letaky.price_history.single_piece_max_spread'),
            default => true,
        };
    }

    /**
     * Nejlevnější akce každého týdne od nejstaršího po tento; týden bez akce má `low` null.
     *
     * @param  Collection<int, stdClass>  $offers
     * @return list<Week>
     */
    private function weeks(Collection $offers, IsoWeek $first, CarbonImmutable $today): array
    {
        // Ze stejně levných ta, která platí nejdéle — v tomto týdnu raději dnes platná než skončená
        $byPrice = $offers->sortBy([['unit_price', 'asc'], ['until', 'desc']]);
        $last = IsoWeek::containing($today);

        $weeks = [];
        for ($week = $first; ! $last->isBefore($week); $week = $week->next()) {
            $low = $byPrice->first(fn (stdClass $offer): bool => self::isOfferedIn($offer, $week));
            $weeks[] = [
                'from' => $week->monday()->toDateString(),
                'to' => $week->sunday()->toDateString(),
                'low' => $low === null ? null : self::low($low),
            ];
        }

        return $weeks;
    }

    /**
     * Obchody, které měly produkt v období v akci: ve kterých týdnech (null = obchod jsme ještě
     * nesledovali), za kolik teď, za kolik nejníž a do kdy naposledy. Nejdřív ty, kde je v akci
     * teď, od nejnižší dnešní ceny.
     *
     * @param  Collection<int, stdClass>  $offers
     * @param  list<Week>  $weeks
     * @param  array<string, IsoWeek>  $trackedSince
     * @return list<ChainHistory>
     */
    private function chains(Collection $offers, array $weeks, array $trackedSince, CarbonImmutable $today): array
    {
        return array_values($offers
            ->groupBy('chain')
            ->map(function (Collection $rows, string $chain) use ($weeks, $trackedSince, $today): array {
                $since = $trackedSince[$chain] ?? IsoWeek::containing($today);
                $timeline = array_map(function (array $week) use ($rows, $since): ?bool {
                    $isoWeek = IsoWeek::containing($this->calendar->date($week['from']));

                    return $isoWeek->isBefore($since) ? null : $rows->contains(fn (stdClass $offer): bool => self::isOfferedIn($offer, $isoWeek));
                }, $weeks);

                return [
                    'chain' => $chain,
                    'timeline' => $timeline,
                    'weeks' => count(array_filter($timeline)),
                    'trackedWeeks' => count(array_filter($timeline, is_bool(...))),
                    'now' => $rows->where('current', true)->min('unit_price'),
                    'lowest' => (int) $rows->min('unit_price'),
                    'lastTo' => (string) $rows->max('until'),
                ];
            })
            ->sortBy([
                fn (array $a, array $b): int => ($a['now'] ?? PHP_INT_MAX) <=> ($b['now'] ?? PHP_INT_MAX),
                ['lowest', 'asc'],
                ['chain', 'asc'],
            ])
            ->all());
    }

    /**
     * Platila akce aspoň den v týdnu?
     */
    private static function isOfferedIn(stdClass $offer, IsoWeek $week): bool
    {
        return $offer->valid_from <= $week->sunday()->toDateString() && $offer->until >= $week->monday()->toDateString();
    }

    /**
     * Od kterého týdne období obchody sledujeme (první úspěšné stažení) — týdny před ním by vypadaly
     * jako týdny bez akce.
     *
     * @return array<string, IsoWeek>
     */
    private function trackedSince(CarbonImmutable $today): array
    {
        $first = self::firstWeek($today);

        return ScrapeRun::query()
            ->where('status', ScrapeStatus::Succeeded)
            ->whereIn('chain', Chain::enabled())
            ->toBase()
            ->selectRaw('chain, MIN(started_at) AS first_at')
            ->groupBy('chain')
            ->pluck('first_at', 'chain')
            ->map(function (string $instant) use ($first): IsoWeek {
                $week = IsoWeek::containing($this->calendar->dateOfInstant(CarbonImmutable::parse($instant)));

                return $week->isBefore($first) ? $first : $week;
            })
            ->all();
    }
}
