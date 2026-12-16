<?php

/**
 * Výběr stránky „Kam na nákup“ (R204) z adresy nebo z uložení do nákupního seznamu:
 * `?co=12,45,h7&obchod=penny&druhy=hruska&misto=12:3456`. Odkaz jde poslat dál i uložit, proto
 * se nic nehlásí jako chyba — co neplatí (překlep, zmizelý produkt), se tiše vynechá.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Shopping\Trip\TripSelection;
use App\Enums\Chain;
use Illuminate\Foundation\Http\FormRequest;

class ShoppingTripRequest extends FormRequest
{
    /** Položky oddělené čárkou (TripSelection::KEY_PATTERN); prázdné = nic nevybráno. */
    public const ITEMS = 'co';

    /** Hlavní obchod. */
    public const MAIN = 'obchod';

    /** Druhý obchod, nebo SINGLE_STORE. */
    public const SECOND = 'druhy';

    /** Vybrané výrobky `položka:akce` oddělené čárkou. */
    public const PICKS = 'misto';

    /** Hodnota druhého obchodu „stačí mi jeden“. */
    public const SINGLE_STORE = 'zadny';

    /** Oddělovač položky a akce ve vybraných výrobcích. */
    private const PICK_SEPARATOR = ':';

    private const SEPARATOR = ',';

    /**
     * Pravidla validace — žádná, neplatné hodnoty se vynechají.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Výběr z požadavku; `keys` je null, když v adrese položky vůbec nejsou (výchozí nákup).
     */
    public function selection(): TripSelection
    {
        $second = $this->text(self::SECOND);

        return new TripSelection(
            $this->has(self::ITEMS) ? $this->itemKeys() : null,
            Chain::tryFrom($this->text(self::MAIN)),
            Chain::tryFrom($second),
            $second === self::SINGLE_STORE,
            $this->picks(),
        );
    }

    /**
     * Klíče položek bez opakování, nejvýš `letaky.shopping_trip.max_items`.
     *
     * @return list<string>
     */
    private function itemKeys(): array
    {
        $keys = array_filter($this->parts(self::ITEMS), fn (string $key): bool => preg_match(TripSelection::KEY_PATTERN, $key) === 1);

        return array_slice(array_values(array_unique($keys)), 0, config()->integer('letaky.shopping_trip.max_items'));
    }

    /**
     * Vybrané akce podle klíče položky.
     *
     * @return array<array-key, int>
     */
    private function picks(): array
    {
        $picks = [];
        foreach (array_slice($this->parts(self::PICKS), 0, config()->integer('letaky.shopping_trip.max_items')) as $part) {
            [$key, $offerId] = [...explode(self::PICK_SEPARATOR, $part, 2), ''];
            if (preg_match(TripSelection::KEY_PATTERN, $key) === 1 && ctype_digit($offerId)) {
                $picks[$key] = (int) $offerId;
            }
        }

        return $picks;
    }

    /**
     * Části parametru oddělené čárkou.
     *
     * @return list<string>
     */
    private function parts(string $parameter): array
    {
        $text = $this->text($parameter);

        return $text === '' ? [] : explode(self::SEPARATOR, $text);
    }

    /**
     * Parametr jako text; pole nebo chybějící parametr je prázdný text.
     */
    private function text(string $parameter): string
    {
        $value = $this->input($parameter);

        return is_string($value) ? $value : '';
    }
}
