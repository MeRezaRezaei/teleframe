<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Schema\Mirror;

use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use MeRezaRezaei\Teleframe\Ingest\MessageSearchIndexer;

/**
 * Fact writer — inserts decomposed mirror rows into the relational DB,
 * catching FK constraint violations as ingest clues.
 *
 * Owner verbatim 2026-09-14: "what ever forign key that fails gives us a
 * clue to the wrong path of ingesting we have so it lets us gradually
 * making the real data happen and working".
 *
 * The writer does NOT swallow FK failures — it reports them as clue strings.
 * An ingest path that feeds a child before its parent triggers an FK clue;
 * re-ordering to parent-first fixes the path. This is the core of the
 * "gradually making the real data happen" loop.
 *
 * ## The line drawn here: a column the shipped DDL does not have is a
 * MODELLING GAP, not a data error — and it is resolved BEFORE the insert,
 * not by catching it afterwards.
 *
 * A TL constructor legitimately carries fields the curated DDL never
 * modelled. `starGiftUnique` carries `availability_issued:int`; the shipped
 * `tf_saved_star_gifts_gift` DDL has `availability_total` but no
 * `availability_issued`. That is normal for a mirror — the wire is ahead of
 * the curated dial — and it must never be the reason `ingest()` blows up.
 * It is a fact the schema does not model, so the field is DROPPED and
 * REPORTED as a clue, and the rest of the row (every other column, and the
 * parent row that precedes it) still lands.
 *
 * The filter asks the DATABASE which columns the table has
 * (`getColumnListing`) rather than pattern-matching driver error text. That
 * choice is deliberate: SQLSTATE cannot do this job on SQLite at all
 * (measured — see the arm below), and error text is a per-driver guess.
 * Asking the DDL is exact and identical on sqlite, MySQL and Postgres.
 *
 * ## The third degradation arm: a row that cannot cover its LIVE KEY is skipped.
 *
 * Not raised, and not stored either. `placeRow()` returns a clue instead of
 * placing, and `inserted` stays honest about a row the mirror does not hold.
 * The reasoning — and the measured `tf_dialogs` default(0) that made a bare
 * insert write a dialog keyed on a nonexistent peer — is in `placeRow()`.
 *
 * ## THE FOURTH DEGRADATION ARM: a value that does not FIT ITS COLUMN is skipped.
 *
 * Added after this class killed two live ingest pages on the operator's own
 * account. MySQL raised, per row, and `write()` re-raised both because neither
 * matched an arm:
 *
 *  - **1366** "Incorrect string value '\xCE\xC8...' for column 'stripped_thumb'"
 *    — a TL `bytes` field decoded as text and aimed at a TEXT column.
 *  - **1364** "Field 'constructor' doesn't have a default value" — and this one
 *    is the sharper lesson, because the 1364 message does NOT contain the string
 *    `NOT NULL`. The NOT NULL arm above matches on that substring, so on MySQL
 *    it could never have fired: a `constructor` column with a bare defaultless
 *    declaration was invisible to it.
 *
 * WHY THAT IS A PER-ROW FACT AND NOT A WHOLE-BATCH DEFECT, which is the whole
 * point: one row whose value does not fit its column is a fact about the
 * DECOMPOSITION of that one row. It says nothing about the connection, the disk
 * or the transaction. And because `MirrorIngesterFactory::buildResultRoute()`
 * wraps this write in `$db->transaction(...)`, one such row rolled back the
 * other twenty queued behind it — while `inserted`, the number every caller
 * advances a watermark and emits an event on, was never even consulted for the
 * rows that had landed. A row the mirror does not hold must never be counted as
 * placed, and a row that cannot be stored must never cost its neighbours.
 *
 * WHY THE ARM IS TARGETED RATHER THAN "CATCH EVERYTHING": widening the catch
 * would hide genuine whole-batch defects — a deadlocked connection, a full
 * disk, an access-denied user, a serialization failure — as per-row noise, and a
 * mirror that silently stops ingesting while reporting "one row skipped" is
 * worse than the crash it replaced. The list below is four MySQL DRIVER codes
 * and one precise Postgres SQLSTATE, and nothing matches on message text. Every
 * other failure still re-raises.
 *
 * WHY IT GETS ITS OWN BUCKET and is not folded into `fkClues`: the ledger is
 * read to find what failed and WHY. Recording a binary-encoding fault as
 * "foreign key constraint failed" is a lie, and it is an expensive one — it
 * sends the next reader to the relationship graph instead of the column. So the
 * three buckets name three genuinely different axes:
 *   `fkClues`       a RELATIONSHIP the mirror does not have (FK / NOT NULL)
 *   `unmappedClues` the SHIPPED DDL does not MODEL this field at all
 *   `valueClues`    the VALUE does not fit the column the DDL gives it
 *
 * PROVENANCE: the two observed messages and the tables that produced them,
 * `tf_documents_thumbs.stripped_thumb` (1366) and a defaultless `constructor`
 * on one of the mirror's forty-nine tables (1364). The tests that pin all of
 * this are `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`,
 * which runs the shipped DDL on sqlite and injects the MySQL driver code at the
 * connection boundary — the one layer where a real driver supplies its own code.
 *
 * ## Why a re-delivery is NOT a raise, and why a wrong value still is.
 *
 * The bus is at-least-once, and three SHIPPED mechanisms produce a second
 * delivery of a fact we already stored: a crash mid-batch replays the un-acked
 * tail, `XAUTOCLAIM` steals a merely-slow worker's entries after 60s (its own
 * docblock says "the work is done twice"), and `replayDeadLetter()` re-publishes
 * deliberately. So a UNIQUE violation on a re-delivery is not a bug report —
 * it is the bus working as designed. It is CONVERGED, by `updateOrInsert` on the
 * table's real primary key (`placeRow()`), which is the same choice the curated
 * live path makes at `UpdateIngestor::ingestImpl`.
 *
 * Every OTHER violation still rethrows, and the distinction is not cosmetic. A
 * FK violation, a NOT NULL violation or a type violation means the DDL HAS the
 * column and the VALUE we produced is wrong — a real bug in the decomposition
 * or the ingest path. Swallowing it would retire the exact signal the owner's
 * loop runs on, and would let the mirror silently diverge from Telegram. The
 * narrow unknown-column arm does not
 * weaken that: it fires only on the driver codes that MEAN "no such column",
 * and it is a backstop for the (non-Illaravel) connection case, not the
 * primary path. The value/column arm above narrows it no further than its own
 * four driver codes, and
 * `MirrorFactWriterValueNotStorableDegradesTest::test_an_unclassifiable_error_still_raises`
 * is what keeps that promise honest.
 *
 * Provenance: src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php
 * (the shipped DDL that lacks the column), src/Schema/schema/sources/api.tl
 * (`starGiftUnique#85f0a9cd … availability_issued:int`).
 */
