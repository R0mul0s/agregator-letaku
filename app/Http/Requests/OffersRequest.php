<?php

/**
 * Parametry přehledu nabídek — hledaný text, obchody, produkt katalogu (R71), jen budoucí
 * akce (R76), bez akcí jen z e-shopu (R82), řazení, nastavení Mých obchodů (R100), končí brzy,
 * nové, slevy od procent (R101), oddělení katalogu (R102) a načtené stránky (R43).
 *
 * Přihlášenému výpis uplatní nastavení Mých obchodů (prodejny, karty, e-shop) — `?moje-obchody=0`
 * ho vypne.
 *
 * Obchody jsou v parametru `chain` oddělené čárkou (`?chain=kaufland,lidl`); jeden obchod
 * a produkt katalogu mají i čistou adresu `/akce/lidl`, `/akce/pivo` (R94, OfferPages). Bez
 * parametru vidí přihlášený své sledované obchody, nepřihlášený všechny; `?chain=vse` jsou
 * vždy všechny.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Offers\OfferDepartments;
use App\Domain\Offers\OfferFilters;
use App\Domain\Offers\OfferPages;
use App\Enums\Chain;
use App\Enums\OfferListSort;
use App\Enums\StoreFormat;
use App\Http\Requests\Concerns\HasPageWindow;
use App\Models\Store;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OffersRequest extends FormRequest
{
    use HasPageWindow;

    /** Parametr adresy: obchody oddělené čárkou. */
    public const CHAIN = OfferFilters::CHAIN_PARAMETER;

    /** Parametr adresy: akce jednoho produktu katalogu (z našeptávače, R71). */
    public const PRODUCT = OfferFilters::PRODUCT_PARAMETER;

    /** Parametr adresy: jen akce, které ještě nezačaly (R76). */
    public const UPCOMING = OfferFilters::UPCOMING_PARAMETER;

    /** Parametr adresy: bez akcí jen z e-shopu (R82). */
    public const WITHOUT_ESHOP = OfferFilters::WITHOUT_ESHOP_PARAMETER;

    /** Parametr adresy: jen akce, které brzy končí (R101). */
    public const ENDING_SOON = OfferFilters::ENDING_SOON_PARAMETER;

    /** Parametr adresy: jen nově zveřejněné akce (R101). */
    public const FRESH = OfferFilters::FRESH_PARAMETER;

    /** Parametr adresy: jen skutečné slevy od procent (R101). */
    public const MIN_DISCOUNT = OfferFilters::MIN_DISCOUNT_PARAMETER;

    /** Parametr adresy: oddělení katalogu (R102). */
    public const DEPARTMENT = OfferFilters::DEPARTMENT_PARAMETER;

    /** Parametr adresy: řazení (R100). */
    public const SORT = OfferFilters::SORT_PARAMETER;

    /** Parametr adresy: `0` = bez nastavení Mých obchodů přihlášeného (R100). */
    public const SHOPPING_PREFERENCES = OfferFilters::SHOPPING_PREFERENCES_PARAMETER;

    /** Parametr adresy: typ prodejny pro nepřihlášeného (R164). */
    public const STORE_FORMAT = OfferFilters::STORE_FORMAT_PARAMETER;

    /** Parametr adresy: vybrané prodejny pro nepřihlášeného (R164). */
    public const STORES = OfferFilters::STORES_PARAMETER;

    /**
     * Pravidla validace.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:'.config()->integer('letaky.offers.search_max_length')],
            self::CHAIN => ['nullable', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || self::parseChains($value) === null) {
                    $fail('validation.enum')->translate();
                }
            }],
            self::PRODUCT => ['nullable', 'integer', Rule::exists('products', 'id')],
            self::UPCOMING => ['nullable', 'boolean'],
            self::WITHOUT_ESHOP => ['nullable', 'boolean'],
            self::ENDING_SOON => ['nullable', 'boolean'],
            self::FRESH => ['nullable', 'boolean'],
            self::MIN_DISCOUNT => ['nullable', 'integer', Rule::in(config()->array('letaky.account.min_discount_options'))],
            self::DEPARTMENT => ['nullable', 'string', Rule::in(array_keys(app(OfferDepartments::class)->all()))],
            self::SORT => ['nullable', Rule::enum(OfferListSort::class)],
            self::SHOPPING_PREFERENCES => ['nullable', 'boolean'],
            // Typ prodejny a vybrané prodejny pro nepřihlášeného (R164)
            self::STORE_FORMAT => ['nullable', Rule::in([...array_map(fn (StoreFormat $format): string => $format->value, StoreFormat::cases()), OfferFilters::ALL_STORE_FORMATS])],
            // Existující prodejny, u každého obchodu nejvýš tolik jako v Mých obchodech
            self::STORES => ['nullable', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                $codes = is_string($value) ? self::parseStoreCodes($value) : [];
                $stores = Store::query()->whereIn('code', $codes)->get(['code', 'chain']);
                $perChain = array_count_values($stores->map(fn (Store $store): string => $store->chain->value)->all());
                if ($codes === [] || $stores->count() !== count($codes) || max([0, ...$perChain]) > config()->integer('letaky.stores.max_selected')) {
                    $fail('validation.exists')->translate();
                }
            }],
            ...$this->pageWindowRules(),
        ];
    }

    /**
     * Obchody z hodnoty parametru v pořadí nabídky (stejný výběr = stejná adresa);
     * „vse“ = prázdný seznam (všechny), neznámý obchod = null.
     *
     * @return list<Chain>|null
     */
    public static function parseChains(string $value): ?array
    {
        if ($value === OfferFilters::ALL_CHAINS) {
            return [];
        }

        $values = array_map(trim(...), explode(OfferFilters::CHAIN_SEPARATOR, $value));
        foreach ($values as $part) {
            if (Chain::tryFrom($part) === null) {
                return null;
            }
        }

        return self::inMenuOrder($values);
    }

    /**
     * Obchody z hodnot v pořadí výčtu Chain, bez opakování.
     *
     * @param  array<string>  $values
     * @return list<Chain>
     */
    private static function inMenuOrder(array $values): array
    {
        return array_values(array_filter(Chain::cases(), fn (Chain $chain): bool => in_array($chain->value, $values, true)));
    }

    /**
     * Hledaný text; prázdný je null.
     */
    public function searchText(): ?string
    {
        $text = trim($this->string('q')->toString());

        return $text === '' ? null : $text;
    }

    /**
     * Obchod nebo produkt z části adresy (`/akce/lidl`, `/akce/pivo`, R94); bez ní oba null.
     * Neznámou část adresy hlásí kontroler jako 404.
     *
     * @return array{chain: Chain|null, productId: int|null, storeCode?: string}|null null = část adresy neexistuje
     */
    public function pathTarget(): ?array
    {
        $slug = $this->route('slug');
        $store = $this->route('store');
        if (is_string($slug) && is_string($store)) {
            // Stránka prodejny /akce/kaufland/trutnov (R172)
            $target = app(OfferPages::class)->resolveStore($slug, $store);

            return $target === null ? null : ['chain' => $target['chain'], 'productId' => null, 'storeCode' => $target['storeCode']];
        }

        return is_string($slug) ? app(OfferPages::class)->resolve($slug) : ['chain' => null, 'productId' => null];
    }

    /**
     * Prodejna ze stránky prodejny `/akce/kaufland/trutnov` (R172), jinak null.
     */
    public function pathStoreCode(): ?string
    {
        return $this->pathTarget()['storeCode'] ?? null;
    }

    /**
     * Vybrané obchody; prázdný seznam = všechny. Parametr má přednost před obchodem v adrese
     * (`/akce/lidl`); bez obou sledované obchody přihlášeného.
     *
     * @return list<Chain>
     */
    public function chains(): array
    {
        $explicit = $this->explicitChains();
        if ($explicit !== null) {
            return $explicit;
        }

        $user = $this->user();
        if (! $user instanceof User) {
            return [];
        }
        $followed = self::inMenuOrder($user->followedChains()->pluck('chain')->map(fn (Chain $chain): string => $chain->value)->all());

        // Sleduje všechny zapnuté (nebo žádný) = bez omezení; vypnuté obchody (R155) ve výpisu stejně nejsou
        $missing = array_filter(Chain::enabled(), fn (Chain $chain): bool => ! in_array($chain, $followed, true));

        return $missing === [] ? [] : $followed;
    }

    /**
     * Zvolil uživatel výslovně všechny obchody (`?chain=vse`)? Odkazy to musí zachovat —
     * přihlášený by bez parametru dostal své sledované.
     */
    public function allChainsChosen(): bool
    {
        return $this->string(self::CHAIN)->toString() === OfferFilters::ALL_CHAINS;
    }

    /**
     * Obchody, které uživatel zvolil parametrem nebo adresou (`/akce/lidl`); null = nezvolil
     * (přihlášenému pak zůstanou sledované obchody).
     *
     * @return list<Chain>|null
     */
    private function explicitChains(): ?array
    {
        if ($this->filled(self::CHAIN)) {
            return self::parseChains($this->string(self::CHAIN)->toString()) ?? [];
        }
        $pathChain = $this->pathTarget()['chain'] ?? null;

        return $pathChain === null ? null : [$pathChain];
    }

    /**
     * ID produktu katalogu, jehož akce ukázat (parametr, nebo `/akce/pivo`), nebo null.
     */
    public function productId(): ?int
    {
        return ($this->integer(self::PRODUCT) ?: null) ?? $this->pathTarget()['productId'] ?? null;
    }

    /**
     * Filtry, které uživatel zvolil — pro odkazy stránkování a čistou adresu (R94). Na rozdíl
     * od filters() bez sledovaných obchodů a nastavení Mých obchodů přihlášeného, ty v adrese
     * nebývají (jen jejich vypnutí).
     */
    public function chosenFilters(): OfferFilters
    {
        return new OfferFilters(
            $this->explicitChains() ?? [],
            $this->productId(),
            $this->upcomingOnly(),
            $this->withoutEshop(),
            $this->sort(),
            preferencesOff: $this->preferencesOff(),
            endingSoon: $this->boolean(self::ENDING_SOON),
            freshOnly: $this->boolean(self::FRESH),
            minDiscount: $this->minDiscount(),
            department: $this->department(),
            storeFormat: $this->storeFormat(),
            storeCodes: $this->storeCodes(),
            storeChoice: $this->storeChoice(),
        );
    }

    /**
     * Jen akce, které ještě nezačaly?
     */
    public function upcomingOnly(): bool
    {
        return $this->boolean(self::UPCOMING);
    }

    /**
     * Bez akcí jen z e-shopu?
     */
    public function withoutEshop(): bool
    {
        return $this->boolean(self::WITHOUT_ESHOP);
    }

    /**
     * Jen skutečné slevy od tolika procent (R101), nebo null = všechny akce.
     */
    public function minDiscount(): ?int
    {
        return $this->integer(self::MIN_DISCOUNT) ?: null;
    }

    /**
     * Název zvoleného oddělení katalogu (R102), nebo null = všechna.
     */
    public function department(): ?string
    {
        return $this->filled(self::DEPARTMENT) ? app(OfferDepartments::class)->nameFor($this->string(self::DEPARTMENT)->toString()) : null;
    }

    /**
     * Zvolené řazení (R100), nebo null = podle situace.
     */
    public function sort(): ?OfferListSort
    {
        return $this->enum(self::SORT, OfferListSort::class);
    }

    /**
     * Vypnul přihlášený nastavení Mých obchodů (`?moje-obchody=0`, R100)? Nepřihlášený žádné nemá.
     */
    public function preferencesOff(): bool
    {
        return $this->user() instanceof User && $this->filled(self::SHOPPING_PREFERENCES) && ! $this->boolean(self::SHOPPING_PREFERENCES);
    }

    /**
     * Uživatel, jehož nastavení Mých obchodů (prodejny, karty, e-shop) výpis uplatní — přihlášený,
     * pokud ho nevypnul (R100).
     */
    public function preferencesOf(): ?User
    {
        $user = $this->user();

        return $user instanceof User && ! $this->preferencesOff() ? $user : null;
    }

    /**
     * Všechny filtry výpisu.
     */
    public function filters(): OfferFilters
    {
        return new OfferFilters(
            $this->chains(),
            $this->productId(),
            $this->upcomingOnly(),
            $this->withoutEshop(),
            $this->sort(),
            $this->preferencesOf(),
            $this->preferencesOff(),
            $this->boolean(self::ENDING_SOON),
            $this->boolean(self::FRESH),
            $this->minDiscount(),
            $this->department(),
            $this->storeFormat(),
            $this->storeCodes(),
            $this->storeChoice(),
        );
    }

    /**
     * Typ prodejny (R164), nebo null = všechny.
     */
    public function storeFormat(): ?StoreFormat
    {
        return $this->enum(self::STORE_FORMAT, StoreFormat::class);
    }

    /**
     * Zvolil prodejnu ve výpisu (typ i „všechny“, nebo prodejny)? Přihlášenému to nahradí typ
     * a prodejny z Mých obchodů (R164).
     */
    public function storeChoice(): bool
    {
        return $this->filled(self::STORE_FORMAT) || $this->filled(self::STORES) || $this->pathStoreCode() !== null;
    }

    /**
     * Vybrané prodejny (R164) — kódy z parametru, bez opakování.
     *
     * @return list<string>
     */
    public function storeCodes(): array
    {
        if ($this->filled(self::STORES)) {
            return self::parseStoreCodes($this->string(self::STORES)->toString());
        }
        $pathStore = $this->pathStoreCode();

        return $pathStore === null ? [] : [$pathStore];
    }

    /**
     * Kódy prodejen z hodnoty parametru (čárkou), bez prázdných a opakování.
     *
     * @return list<string>
     */
    public static function parseStoreCodes(string $value): array
    {
        return array_values(array_unique(array_filter(array_map(trim(...), explode(OfferFilters::CHAIN_SEPARATOR, $value)), fn (string $code): bool => $code !== '')));
    }
}
