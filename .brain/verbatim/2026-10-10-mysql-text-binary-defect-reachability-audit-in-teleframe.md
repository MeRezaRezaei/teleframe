You are a READ-ONLY investigator in the Laravel PHP package at /home/me/Documents/projects/teleframe. ABSOLUTE RULES: never edit/create/stage/commit/revert/stash/checkout any file in that repo. Read + static reasoning only. You may write throwaway probe scripts to /tmp ONLY. NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER write to a DB, NEVER open a network connection. Do NOT composer install, do NOT run the full phpunit suite. Bound EVERY command with `timeout -k 5 <secs> <cmd>` using 10-40s.

TASK: Establish REACHABILITY of a raw-binary-into-TEXT-column defect on MySQL, and determine whether MySQL is a supported/tested configuration. Return exact quoted evidence.

DEFECT (P4): In `/home/me/Documents/projects/teleframe/src/Teleframe/Store/StoreService.php` at lines ~451 and ~988, raw binary `file_reference` is written into a utf8mb4 TEXT column, which MySQL rejects with error 1364/1366 (invalid utf8mb4).

Answer these with quoted `file:line` evidence:

1. QUOTE THE EXACT CODE at lines ~440-460 and ~975-1000 of StoreService.php. Show exactly what value is written, to which column/table, and whether any cast/normalise path runs first.

2. WHAT IS THE EXACT COLUMN? Grep `src/Laravel/Migrations/**` for `file_reference`. Quote the migration(s) that create it: the column type (TEXT? MEDIUMTEXT? BLOB?), the charset/collation (utf8mb4?), and the table name. Also check whether it is later altered by a migration. Quote every migration touching `file_reference`.

3. IS THERE A NORMALISE/CAST PATH FIRST? Trace what produces the value written at StoreService.php:451 and :988. Does something hex-encode or otherwise make it safe before the write? Follow the variable back to its origin. IMPORTANT LEAD: look at `src/Schema/Mirror/MirrorFactDecomposer.php` — its `encodeBytes()` method and its comments mention that bytes columns ship as TEXT and that "raw binary in a TEXT column is rejected outright by MySQL in strict mode". Determine whether StoreService.php has the equivalent protection or whether the decomposer's hex-encoding is NOT applied on the StoreService path. Quote both sides and state whether the two paths differ.

4. WHICH DATABASE IS THE DEFAULT? The package reportedly treats Postgres as the "truth track". Grep for `TELEFRAME_PG`, `TELEFRAME_MYSQL`, `postgres`, `mysql`, `pgsql`, `sqlite` in: `src/Laravel/`, `config/`, `phpunit.xml.dist`, `composer.json`, `.github/workflows/`. Quote what you find. State clearly which DB the package defaults to.

5. IS MYSQL A SHIPPED, SUPPORTED, TESTED CONFIGURATION? This is the crux for reachability.
   - Quote the FULL contents of `.github/workflows/db-tracks.yml` (read the whole file) — is there a MySQL matrix? Which PHP versions, which MySQL version?
   - Also read `.github/workflows/verify-php.yml` fully and quote its matrix + any MySQL/Postgres services.
   - Grep for the `tests/MySql` suite: list the test files, and read one or two to see what they actually assert and how they are gated (env var `TELEFRAME_MYSQL=1`? a skip()?).
   - Grep for `TELEFRAME_MYSQL` everywhere and quote every hit with its guarding logic.
   - Is MySQL opt-in (skipped by default) or part of the standard CI matrix? Be precise.
   - Also check `bin/prove-mysql-curated-dial.php` — what is it, is it wired into CI?

6. WHAT WOULD ACTUALLY TRIGGER IT? Name the exact shipped entry point that writes `file_reference`, the config required (which env vars / which DB connection must be selected), and the concrete user action. If MySQL must be explicitly selected, say so and name the selection mechanism exactly.

Return a structured report:
- VERDICT: REACHABLE / UNREACHABLE / REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG
- The quoted defect sites (both lines)
- The migration(s) defining `file_reference` with type/charset/collation (quoted)
- Whether a normalise/cast path runs first (quoted proof, or "none found")
- CI MATRIX QUOTE for db-tracks.yml and verify-php.yml (full relevant steps)
- How MySQL is selected/gated (quoted env var + skip logic)
- SHIPPED ENTRY POINT (file:line) + config + concrete user action
- GUARD found (quoted) or "none found"
- GENERATED OR HAND-WRITTEN: is StoreService.php hand-written source (check for @generated marker)? Is the migration generated (check `src/Laravel/Migrations/**` for @generated and the `bin/regenerate` producer)?
- Every claim must be quoted. If you cannot establish something, say "could not establish" and name the unproven hop.

I'll start by reading the defect sites and mapping the repo structure.