final class MirrorFactWriter
{
    /** The one table this writer populates the search index for. */
    private const SEARCHABLE_TABLE = 'tf_messages';

    /**
     * Per-write() clue buffer for the search-index hook.
     *
     * @var list<string>
     */
    private array $unmappedClues = [];

    /**
     * Resolved search indexer, or false once proven unavailable.
     *
     * false is a distinct third state from null on purpose: "not yet looked"
     * (null) versus "looked, and the host has not migrated tf_message_search"
     * (false). Collapsing them would either re-probe the schema on every single
     * row or permanently disable indexing on a host that migrates mid-run.
     *
     * @var MessageSearchIndexer|false|null
     */
    private MessageSearchIndexer|false|null $searchIndex = null;

    /**
     * SQLSTATE codes that mean "the column you named does not exist", per driver.
     *
     * Measured, not guessed:
     *  - MySQL    42S22 (ER_BAD_FIELD_ERROR, 1054) "Unknown column 'x' in 'field list'"
     *  - Postgres 42703 (undefined_column, 7)      'column "x" … does not exist'
     *  - SQLite   HY000  — for EVERY error, so the code carries no information
     *             and only the driver's own phrase identifies the case
     *             ("has no column named x" on INSERT, "no such column: x" on SELECT).
     *
     * @var list<string>
     */
    private const UNKNOWN_COLUMN_SQLSTATES = ['42S22', '42703'];

