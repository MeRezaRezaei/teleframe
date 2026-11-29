# Column-level relation probe — goal 46.85, step 1, measured 2026-10-18

**What this is.** A throwaway enumerator, run against the EXECUTED shipped DDL on
SQLite through `RelationConstraintTestCase::enforcingConnection()`, asking a
question the shipped gate cannot ask: not *which parent does this table derive its
name from*, but *which column of this child is NAMED after a parent row*.

The shipped enumerator (`src/Schema/Mirror/MirrorRelationPlan::reflect()`,
`src/Schema/Mirror/MirrorRelationPlan.php:470-480`) assigns **one parent per table**,
the first name-prefix match whose primary key is a subset of the child's. After
Phase 0 that first match is the tenant FK on every table, so the whole schema is
seen through one keyhole. That is why
`tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` is green over
relations nobody declared.

**The rule used.** For each `tf_*` table, the role a child would use to name it:
`tf_users` → `user_id`, `tf_todo_items` → `todo_item_id`, `tf_chats` → `chat_id`.
A candidate is any child column named exactly that role's `_id`, skipping
`account_id` (the tenant FK, already constrained everywhere) and `id`. A candidate
is CONSTRAINED when a real FOREIGN KEY on the child references the parent over
exactly `(account_id, <column>)` or exactly `(<column>)`, reflected through the
driver so the answer is the same on SQLite and MySQL.

**The probe is deleted, deliberately.** It asserts nothing; a passing test that
proves nothing is the exact failure shape this goal is about. What it measured is
kept here so the numbers are re-checkable without re-adding the probe.

--- UNCONSTRAINED ---
  tf_admin_log_events.user_id -> tf_users
  tf_admin_log_events_action.user_id -> tf_users
  tf_bot_infos_user_id.user_id -> tf_users
  tf_business_chat_links_entities.user_id -> tf_users
  tf_business_chat_links_entities.document_id -> tf_documents
  tf_channel_participants.user_id -> tf_users
  tf_channel_participants_peer.channel_id -> tf_channels
  tf_channel_participants_peer.user_id -> tf_users
  tf_channel_participants_rank.channel_id -> tf_channels
  tf_channel_participants_rank.user_id -> tf_users
  tf_channel_participants_subscription_until_date.channel_id -> tf_channels
  tf_channel_participants_subscription_until_date.user_id -> tf_users
  tf_channel_updates.channel_id -> tf_channels
  tf_channel_updates_dialog.channel_id -> tf_channels
  tf_channel_updates_pts.channel_id -> tf_channels
  tf_channel_updates_timeout.channel_id -> tf_channels
  tf_channels_emoji_status.document_id -> tf_documents
  tf_channels_photo.photo_id -> tf_photos
  tf_chats_migrated_to.channel_id -> tf_channels
  tf_chats_photo.photo_id -> tf_photos
  tf_dialog_filters_exclude_peers.chat_id -> tf_chats
  tf_dialog_filters_exclude_peers.user_id -> tf_users
  tf_dialog_filters_exclude_peers.channel_id -> tf_channels
  tf_dialog_filters_include_peers.chat_id -> tf_chats
  tf_dialog_filters_include_peers.user_id -> tf_users
  tf_dialog_filters_include_peers.channel_id -> tf_channels
  tf_dialog_filters_pinned_peers.chat_id -> tf_chats
  tf_dialog_filters_pinned_peers.user_id -> tf_users
  tf_dialog_filters_pinned_peers.channel_id -> tf_channels
  tf_dialog_filters_title_entities.user_id -> tf_users
  tf_dialog_filters_title_entities.document_id -> tf_documents
  tf_dialogs_folder_id.folder_id -> tf_folders
  tf_folders_photo.photo_id -> tf_photos
  tf_message_actions_users.message_action_id -> tf_message_actions
  tf_message_medias_ttl_seconds.message_media_id -> tf_message_medias
  tf_messages_entities.user_id -> tf_users
  tf_messages_entities.document_id -> tf_documents
  tf_messages_media.user_id -> tf_users
  tf_messages_media.channel_id -> tf_channels
  tf_messages_replies.channel_id -> tf_channels
  tf_messages_reply_markup_rows_buttons.user_id -> tf_users
  tf_messages_reply_to.todo_item_id -> tf_todo_items
  tf_messages_service_action.user_id -> tf_users
  tf_messages_service_action.channel_id -> tf_channels
  tf_messages_service_action.chat_id -> tf_chats
  tf_messages_service_reply_to.todo_item_id -> tf_todo_items
  tf_stars_transactions_extended_media.user_id -> tf_users
  tf_stars_transactions_extended_media.channel_id -> tf_channels
  tf_store_buckets.channel_id -> tf_channels
  tf_themes_document.document_id -> tf_documents
  tf_updates.channel_id -> tf_channels
  tf_updates.chat_id -> tf_chats
  tf_updates.user_id -> tf_users
  tf_updates_folder_id.folder_id -> tf_folders
  tf_updates_message.message_id -> tf_messages
  tf_updates_messages.message_id -> tf_messages
  tf_users_emoji_status.document_id -> tf_documents
  tf_users_photo.photo_id -> tf_photos

