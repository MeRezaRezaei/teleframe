<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use Illuminate\Database\Connection;
use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan;
use MeRezaRezaei\Teleframe\Schema\SchemaArtifacts;

/**
 * The gate the schema did not have: every column NAMED after a parent row must
 * either carry a real constraint, or be named here with a reason.
 *
 * ## WHY THIS EXISTS — and why the older gate could not see any of this
 *
 * `EveryFkableRelationHasAConstraintTest` asks `MirrorRelationPlan` which parent
 * each TABLE derives. `MirrorRelationPlan::reflect()` assigns ONE parent per table
 * — the first name-prefix match whose primary key is a subset of the child's — and
 * after Phase 0 that first match is the tenant FK on every one of the 261 tables.
 * Its own docblock says the consequence: "the `soft` branch is dead code on this
 * tree and 217 tables' real intra-mirror edges are never examined"
 * (`src/Schema/Mirror/MirrorRelationPlan.php:33-35`).
 *
 * So that gate is green over relations the schema never declared, and it was green
 * while 34 documented sentinel relations and 8 unrecorded soft links carried no
 * constraint at all (`docs/schema/null-fk-inventory.md:98`, DEFECT 42). This file
 * closes the keyhole.
 *
 * ## WHAT COUNTS AS A CANDIDATE
 *
 * For each `tf_*` table, the role a child uses to name it: `tf_users` → `user_id`,
 * `tf_todo_items` → `todo_item_id`, `tf_chats` → `chat_id`. A candidate is a child
 * column named exactly that role's `_id`, skipping `account_id` — the tenant FK,
 * already constrained on every table — and `id`.
 *
 * MEASURED on this tree, 2026-10-18: 62 candidates, of which 4 already carry a
 * real constraint and 58 carry none. The four are the control half: a detector that
 * reported all 62 as unconstrained would be reporting that it cannot see anything,
 * and this gate's population would be meaningless.
 *
 * ## WHY THE VERDICT LIST LIVES IN HERE AND NOT IN A DOCUMENT
 *
 * A column named like a parent reference is not always one. `message_id` on a
 * `tf_updates_*` row is a Telegram message id, not a mirror row id, and
 * `docs/schema/null-fk-inventory.md` §4 classifies it LEGITIMATE and load-bearing.
 * So the gate cannot simply assert "no such column is unconstrained" — that
 * assertion is wrong by construction, and building it that way is how the first
 * gate went blind.
 *
 * Instead each candidate must be CONSTRAINED, or named in `VERDICTS` below with the
 * reason it is not a reference. A site that is in neither fails the gate by NAME, so
 * the message is the work list. Moving a name out of the list, or adding one without
 * a reason, is a visible diff rather than a silent narrowing — which is the only
 * property that stops the next reader from mistaking silence for agreement.
 *
 * `docs/schema/null-fk-inventory.md` is the triage this list is being filled from.
 * Its classes are DEFECT (declare the constraint), LEGITIMATE (the column is not a
 * reference), and BACKLOG (mechanically refused by the engine).
 */
final class EveryNameShapedRelationHasAVerdictTest extends RelationConstraintTestCase
{
    /**
     * Candidates that are NOT defects, each with the reason.
     *
     * Filled from `docs/schema/null-fk-inventory.md` §2.4 (class-B sentinels),
     * §3.3 rows 7-14 (unrecorded soft links) and §4 (references that are
     * legitimately not references). Every entry names the section it came from, so
     * "why is this exempt" is answerable without reading this file's history.
     *
     * @var array<string, string>
     */
    private const VERDICTS = [];

    public function test_every_name_shaped_relation_is_constrained_or_named(): void
    {
        $db = $this->enforcingConnection(...$this->shippedMigrations());

        $candidates = $this->candidates($db);
        self::assertNotSame([], $candidates, 'the enumerator found nothing, so this gate proves nothing');

        $unverdicted = [];
        $verdictsInUse = [];

        foreach ($candidates as $candidate) {
            if ($this->constrained($db, $candidate)) {
                continue;
            }

            $key = $candidate['child'].'.'.$candidate['column'];

            if (isset(self::VERDICTS[$key])) {
                $verdictsInUse[] = $key;

                continue;
            }

            $unverdicted[] = sprintf(
                '%s.%s -> %s (%s)',
                $candidate['child'],
                $candidate['column'],
                $candidate['parent'],
                $candidate['reason'],
            );
        }

        // A verdict that no candidate needs is rot in the other direction: it would
        // exempt a site that has since been fixed, or name a column that no longer
        // exists. Both mean the list is no longer describing the tree.
        $staleVerdicts = array_values(array_diff(array_keys(self::VERDICTS), $verdictsInUse));

        self::assertSame(
            [],
            $staleVerdicts,
            'these VERDICTS entries match no unconstrained candidate any more, so the exemption list '
            .'has drifted from the schema: '.implode('; ', $staleVerdicts).'. Either the constraint '
            .'landed (delete the entry) or the column is gone (delete the entry).',
        );

        self::assertSame(
            [],
            $unverdicted,
            'these columns are named after a parent row and carry NO constraint, and no VERDICTS entry '
            .'explains why that is correct. Each is a defect until the entry says otherwise: '
            .implode('; ', $unverdicted).'. The triage source is docs/schema/null-fk-inventory.md, whose '
            .'own header says it "fixes nothing" — this gate is what turns it into work.',
        );
    }

