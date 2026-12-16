<?php

/**
 * Přehled všech aktuálních akcí s hledáním. Stránkování čísly i „Načíst další“ (R43):
 * načtený rozsah stránek je v adrese (?od=1&strana=3), takže obnovení i návrat zpět
 * ukážou totéž. Hledání podle relevance, filtr produktu z našeptávače a oprava
 * překlepu, když text nic nenajde (R71); jen akce, které ještě nezačaly (R76); víc obchodů
 * najednou (přihlášený má předvybrané sledované) a bez akcí jen z e-shopu (R82). Jeden
 * obchod a produkt katalogu mají čistou adresu `/akce/lidl`, `/akce/pivo` (R94). Řazení na výběr
 * a přihlášenému nastavení Mých obchodů — prodejny, karty, e-shop — s počtem skrytých akcí (R100);
 * jen brzy končící, nové a slevy od procent (R101); oddělení katalogu (R102).
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Catalog\SearchMisses;
use App\Domain\Catalog\WatchTargets;
use App\Domain\Chains\ChainCatalog;
use App\Domain\EmailWatch\EmailWatchForm;
use App\Domain\Offers\OfferDepartments;
use App\Domain\Offers\OfferFeed;
use App\Domain\Offers\OfferFilters;
use App\Domain\Offers\OfferPages;
use App\Domain\Offers\OfferPresenter;
use App\Domain\Offers\OfferSearch;
use App\Domain\Offers\PriceHistory;
use App\Domain\Offers\ProductOfferSummary;
use App\Domain\Offers\ProductPriceHistory;
use App\Domain\Offers\SearchVocabulary;
use App\Domain\Offers\UserPricing;
use App\Enums\Chain;
use App\Enums\OfferListSort;
use App\Enums\SearchMissSource;
use App\Enums\StoreFormat;
use App\Http\Requests\OffersRequest;
use App\Http\Responses\RegisterResponse;
use App\Models\FollowedChain;
use App\Models\Offer;
use App\Models\Product;
use App\Models\User;
use App\Support\Pagination\PaginationLinks;
use App\Support\Seo\SeoMeta;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class OffersController extends Controller
{
    /**
     * Zobrazí neskončené akce odpovídající hledání, v načteném rozsahu stránek. Stará adresa
     * jednoho obchodu nebo produktu (`?chain=lidl`, `?produkt=12`) přesměruje na čistou (R94).
     */
    public function __invoke(OffersRequest $request, OfferSearch $search, OfferPresenter $presenter, PriceHistory $priceHistory, WatchTargets $watchTargets, SearchVocabulary $vocabulary, OfferPages $pages, OfferDepartments $departments, ProductOfferSummary $productSummary, ProductPriceHistory $productHistory, UserPricing $pricing, ChainCatalog $chainCatalog, SearchMisses $misses): Response|RedirectResponse
    {
        abort_if($request->pathTarget() === null, HttpResponse::HTTP_NOT_FOUND);
        $cleanUrl = $this->cleanUrl($request, $pages);
        if ($cleanUrl !== null) {
            return redirect($cleanUrl, HttpResponse::HTTP_MOVED_PERMANENTLY);
        }

        $text = $request->searchText();
        $productId = $request->productId();
        $offerFilters = $request->filters();
        $query = $search->query($text, $offerFilters);
        $total = $query->count();
        // Překlep (R71): hledání nic nenašlo, ale opravený text ano — ukáže se rovnou výsledek
        // opraveného s upozorněním
        $correction = null;
        if ($total === 0 && $text !== null) {
            $corrected = $vocabulary->correct($text);
            $correctedQuery = $corrected === null ? null : $search->query($corrected, $offerFilters);
            $correctedTotal = $correctedQuery?->count() ?? 0;
            if ($correctedQuery !== null && $correctedTotal > 0) {
                $correction = ['original' => $text, 'corrected' => $corrected];
                $query = $correctedQuery;
                $total = $correctedTotal;
            }
        }
        // Přihlášený uvidí u akce, která neplatí všude, ve kterých jeho prodejnách platí (R49)
        $storeCodes = $request->user()?->selectedStoreCodes() ?? [];
        $window = $request->pageWindow(config()->integer('letaky.offers.per_page'));
        $window = $window->within($window->lastPage($total));
        // Hledání a zvolené filtry, které odkazy stránkování zachovají (obchod a produkt v čisté adrese)
        $chosenFilters = $request->chosenFilters();
        $searchText = $correction['corrected'] ?? $text;
        $sort = OfferSearch::sortFor($searchText, $offerFilters);
        // „Načíst další“ (R106): jen nová stránka, Inertia ji připojí pod načtené — dřív se
        // posílal celý rozsah znovu (na desáté stránce ~420 kB)
        $appending = $request->appendsPage($window, 'offers');
        if ($total === 0 && $text !== null && ! $appending) {
            $this->recordMiss($request, $text, $search, $vocabulary, $misses);
        }
        $fetched = $appending ? $window->lastOnly() : $window;
        $offers = $query->offset($fetched->offset())->limit($fetched->limit())->get();
        // „Je to opravdu sleva?“ (R59) — jedním dotazem pro celou stránku
        $history = $priceHistory->forOffers($offers);
        // „Hlídat“ z karty (R60): produkt katalogu akce, nebo její název jako vlastní slova
        $user = $request->user();
        $targets = $watchTargets->forOffers($offers, $user instanceof User ? $user : null);
        $productName = $productId === null ? null : Product::query()->whereKey($productId)->value('name');
        $offersPage = [
            'data' => $offers
                ->map(fn (Offer $offer): array => [
                    ...$presenter->toPage($offer, $storeCodes, $history[$offer->id] ?? null),
                    'watchTarget' => $targets[$offer->id] ?? null,
                    // Přihlášený vidí cenu, kterou zaplatí — s kartou, kterou má v Mých obchodech (R163)
                    ...($user instanceof User ? ['userPrice' => $pricing->price($user, $offer)] : []),
                ])
                ->all(),
            'total' => $total,
        ];

        return Inertia::render('Offers', [
            // Nadpis podle obchodu nebo produktu, stejný jako pro vyhledávače (R94)
            'heading' => app(SeoMeta::class)->heading($request),
            'searchUrl' => route('offers', absolute: false),
            'suggestUrl' => route('offers.suggestions', absolute: false),
            'suggestMinLength' => config()->integer('letaky.offers.suggest_min_length'),
            'watchUrls' => [
                'store' => route('watch-items.store', absolute: false),
                'index' => route('watch-items.index', absolute: false),
                'register' => route('register', absolute: false),
                'prefillParameter' => WatchItemController::PREFILL_PARAMETER,
                'watchParameter' => RegisterResponse::WATCH_PARAMETER,
                'stayField' => WatchItemController::STAY_FIELD,
                // Nepřihlášený: hlídat stačí na e-mail, bez hesla (R202); null = po staru na registraci
                'emailWatch' => app(EmailWatchForm::class)->toArray($request),
            ],
            'offers' => $appending
                ? Inertia::merge($offersPage)->append('data', 'id')
                : $offersPage,
            'pagination' => [
                ...PaginationLinks::for($window, $total, fn (int $page, ?int $from): string => $pages->url($chosenFilters, [
                    // Zvolené „všechny obchody“ — bez parametru by přihlášený na další stránce dostal sledované
                    OffersRequest::CHAIN => $request->allChainsChosen() ? OfferFilters::ALL_CHAINS : null,
                    'q' => $searchText,
                    ...PaginationLinks::parameters($page, $from, OffersRequest::PAGE, OffersRequest::FROM_PAGE),
                ])),
                'append' => PaginationLinks::append(['offers', 'pagination']),
            ],
            'filters' => [
                'q' => $text ?? '',
                // Vybrané obchody (prázdné = všechny) — přihlášený bez volby vidí své sledované
                OffersRequest::CHAIN => array_map(fn (Chain $chain): string => $chain->value, $offerFilters->chains),
                OffersRequest::PRODUCT => $productId ?? '',
                OffersRequest::UPCOMING => $request->upcomingOnly(),
                OffersRequest::WITHOUT_ESHOP => $request->withoutEshop(),
                // Zvolené řazení ('' = podle situace) a zapnuté nastavení Mých obchodů (R100)
                OffersRequest::SORT => $request->sort()->value ?? '',
                OffersRequest::SHOPPING_PREFERENCES => $offerFilters->preferencesOf !== null,
                // Končí brzy, nové, sleva od ('' = všechny akce) (R101)
                OffersRequest::ENDING_SOON => $offerFilters->endingSoon,
                OffersRequest::FRESH => $offerFilters->freshOnly,
                OffersRequest::MIN_DISCOUNT => $offerFilters->minDiscount ?? '',
                // Oddělení katalogu jako část adresy ('' = všechna, R102)
                OffersRequest::DEPARTMENT => $offerFilters->department === null ? '' : OfferDepartments::slug($offerFilters->department),
                // Typ prodejny a vybrané prodejny nepřihlášeného (R164)
                OffersRequest::STORE_FORMAT => $request->filled(OffersRequest::STORE_FORMAT) ? $request->string(OffersRequest::STORE_FORMAT)->toString() : '',
                OffersRequest::STORES => $offerFilters->storeCodes,
            ],
            // Hodnoty do popisků a voleb filtrů (R101): „Končí do 2 dnů“, „Nové za 2 dny“, „Sleva od 20 %“.
            // Closure: „Načíst další“ (částečné načtení, R106) dotazy na oddělení nespouští
            'filterOptions' => fn (): array => [
                'endingSoonDays' => config()->integer('letaky.offers.ending_soon_days'),
                'freshDays' => config()->integer('letaky.offers.fresh_days'),
                'minDiscounts' => config()->array('letaky.account.min_discount_options'),
                // Oddělení, ve kterých jsou teď akce [{ slug, name, icon, count }] (R102), počet ve
                // vybraných obchodech pro dlaždice (R141)
                'departments' => $departments->withOffers($offerFilters->chains),
                // Prodejna (R164) — přihlášený předvyplněnou z Mých obchodů, změna platí jen ve výpisu
                'storeFilter' => $this->storeFilterOptions($chainCatalog, $user instanceof User ? $user : null),
            ],
            // Řazení, podle kterého výpis opravdu řadí, a na výběr (relevance jen s textem, R100)
            'sort' => $sort->value,
            'sortOptions' => array_map(
                fn (OfferListSort $option): array => ['value' => $option->value, 'label' => $option->label()],
                OfferListSort::available($searchText !== null),
            ),
            // Nastavení Mých obchodů (R100) — jen přihlášený; kolik akcí skrylo a kde se mění
            'shoppingPreferences' => fn (): ?array => $user instanceof User ? [
                'hidden' => $offerFilters->preferencesOf === null ? 0
                    : $search->query($searchText, $offerFilters->withPreferencesOf(null))->count() - $total,
                'url' => route('preferences', absolute: false),
            ] : null,
            // Filtr produktu z našeptávače jako štítek nad výsledky (R71)
            'product' => $productName,
            // Stránka produktu (R158): „Hlídat“ v červeném pruhu a shrnutí dnes platných akcí —
            // shrnutí jen u výpisu bez hledání a výběru obchodů, jinak by čísla neseděla s výpisem
            'productWatch' => $productId === null || $productName === null ? null
                : $watchTargets->forProduct($productId, $productName, $user instanceof User ? $user : null),
            'productSummary' => fn (): ?array => $productId !== null && $searchText === null && $offerFilters->chains === []
                ? self::summaryProps($productSummary->for($productId))
                : null,
            // Historie cen produktu napříč všemi obchody (R198) — i přihlášenému, kterému výpis omezují
            // sledované obchody (R199, karta to řekne); hledání a ručně vybrané obchody ji schovají
            'productHistory' => fn (): ?array => $productId !== null && $searchText === null && $chosenFilters->chains === []
                ? $productHistory->for($productId)
                : null,
            'onlyFollowedChains' => $offerFilters->chains !== [] && $chosenFilters->chains === [],
            // Odběr přes RSS (R149) — jen výpis jednoho obchodu nebo produktu
            'feedUrl' => OfferFeed::url(
                $productId === null && count($chosenFilters->chains) === 1 ? $chosenFilters->chains[0] : null,
                $productId,
                $pages,
            ),
            'correction' => $correction,
            // Stránka prodejny (R172): prodejna v červeném pruhu a kolik akcí neplatí všude
            'storePage' => fn (): ?array => $this->storePageProps($request, $pages, $search),
            // Stránka obchodu se stránkami prodejen (R172): odkazy na prodejny pod výpisem
            'chainStores' => fn (): array => $this->chainStoresProps($request, $chosenFilters, $pages),
            // Filtr obchodů bez vypnutých (R155)
            'chains' => array_map(fn (Chain $chain): array => [
                'value' => $chain->value,
                'name' => $chain->label(),
            ], Chain::enabled()),
        ]);
    }

    /**
     * Prodejna stránky prodejny `/akce/kaufland/trutnov` (R172): název, město, obchod, odkaz na
     * všechny akce obchodu a kolik akcí tu platí jen v části prodejen; jinde null.
     *
     * @return array{name: string, city: string, chain: string, chainUrl: string, restrictedCount: int}|null
     */
    private function storePageProps(OffersRequest $request, OfferPages $pages, OfferSearch $search): ?array
    {
        $code = $request->pathStoreCode();
        $store = $code === null ? null : $pages->store($code);
        if ($code === null || $store === null) {
            return null;
        }

        return [
            'name' => $store['name'],
            'city' => $store['city'],
            'chain' => $store['chain']->value,
            'chainUrl' => $pages->chainUrl($store['chain']),
            'restrictedCount' => $search->query(null, new OfferFilters([$store['chain']], storeCodes: [$code], storeChoice: true))->has('stores')->count(),
        ];
    }

    /**
     * Prodejny obchodu se stránkou (R172) pro stránku obchodu `/akce/kaufland` bez dalších filtrů
     * [{ name, url }]; jinde prázdné. Vyhledávač podle nich stránky prodejen najde.
     *
     * @return list<array{name: string, url: string}>
     */
    private function chainStoresProps(OffersRequest $request, OfferFilters $chosen, OfferPages $pages): array
    {
        $isChainPage = $request->route()?->getName() === OfferPages::PAGE_ROUTE && count($chosen->chains) === 1 && $chosen->productId === null;

        return $isChainPage
            ? array_map(fn (array $store): array => ['name' => $store['name'], 'url' => $store['url']], $pages->storesOf($chosen->chains[0]))
            : [];
    }

    /**
     * Hledání bez výsledků (R171): započítá text, který nenajde nic v žádném obchodě ani po opravě
     * překlepu — bez filtrů, ty by ho schovaly. Jen hledání z aplikace (požadavek Inertie), ne
     * odkaz z vyhledávače nebo robot s `?q=`.
     */
    private function recordMiss(OffersRequest $request, string $text, OfferSearch $search, SearchVocabulary $vocabulary, SearchMisses $misses): void
    {
        if (! $request->hasHeader(Header::INERTIA) || $search->query($text, new OfferFilters)->exists()) {
            return;
        }
        $corrected = $vocabulary->correct($text);
        if ($corrected !== null && $search->query($corrected, new OfferFilters)->exists()) {
            return;
        }

        $misses->record(SearchMissSource::Offers, $text, $request->session()->getId());
    }

    /**
     * Volby oddílu „Prodejna“ v okně Filtry (R164): typy prodejny s obchody, které je rozlišují,
     * a prodejny obchodů, jejichž akce se liší po prodejnách. Přihlášenému i předvyplnění
     * z Mých obchodů (`preferred`): typ, je-li u všech obchodů s typem stejný, a vybrané prodejny.
     *
     * @return array{formats: list<array{value: string, name: string}>, formatChains: list<string>, chains: list<array{chain: string, name: string}>, storesUrl: string, maxStores: int, preferred: array{format: string, stores: list<string>}|null, preferencesUrl: string|null}
     */
    private function storeFilterOptions(ChainCatalog $catalog, ?User $user): array
    {
        $chains = Chain::enabled();

        return [
            'formats' => array_map(fn (StoreFormat $format): array => ['value' => $format->value, 'name' => $format->label()], StoreFormat::cases()),
            'formatChains' => array_values(array_map(fn (Chain $chain): string => $chain->label(), array_filter($chains, $catalog->hasStoreFormats(...)))),
            // Název ve 2. pádě — „Prodejny Kauflandu“; samotné prodejny až po otevření okna (R169)
            'chains' => array_map(fn (Chain $chain): array => ['chain' => $chain->value, 'name' => $chain->genitive()], $catalog->chainsWithStores()),
            'storesUrl' => route('offers.store-options', absolute: false),
            'maxStores' => config()->integer('letaky.stores.max_selected'),
            'preferred' => $user === null ? null : $this->preferredStores($user),
            'preferencesUrl' => $user === null ? null : route('preferences', absolute: false),
        ];
    }

    /**
     * Typ prodejny a prodejny z Mých obchodů pro předvyplnění oddílu Prodejna (R164). Typ jen
     * když je u všech sledovaných obchodů s typem stejný — oddíl má jeden pro všechny obchody.
     *
     * @return array{format: string, stores: list<string>}
     */
    private function preferredStores(User $user): array
    {
        $followed = $user->followedChains()->get();
        $formats = array_values(array_unique($followed->map(fn (FollowedChain $chain): ?string => $chain->store_format?->value)->filter()->all()));

        return [
            'format' => count($formats) === 1 ? $formats[0] : '',
            'stores' => array_values($followed->flatMap(fn (FollowedChain $chain): array => $chain->store_codes ?? [])->all()),
        ];
    }

    /**
     * Shrnutí akcí produktu pro červený pruh (R158): počet a nejvýhodnější akce podle ceny
     * za jednotku; null bez dnes platné akce. Ceny v haléřích, formátuje Vue.
     *
     * @param  array{count: int, chains: list<Chain>, group: string, from: array{price: int, unitKey: string|null}, best: array{chain: Chain, price: int, unitPrice: int|null, unitKey: string|null, validTo: CarbonImmutable}}|null  $summary
     * @return array{count: int, chainsCount: int, best: array{chain: string, price: int, unitPrice: int|null, unitKey: string|null}}|null
     */
    private static function summaryProps(?array $summary): ?array
    {
        return $summary === null ? null : [
            'count' => $summary['count'],
            'chainsCount' => count($summary['chains']),
            'best' => [
                'chain' => $summary['best']['chain']->value,
                'price' => $summary['best']['price'],
                'unitPrice' => $summary['best']['unitPrice'],
                'unitKey' => $summary['best']['unitKey'],
            ],
        ];
    }

    /**
     * Čistá adresa pro starou adresu jednoho obchodu nebo produktu (`/akce?chain=lidl` →
     * `/akce/lidl`, `/akce?produkt=12&q=x` → `/akce/pivo?q=x`); null = adresa už je čistá.
     * Jen pro celé načtení stránky (odkaz, vyhledávač) — filtry ve Vue posílají parametry
     * na `/akce` a přesměrování by každou změnu zdvojilo. Výjimka je jedna prodejna se stránkou
     * (R172): na stránku prodejny vede i výběr ve Filtrech.
     */
    private function cleanUrl(OffersRequest $request, OfferPages $pages): ?string
    {
        $filters = $request->chosenFilters();
        // Hledání a stránky zůstanou jako parametry, filtry složí OfferPages
        $extra = array_map(fn (mixed $value): string => is_scalar($value) ? (string) $value : '', $request->only(['q', OffersRequest::PAGE, OffersRequest::FROM_PAGE]));

        // Jedna prodejna se stránkou v parametru (`?prodejny=CZ4400`) → stránka prodejny (R172) — i výběr
        // v okně Filtry (požadavek Inertie), ať adresa jde sdílet; ne částečné načtení („Načíst další“)
        if ($request->filled(OffersRequest::STORES) && $pages->hasStorePage($filters) && ! $request->hasHeader(Header::PARTIAL_COMPONENT)) {
            return $pages->url($filters, $extra);
        }

        if ($request->route()?->getName() !== 'offers' || $request->hasHeader(Header::INERTIA)) {
            return null;
        }
        if ($filters->productId === null && count($filters->chains) !== 1) {
            return null;
        }

        return $pages->url($filters, $extra);
    }
}
