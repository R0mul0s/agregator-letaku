<?php

/**
 * Převod stránky nabídky prodejny.kaufland.cz na nabídky (ZDROJE_DAT.md, Kaufland).
 *
 * Nabídka je v HTML jako JSON `window.SSR['<uuid>'] = {...}` komponenty OfferTemplate:
 * props.offerData.cycles[].categories[].offers[]. Pravidla převodu:
 * - název: `title` (často značka) + `subtitle`; bez `title` `detailTitle`, pokud to není
 *   reklamní „Tvoje cena s Kaufland XTRA“; bez názvu se položka přeskočí
 * - `customerType` KDN = cena s Kaufland Card v `loyaltyFormattedPrice`; bez `formattedPrice`
 *   platí akce jen s kartou a běžná cena je `loyaltyFormattedOldPrice`
 * - sleva jen s `formattedOldPrice` vyšší než cena; `smallPrice`/`specialItems`
 *   („AKCE! pouze“) bez původní ceny jsou PromoPrice (R8)
 * - stejná položka bývá ve více kategoriích (sortiment i „Superkauf“) — první výskyt vyhrává,
 *   sortimentní kategorie jsou v odpovědi první
 *
 * @author Roman Hlaváček
 *
 * @created 2026-10-02
 */

declare(strict_types=1);

namespace App\Domain\Sources\Kaufland;

use App\Domain\Offers\Data\LeafletData;
use App\Domain\Offers\Data\OfferData;
use App\Domain\Offers\Data\PackageSize;
use App\Domain\Offers\Data\SourceBatch;
use App\Domain\Offers\LocalCalendar;
use App\Domain\Offers\Parsing\PackageParser;
use App\Domain\Offers\Parsing\PriceParser;
use App\Domain\Offers\Parsing\Text;
use App\Domain\Offers\Parsing\VariantNote;
use App\Domain\Sources\Exceptions\SourceResponseChanged;
use App\Enums\Chain;
use App\Enums\LeafletKind;
use App\Enums\LoyaltyProgram;
use App\Enums\OfferType;
use App\Enums\PackageUnit;

final class KauflandOfferParser
{
    /** Začátek a konec vloženého JSON se stavem komponenty. */
    private const SSR_START = "window.SSR['";

    private const SSR_ASSIGNMENT = '] = ';

    private const SCRIPT_END = '</script>';

    private const OFFER_COMPONENT = 'OfferTemplate';

    /** Zákazník s Kaufland Card — cena v loyalty* polích. */
    private const LOYALTY_CUSTOMER_TYPE = 'KDN';

    /** Reklamní text místo názvu u nabídek s kartou („Tvoje cena s Kaufland XTRA“). */
    private const MARKETING_TITLE_PATTERN = '/kaufland/iu';

    /** Zboží na váhu: cena platí za uvedenou hmotnost („cena za 100 g“). */
    private const PRICED_BY_WEIGHT_PATTERN = '/^cena\s+za\s+[\d,.]+\s*k?g$/iu';

    /** Cena za kilogram v `basePrice`: „(=1 kg 499,00)“. */
    private const KILOGRAM_PRICE_PATTERN = '/^\(=\s*1\s*kg\s+(\d[\d\s]*,\d{2})\)$/iu';

    private const GRAMS_PER_KILOGRAM = 1000;

    /** Údaj zboží z pultu, u kterého se hmotnost bez ceny za kilogram nedá ověřit. */
    private const DELI_PACKAGE_PATTERN = '/^cena\s+za\s+100\s*g$/iu';

    /**
     * Od této ceny v haléřích je „cena za 100 g“ nevěrohodná (přes 2 000 Kč/kg): steaky ji mají
     * u ceny za kilogram. Uzeniny a sýry z pultu stojí za 100 g desítky korun.
     */
    private const IMPLAUSIBLE_DELI_PRICE = 20000;

    /** Parametr stránky nabídky s kategorií (hodnota = `name` kategorie). */
    private const CATEGORY_PARAMETER = 'kloffer-category';

    /** Parametr stránky nabídky, který otevře detail akce (hodnota = `klNr`, R109). */
    private const ARTICLE_PARAMETER = 'kloffer-articleID';

    /** Předpona externího ID zdroje — jedna akční stránka na týden. */
    private const LEAFLET_ID_PREFIX = 'nabidka-';

    public function __construct(
        private readonly PriceParser $prices,
        private readonly PackageParser $packages,
        private readonly VariantNote $variants,
        private readonly LocalCalendar $calendar,
    ) {}

