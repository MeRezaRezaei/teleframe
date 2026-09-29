<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Schema\Mirror;

use MeRezaRezaei\Teleframe\Schema\Eloquent\PeerShapeTool;
use MeRezaRezaei\Teleframe\Schema\Mirror\Ddl\MirrorColumn;

/**
 * Fact decomposer — the mirror ingest write path (truth model, cycle 2).
 *
 * Owner verbatim 2026-09-14: "suppose we have the telgram data came from its
 * mtproto and they simple shoould be insertable into the fully nf 5 fully
 * migrated realational database and what ever forign key that fails gives us
 * a clue to the wrong path of ingesting we have".
 *
 * One decoded TL payload (['_' => constructor, field => value]) decomposes
 * into insertable rows for the parent table. The schema is the contract:
 * - every row carries (account_id, telegram-supplied key...) — we never invent
 *   identity (telegram-reliance invariant, cycle 1);
 * - booleans store 0/1; peer shapes expand to {field}_type / {field}_id;
 * - a constructor the catalog does not know, or a payload that cannot fill a
 *   keying/peer column, is reported as an ingest clue — NOT swallowed.
 *
 * Children decomposition (vector/union children tables) is the next cycle.
 */
final class MirrorFactDecomposer
{
    public function __construct(
        private readonly MirrorTableResolver $resolver,
        private readonly MirrorCatalog $catalog,
    ) {}

    /**
     * Decompose a decoded TL payload into insertable rows for a parent table.
     *
     * @param  int  $accountId  session account id (our scoping key)
     * @param  array<string, mixed>  $payload  decoded TL object: ['_' => ctor, field => value]
     * @return array{
     *     rows: list<array{table: string, row: array<string, int|string|null>}>,
     *     clues: list<string>,
     * }
     */
    public function decompose(string $tfName, int $accountId, array $payload): array
    {
        $entry = $this->catalog->table($tfName);
        $ctor = (string) ($payload['_'] ?? '');

        if (! in_array($ctor, $entry->ctors, true)) {
            return [
                'rows' => [],
                'clues' => ["{$tfName}: constructor '{$ctor}' is not in catalog ctors — cannot place the fact"],
            ];
        }

        $table = $this->resolver->resolveAll([$tfName])[0];
        // The discriminator column exists only when the ctor set can actually
        // vary (>1 ctor). Writing it unconditionally puts a column the shipped
        // DDL does not have into the row, and the insert dies with "no column
        // named constructor" — the same silent-never-places class of defect as
        // an unfillable key, one step downstream of it.
        $row = ['account_id' => $accountId];
        if ($table->constructor !== '') {
            $row['constructor'] = $ctor;
        }
        $clues = [];

        foreach ($table->columns as $column) {
            if ($column->peer) {
                $this->fillPeerHalf($column, $payload, $row, $clues, $tfName);

                continue;
            }

            $field = $column->name;

            if ($column->name === 'constructor') {
                continue; // discriminator already set
            }

            if ($column->name === 'account_id') {
                continue; // scoping key, set by the caller
            }

            if (in_array($column->name, $table->keyColumns, true)) {
                $value = $this->keyValue($entry, $column->name, $payload);
                if ($value === null) {
                    $source = $entry->keySource($column->name);
                    $clues[] = "{$tfName}: keying column '{$column->name}' missing from payload"
                        .($source === $column->name ? '' : " (supplied by '{$source}')")
                        .' — cannot place the fact';

                    continue;
                }
                $row[$column->name] = $this->castValue($value, $column, $clues, $tfName, $column->name);

                continue;
            }

            if (in_array($column->name, $table->booleanColumns, true)) {
                $row[$column->name] = (int) (bool) ($payload[$field] ?? false);

                continue;
            }

            $value = $payload[$field] ?? null;
            if ($value !== null) {
                $row[$column->name] = $this->castValue($value, $column, $clues, $tfName, $column->name);
            }
        }

        return $this->decomposeChildren($tfName, $accountId, $row, $payload, $clues);
    }

