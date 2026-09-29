<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Schema\Mirror;

/**
 * One hand-owned row of `src/Schema/schema/mirror-catalog.json`.
 *
 * `$key` is the OPTIONAL explicit primary-key column list, added 2026-09-29
 * (Cycle 31, second finding). The catalog's own invariant
 * (`MirrorCatalog::assertInvariants`) already declares that `base[0]` is the
 * table's identity and that the column NAME is not constrained — the curated
 * dial keys on `id`, `peer`, `link`, `title`, `emoticon`, ... . The resolver's
 * `deriveKeyColumns()` could only honour that by NAME (`id` / `peer` / `*_id`),
 * so any table keyed on a real-but-unnamed identity silently fell through to a
 * fabricated `{singular}_id`. Six tables were affected and the two derivations
 * disagreed with the shipped DDL on four of them. An explicit `key` states the
 * identity in the data instead of guessing it from a column-name heuristic;
 * absent, the historical derivation applies unchanged.
 */
final class MirrorTableEntry
{
    /**
     * @param list<string> $ctors
     * @param list<array{string,string}> $base
     * @param list<string> $bools
     * @param list<array{string,string}> $children
     * @param list<string>|null $key explicit PK columns; null = derive from `base[0]` by name
     */
    public function __construct(
        public readonly string $tfName,
        public readonly string $tlType,
        public readonly array $ctors,
        public readonly array $base,
        public readonly array $bools,
        public readonly array $children,
        public readonly ?array $key = null,
    ) {}
}