    /**
     * Převede HTML stránky nabídky na dávky nabídek po týdnech a zjistí, jestli příští týden,
     * který stránka ohlásila, chybí. Od 6. 10. 2026 má stránka v datech oba týdny (dlaždice
     * vykreslí jen týden z adresy) — kategorie od prvního dne příštího týdne patří k němu
     * a jejich odkazy vedou na `$nextWeekUrl`.
     *
     * @param  string  $pageUrl  Adresa stažené stránky (s parametrem kloffer-week)
     * @param  string  $nextWeekUrl  Adresa nabídky příštího týdne
     *
     * @throws SourceResponseChanged
     */
    public function parse(string $html, string $pageUrl, string $nextWeekUrl): KauflandOfferPage
    {
        $props = $this->offerTemplateProps($html);
        $nextWeekStart = $this->nextWeekStart($props);

        $weeks = [];
        foreach ($this->categories($props) as $category) {
            $isNextWeek = $nextWeekStart !== null && $this->string($category, 'dateFrom') >= $nextWeekStart;
            $weeks[$isNextWeek ? $nextWeekUrl : $pageUrl][] = $category;
        }

        $batches = [];
        foreach ($weeks as $weekUrl => $categories) {
            $batches[] = $this->batch($categories, (string) $weekUrl);
        }

        return new KauflandOfferPage(
            $batches,
            nextWeekMissing: $nextWeekStart !== null && ! isset($weeks[$nextWeekUrl]),
            itemKeys: $this->itemKeys(array_merge(...array_values($weeks))),
        );
    }

    /**
     * Klíče všech položek stránky včetně přeskočených (bez názvu nebo ceny) — ve tvaru
     * `OfferData::key()`, jak je mají i seznamy akcí prodejen.
     *
     * @param  list<array<string, mixed>>  $categories
     * @return array<string, true>
     *
     * @throws SourceResponseChanged
     */
    private function itemKeys(array $categories): array
    {
        $keys = [];
        foreach ($categories as $category) {
            foreach ($this->list($category['offers'] ?? null, 'offers') as $item) {
                $item = $this->array($item, 'offer');
                $parts = [$this->optionalString($item, 'klNr'), $this->optionalString($item, 'dateFrom'), $this->optionalString($item, 'dateTo')];
                if (! in_array(null, $parts, true)) {
                    $keys[implode('|', $parts)] = true;
                }
            }
        }

        return $keys;
    }

    /**
     * První den příštího týdne podle `weekData`; null, když ho stránka ještě neohlásila.
     *
     * @param  array<string, mixed>  $props
     */
    private function nextWeekStart(array $props): ?string
    {
        $dates = $props['weekData']['nextWeekDates'] ?? [];
        $dates = is_array($dates) ? array_filter($dates, is_string(...)) : [];

        return $dates === [] ? null : min($dates);
    }

    /**
     * Dávka nabídek jednoho týdne.
     *
     * @param  list<array<string, mixed>>  $categories
     * @param  string  $weekUrl  Stránka nabídky týdne (odkaz u zdroje a základ odkazu u akce)
     *
     * @throws SourceResponseChanged
     */
    private function batch(array $categories, string $weekUrl): SourceBatch
    {
        $offers = [];
        foreach ($categories as $category) {
            foreach ($this->list($category['offers'] ?? null, 'offers') as $item) {
                $offer = $this->offer($this->array($item, 'offer'), $category, $weekUrl);
                if ($offer !== null) {
                    $offers[$offer->key()] ??= $offer;
                }
            }
        }

        return new SourceBatch($this->leaflet($categories, $weekUrl), array_values($offers));
    }

    /**
     * Najde mezi vloženými stavy komponent tu s nabídkou a vrátí její props.
     *
     * @return array<string, mixed>
     *
     * @throws SourceResponseChanged
     */
    private function offerTemplateProps(string $html): array
    {
        $offset = 0;
        while (($start = strpos($html, self::SSR_START, $offset)) !== false) {
            $jsonStart = strpos($html, self::SSR_ASSIGNMENT, $start);
            $jsonEnd = $jsonStart === false ? false : strpos($html, self::SCRIPT_END, $jsonStart);
            if ($jsonStart === false || $jsonEnd === false) {
                break;
            }

            $json = rtrim(substr($html, $jsonStart + strlen(self::SSR_ASSIGNMENT), $jsonEnd - $jsonStart - strlen(self::SSR_ASSIGNMENT)), "; \n\r\t");
            $state = json_decode($json, true);
            if (is_array($state) && ($state['component'] ?? null) === self::OFFER_COMPONENT && is_array($state['props'] ?? null)) {
                return $state['props'];
            }

            $offset = $jsonEnd;
        }

        throw SourceResponseChanged::because(Chain::Kaufland, 'chybí stav komponenty '.self::OFFER_COMPONENT);
    }