    /**
     * The value that supplies a key column, read from the entry's expressed
     * derivation when it declares one.
     *
     * A shipped PRIMARY KEY may name a column the constructor does not carry
     * (`tf_bot_infos.id`, `tf_saved_star_gifts.id`) while the value IS on the
     * wire — under the ctor's own `user_id`, or under a nested `StarGift.id`.
     * The entry's `keyFrom` states that path; without it the column name is
     * the payload field, which is the historical behaviour and still what
     * every undeclared key uses.
     *
     * @param  array<string, mixed>  $payload
     */
    private function keyValue(MirrorTableEntry $entry, string $keyColumn, array $payload): mixed
    {
        $path = $entry->keySource($keyColumn);
        if (! str_contains($path, '.')) {
            return $payload[$path] ?? null;
        }

        $value = $payload;
        foreach (explode('.', $path) as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                return null;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * Decompose a parent row's children into child-table rows.
     *
     * Every child table of a parent is keyed by (account_id, parent keyColumns
     * [+ position]) — the FK that links the child back to its parent. A child
     * row can only be placed when its parent key exists; a payload field that
     * carries a nested object/vector becomes child rows; a missing payload
     * field means the fact is absent (row existence = fact existence).
     *
     * @param  int  $accountId  scoping key for every produced row
     * @param  array<string, int|string|null>  $parentRow  the already-decomposed parent row
     * @return array{
     *     rows: list<array{table: string, row: array<string, int|string|null>}>,
     *     clues: list<string>,
     * }
     */
    public function decomposeChildren(string $tfName, int $accountId, array $parentRow, array $payload, array $carriedClues = []): array
    {
        $table = $this->resolver->resolveAll([$tfName])[0];
        $rows = [['table' => $tfName, 'row' => $parentRow]];
        $clues = $carriedClues;

        foreach ($table->children as $child) {
            if ($child->parentTf !== $tfName) {
                continue; // shared catalog node (tf_message_medias, tf_chats, ...): own context, own key
            }

            $plain = (string) substr($child->tfName, strlen($tfName) + 1);
            $value = $payload[$plain] ?? null;

            if ($value === null) {
                continue; // absent fact → no row (row existence = fact existence)
            }

            if ($child->positioned) {
                // Vector children: every element becomes one positioned row.
                if (! is_array($value) || array_is_list($value) === false && ! $this->isVectorList($value)) {
                    $clues[] = "{$child->tfName}: positioned child expects a list payload for '{$plain}'";

                    continue;
                }
                $items = $this->vectorItems($value);
                foreach ($items as $position => $item) {
                    $rows[] = [
                        'table' => $child->tfName,
                        'row' => $this->childRow($child, $accountId, $parentRow, $position, $item, $clues, $payload),
                    ];
                }

                continue;
            }

            $rows[] = [
                'table' => $child->tfName,
                'row' => $this->childRow($child, $accountId, $parentRow, null, is_array($value) ? $value : [$plain => $value], $clues, $payload),
            ];
        }

        return ['rows' => $rows, 'clues' => $clues];
    }

    /**
     * @param  int|null  $position  set for positioned (vector) children
     * @param  array<string, mixed>  $item  nested payload for this child
     * @param  list<string>  $clues
     * @param  array<string, mixed>  $parentPayload  the PARENT fact's own payload — the peer source
     * @return array<string, int|string|null>
     */
    private function childRow(MirrorTable $child, int $accountId, array $parentRow, ?int $position, array $item, array &$clues, array $parentPayload = []): array
    {
        $row = ['account_id' => $accountId];
        if ($child->constructor !== '') {
            $row['constructor'] = (string) ($item['_'] ?? $child->constructor);
        }

        foreach ($child->columns as $column) {
            if ($column->name === 'account_id') {
                continue;
            }
            if ($column->name === 'position') {
                $row[$column->name] = $position;

                continue;
            }
            if ($column->peer) {
                // The child's OWN payload first (a nested object that carries its
                // own peer — `fwd_from`'s MessageFwdHeader.from_id), then the
                // parent fact's payload: a peer-declared CHILD is materialized
                // from a peer field that lives on the PARENT wire object
                // (`message.from_id` → `tf_messages_from_id`), so `$item` alone
                // is that peer value and never contains the field under its own
                // name. Probing only `$item` is what silently zeroed every
                // depth-1 peer child row.
                $this->fillPeerHalf($column, $item, $row, $clues, $child->tfName, $parentPayload);

                continue;
            }
            if (in_array($column->name, $child->keyColumns, true)) {
                // Parent key travels into the child row — the FK that links them.
                if (array_key_exists($column->name, $parentRow)) {
                    $row[$column->name] = $parentRow[$column->name];
                } else {
                    $clues[] = "{$child->tfName}: parent key column '{$column->name}' missing from parent row — cannot link FK";
                }

                continue;
            }
            if ($column->name === 'constructor') {
                continue;
            }
            if (in_array($column->name, $child->booleanColumns, true)) {
                $row[$column->name] = (int) (bool) ($item[$column->name] ?? false);

                continue;
            }
            if (array_key_exists($column->name, $item)) {
                $row[$column->name] = $this->castValue($item[$column->name], $column, $clues, $child->tfName, $column->name);
            }
        }

        return $row;
    }

    /** A structurally-valid vector payload: list of arrays, or associative with numeric keys. */
    private function isVectorList(array $value): bool
    {
        foreach (array_keys($value) as $k) {
            if (! is_int($k)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<mixed> */
    private function vectorItems(array $value): array
    {
        return array_values($value);
    }

    /**
     * Fill one half of a peer pair. A peer column pair ({field}_type + {field}_id,
     * both peer=true) reads from the single payload field {field}: the wire
     * ctor object (peerUser/peerChat/peerChannel + their id field — the TL
     * wire shape) OR an already canonical pair ['_type'|'type' => int,
     * '_id'|'id' => int]. PeerShapeTool normalizes both to the canonical
     * _type/_id pair (spec enum 1=user 2=chat 3=channel). Each half writes
     * only its own column so the (account_id, key) row stays complete.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, int|string|null>  $row
     * @param  list<string>  $clues
     * @param  array<string, mixed>  $peerPayload  SECOND source probed only when
     *        $payload carries no peer field — the parent fact's payload, for a
     *        child row whose peer column names a field of the PARENT object.
     */
    private function fillPeerHalf(MirrorColumn $column, array $payload, array &$row, array &$clues, string $tfName, array $peerPayload = []): void
    {
        $isType = str_ends_with($column->name, '_type');
        $field = $isType
            ? substr($column->name, 0, -5)
            : substr($column->name, 0, -3);

        // Canonical peer mapping: the curated peer pair `peer_type`/`peer_id`
        // encodes a TL `Peer` field, but the wire does not spell that field
        // one way. `Message` carries it as `peer_id`; `Dialog`, `SavedDialog`
        // and `StarsSubscription` carry it as `peer` (TL 852, 1807, 1966).
        // The stripped column stem is therefore NOT a reliable wire key on its
        // own, and hard-mapping it to `peer_id` made every `peer`-named carrier
        // look absent — the row never placed, and the only symptom was a
        // "peer column missing" clue. Probe both spellings and take the one the
        // payload actually carries; the column pair is unchanged either way.
        $candidates = $field === 'peer' ? ['peer', 'peer_id'] : [$field, $field === 'peer_id' ? 'peer' : $field];
        $value = null;
        foreach ([$payload, $peerPayload] as $source) {
            foreach ($candidates as $candidate) {
                if (isset($source[$candidate]) && is_array($source[$candidate])) {
                    $value = $source[$candidate];
                    $field = $candidate;
                    break 2;
                }
            }
        }

        if (! is_array($value)) {
            $clues[] = "{$tfName}: peer column '{$candidates[0]}' missing from payload — cannot place the fact";

            return;
        }

        [$type, $id] = PeerShapeTool::normalize($value);

        // Unresolvable peers surface as an ingest clue (one per pair, from the
        // type half) — the "FK failed → wrong ingest path" signal — instead of
        // silently writing 0/0 into the mirror. Peer ids are never 0 (PeerIdTool
        // ranges: user > 0, chat < 0, channel << 0).
        if ($type === 0 || $id === 0) {
            if ($isType) {
                $clues[] = "{$tfName}: peer '{$field}' not resolvable to a canonical peer — cannot place the fact";
            }

            return;
        }

        $row[$column->name] = $isType ? $type : $id;
    }

    /** @param list<string> $clues */
    private function castValue(mixed $value, MirrorColumn $column, array &$clues, string $tfName, string $field): int|string|null
    {
        if (is_int($value) || is_float($value)) {
            return (int) $value;
        }
        if (is_string($value)) {
            return $value;
        }
        if (is_bool($value)) {
            return (int) $value;
        }

        $clues[] = "{$tfName}: column '{$field}' got an uncastable value (type ".get_debug_type($value).')';

        return null;
    }
}