Both defect sites confirmed. Now let me get exact line numbers and fan out on the other questions.

A dedicated migration `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php` mentions strict mode — that's central. Reading it plus the column definition.

`tf_store_media.file_reference` is `text()` — created 2026-09-20. Now: does the widen migration touch it, and does the Store path hex-encode?

The widen migration only touches `bytes` columns — not `tf_store_media.file_reference`. Now the cast path: `upsertMedia` and the origin of the value.

`EloquentStoreIndex::upsertMedia` writes `$row` verbatim — no encoding. Now tracing the value's origin and the CI/DB configuration in parallel.

MySQL is a first-class CI lane with a real service container. Let me read the actual job definitions and the gating logic.

Now the critical trace: is `$document['file_reference']` raw binary on the StoreService path? Let me check the decoder and the default DB config.

Key finding: `TLDecoder` handles `bytes` and `string` **identically**. Let me verify what that returns, and find the DB default.

`unpackString` returns raw `substr` — raw binary, no hex. Now the CI matrix and remaining config questions.

Now let me confirm the mysql-tests run step, the entry point, and whether StoreService is generated.

Let me confirm the shipped entry point (the `TstoreCommand` → `archiveMessageMedia` path) and check for any hex/normalize on the Store path.

No `bin2hex` on the file_reference path (the hits are crypto salt). Let me confirm entry points and the documented support stance.

I have everything needed. Here is the report.

---

# VERDICT: **REACHABLE**

Raw binary `file_reference` reaches a utf8mb4 TEXT column on the StoreService path with **no encode**. MySQL is a **shipped, CI-tested** configuration (a real `mysql:8.4` service in a required-blocking job), so the defect is reachable under a supported config. MySQL is *not* the Laravel default connection (that is host-app `DB_CONNECTION`), but the package explicitly ships and tests MySQL as a first-class track.

---

## 1. THE TWO DEFECT SITES (quoted)

**Site A — `src/Teleframe/Store/StoreService.php:451`** (in `indexDataChannel()`):

```php
            $this->index->upsertMedia($this->accountId, $dataBucket, $msgId, [
                'media_type' => MediaType::Document->value,
                'doc_id' => (int) ($document['id'] ?? 0),
                'access_hash' => (int) ($document['access_hash'] ?? 0),
                'file_reference' => (string) ($document['file_reference'] ?? ''),
                'size' => (int) ($document['size'] ?? 0),
```

**Site B — `src/Teleframe/Store/StoreService.php:988`** (in `archiveMessageMedia()`):

```php
        $this->index->upsertMedia($this->accountId, $bucket, $msgId, [
            'media_type' => MediaType::Document->value,
            'doc_id' => (int) ($document['id'] ?? 0),
            'access_hash' => (int) ($document['access_hash'] ?? 0),
            'file_reference' => (string) ($document['file_reference'] ?? ''),
```

The only transform is `(string)` — a no-op cast on a PHP string. **No hex, no base64, no normalisation.**

The write target — `src/Teleframe/Store/Index/EloquentStoreIndex.php:113-118` — is verbatim, no filtering:

```php
    public function upsertMedia(int $accountId, string $bucket, int $msgId, array $row): void
    {
        DB::table('tf_store_media')->updateOrInsert(
            ['account_id' => $accountId, 'bucket' => $bucket, 'msg_id' => $msgId],
            $row,
        );
    }
```

## 2. THE COLUMN

`src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php:51-64`, table `tf_store_media`:

```php
        Schema::create('tf_store_media', function (Blueprint $table) {
            $table->unsignedBigInteger('account_id');
            $table->string('bucket', 255);
            $table->bigInteger('msg_id');
            $table->string('media_type', 32);
            $table->bigInteger('doc_id');
            $table->bigInteger('access_hash');
            $table->text('file_reference');
```

**Type is `TEXT`**, no explicit charset/collation (so it inherits the connection/table default — utf8mb4 on a Laravel MySQL connection, as the test harness sets `'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'` in `tests/MySql/MySqlTestCase.php`).

**Is it later altered? NO.** The only migration that alters anything named `file_reference`-adjacent is `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`, and its `COLUMNS` constant is:

```php
    private const COLUMNS = [
        ['table' => 'tf_documents_thumbs', 'column' => 'bytes'],
        ['table' => 'tf_photos_sizes', 'column' => 'bytes'],
        ['table' => 'tf_sticker_sets_thumbs', 'column' => 'bytes'],
    ];
```

`tf_store_media.file_reference` is **not** in it. It remains plain `TEXT`. (Other `file_reference` columns: `2026_09_14_200020_create_tf_documents_tables.php:19` `$table->text('file_reference');`, `2026_09_14_200021_create_tf_photos_tables.php:19` same, `2026_09_14_200041_create_tf_bots_tables.php:335,345` `$table->text('file_reference')->default(DB::raw("('')"));`.)