    /**
     * SQLite phrases for the same condition. SQLite is the one driver whose
     * SQLSTATE is uninformative, so this is text matching — and it is
     * confined to the exact driver that needs it, rather than being applied
     * to every driver's message as a blanket substring test.
     *
     * @var list<string>
     */
    private const SQLITE_UNKNOWN_COLUMN_PHRASES = ['has no column named', 'no such column'];

    /**
     * MySQL DRIVER codes (NOT SQLSTATEs — these live in `errorInfo[1]`) that
     * mean "the value we produced does not fit the column the DDL gives it".
     *
     * Measured against the operator's live account, both of these killed a whole
     * ingest page:
     *  - 1366 ER_DATA_TOO_LONG / "Incorrect string value '\xCE\xC8…' for column
     *    'stripped_thumb'" — a TL `bytes` field decoded as text.
     *  - 1364 ER_NO_DEFAULT_FOR_FIELD / "Field 'constructor' doesn't have a
     *    default value". This one is the reason the arm reads CODES and not
     *    text: 1364's message never mentions `NOT NULL`, so the substring arm
     *    above could not have seen it on any host.
     *
     * 1265 ER_WARN_DATA_OUT_OF_RANGE ("Data truncated for column") and 1406
     * ER_DATA_TOO_LONG ("Data too long for column") are the two siblings of the
     * same fact and are included with it; leaving either out would let the
     * identical defect under a slightly different strict-mode setting re-raise
     * and take the page down again.
     *
     * Deliberately NOT in this list, and the reason is the difference between a
     * per-row data fault and a modelling gap: 1054 ER_BAD_FIELD_ERROR
     * (unknown column) and
     * 1451/1452 (FK) are handled by the other arms, each in its own bucket. 1048
     * ER_BAD_NULL_ERROR is handled by isNotNullViolation() below, in fkClues.
     *
     * @var list<int>
     */
    private const VALUE_NOT_STORABLE_MYSQL_CODES = [1265, 1364, 1366, 1406];

    /**
     * The one SQLSTATE, on the one driver, that means the same thing precisely
     * enough to classify on text of state rather than of message.
     *
     * Postgres reports an over-length string as SQLSTATE `22001`
     * (`string_data_right_truncation`) with a driver code of `0` — so for this
     * driver the STATE is the signal and the code is not. `22001` names exactly
     * this condition and nothing else, which is why it is safe to match while a
     * phrase like "value too long" would not be.
     *
     * SQLite has no arm here and cannot have one: it does not enforce `VARCHAR(n)`
     * length at all, so there is no such failure to catch, and its SQLSTATE is
     * `HY000` for every error it ever raises — the same reason
     * `isUnknownColumn()` needs a sqlite-only phrase fallback above.
     *
     * @var list<string>
     */
    private const VALUE_NOT_STORABLE_SQLSTATES = ['22001'];

