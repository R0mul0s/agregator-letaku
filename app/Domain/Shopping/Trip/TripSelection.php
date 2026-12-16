<?php

/**
 * Co a kde chce člověk nakoupit — výběr stránky „Kam na nákup“ (R204) z její adresy: položky,
 * hlavní a druhý obchod a výrobky, které si u položek vybral místo nejvýhodnějších.
 *
 * Položka je v adrese číslo produktu katalogu, hlídaná položka s vlastními slovy má předponu
 * `h` — cizí nebo smazaná se tiše vynechá.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Domain\Shopping\Trip;

use App\Enums\Chain;

final readonly class TripSelection
{
    /** Předpona klíče hlídané položky s vlastními slovy. */
    public const WATCH_ITEM_PREFIX = 'h';

    /** Klíč položky: číslo produktu, nebo předpona a číslo hlídané položky. */
    public const KEY_PATTERN = '/^(?:'.self::WATCH_ITEM_PREFIX.')?[1-9]\d{0,9}$/';

    /**
     * @param  list<string>|null  $keys  Klíče položek v pořadí výběru; null = v adrese žádný výběr není
     * @param  array<array-key, int>  $picks  Vybraná akce (ID) podle klíče položky
     */
    public function __construct(
        public ?array $keys = null,
        /** Hlavní obchod; null = nejvýhodnější. */
        public ?Chain $main = null,
        /** Druhý obchod; null = podle toho, jestli se vyplatí. */
        public ?Chain $second = null,
        /** Nakoupit jen v jednom obchodě. */
        public bool $singleStore = false,
        public array $picks = [],
    ) {}

    /**
     * Výběr s jinými položkami — výchozí nákup, když v adrese žádný není.
     *
     * @param  list<string>  $keys
     */
    public function withKeys(array $keys): self
    {
        return new self($keys, $this->main, $this->second, $this->singleStore, $this->picks);
    }

    /**
     * ID produktů katalogu ve výběru.
     *
     * @return list<int>
     */
    public function productIds(): array
    {
        return array_map(intval(...), array_values(array_filter($this->keys ?? [], ctype_digit(...))));
    }

    /**
     * Klíč hlídané položky s vlastními slovy.
     */
    public static function watchItemKey(int $watchItemId): string
    {
        return self::WATCH_ITEM_PREFIX.$watchItemId;
    }
}
