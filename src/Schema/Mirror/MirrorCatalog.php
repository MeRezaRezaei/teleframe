<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Schema\Mirror;

use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme;

final class MirrorCatalog
{
    /** @var array<string, MirrorTableEntry> */
    private array $tables = [];

    /** @var array<string, string> tl type => tf table */
    private array $tlIndex = [];

    /** @var array<string, string> tl constructor => tf table */
    private array $ctorIndex = [];

    /**
     * TL types by name, retained so an entry's explicit `key` can be checked
     * against the parameters its constructors actually carry. Populated by
     * `load()`; `fromEntries()` (the in-memory test/consumer path) leaves it
     * empty and the key check then falls back to base columns only.
     *
     * @var array<string, \MeRezaRezaei\Teleframe\Schema\Generator\Model\TlType>
     */
    private array $schemes = [];

    /** True when any constructor of the entry's TL type carries a param of this name. */
    private function isCtorParam(MirrorTableEntry $e, string $name): bool
    {
        $type = $this->schemes[$e->tlType] ?? null;
        if ($type === null) {
            return false;
        }
        foreach ($type->constructors() as $ctor) {
            if (isset($ctor->params()[$name])) {
                return true;
            }
        }

        return false;
    }

    /** @param string $jsonPath @param array<string,array> $catalog */
    public static function load(string $jsonPath, TlScheme $scheme): self
    {
        $json = file_get_contents($jsonPath);
        if ($json === false) {
            throw new MirrorSchemaException("Cannot read catalog: {$jsonPath}");
        }
        $entries = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $entries = (new MirrorCtorSplitter($scheme))->apply($entries);

        $self = new self;
        $self->schemes = $scheme->types();
        $self->fromEntriesInto($entries);

        return $self;
    }

    public static function fromEntries(array $entries): self
    {
        $self = new self;
        $self->fromEntriesInto($entries);

        return $self;
    }

    /** @param array<string,array> $entries */
    private function fromEntriesInto(array $entries): void
    {
        foreach ($entries as $tfName => $e) {
            $entry = new MirrorTableEntry(
                $tfName,
                $e['tl'],
                $e['ctors'],
                $e['base'],
                $e['bools'],
                $e['children'],
                // Optional explicit PK (Cycle 31, second finding). Absent on
                // every pre-existing entry, so the historical derivation stands.
                isset($e['key']) ? array_values(array_map('strval', (array) $e['key'])) : null,
            );
            $this->tables[$tfName] = $entry;
            $this->tlIndex[$e['tl']] = $tfName;
            foreach ($e['ctors'] as $ctor) {
                $this->ctorIndex[$ctor] = $tfName;
            }
            $this->assertEntryInvariants($entry);
        }
        $this->assertInvariants();
    }

    /** @return list<string> */
    public function tableNames(): array
    {
        return array_keys($this->tables);
    }

    public function table(string $tfName): MirrorTableEntry
    {
        return $this->tables[$tfName] ?? throw new MirrorSchemaException("Unknown mirror table: {$tfName}");
    }

    public function has(string $tfName): bool
    {
        return isset($this->tables[$tfName]);
    }

    public function tableForTlType(string $tlType): ?MirrorTableEntry
    {
        return isset($this->tlIndex[$tlType]) ? $this->tables[$this->tlIndex[$tlType]] : null;
    }

    /**
     * Mirror table a decoded payload constructor belongs to.
     *
     * Decoded TL payloads carry their concrete constructor name ('message',
     * 'user', 'chatEmpty', ...), not the abstract TL type. This resolves the
     * constructor to the owning tf_ table — the daily ingester's
     * ctor→table seam.
     */
    public function tableForCtor(string $ctor): ?MirrorTableEntry
    {
        return isset($this->ctorIndex[$ctor]) ? $this->tables[$this->ctorIndex[$ctor]] : null;
    }

    /**
     * Identity (Ruling B): the first base column must be a key — a scalar or
     * peer-pair column, never a `1:N child` collection. The curated dial keys
     * tables on natural ids (`id`, `peer`, `link`, `title`, `emoticon`, ...),
     * so the column NAME is not constrained: the original id/peer-only rule
     * predates the curated dial and had drifted into dead code that the
     * shipped catalog itself violated (found by W-20 coverage).
     */
    public function assertInvariants(): void
    {
        foreach ($this->tables as $name => $entry) {
            if ($entry->base === []) {
                continue;
            }

            [$col, $shape] = $entry->base[0];
            if ($col === '' || $shape === '1:N child') {
                throw new MirrorSchemaException(
                    "{$name}: first base column must be an identity (scalar/peer), got '{$col}' => '{$shape}'"
                );
            }
        }
    }

    private function assertEntryInvariants(MirrorTableEntry $e): void
    {
        if ($e->ctors === []) {
            throw new MirrorSchemaException("{$e->tfName}: ctors must be non-empty");
        }

        // A declared `key` must be a column the decomposer can actually FILL,
        // or the write path emits a "keying column missing from payload" clue
        // and the row never places. That is precisely the failure the explicit
        // `key` exists to remove, so a key naming neither a base column nor a
        // constructor parameter is a catalog error, caught at load.
        if ($e->key !== null) {
            if ($e->key === []) {
                throw new MirrorSchemaException("{$e->tfName}: explicit key must name at least one column");
            }
            $baseNames = array_column($e->base, 0);
            foreach ($e->key as $col) {
                if (in_array($col, $baseNames, true)) {
                    continue;
                }
                if ($this->isCtorParam($e, $col)) {
                    continue;
                }
                throw new MirrorSchemaException(
                    "{$e->tfName}: explicit key '{$col}' is neither a base column nor a parameter of any "
                    ."constructor of {$e->tlType} — the write path can never fill it"
                );
            }
        }

        foreach ([...$e->base, ...$e->children] as [$name, $shape]) {
            // zero-NULL: ban nullable marker (but 'NOT NULL' is the canonical non-nullable form)
            if (str_contains($shape, 'NULL') && ! str_contains($shape, 'NOT NULL')) {
                throw new MirrorSchemaException("{$e->tfName}.{$name}: nullable shape '{$shape}'");
            }
            foreach (['json', 'blob', 'binary'] as $banned) {
                if (str_contains(strtolower($shape), $banned)) {
                    throw new MirrorSchemaException("{$e->tfName}.{$name}: banned shape '{$shape}'");
                }
            }
        }
    }
}