    /**
     * Všechny kategorie a kampaně ze všech cyklů.
     *
     * @param  array<string, mixed>  $props
     * @return list<array<string, mixed>>
     *
     * @throws SourceResponseChanged
     */
    private function categories(array $props): array
    {
        $categories = [];
        foreach ($this->list($props['offerData']['cycles'] ?? null, 'offerData.cycles') as $cycle) {
            foreach ($this->list($this->array($cycle, 'cycle')['categories'] ?? null, 'categories') as $category) {
                $categories[] = $this->array($category, 'category');
            }
        }

        return $categories === [] ? throw SourceResponseChanged::because(Chain::Kaufland, 'žádné kategorie') : $categories;
    }

    /**
     * Týden nabídky podle sortimentních kategorií (main) — kampaně mívají delší platnost.
     *
     * @param  list<array<string, mixed>>  $categories
     *
     * @throws SourceResponseChanged
     */
    private function leaflet(array $categories, string $sourceUrl): LeafletData
    {
        $main = array_filter($categories, fn (array $category): bool => ($category['main'] ?? false) === true) ?: $categories;
        $starts = array_map(fn (array $category): string => $this->string($category, 'dateFrom'), $main);
        $ends = array_map(fn (array $category): string => $this->string($category, 'dateTo'), $main);
        if ($starts === [] || $ends === []) {
            throw SourceResponseChanged::because(Chain::Kaufland, 'žádné kategorie');
        }

        $from = min($starts);
        $to = max($ends);

        return new LeafletData(
            kind: LeafletKind::Web,
            externalId: self::LEAFLET_ID_PREFIX.$from,
            validFrom: $this->calendar->date($from),
            validTo: $this->calendar->date($to),
            sourceUrl: $sourceUrl,
        );
    }

    /**
     * Jedna nabídka; null, když nemá název ani žádnou cenu.
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $category
     *
     * @throws SourceResponseChanged
     */
    private function offer(array $item, array $category, string $sourceUrl): ?OfferData
    {
        $title = Text::clean($this->optionalString($item, 'title'));
        $subtitle = Text::clean($this->optionalString($item, 'subtitle'));
        $detailTitle = Text::clean($this->optionalString($item, 'detailTitle'));
        $description = Text::clean($this->optionalString($item, 'detailDescription'));

        $name = $title !== null
            ? Text::join($title, $subtitle)
            : ($detailTitle !== null && preg_match(self::MARKETING_TITLE_PATTERN, $detailTitle) !== 1 ? $detailTitle : null);

        $price = $this->prices->parseOptional($this->optionalString($item, 'formattedPrice'));
        $originalPrice = $this->prices->parseOptional($this->optionalString($item, 'formattedOldPrice'));
        $loyaltyPrice = ($item['customerType'] ?? null) === self::LOYALTY_CUSTOMER_TYPE
            ? $this->prices->parseOptional($this->optionalString($item, 'loyaltyFormattedPrice'))
            : null;

        if ($name === null || ($price === null && $loyaltyPrice === null)) {
            return null;
        }

        if ($price === null) {
            $offerType = OfferType::LoyaltyOnly;
            $price = $this->prices->parseOptional($this->optionalString($item, 'loyaltyFormattedOldPrice'));
            $originalPrice = null;
        } elseif ($originalPrice !== null && $originalPrice > $price) {
            $offerType = OfferType::Discount;
        } else {
            $offerType = OfferType::PromoPrice;
            $originalPrice = null;
        }

        $discount = $item['discount'] ?? null;
        $unit = $this->packageText($item);

        return new OfferData(
            externalId: $this->string($item, 'klNr'),
            name: $name,
            offerType: $offerType,
            validFrom: $this->calendar->date($this->string($item, 'dateFrom')),
            validTo: $this->calendar->date($this->string($item, 'dateTo')),
            raw: $item,
            price: $price,
            originalPrice: $originalPrice,
            loyaltyPrice: $loyaltyPrice,
            loyaltyProgram: $loyaltyPrice === null ? null : LoyaltyProgram::KauflandCard,
            discountPercent: $offerType === OfferType::Discount && is_int($discount) && $discount > 0 ? $discount : null,
            description: $description,
            variantNote: $this->variants->detect($title, $subtitle, $description),
            packageText: Text::clean($unit),
            package: $this->packages->parse($unit),
            sourceCategory: Text::clean($this->optionalString($category, 'displayName')),
            imageUrl: $this->optionalString($item, 'listImage'),
            sourceUrl: $this->offerUrl($sourceUrl, $category, $this->string($item, 'klNr')),
        );
    }

