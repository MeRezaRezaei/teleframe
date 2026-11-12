CHILD LEVEL: L3. You owe ONE narrow thing: report the exact schema of 3 tables. You MUST NOT write, edit, create or delete ANY file. Read-only reporting task. Do not re-plan, do not widen scope, do not nest further children.

Repo: /home/me/Documents/projects/teleframe

Read these exact ranges and report the schema of each table:

(A) table `tf_store_buckets` — src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php, the Schema::create block starting at line 23 (read lines 1-70 of that file for context).
(B) table `tf_accounts` — src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php, Schema::create at line 24 (read the whole file, it is short).
(C) table `tf_backfill_cursors` — src/Laravel/Migrations/2026_09_25_000300_create_tf_backfill_cursors_table.php, Schema::create at line 36 (read the whole file).

For EACH of the three tables report EXACTLY, verbatim from the source:
1. Every column in declaration order: `$table->TYPE('column_name')->nullable()/->default(X)/->primary()/->index()/->useCurrent();` — copy the actual source line, do not paraphrase or normalise. Note the Blueprint method used (string(), bigInteger(), text(), timestamp(), etc.) since it determines the cast.
2. Whether `$table->primary([...])` or `->primary()` appears INSIDE the closure, and the exact array contents if so. If NO primary is declared at all, say "NO PRIMARY DECLARED" explicitly — this is a critical fact.
3. Any `$table->foreign(...)->references(...)` lines verbatim.
4. Any index() / unique() calls verbatim.
5. The exact class docblock/comment the migration carries above that block (if any), verbatim.

Also answer these 3 questions with evidence:
6. Does `tf_accounts` contain a column literally named `id`? Does `tf_backfill_cursors`? Does `tf_store_buckets`? Answer YES/NO per table with the line number as evidence. (This matters because TfMirrorModel defaults $primaryKey to 'id' and a wrong default breaks the model.)
7. For `tf_store_buckets`, is `bucket` a string column? Give its exact declaration line and the exact `$table->primary([...])` array if present.
8. Report any `dropColumn`, `softDeletes`, or `timestamps()` calls in these blocks.

CONSTRAINTS:
- Do NOT use preg_* — irrelevant, you are only reading.
- Every shell command must carry a real timeout: `timeout -k 5 <secs> <cmd>`. Use `timeout 30 cat` style, or the read tool.
- Prefer the read tool for reading files.

RETURN FORMAT: a plain text report, one section per table with the 8 items above answered, every claim carrying file:line evidence. No preamble, no summary, no offers of further help. Your ONLY output is the schema report.

# (A) `tf_store_buckets`
File: `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`, closure at lines 23-32.

**1. Columns in declaration order (verbatim):**
```
24:             $table->unsignedBigInteger('account_id');
25:             $table->string('bucket', 255);
26:             $table->string('kind', 16); // store|data|backup
27:             $table->bigInteger('channel_id');
28:             $table->bigInteger('access_hash');
29:             $table->integer('created_at_unix');
```
Blueprint methods: `unsignedBigInteger` (account_id), `string` length 255 (bucket), `string` length 16 (kind), `bigInteger` (channel_id), `bigInteger` (access_hash), `integer` (created_at_unix). No `->nullable()`, no `->default()`, no `->useCurrent()` anywhere in this block. No `->primary()` per column.

**2. Primary:** YES, inside the closure — line 31:
```
            $table->primary(['account_id', 'bucket']);
```

**3. Foreign keys:** NONE inside the `tf_store_buckets` closure. (The same migration declares FKs on the other two tables, lines 46-49 and 66-69, both targeting `tf_store_buckets`:
```
46:             $table->foreign(['account_id', 'bucket'])
47:                 ->references(['account_id', 'bucket'])
48:                 ->on('tf_store_buckets')
49:                 ->onDelete('cascade');
```
)

**4. index() / unique():** NONE in this block.

**5. Class docblock above the block (verbatim, lines 9-18):**
```
/**
 * TStore truth tables (verbatim S5/S3, plan W3): the local projection of
 * what Teleframe knows about its managed buckets, objects, and indexed
 * media. tf_store_buckets is the local truth for channel identity
 * (channel_id/access_hash per managed prefix — store/data/backup);
 * tf_store_objects is the object index (name, sealed/raw, chunk plan,
 * metadata); tf_store_media is the S3 media hash index (Telegram-native
 * doc identity + our chunk sha256, content sha256 lazy). No timestamps —
 * state projection, same convention as the mirror tables.
 */
```

**6. Column literally named `id`:** NO. Lines 24-29 declare `account_id`, `bucket`, `kind`, `channel_id`, `access_hash`, `created_at_unix`. No `id`.

**7. `bucket` is a string column:** YES — line 25, `$table->string('bucket', 255);`. Primary array (line 31): `['account_id', 'bucket']`.

**8. dropColumn / softDeletes / timestamps():** NONE in this closure (docblock line 16 explicitly states "No timestamps"). `down()` uses `Schema::dropIfExists(...)` only, lines 75-77.

# (B) `tf_accounts`
File: `src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php`, closure at lines 24-35.

**1. Columns in declaration order (verbatim):**
```
25:             $table->unsignedBigInteger('id')->primary();
26:             $table->string('label');
27:             $table->unsignedInteger('dc_id');
28:             $table->unsignedInteger('port')->nullable();
29:             $table->string('kind', 16)->default('account');
30:             $table->string('session_ref');
31:             $table->boolean('enabled')->default(true);
32:             $table->timestamps();
```
Blueprint methods: `unsignedBigInteger` (id), `string` (label, default length 255), `unsignedInteger` (dc_id), `unsignedInteger` nullable (port), `string` 16 default `'account'` (kind), `string` (session_ref), `boolean` default `true` (enabled), `timestamps()`. Line 34: `$table->index('enabled');`