## 3. NORMALISE/CAST PATH: **NONE FOUND ON THE STORE PATH** — the two paths DIFFER

**The Mirror path DOES protect.** `src/Schema/Mirror/MirrorFactDecomposer.php:631`:

```php
            return $column->hex ? $this->encodeBytes($value) : $value;
```

`:715-717`:

```php
    private function encodeBytes(string $bytes): string
    {
        return bin2hex($bytes);
    }
```

Its docblock (`MirrorFactDecomposer.php:626-630`) states the exact hazard:

```php
            // place that knows it. See encodeBytes() for why the mirror stores
            // it as hex; the short form is that a bytes column ships as TEXT
            // and raw binary in a TEXT column is rejected outright by MySQL in
            // strict mode, which aborts the whole ingest transaction — one
            // photo on a page rolls back every row on it.
```

and `:646-652`:

```php
     * A TL `bytes` field arrives from the decoder as a RAW BINARY PHP string,
     * but every bytes column in the shipped DDL is declared TEXT — e.g.
     * `tf_chats_photo.stripped_thumb` at
     * `src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`:
     * `$table->text('stripped_thumb')`. MySQL in strict mode refuses binary in
     * a TEXT column (SQLSTATE 1366, "Incorrect string value"), and because the
```

**The Store path does NOT.** Verified two ways:

- **Decoder produces raw binary.** `src/Core/MTProto/TL/TLDecoder.php:82` — `bytes` and `string` take the *same* branch: `$type === 'bytes' || $type === 'string' ? TLSerializer::unpackString(...)`, and `TLSerializer::unpackString():61-65` returns a bare `substr($data, $offset, $len)` — raw binary, no hex.
- **No encoder anywhere in the Store module.** `grep bin2hex|hex2bin|base64_encode src/Teleframe/Store/` returns only crypto-salt hits (`StoreService.php:95,1343`, `ManifestMac.php:72`) — none on `file_reference`.

**Conclusion: the two paths differ.** The mirror hex-encodes at ingest; StoreService passes the decoder's raw bytes straight through. The decomposer's protection is **not** applied on the StoreService path.

## 4. DEFAULT DATABASE: host-app default (not Postgres-pinned)

`src/Laravel/config/teleframe.php:352`:

```php
        'connection' => 'default',
```

The package resolves the **host app's** default Laravel connection. There is **no** `TELEFRAME_PG`/`TELEFRAME_MYSQL`/`DB_CONNECTION` default anywhere in `src/Laravel/config/` (grep returned no such env keys). Postgres is the *documented* truth track (`llms.txt:7` "into Postgres", `llms.txt:25` "Tenant-scoped ingest truth mirror (Postgres, events out)"), but not an enforced default. `.git`-tracked config confirms no driver pinning.

## 5. MYSQL IS SHIPPED, SUPPORTED, AND CI-TESTED

**`.github/workflows/db-tracks.yml`** — a dedicated, non-opt-in job `mysql-tests:` (line 487) alongside `pg-tests:` (line 153):

```yaml
  mysql-tests:
    ...
    container: php:8.4-cli
    services:
      mysql:
        image: mysql:8.4
        env:
          MYSQL_ALLOW_EMPTY_PASSWORD: "yes"
          MYSQL_ROOT_HOST: "%"
          MYSQL_DATABASE: teleframe_mysql_track
    env:
      TELEFRAME_MYSQL: "1"
      TELEFRAME_MYSQL_HOST: mysql
      TELEFRAME_MYSQL_PORT: "3306"
      TELEFRAME_MYSQL_DATABASE: teleframe_mysql_track
      TELEFRAME_MYSQL_USER: root
      TELEFRAME_MYSQL_PASSWORD: ""
```

Run step (line ~729):

```yaml
      - name: PHPUnit — the MySQL track
        run: vendor/bin/phpunit tests/MySql
```

Triggers (`on:`): `push:`, `pull_request:`, `workflow_dispatch:`. **Not** a nightly-only or manual-only lane. The file states the intent: *"So the entire FK story this package tells was, until now, a SQLite story. Deleting either job below returns that project to a state where it is again."*

**`.github/workflows/verify-php.yml`** — PHP 8.3/8.4 matrix (line 107 `matrix:`, line 159 `image: php:${{ matrix.php }}-cli`) plus an 8-shard `verify-shards` matrix (line 361). It has **no** mysql/postgres services — those live only in `db-tracks.yml`. `llms.txt:63-64`: *"CI runs on GitHub Actions on PHP 8.3 and 8.4, with `postgres:17` and `mysql:8.4` service containers for the database tracks."*

