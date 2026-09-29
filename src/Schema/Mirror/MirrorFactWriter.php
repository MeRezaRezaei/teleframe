<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Schema\Mirror;

use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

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
 * ## Why the rethrow stays.
 *
 * Everything else still rethrows, and the distinction is not cosmetic. A
 * FK violation, a NOT NULL violation, a type violation, or an UNIQUE
 * violation means the DDL HAS the column and the VALUE we produced is wrong
 * — a real bug in the decomposition or the ingest path. Swallowing it would
 * retire the exact signal the owner's loop runs on, and would let the mirror
 * silently diverge from Telegram. The narrow unknown-column arm does not
 * weaken that: it fires only on the driver codes that MEAN "no such column",
 * and it is a backstop for the (non-Illaravel) connection case, not the
 * primary path.
 *
 * Provenance: src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php
 * (the shipped DDL that lacks the column), src/Schema/schema/sources/api.tl
 * (`starGiftUnique#85f0a9cd … availability_issued:int`).
 */
final class MirrorFactWriter
{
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
     * Insert a list of decomposed rows into the database.
     *
     * @param  list<array{table: string, row: array<string, int|string|null>}>  $rows
     * @return array{
     *     inserted: int,
     *     fkClues: list<string>,
     *     unmappedClues: list<string>,
     * }
     */
    public function write(ConnectionInterface $db, array $rows): array
    {
        $inserted = 0;
        $fkClues = [];
        $unmappedClues = [];
        /** @var array<string, list<string>> table => column listing, one query per table */
        $columns = [];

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
                $db->table($table)->insert($row);
                $inserted++;
            } catch (QueryException $e) {
                $message = $e->getMessage();
                if (str_contains($message, 'FOREIGN KEY') || str_contains($message, 'foreign key')) {
                    $fkClues[] = "{$table}: FK constraint failed — {$message}";
                } elseif (str_contains($message, 'NOT NULL') || str_contains($message, 'not null')) {
                    $fkClues[] = "{$table}: NOT NULL constraint failed (missing required fact data) — {$message}";
                } elseif ($this->isUnknownColumn($e)) {
                    $unmappedClues[] = "{$table}: row names a column the shipped DDL does not have — row skipped — {$message}";
                } else {
                    throw $e;
                }
            }
        }

        return ['inserted' => $inserted, 'fkClues' => $fkClues, 'unmappedClues' => $unmappedClues];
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
}