**2. Primary:** YES, declared per-column via `->primary()` INSIDE the closure — line 25 (`$table->unsignedBigInteger('id')->primary();`). No `$table->primary([...])` array form.

**3. Foreign keys:** NONE (lines 24-35).

**4. index() / unique():** line 34 verbatim:
```
            $table->index('enabled');
```
No `unique()`.

**5. Class docblock (verbatim, lines 9-19):**
```
/**
 * DB-backed runtime account registry (Cycle-4 RFC, Option A): the live
 * "which account/bot does the daemon drive" answer. One row per Telegram
 * account_id — NOT auto-increment, ids come from Telegram. The legacy
 * config('teleframe.daemon.accounts') stays the bootstrap seed; this table
 * becomes the registry the daemon re-reads on a reload signal
 * (StreamSchema::RELOAD_CHANNEL, kind 'accounts').
 *
 * session_ref is deliberately OPAQUE — a reference into the vault/host
 * session resolver, NEVER a session string.
 */
```

**6. Column literally named `id`:** YES — line 25, `$table->unsignedBigInteger('id')->primary();`

**7. n/a for this table** (question 7 was scoped to `tf_store_buckets`; answered above).

**8. dropColumn / softDeletes / timestamps():** `timestamps()` YES, line 32. No `dropColumn`, no `softDeletes`. `down()` is `Schema::dropIfExists('tf_accounts');` line 40.

# (C) `tf_backfill_cursors`
File: `src/Laravel/Migrations/2026_09_25_000300_create_tf_backfill_cursors_table.php`, closure at lines 36-48.

**1. Columns in declaration order (verbatim):**
```
37:             $table->id();
38:             $table->unsignedBigInteger('account_id')->index();
39:             $table->string('peer_key', 255);
40:             $table->unsignedBigInteger('offset_id')->default(0);
41:             $table->unsignedInteger('attempts')->default(0);
42:             $table->string('status', 16)->default('active'); // active|complete|dead
43:             $table->string('reason', 255)->nullable();
44:             $table->bigInteger('last_offset_at_unix')->nullable();
45:             $table->timestamps();
```
Blueprint methods: `id()` (auto-increment bigint `id`, also primary), `unsignedBigInteger` + `->index()` (account_id), `string` 255 (peer_key), `unsignedBigInteger` default 0 (offset_id), `unsignedInteger` default 0 (attempts), `string` 16 default `'active'` (status), `string` 255 nullable (reason), `bigInteger` nullable (last_offset_at_unix), `timestamps()`.

**2. Primary:** YES, inside the closure — via the `$table->id();` macro on line 37, which emits a primary key named `id`. There is NO explicit `$table->primary([...])` array form and no per-column `->primary()` modifier in this closure. Line 47 is a UNIQUE constraint, not a primary:
```
            $table->unique(['account_id', 'peer_key']);
```

**3. Foreign keys:** NONE (lines 36-48). Docblock lines 22-23 state this intentionally: "No FK — a cursor is a ledger fact about an account, not a bucket child".

**4. index() / unique():**
```
38:             $table->unsignedBigInteger('account_id')->index();
47:             $table->unique(['account_id', 'peer_key']);
```

**5. Class docblock (verbatim, lines 9-31):**
```
/**
 * tf_backfill_cursors (Cycle 17, verbatim 2026-09-16 "i need the full acount
 * hsitory in my database to let me work with it"): the durable per-peer
 * backfill progress ledger that makes the crawl able to REACH message id 1.
 *
 * One row per {account_id, peer_key} recording how far that dialog's history
 * crawl has walked (offset_id), how many runs it has failed (attempts), and
 * where it ended (status active|complete|dead, with the dead-letter reason).
 *
 * Peer keys are dialog KEYS, not chat ids: a key that no longer resolves into
 * an inputPeer must keep its progress rather than silently restarting at 0.
 * A REAL autoincrement id + timestamps, unlike the composite-key
 * state-projection store tables, so a peer's history is auditable and the row
 * can carry a heartbeat. No FK — a cursor is a ledger fact about an account,
 * not a bucket child, and it deliberately outlives dialog reclassification.
 *
 * offset_id is an UNSIGNED BIG integer on purpose: Telegram message ids are
 * 32-bit and only grow, so an unsigned 64-bit column never wraps in a
 * long-lived deployment.
 *
 * Provenance: docs/verbatim-goals.md Cycle 17.
 * Migration 2026_09_25_000300.
 */
```

**6. Column literally named `id`:** YES — line 37, `$table->id();` (implicit `id` BIGINT autoincrement primary). No bare `id` declaration string, but the Blueprint macro produces exactly the `id` column.

**7. n/a for this table.**

**8. dropColumn / softDeletes / timestamps():** `timestamps()` YES, line 45. No `dropColumn`, no `softDeletes`. `down()` is `Schema::dropIfExists('tf_backfill_cursors');` line 53.

# Item 6 summary (id presence)
- `tf_accounts`: YES — `2026_09_22_000100_create_tf_accounts_table.php:25`
- `tf_backfill_cursors`: YES — `2026_09_25_000300_create_tf_backfill_cursors_table.php:37` (via `$table->id()`)
- `tf_store_buckets`: NO — block is `2026_09_20_000100_create_tf_store_tables.php:24-31`; primary is the composite `['account_id', 'bucket']` at line 31, so a model defaulting `$primaryKey = 'id'` is wrong for this table and must override it (and cannot use `save()`/`find()` without a composite key).