**Gating — opt-in locally, forced ON in CI.** `tests/Concerns/RunsMysqlMigrations.php:147-164`:

```php
    protected static function mysqlTrackEnabled(): bool
    {
        if ((string) (getenv('TELEFRAME_MYSQL_SKIP') ?: '0') === '1') {
            return false;
        }

        if ((string) (getenv('TELEFRAME_MYSQL') ?: '') === '1') {
            return true;
        }
        ...
```

and `tests/MySql/MySqlTestCase.php` `setUp()`:

```php
        if (! static::mysqlTrackEnabled()) {
            self::markTestSkipped(
                'MySQL track: set TELEFRAME_MYSQL=1 (with TELEFRAME_MYSQL_* connection env) '
                .'or expose a MySQL 8.4 server answering on the configured host to run it',
            );
        }
```

**Precise answer:** `tests/MySql` is **default-skipped** on a developer machine and **runs on every push/PR** in CI. MySQL is a standard, blocking, shipped part of the matrix.

**`bin/prove-mysql-curated-dial.php`** — a manual proof script (`Usage: php bin/prove-mysql-curated-dial.php`, lines 12-17, env `TELEFRAME_MYSQL_*`). It is listed in `composer.json:122` (archive exclusion list) but **grep of `.github/` returns no hits — it is NOT wired into any CI workflow.**

**Coverage gap:** `grep -rln "tf_store_media|StoreService" tests/MySql/` → **NONE**. No MySQL test exercises this write path. `TfBytesColumnsAreUnboundedOnMysqlTest.php` covers only the three mirror `bytes` columns.

## 6. WHAT TRIGGERS IT

Two shipped entry points, both writing via `EloquentStoreIndex::upsertMedia` → `tf_store_media.file_reference`:

1. **CLI:** `php artisan teleframe:tstore index <data-bucket>` → `TstoreCommand.php:330` `$count = $this->storeService()->indexDataChannel($bucket);` → `StoreService.php:451`. Requires a declared data channel whose rows carry a `document` with a non-empty `file_reference`.
2. **Bus/ingest path:** `StoreService::archiveMessageMedia($update)` at `StoreService.php:988`, fed by a raw bus update (`$update['message']['media']['document']`). This is the live message-ingest path.

**Config required:** the host app's **default** Laravel connection must be MySQL (`DB_CONNECTION=mysql`), because `config/teleframe.php:352` pins `'connection' => 'default'`. There is no package env var that selects MySQL — selection is entirely via the host app's standard Laravel DB config. Value is reachable whenever a real Telegram `document.file_reference` (raw binary from the decoder) reaches either entry point.

**Note on the standalone test:** `tests/Store/StoreServiceTest.php:266` writes `'file_reference' => base64_encode('ref-bytes')` — an *ASCII* value, which is why the default (SQLite/in-memory) track never trips the defect. The real binary path is untested there.

## 7. GUARD: **none found** on the Store path

- No `bin2hex`/base64/normalisation before the write (grep, §3).
- `UpdateStoredTstoreListener.php:94` writes `'file_reference' => ''` — that is the *presence-row* seed which `archiveMessageMedia` later overwrites with the exact value; it is not a sanitiser.
- The mirror's `encodeBytes()` guard is confined to `MirrorFactDecomposer` and is not reused here.
- No MySQL test covers `tf_store_media`.

## 8. GENERATED vs HAND-WRITTEN

- **`StoreService.php` — hand-written.** `grep -c @generated src/Teleframe/Store/StoreService.php` → **0**. It is the TStore orchestrator (docblock: *"plan W6, verbatim S2-S11"*), fully hand-authored.
- **Migrations — hand-written curated dial**, not generated. `2026_09_20_000100_create_tf_store_tables.php` has no `@generated` marker. Notably, `src/Schema/Generator/MigrationGenerator.php:258,277` emits `$table->binary('file_reference')->nullable();` for generated tables — i.e. the *generator* correctly uses `binary`, while the hand-curated `tf_store_media` migration chose `text`. The divergence is why the defect exists on the Store path and not on the generated mirror path.

## UNPROVEN HOPS

- I could **not** execute the write (read-only mandate: no migrations, no artisan, no DB). The 1364/1366 outcome is established by static composition (raw binary from `unpackString` → `(string)` no-op → `updateOrInsert` → utf8mb4 `TEXT`) plus the package's own measured claim in `MirrorFactDecomposer.php:651-652` that MySQL strict rejects binary in a TEXT column with SQLSTATE 1366. The unproven hop is the live end-to-end run.
- The exact MySQL `sql_mode` of any given host installation is not established — the defect fires under `STRICT_TRANS_TABLES` (the MySQL 8.4 default, and what `MySqlTestCase.php` configures via `'strict' => true`); a deliberately lenient host would silently truncate instead of erroring.