    /**
     * THE CONTROL HALF. Without it the population above is uninterpretable: a
     * detector that cannot see constraints reports every candidate as
     * unconstrained and the failure it names is indistinguishable from its own
     * blindness.
     */
    public function test_the_predicate_can_see_a_constraint_that_exists(): void
    {
        $db = $this->enforcingConnection(...$this->shippedMigrations());

        $constrained = null;
        foreach ($this->candidates($db) as $candidate) {
            if ($this->constrained($db, $candidate)) {
                $constrained = $candidate;
                break;
            }
        }

        self::assertNotNull(
            $constrained,
            'no name-shaped candidate carries a constraint, so the 4 this gate counted as constrained '
            .'have gone. Either the shipped dial lost its constraints or the predicate cannot see them; '
            .'both make the population above vacuous.',
        );
    }

    /**
     * @return list<array{child:string,column:string,parent:string,reason:string}>
     */
    private function candidates(Connection $db): array
    {
        $tables = [];
        foreach ($db->select(
            "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
        ) as $row) {
            $tables[] = (string) ($row->name ?? $row['name']);
        }

        // tf_users -> user_id, tf_todo_items -> todo_item_id, tf_chats -> chat_id.
        $roleColumn = [];
        foreach ($tables as $table) {
            if (! str_starts_with($table, 'tf_')) {
                continue;
            }
            $role = substr($table, 3);
            if (str_ends_with($role, 's') && ! str_ends_with($role, 'ss')) {
                $role = substr($role, 0, -1);
            }
            $roleColumn[$role.'_id'] = $table;
        }

        $candidates = [];
        foreach ($tables as $child) {
            if (! str_starts_with($child, 'tf_')) {
                continue;
            }
            $columns = [];
            foreach ($db->getSchemaBuilder()->getColumns($child) as $column) {
                $columns[] = (string) $column['name'];
            }
            foreach ($columns as $column) {
                if ($column === 'account_id' || $column === 'id') {
                    continue;
                }
                if (! isset($roleColumn[$column]) || $roleColumn[$column] === $child) {
                    continue;
                }
                $candidates[] = [
                    'child' => $child,
                    'column' => $column,
                    'parent' => $roleColumn[$column],
                    'reason' => 'named `'.$column.'`',
                ];
            }
        }

        return $candidates;
    }

    /**
     * @param  array{child:string,column:string,parent:string,reason:string}  $candidate
     */
    private function constrained(Connection $db, array $candidate): bool
    {
        return $this->hasForeignKey($db, $candidate['child'], ['account_id', $candidate['column']], $candidate['parent'])
            || $this->hasForeignKey($db, $candidate['child'], [$candidate['column']], $candidate['parent']);
    }

    /**
     * @return list<string>
     */
    private function shippedMigrations(): array
    {
        $paths = [];
        foreach (UpdateIngestor::migrationPaths() as $path) {
            if (! is_dir($path)) {
                $paths[] = $path;

                continue;
            }
            foreach ((array) glob($path.'/*.php') as $file) {
                $paths[] = (string) $file;
            }
        }

        $unique = [];
        foreach ($paths as $path) {
            $unique[realpath($path) ?: $path] = $path;
        }

        $paths = array_values($unique);
        sort($paths);

        return $paths;
    }

    private function plan(Connection $db): MirrorRelationPlan
    {
        return MirrorRelationPlan::fromConnection(
            $db,
            MirrorCatalog::load(
                SchemaArtifacts::path('mirror-catalog.json'),
                TlParser::parseFile(SchemaArtifacts::source('api_full.tl')),
            ),
        );
    }

    /**
     * @param  list<string>  $columns
     */
    private function hasForeignKey(Connection $db, string $child, array $columns, string $parent): bool
    {
        $from = $columns;
        sort($from);

        foreach ($this->foreignKeysOf($db, $child) as $fk) {
            if ($fk['table'] !== $parent) {
                continue;
            }

            $legs = $fk['from'];
            sort($legs);

            if ($legs === $from) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array{table:string, from:list<string>}>
     */
    private function foreignKeysOf(Connection $db, string $table): array
    {
        $rows = $db->select('PRAGMA foreign_key_list('.$this->quoteIdentifier($table).')');
        $grouped = [];
        foreach ($rows as $row) {
            $id = (int) ($row->id ?? 0);
            if (! isset($grouped[$id])) {
                $grouped[$id] = ['table' => (string) ($row->table ?? ''), 'from' => []];
            }
            $grouped[$id]['from'][] = (string) ($row->from ?? '');
        }

        return array_values($grouped);
    }

    private function quoteIdentifier(string $name): string
    {
        return '"'.str_replace('"', '""', $name).'"';
    }
}
