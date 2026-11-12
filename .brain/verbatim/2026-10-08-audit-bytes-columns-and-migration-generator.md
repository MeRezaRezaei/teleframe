You are an L3 child agent, READ-ONLY. Repo: /home/me/Documents/projects/teleframe (branch main, tree DIRTY — other agents are working; NEVER edit, NEVER stage, NEVER commit, NEVER git checkout/stash/revert).

CHILD LEVEL: L3. You owe ONE narrow answer with quoted evidence. You must NOT re-plan, widen scope, fix anything, or spawn further subagents. Do exactly the two questions below and report.

Every command MUST be bounded: prefix with `timeout -k 5 <secs>` (10-40s for reads/greps). Exit 124 is a named failure to report, not a retry.

QUESTION 1 — the bytes blast radius in the generated shape:
`src/Schema/schema/mirror-shape.json` reportedly contains ~2032 columns. Find EVERY column in it whose name is exactly `bytes` (or ends in `_bytes`). For each, report: the table it lives in, its declared SQL type/width as written in the JSON, and the JSON line number. Use string tools, not regex-heavy parsing (you may use python3 for JSON traversal — that is fine, php's preg ban applies to src/Teleframe and src/Core only, and you are not editing PHP at all).
Specifically determine: are there MORE bytes-derived columns beyond the three in tf_documents / tf_photos / tf_sticker_sets, or exactly three?

QUESTION 2 — does the migration generator re-emit these columns?
Inspect `src/Schema/Generator/MigrationGenerator.php` (and any file it delegates column-type mapping to, e.g. under src/Schema/Generator/).
Determine: if someone ran the generator / `php artisan teleframe:regenerate`, would it RE-EMIT a `bytes` column with a fixed 2048 length, thereby re-creating the defect? Quote the exact code that decides the column type for a TL `bytes` field, with file:line. If the generator has NO bytes handling at all (or emits it as unbounded text), say so explicitly and quote the line that proves it.
Also state whether the three shipping migrations in src/Laravel/Migrations/ are GENERATED or HAND-WRITTEN — look for a @generated marker in them and report whether it is present.

RETURN: a compact report with (a) question 1 answer as a table with file:line, (b) question 2 answer with quoted code and file:line, (c) an explicit UNDETERMINED section if anything could not be established. Quote real command output verbatim — never assert a result you did not observe.

I'll investigate both questions with bounded commands.

Four raw hits, not three. Let me get context and check for `_bytes` variants.

Found a 4th hit in a nested `thumbs` table. Let me do authoritative JSON traversal.

4 hits, and the premise's table names need checking. Let me confirm parent tables and column count, then move to the generator.

MigrationGenerator.php has zero `bytes` hits. Let me read the type-mapping code.

Key line found: `'bytes' => 'binary'` (no 2048). Now let me verify what MigrationGenerator actually emits and from which source.

Critical: `MigrationGenerator` is never called. Let me verify the data flow direction and check the shipping migrations.

No `@generated` in any of 57 migrations. Let me confirm the three source lines and the data-flow direction.

Data flow confirmed as migrations → reflection → JSON. Final verification of the regenerate command wiring.

Both questions answered with observed evidence.

## (a) QUESTION 1 — `bytes` columns in `mirror-shape.json`

The premise needs two corrections: there are **FOUR** matching columns (not three), and the three `varchar(2048)` ones live in **child tables**, not the parent tables named in the premise.

Verified total: `TOTAL COLUMNS (top-level tables): 2032` across 261 tables — the ~2032 figure is confirmed.

| # | Table (as keyed in JSON) | Declared type | JSON line | Source migration line |
|---|---|---|---|---|
| 1 | `tf_documents_thumbs` | `varchar(2048)` | 6580 | `2026_09_14_200020_create_tf_documents_tables.php:68` |
| 2 | `tf_photos_sizes` | `varchar(2048)` | 12090 | `2026_09_14_200021_create_tf_photos_tables.php:36` |
| 3 | `tf_sticker_sets_thumbs` | `varchar(2048)` | 16283 | `2026_09_14_200023_create_tf_sticker_sets_tables.php:56` |
| 4 | `tf_store_backup_runs` | `bigint unsigned` | 16366 | `2026_09_24_000100_create_tf_store_backup_runs_table.php:37` |

All four are `nullable: false`, `primary: false`; ordinals 9,9,9,8 respectively. There are **zero** `*_bytes` suffixed columns — an exhaustive grep `grep -nE '"[a-z_]*bytes[a-z_]*"[[:space:]]*:'` returned only those four lines.

Two distinctions that matter for the defect:
- Rows 1–3 are the real `varchar(2048)` **truncation defect**. They live in child tables that FK to `tf_documents` / `tf_photos` / `tf_sticker_sets` respectively (confirmed: `tf_documents_thumbs_account_id_id_foreign → tf_documents`, etc.), so they are the `thumbs`/`sizes` sub-tables of the tables named in the premise — the parent table itself has no `bytes` column.
- Row 4 is a **byte-count integer**, not blob storage: source is `$table->unsignedBigInteger('bytes');` with the migration's own header noting `bytes/chunks/sha256/mode — empty until observed on a queue dispatch`. Not a defect and not bytes-derived blob data. So: **three defect columns, plus one unrelated same-named integer.**

## (b) QUESTION 2 — the generator would NOT re-create the defect

**`MigrationGenerator` has no `bytes` handling at all.** `grep -c "bytes" src/Schema/Generator/MigrationGenerator.php` returns `0`. A direct probe for any bytes column emission returns nothing:

```
NONE — no bytes column emitted anywhere in MigrationGenerator
```

It is not a table-driven emitter at all — it is13 **hardcoded** `ddl*` builder methods returning literal PHP Blueprint strings (`MigrationGenerator.php:38-51` `DOMAIN_BUILDERS`, dispatched in `generate()` at `:56-67`). Column types come from those literal arrays; there is no TL-type→column-type mapping path in it.

The one place in `src/Schema/Generator/` that maps a TL `bytes` field to a Postgres column type is `Naming::dbType()`, and it maps to **unbounded `binary`, never `varchar(2048)`** — `src/Schema/Generator/Naming.php:332`:

```php
    public static function dbType(TlParam $p, bool $precision = false): string
    {
        if ($p->kind() === 'vector' || $p->kind() === 'generic') {
            throw new \InvalidArgumentException('param "'.$p->name.'" is a vector/generic — use tl_data JSONB, not a column');
        }

        return match ($p->baseType()) {
            'int' => 'integer',
            ...
            'string' => 'text',
            'bytes' => 'binary',
```

There is no `2048` anywhere in `MigrationGenerator.php` (grep for `2048` returned only unrelated `text('...')` lines). Additionally `dbType` has **no production callers** — repo-wide grep for `Naming::dbType` outside vendor hits only `tests/Schema/NamingTest.php`. So this mapping cannot re-emit a `varchar(2048)` even indirectly.

**The migrations are HAND-WRITTEN, not generated.** `grep -rl "@generated" src/Laravel/Migrations/` returns **zero files out of 57**, and `grep -c "@generated"` on each of the three in question returns `0` individually. Consistent with `AGENTS.md` ("`src/Laravel/Migrations/` (curated ship dial)") and with `MigrationGenerator`'s own docblock: *"one file per domain table (~13 files)"* — but 57 exist, because the shipping migrations are curated, hand-maintained files.

**Data flow runs migrations → JSON, not the reverse.** `mirror-shape.json` line 2 self-describes:

> `"_generated": "MirrorShape — MEASURED from the shipped DDL, not transcribed. Regenerate with: php bin/generate-mirror-shape.php (boots both engines)."`

and `bin/generate-mirror-shape.php:295-296` records `'source' => 'src/Laravel/Migrations/*.php executed in filename order, then reflected'`, `'column_types_from' => 'mysql information_schema.COLUMNS.COLUMN_TYPE'`. So the JSON is a **downstream measurement** of the hand-written DDL. `teleframe:regenerate` uses `SchemaRegenerator` (`src/Laravel/Console/RegenerateCommand.php:9,26`) and never touches `MigrationGenerator` — the latter is exercised only by tests (`tests/Schema/MigrationGeneratorTest.php`, `tests/Schema/PortSmokeTest.php:14`).

**Conclusion:** the `varchar(2048)` defect is hand-authored in three migration files. Regenerating reads those files and faithfully reproduces the defect; it cannot originate or widen it. Fixing it requires editing the three `$table->string('bytes', 2048)` lines.

## (c) UNDETERMINED

- Whether the intended fix is `text`, `binary`, or a widened `varchar` — no spec or issue in-repo states the target type. I did not search the planning docs (`docs/superpowers/`) for this, as that is design intent, outside a read-only evidence sweep.
- Whether `2048` was ever sufficient for real photo/document thumb byte payloads — requires live data; no test asserts a payload length against this column.
- `bin/generate-mirror-shape.php` line 15 mentions "2043 columns" while I measured 2032. I did not determine whether that comment is stale, counts a different scope (e.g. including views/temp tables), or refers to a pre-`@generated` state. Flagging as an unexplained discrepancy, not a finding.
