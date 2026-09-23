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

    public static function load(string $jsonPath, TlScheme $scheme): self
    {
        $json = file_get_contents($jsonPath);
        if ($json === false) {
            throw new MirrorSchemaException("Cannot read catalog: {$jsonPath}");
        }
        $entries = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $entries = (new MirrorCtorSplitter($scheme))->apply($entries);

        return self::fromEntries($entries);
    }

    public static function fromEntries(array $entries): self
    {
        $self = new self;
        foreach ($entries as $tfName => $e) {
            $entry = new MirrorTableEntry($tfName, $e['tl'], $e['ctors'], $e['base'], $e['bools'], $e['children']);
            $self->tables[$tfName] = $entry;
            $self->tlIndex[$e['tl']] = $tfName;
            foreach ($e['ctors'] as $ctor) {
                $self->ctorIndex[$ctor] = $tfName;
            }
            $self->assertEntryInvariants($entry);
        }
        $self->assertInvariants();

        return $self;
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