---

## WHAT THE NUMBER MEANS, AND WHY IT IS BIGGER THAN THE INVENTORY'S 42

`docs/schema/null-fk-inventory.md:98` records **DEFECT 42** = 34 class-B sentinels
+ 8 unrecorded soft links. This probe finds **58** unconstrained candidates, and that
is not a contradiction — the two enumerate different populations:

- The inventory enumerates **sentinel sites**: a column carrying `(0,0)` or
  `DEFAULT 0` where a relation was *supposed* to be. Its scope is "we tried to write
  a relation and it is null".
- This probe enumerates **name-shaped relations**: a column named after a parent row
  with **no constraint of any kind**, sentinel or not.

The probe's extra ~16 are therefore either (a) real relations the sentinel scan
cannot see because nothing ever wrote a 0 into them, or (b) columns that are named
like a parent reference and are not one. `docs/schema/null-fk-inventory.md` §4 already
classified some of that second kind — `tf_updates_messages.message_id` is
LEGITIMATE and load-bearing, `tf_updates_message.message_id` is a DEFECT whose stated
excuse is stale.

**So the next step is a TRIAGE, not a migration.** Every one of the 58 needs one of:
`DEFECT` (declare the constraint), `LEGITIMATE` (name why a column that looks like a
reference is not one), or `BACKLOG` (mechanically refused by the engine — the six
`tf_dialog_filters` ERROR 3780 rows). The gate then asserts every DEFECT carries a
constraint and every LEGITIMATE is named in the gate itself, so the next reader
cannot mistake silence for agreement.

**4 candidates already carry constraints**, so the probe can see constraints when
they exist — it is not a detector that reports everything unconstrained because it
cannot see anything. That is the control half a measurement needs before its misses
mean anything.

---

## THE GATE THAT ENUMERATES IT — committed here, and live in the tree, ON PURPOSE

`tests/Schema/Mirror/EveryNameShapedRelationHasAVerdictTest.php` was written and
run. It is **RED by construction**, naming all 58 sites, and it is deliberately
**NOT COMMITTED yet**: adding a test file breaks `verify-shard-partition.php` until
a shard names it, and a red gate that CI collects would leave the tree red for as
long as the triage takes. The tree is green and that is deliberate.

Its full source is preserved below so a wipeout costs nothing. Two things must
happen before it can be committed:

1. **`VERDICTS` is empty on purpose.** Every one of the 58 must become `DEFECT`
   (declare the constraint), `LEGITIMATE` (named with the reason it is not a
   reference) or `BACKLOG` (mechanically refused — the six `tf_dialog_filters`
   ERROR 3780 rows). The triage source is `docs/schema/null-fk-inventory.md`,
   which classifies 34 + 8 + 8 = 50 of them; the remaining ~8 are the ones the
   sentinel scan could not see because nothing ever wrote a 0 into them.
2. **A shard must name it.** `tests/Schema/Mirror` is enumerated per FILE, not as a
   directory — shard-3 carries `MessageMirrorTest.php`, `TfMessagesServiceIsNotAChildTest.php`,
   `FabricatedMediaKeyTest.php` and `RejectedRowCostsOneRowTest.php` by name. Adding
   this file without naming it reproduces the very defect goal 46.84 fixed at
   13:45 today: `SHARD PARTITION BROKEN — 2 problem(s)`.

Measured run of the gate as written, `VERDICTS` empty:

```
Tests: 2, Assertions: 12, Failures: 1.
   … tf_messages_replies.channel_id -> tf_channels (named `channel_id`) …          (58 sites)
```

The control half PASSES in the same run — `test_the_predicate_can_see_a_constraint_that_exists`
finds a candidate that carries a real constraint, so the 58 is a measurement and
not the detector reporting that it cannot see anything.

---

## SOURCE (uncommitted, preserved verbatim)

```php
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
```