    /**
     * Place a list of decomposed rows into the database.
     *
     * `inserted` counts rows PLACED, and a converged re-delivery counts too:
     * after the upsert, "inserted" means the mirror now holds this fact, which
     * is what every caller actually uses it to decide (an emitted event, a
     * watermark advance). It is not a count of INSERT statements, and must not
     * be read as one.
     *
     * @param  list<array{table: string, row: array<string, int|string|null>}>  $rows
     * @return array{
     *     inserted: int,
     *     fkClues: list<string>,
     *     unmappedClues: list<string>,
     *     valueClues: list<string>,
     * }
     *
     * ## `valueClues` is a NEW fourth key, and four callers must forward it
     *
     * Adding a key is safe — every reader in the repo indexes this array BY KEY
     * (`$written['fkClues']`), there is no strict destructuring and no whole-array
     * identity assertion anywhere, so nothing breaks. But four layers REBUILD a
     * narrower array rather than forwarding, and each of them will silently DROP
     * `valueClues` until it is taught the key. They are:
     *
     *   - `src/Teleframe/Ingest/MirrorResultIngester.php:99`   (returns 3 keys)
     *   - `src/Teleframe/Ingest/MirrorUpdateIngester.php:78-79`
     *   - `src/Teleframe/Ingest/MirrorChunkSync.php:69-70`
     *   - `src/Laravel/MirrorIngesterFactory.php:250-255`      (and `:245` for
     *     the not-admitted early return)
     *
     * which is why the operator-visible surfaces that read those two commands'
     * output — `Console/IngestGateCommand.php:106-124` and
     * `Console/BackfillCommand.php:766/856/1136` — print nothing for a
     * value-clue until they do. Until then a degraded row is still visible as a
     * LOWER `inserted`, which is the honest signal, but not yet as a named
     * reason. Those four files were owned elsewhere at the time this key was
     * added; the ledger is only as good as the last hop that forwards it.
     */
    public function write(ConnectionInterface $db, array $rows): array
    {
        $inserted = 0;
        $fkClues = [];
        // Its own bucket, not an arm of $fkClues: see the class docblock. The
        // three buckets are three different axes of failure and merging them
        // would make the ledger lie about which one happened.
        $valueClues = [];
        // A clue raised by the search-index hook below, appended to the method's
        // own $unmappedClues and merged into the return. It cannot be a property
        // of its own: write() is re-entrant across batches and a stored clue list
        // would leak one batch's failures into the next batch's return.
        $this->unmappedClues = [];
        $unmappedClues = [];
        /** @var array<string, list<string>> table => column listing, one query per table */
        $columns = [];
        /** @var array<string, list<string>|null> table => primary key columns, one query per table */
        $keys = [];

        foreach ($rows as ['table' => $table, 'row' => $row]) {
            if (! isset($columns[$table])) {
                $columns[$table] = $this->columnListing($db, $table);
            }

            $listing = $columns[$table];
            // An EMPTY listing means the table itself is not in the DDL (Laravel
            // returns [] for an unknown table rather than raising). That is a
            // far bigger defect than an unmodelled field — a whole fact table
            // the schema never created — so the filter is NOT applied: the row
            // goes to the insert and the "no such table" error surfaces, as it
            // always did. Only a table that EXISTS gets its unmodelled fields
            // dropped.
            if ($listing === []) {
                $listing = null;
            }

            if ($listing !== null) {
                foreach (array_keys($row) as $column) {
                    if (in_array($column, $listing, true)) {
                        continue;
                    }
                    unset($row[$column]);
                    $unmappedClues[] = "{$table}: column '{$column}' is not in the shipped DDL — field not modelled, skipped";
                }
            }

            if ($row === []) {
                continue; // every field was unmapped — nothing left to place
            }

            try {
                // A null return means the row was PLACED; a string means it was
                // deliberately declined (it could not cover its live primary
                // key) and the string is the clue to report. Declining is not
                // an error, so it is counted as neither `inserted` nor
                // `unmapped`: `inserted` is what callers advance a watermark on
                // and the mirror does not hold this row, and the DDL is not
                // missing anything, so there is no unmapped field either.
                $declined = $this->placeRow($db, $table, $row, $keys);

                if ($declined !== null) {
                    $fkClues[] = $declined;

                    continue;
                }

                $inserted++;
                $this->indexSearchRow($db, $table, $row);
            } catch (QueryException $e) {
                $message = $e->getMessage();
                if (str_contains($message, 'FOREIGN KEY') || str_contains($message, 'foreign key')) {
                    $fkClues[] = "{$table}: FK constraint failed — {$message}";
                } elseif ($this->isNotNullViolation($e)
                    || str_contains($message, 'NOT NULL')
                    || str_contains($message, 'not null')
                ) {
                    $fkClues[] = "{$table}: NOT NULL constraint failed (missing required fact data) — {$message}";
                } elseif ($this->isUnknownColumn($e)) {
                    $unmappedClues[] = "{$table}: row names a column the shipped DDL does not have — row skipped — {$message}";
                } elseif ($this->isValueNotStorable($e)) {
                    // Placed here, after the substring arms, without changing
                    // their order, and the ordering is a no-op rather than a
                    // coincidence: a 1366/1265/1406/1364 message names a COLUMN
                    // and never says FOREIGN KEY, NOT NULL or "no such column",
                    // so the four conditions are disjoint by construction. What
                    // matters is that this arm comes BEFORE the re-raise and
                    // AFTER them, never instead of one of them.
                    //
                    // It records NOTHING about `inserted`, which is the invariant
                    // that makes degrading safe: `$inserted++` sits above, INSIDE
                    // this try, so a raise from `placeRow()` never reaches it. A
                    // row the mirror does not hold is a row the mirror does not
                    // hold, and `inserted` is what every caller advances a
                    // watermark and emits an event on. It is its own bucket
                    // rather than a `fkClues` entry because the ledger is read to
                    // find what failed and WHY, and "foreign key constraint
                    // failed" about a binary-encoding fault is a lie that costs
                    // the next reader a whole wrong turn.
                    $driverCode = $e->errorInfo[1] ?? '?';
                    $valueClues[] = "{$table}: value does not fit its column — data truncation, encoding or missing-default fault"
                        ." (driver code {$driverCode}) — row skipped, not stored — {$message}";
                } else {
                    throw $e;
                }
            }
        }

        $unmappedClues = [...$unmappedClues, ...$this->unmappedClues];
        $this->unmappedClues = [];

        return [
            'inserted' => $inserted,
            'fkClues' => $fkClues,
            'unmappedClues' => $unmappedClues,
            'valueClues' => $valueClues,
        ];
    }

