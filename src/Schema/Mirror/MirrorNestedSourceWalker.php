<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Schema\Mirror;

use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlParam;

/**
 * Nested-source walker — finds the mirror facts a payload carries NESTED.
 *
 * The ingest path routes on a payload's TOP-LEVEL constructor, so an object
 * that only ever appears as a nested field of another constructor is never
 * routed to its table. This walker closes that gap for the tables the catalog
 * has explicitly declared a `sources` entry for, and ONLY those: it never
 * guesses an edge, and it never descends into a field the catalog did not
 * declare. Everything it returns has been proven against the TL scheme at
 * catalog-load time (`MirrorCatalog::assertNestedSources`), so a returned fact
 * is a real constructor of the declared type, reached through a field the wire
 * genuinely carries.
 *
 * Wrapper descent: a declared source's parent is often itself nested (a
 * `UserFull` only ever arrives inside the RPC result `users.userFull`). So the
 * walk may pass through a node that has no mirror table of its own, descending
 * into any of its params whose TL type is a declared source parent. That keeps
 * the walk bounded by what the catalog declares while still reaching a
 * declaration at any depth.
 */
final class MirrorNestedSourceWalker
{
    /**
     * Hard depth bound on the descent. A declared source's parent sits one or
     * two wrapper levels down in every shipped declaration; the bound exists so
     * a malformed or hostile payload cannot spin the shared ingest path.
     */
    private const MAX_DEPTH = 8;

    public function __construct(private readonly MirrorCatalog $catalog) {}

    /**
     * Collect the nested facts a payload really carries.
     *
     * @param  array<string, mixed>  $payload  decoded TL payload
     * @return list<array{table: string, payload: array<string, mixed>}> one entry per nested fact
     */
    public function collect(array $payload): array
    {
        $found = [];
        $this->walk($payload, $found, []);

        return $found;
    }

    /**
     * Depth-bounded walk; the scheme is acyclic in practice but a hostile or
     * malformed payload must not be able to spin the ingest path.
     *
     * @param  array<string, mixed>  $node
     * @param  list<array{table: string, payload: array<string, mixed>}>  $found
     * @param  array<string, mixed>  $context  enclosing values to overlay on a nested fact
     */
    private function walk(array $node, array &$found, array $context, int $depth = 0): void
    {
        if ($depth > self::MAX_DEPTH) {
            return;
        }

        $ctor = (string) ($node['_'] ?? '');
        if ($ctor === '') {
            return; // not a constructor object — nothing to route
        }

        // 1. Declared sources carried by THIS constructor: the fact itself.
        foreach ($this->catalog->nestedSourcesFor($ctor) as $source) {
            $value = $node[$source->field] ?? null;
            if ($value === null) {
                continue; // absent fact → no row (row existence = fact existence)
            }

            $overlay = $context;
            foreach ($source->context as $contextField) {
                if (array_key_exists($contextField, $node)) {
                    $overlay[$contextField] = $node[$contextField];
                }
            }

            if ($source->isVector()) {
                foreach ($this->items($value) as $item) {
                    if (is_array($item) && isset($item['_'])) {
                        $found[] = ['table' => $source->tfName, 'payload' => $this->overlay($item, $overlay)];
                    }
                }

                continue;
            }

            if (is_array($value) && isset($value['_'])) {
                $found[] = ['table' => $source->tfName, 'payload' => $this->overlay($value, $overlay)];
            }
        }

        // 2. Wrapper descent: this node is not a declared source parent, but one
        //    of its params may carry one. Only types that are DECLARED source
        //    parents are followed, so the walk stays bounded by the catalog.
        foreach ($this->declaredParentTypesFor($ctor) as $param) {
            $value = $node[$param->name] ?? null;
            if ($value === null) {
                continue;
            }
            if ($param->kind() === 'vector') {
                foreach ($this->items($value) as $item) {
                    if (is_array($item) && isset($item['_'])) {
                        $this->walk($item, $found, $context, $depth + 1);
                    }
                }

                continue;
            }
            if (is_array($value) && isset($value['_'])) {
                $this->walk($value, $found, $context, $depth + 1);
            }
        }
    }

    /**
     * Merge the enclosing context UNDER the child's own fields, so a nested
     * fact's own data always wins a name collision with its context.
     *
     * @param  array<string, mixed>  $child
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function overlay(array $child, array $context): array
    {
        if ($context === []) {
            return $child;
        }

        return $context + $child;
    }

    /**
     * Params of this constructor whose TL type is a DECLARED source parent.
     *
     * @return list<TlParam>
     */
    private function declaredParentTypesFor(string $ctor): array
    {
        $out = [];
        foreach ($this->catalog->nestedSources() as $source) {
            if (! isset($source->parentCtorMap[$ctor])) {
                continue;
            }
            // The field the source reads is on THIS ctor; the param that must
            // be descended is a different field of the same TL type.
            foreach ($this->catalog->paramsOfCtor($ctor) as $param) {
                if ($param->name === $source->field) {
                    continue;
                }
                if ($param->baseType() === $source->parentTlType) {
                    $out[$param->name] = $param;
                }
            }
        }

        return array_values($out);
    }

    /**
     * A structurally-valid vector payload: a list, or an associative array
     * whose keys are all numeric (a decoded TL vector can arrive either way).
     *
     * @return list<mixed>
     */
    private function items(array $value): array
    {
        foreach (array_keys($value) as $key) {
            if (! is_int($key)) {
                return []; // not a vector — a scalar or a nested object
            }
        }

        return array_values($value);
    }
}