    /**
     * Údaj o balení. U zboží na váhu bývá hmotnost špatně — steak „cena za 100 g“ stojí 499 Kč za
     * kilogram a mražená krůta „cena za 1 kg“ 407,60 Kč za kus. Správná je cena za kilogram
     * v `basePrice`, hmotnost se z ní a z ceny dopočítá (R196). Když u drahého zboží „za 100 g“
     * chybí, balení je neznámé — cena za jednotku by byla nejspíš desetkrát vyšší (R197).
     *
     * @param  array<string, mixed>  $item
     */
    private function packageText(array $item): ?string
    {
        $text = $this->optionalString($item, 'unit');
        $price = $this->prices->parseOptional($this->optionalString($item, 'formattedPrice'));
        $stated = $this->packages->parse($text);

        if ($text === null || $stated === null || $price === null || preg_match(self::PRICED_BY_WEIGHT_PATTERN, trim($text)) !== 1) {
            return $text;
        }

        $basePrice = trim((string) $this->optionalString($item, 'basePrice'));
        if ($basePrice === '' && $price >= self::IMPLAUSIBLE_DELI_PRICE && preg_match(self::DELI_PACKAGE_PATTERN, trim($text)) === 1) {
            return null;
        }

        if (preg_match(self::KILOGRAM_PRICE_PATTERN, $basePrice, $matches) !== 1) {
            return $text;
        }

        $actual = $this->packages->fromUnitPrice(new PackageSize(self::GRAMS_PER_KILOGRAM, PackageUnit::Gram), $price, $this->prices->parse($matches[1]));

        return $actual === null || $actual->quantity === $stated->quantity
            ? $text
            : str_replace('.', ',', (string) ($actual->quantity / self::GRAMS_PER_KILOGRAM)).' kg';
    }

    /**
     * Odkaz na akci: stránka její kategorie s otevřeným detailem akce (`kloffer-articleID`
     * = `klNr`, R109) — stejná adresa, jakou stránka nastaví po klepnutí na dlaždici.
     *
     * @param  string  $pageUrl  Stránka nabídky týdne (s parametrem kloffer-week)
     * @param  array<string, mixed>  $category
     */
    private function offerUrl(string $pageUrl, array $category, string $klNr): string
    {
        $categoryName = $this->optionalString($category, 'name');
        $query = $categoryName === null ? [] : [self::CATEGORY_PARAMETER => $categoryName];

        return $pageUrl.'&'.http_build_query($query + [self::ARTICLE_PARAMETER => $klNr]);
    }

    /**
     * Pole položek; jiný typ znamená změnu odpovědi.
     *
     * @return list<mixed>
     *
     * @throws SourceResponseChanged
     */
    private function list(mixed $value, string $field): array
    {
        return is_array($value) && array_is_list($value)
            ? $value
            : throw SourceResponseChanged::because(Chain::Kaufland, "{$field} není seznam");
    }

    /**
     * Objekt JSON jako asociativní pole.
     *
     * @return array<string, mixed>
     *
     * @throws SourceResponseChanged
     */
    private function array(mixed $value, string $field): array
    {
        return is_array($value) ? $value : throw SourceResponseChanged::because(Chain::Kaufland, "{$field} není objekt");
    }

    /**
     * Povinný textový údaj.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws SourceResponseChanged
     */
    private function string(array $data, string $field): string
    {
        $value = $data[$field] ?? null;

        return is_string($value) && $value !== '' ? $value : throw SourceResponseChanged::because(Chain::Kaufland, "chybí {$field}");
    }

    /**
     * Nepovinný textový údaj.
     *
     * @param  array<string, mixed>  $data
     */
    private function optionalString(array $data, string $field): ?string
    {
        $value = $data[$field] ?? null;

        return is_string($value) ? $value : null;
    }
}