    /**
     * Index a just-inserted tf_messages row into tf_message_search.
     *
     * Without this the BACKFILL path would populate tf_messages while leaving
     * the search index permanently empty — and since backfill is how a new host
     * ingests its whole history, the search would be dead for exactly the
     * accounts that have the most to search. The live path (UpdateIngestor)
     * indexes independently; both writers must, or the index only ever reflects
     * whichever one ran.
     *
     * Deliberately a no-op on any other table, and deliberately silent on
     * failure: the search index is a DERIVED structure, so a failure to build it
     * must not fail the ingest of the real fact that just succeeded. It is
     * reported as a clue instead, which is the same channel every other
     * tolerated problem already uses.
     *
     * The table-existence check runs once per writer instance (this is a
     * long-lived singleton on the ingest path) so a host that has not migrated
     * the index yet pays one probe, not one per row.
     */
    private function indexSearchRow(ConnectionInterface $db, string $table, array $row): void
    {
        if ($table !== self::SEARCHABLE_TABLE || ! array_key_exists('message', $row)) {
            return;
        }

        if ($this->searchIndex === false) {
            return;
        }

        if ($this->searchIndex === null) {
            $present = false;
            try {
                $present = $db instanceof Connection
                    && $db->getSchemaBuilder()->hasTable('tf_message_search');
            } catch (QueryException) {
                $present = false; // cannot introspect — assume absent, never block ingest
            }
            $this->searchIndex = $present ? new MessageSearchIndexer : false;
        }

        if ($this->searchIndex === false) {
            return;
        }

        try {
            $this->searchIndex->index(
                (int) ($row['account_id'] ?? 0),
                (int) ($row['id'] ?? 0),
                (string) $row['message'],
            );
        } catch (QueryException $e) {
            $this->unmappedClues[] = 'tf_message_search: token index write failed for message '
                .($row['id'] ?? '?').' — search will omit it until reindexed: '.$e->getMessage();
        }
    }

    /**
     * Place ONE decomposed row: converge on re-delivery, insert otherwise.
     *
     * A mirror row is a FACT, and the bus is at-least-once, so the same fact
     * arriving twice is ordinary rather than exceptional: a crash mid-batch
     * replays the un-acked tail, `XAUTOCLAIM` steals a merely-slow worker's
     * entries after 60s, and `replayDeadLetter()` re-publishes on purpose. The
     * write therefore CONVERGES instead of raising — `updateOrInsert` on the
     * table's real primary key, which is the same choice the curated live path
     * already makes at `UpdateIngestor::ingestImpl` (`updateOrInsert`).
     *
     * WHY UPSERT AND NOT INSERT-OR-IGNORE, which are different products: an
     * edit arrives as a SECOND `message` fact for an id already in the mirror
     * (`updateEditMessage` and `updateEditChannelMessage` are both in
     * `MirrorIngesterFactory::UPDATE_FACT_FIELD`), so under insert-or-ignore
     * the mirror would keep the pre-edit text and the pre-edit `edit_date`
     * forever, with nothing to correct it. That is the operator's own sentence
     * — verbatim 2026-09-14: "what ever comes as telgram update has been
     * procced in telgram and its now a fact that tegram has this data and gave
     * it to us as update so this update absolutely should be added to our
     * database" — read literally: an edit IS an update, and "absolutely should
     * be added" is not satisfiable by a no-op.
     *
     * The key is read from the SHIPPED DDL (`getIndexes()`), never guessed and
     * never pattern-matched out of driver error text — the same
     * ask-the-database discipline `columnListing()` already uses, for the same
     * reason: SQLSTATE cannot do this job on SQLite (HY000 for every error).
     * The mirror's own primaries are composite `(account_id, id)`, which is why
     * the key is a list and not a single column.
     *
     * A table with no discoverable primary key still bare-inserts, because
     * there is no identity to fabricate and none to violate. A row that CANNOT
     * cover its live primary key does NOT: see the long note below — that row
     * is skipped and reported, never written under an invented key.
     *
     * ## WHY A BARE INSERT HERE IS A LIE, and not a harmless fallback
     *
     * The bare insert used to be this method's answer to an uncoverable key.
     * It looks safe and is not, and the reason it looks safe is the exact
     * reason it is dangerous: whether it fails depends on a COLUMN DEFAULT
     * that has nothing to do with correctness.
     *
     * Measured against the real shipped migration
     * `2026_09_14_200004_create_tf_dialogs_tables.php`, `tf_dialogs` is
     * `primary(['account_id','peer_type','peer_id'])` and BOTH peer columns are
     * `NOT NULL` **with `->default(0)`**. So a `dialog` whose payload carries
     * no `peer` cannot be upserted — and cannot be refused either. The insert
     * SUCCEEDS, and the mirror acquires a dialog keyed on a peer that does not
     * exist: `peer_type=0, peer_id=0`. Meanwhile the decomposer's own clue in
     * the ledger reads "peer column 'peer' missing from payload — cannot place
     * the fact", because `MirrorFactDecomposer` deliberately refuses to write
     * 0/0 for an unresolvable peer "instead of silently writing 0/0 into the
     * mirror". The two halves of this codebase contradicted each other, and the
     * column default won, one layer down.
     *
     * `tf_channel_participants` hid this for months: same missing key column,
     * but `channel_id` carries no default, so the NOT NULL violation raised
     * and `write()` caught it into a clue. The row was refused BY ACCIDENT —
     * by a default, not by a decision. Any table whose key column gains a
     * default silently flips from "degrades" to "stores a lie".
     *
     * And a fabricated key is not merely unaddressable, it is ACTIVELY HOSTILE:
     * every later peerless dialog collapses onto the same `(account_id,0,0)`
     * and the SECOND one raises `UniqueConstraintViolation` on the very key
     * that was invented for it. `write()` classifies FK, NOT NULL and
     * unknown-column only, so a UNIQUE violation re-raises out of the loop and
     * takes the entire ingest transaction — and every unrelated row queued
     * behind it — with it. One missing peer on one dialog is not a per-row
     * problem.
     *
     * So the row is SKIPPED, and the skip is returned as a clue rather than
     * thrown: `placeRow()` returns the sentence to report, or null when it
     * placed. Skipping keeps the rest of the batch alive, and `write()` does
     * not increment `inserted` for a row the mirror does not hold — that count
     * is what callers advance a watermark and emit an event on.
     *
     * @param  array<string, int|string|null>  $row
     * @param  array<string, list<string>|null>  $keys  per-table primary key cache, by reference
     * @return string|null the skip clue when the row could not be placed, null when it was
     */
    private function placeRow(ConnectionInterface $db, string $table, array $row, array &$keys): ?string
    {
        if (! isset($keys[$table])) {
            $keys[$table] = $this->primaryKeyColumns($db, $table);
        }

        $primary = $keys[$table];

        if ($primary === null) {
            // No discoverable identity at all: there is nothing to fabricate and
            // nothing to violate, so a bare insert stays legitimate here and the
            // insert still raises whatever the table really objects to.
            $db->table($table)->insert($row);

            return null;
        }

        $key = [];
        $uncovered = [];
        foreach ($primary as $column) {
            if (! array_key_exists($column, $row)) {
                // Collected rather than returned on first miss: the operator
                // reading the ledger needs the WHOLE uncovered set, and one
                // clue per row is the per-row budget this writer works to.
                $uncovered[] = $column;

                continue;
            }

            $key[$column] = $row[$column];
        }

        if ($uncovered !== []) {
            return "{$table}: row cannot cover its primary key (".implode(', ', $primary).')'
                .' — uncovered key columns: '.implode(', ', $uncovered)
                .' — row skipped, not stored under a fabricated key';
        }

        $db->table($table)->updateOrInsert($key, $row);

        return null;
    }

    /**
     * The table's real primary key columns, or null when they cannot be
     * introspected (a non-Illuminate connection, or a table the schema builder
     * will not describe).
     *
     * @return list<string>|null
     */
    private function primaryKeyColumns(ConnectionInterface $db, string $table): ?array
    {
        if (! $db instanceof Connection) {
            return null;
        }

        try {
            $indexes = $db->getSchemaBuilder()->getIndexes($table);
        } catch (QueryException) {
            return null; // cannot introspect — let the insert raise the real error
        }

        foreach ($indexes as $index) {
            // Laravel's index processors return plain arrays shaped
            // name/columns/type/unique/primary (not IndexDefinition objects).
            if ($index['primary'] === true && $index['columns'] !== []) {
                return $index['columns'];
            }
        }

        return null;
    }

    /**
     * The columns the live table actually has, or null when the connection
     * cannot be introspected (a non-Illuminate connection implementation).
     *
     * @return list<string>|null
     */
    private function columnListing(ConnectionInterface $db, string $table): ?array
    {
        if (! $db instanceof Connection) {
            return null;
        }

        try {
            return $db->getSchemaBuilder()->getColumnListing($table);
        } catch (QueryException $e) {
            return null; // missing table — let the insert raise the real error
        }
    }

    /**
     * Backstop for the case the pre-filter could not cover (no schema access):
     * does this driver error MEAN "no such column", as opposed to a real
     * constraint violation on a column the DDL does have?
     */
    private function isUnknownColumn(QueryException $e): bool
    {
        $state = (string) ($e->errorInfo[0] ?? $e->getCode());
        if (in_array($state, self::UNKNOWN_COLUMN_SQLSTATES, true)) {
            return true;
        }

        // SQLite only: HY000 is its code for everything, so the phrase is the
        // only signal there is. Scoped to this exact wording so a NOT NULL /
        // FK / UNIQUE failure — which never says "no column named" — cannot
        // be mistaken for a modelling gap.
        if ($state === 'HY000') {
            $message = $e->getMessage();
            foreach (self::SQLITE_UNKNOWN_COLUMN_PHRASES as $phrase) {
                if (str_contains($message, $phrase)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Does this driver error MEAN "the value does not fit the column it was
     * aimed at", as opposed to a relationship the mirror lacks, a field the DDL
     * does not model, or a genuine whole-batch fault?
     *
     * ## WHY THIS READS THE DRIVER CODE AND NOT `getCode()`
     *
     * MySQL reports 1366/1265/1406/1364 with the SQLSTATE **`HY000`** — the
     * generic "something went wrong" state — and puts the number that actually
     * identifies the fault in `PDOException::$errorInfo[1]`. That matters here
     * more than it usually would, because `HY000` is ALSO the SQLSTATE sqlite
     * returns for every single error it produces: keying this arm off the state
     * would either classify nothing (if HY000 were excluded) or classify
     * everything sqlite ever raises (if it were included).
     *
     * `getCode()` is no help either — `QueryException::__construct()` copies
     * `$previous->getCode()`, which is `0` for a PDO error, not the driver code.
     *
     * So: slot 1 for the numeric MySQL codes, slot 0 only where the STATE is
     * itself specific (Postgres `22001`). No message substring is consulted,
     * which is what keeps this a targeted arm rather than a loose catch — and
     * the honesty of that claim is pinned by
     * `MirrorFactWriterValueNotStorableDegradesTest::test_a_bare_sqlite_constraint_failure_still_raises`,
     * which asserts sqlite's own generic code `19` is NOT classified.
     */
    /**
     * A genuine NOT NULL violation, matched on the DRIVER CODE rather than on the
     * message — because MySQL's real one does not say the words the message arm
     * looks for.
     *
     * The substring arm above catches `NOT NULL constraint failed`, which is what
     * SQLite and MySQL emit when an INSERT names no value for a NOT NULL column.
     * It does NOT catch MySQL's OTHER not-null failure: **1048**
     * ER_BAD_NULL_ERROR, "Column 'x' cannot be null", which contains neither
     * `NOT NULL` nor `not null` as a phrase. That is a real, live gap — a row
     * carrying an explicit NULL for a NOT NULL column re-raised out of `write()`
     * and took the whole page's transaction with it, the same blast radius as
     * the 1366 this file already handles.
     *
     * It belongs in `fkClues`, not in `valueClues`: 1048 IS a not-null fault, and
     * `fkClues` is where the substring arm above already files those.
     *
     * @var list<int>
     */
    private const NOT_NULL_MYSQL_CODES = [1048];

    private function isNotNullViolation(QueryException $e): bool
    {
        $driverCode = $e->errorInfo[1] ?? null;

        // The `is_int` guard is load-bearing for the same reason as below: without
        // it the string "1048" would match, which is loose matching by another name.
        return is_int($driverCode) && in_array($driverCode, self::NOT_NULL_MYSQL_CODES, true);
    }

    private function isValueNotStorable(QueryException $e): bool
    {
        $errorInfo = $e->errorInfo;
        $driverCode = $errorInfo[1] ?? null;

        // MySQL: the driver code is an int. The `is_int` guard is load-bearing,
        // not decoration — `in_array` without it would let the string "1366"
        // match, which is loose matching by another name.
        if (is_int($driverCode) && in_array($driverCode, self::VALUE_NOT_STORABLE_MYSQL_CODES, true)) {
            return true;
        }

        $sqlState = $errorInfo[0] ?? null;

        return is_string($sqlState)
            && in_array($sqlState, self::VALUE_NOT_STORABLE_SQLSTATES, true);
    }
}
