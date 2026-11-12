You are an L2 agent (child level L2 of an L0 orchestrator). You own ONE goal end to end: make every Telegram `bytes` column unbounded so no row can be silently skipped for size. You must NOT widen into any other concern — a second agent owns Unicode normalisation in src/Teleframe/Message/, and another owns the footprint measurement. Touching either is level drift.

FIRST ACTION, before anything else: append a row to `docs/agent-registry.md` tail with these fields — id `bytes-unbounded`, level `L2`, rung `execution`, parent `L0-orchestrator`, artifact `src/Laravel/Migrations/*_widen_bytes_columns_to_text.php`, start time. Then proceed.

REPO: /home/me/Documents/projects/teleframe, branch main. THE TREE IS DIRTY AND OTHER AGENTS ARE WORKING IN IT. Never run `git add -A`, never commit, never revert, never `git checkout`/`stash`. Stage nothing. Only create/modify YOUR OWN files.

THE DEFECT (verified, with evidence):
Telegram's TL `bytes` type is stored as lowercase hex produced by `bin2hex()` at `src/Schema/Mirror/MirrorFactDecomposer.php:717`. The curated dial declares the column as `string('bytes', 2048)` in exactly three places:
- `src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php:68`
- `src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php:36`
- `src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php:56`
all as `$table->string('bytes', 2048)->default(DB::raw("('')"));`

Because the stored value is hex-ASCII (2 chars per raw byte), 2048 characters is a HARD CEILING OF 1024 RAW BYTES. Telegram `bytes` fields are arbitrary-length — `document.file_reference` and `document.waveform` exceed this in practice. On overflow MySQL raises 1406 (data too long) or 1265 (warning truncated). BOTH codes are in `VALUE_NOT_STORABLE_MYSQL_CODES` at `src/Schema/Mirror/MirrorFactWriter.php:349`, which means the row is **silently skipped as a per-row degradation** — not raised, not logged as a crash. Data loss with no error.

CONTRIBUTING FACTORS you must confirm or refute before fixing:
1. `src/Schema/Mirror/MirrorFieldDecomposer::hexLengthForBytes()` returns 0 unconditionally and is NEVER CALLED. Verify this and decide whether it should now be wired up or removed (say which, with reason).
2. The audit tool's own canonical expectation for `bytes` is `family: text, width: null` (unbounded) at `bin/audit-fidelity.php:710-716`. So the curated dial CONTRADICTS the audit's expectation. Reconcile this, don't paper over it.
3. There is NO docblock anywhere justifying the 2048. Confirm and note it.
4. Check whether any of the 2032 columns in `src/Schema/schema/mirror-shape.json` are `bytes`-derived beyond these 3, and whether `src/Schema/Generator/MigrationGenerator.php` emits any `bytes` column that would regenerate the 2048 (I believe it does not — verify).
5. Check whether any index or FK includes a `bytes` column (it must not — MySQL-1170 forbids TEXT in an index key without a prefix).

YOUR DELIVERABLES:
(a) A new migration under `src/Laravel/Migrations/` named with a date AFTER `2026_10_08_000100` (the newest shipped migration) that widens those columns to unbounded TEXT. Follow the EXACT house style of the sibling migrations: they carry very long docblocks explaining WHY, quoting measured MySQL output. Match that. The `down()` must be a genuine reversal, not a guess.
(b) A test proving the overflow path cannot fire for legal Telegram payloads — i.e. a value longer than 1024 raw bytes now persists intact. Put it in `tests/` under a name no other agent will collide with. If a MySQL test is required to prove it (and it is — SQLite cannot raise 1406/1265, per `src/Laravel/Migrations/2026_10_04_000890_add_tf_stars_subscriptions_family_foreign_keys.php:113-148`), write it under `tests/MySql/` following `tests/MySql/MySqlTestCase.php` conventions, and REPORT it as needing a MySQL lane rather than pretending a sqlite-green run proves it.
(c) Decide and state whether `VALUE_NOT_STORABLE_MYSQL_CODES` should still treat 1406/1265 as "skip the row". My read is NO — a length overflow is a real data-loss event and should be surfaced, not absorbed. If you agree, implement it; if you disagree, say why with evidence. This is a real judgement call and yours to make.
(d) An entry in `docs/decisions.md` recording the decision, the alternatives, the why, and what would falsify it. Append only — never rewrite existing decisions.

HARD CONSTRAINTS (violating any is a failure):
- ZERO regex. `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*` — phpstan `disallowedFunctionCalls` enforces it.
- Generated artifacts are NEVER hand-edited: `src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*`, `src/Schema/schema/*.json`, `docs/schema/fidelity-audit.md`. Regenerate only via `php artisan teleframe:schema-update` / `teleframe:regenerate` / `bin/audit-fidelity.php`. The fidelity audit file is currently STALE against the dirty tree — do not regenerate it casually and do not trust its committed numbers.
- NEVER retype `tf_stars_transactions_extended_media.id` or `tf_stars_transactions_stargift.id` to int/bigint. That is a PROVEN FALSE POSITIVE in the audit tool: those are the parent key leg from `factKey()`, i.e. `starsTransaction#13659eb0 … id:string`, an opaque Telegram handle. Real MySQL 8.4.11 gives `3780 Referencing column 'id' and referenced column 'id' … are incompatible`, and where it would pass it would TRUNCATE the opaque id. Blast radius: 21 sibling tables. Leave them alone.
- Session strings are credentials — never commit `.env`, tests never need real credentials.
- MySQL is the integrity gate engine. A sqlite-green suite does NOT prove a type-width or index-length claim. Say so explicitly wherever your test cannot run.

Every command bounded: `timeout -k 5 <secs> <cmd>`, sized to real expected duration (10-40s for reads, 120s+ for a migration run). Exit 124 is a NAMED FAILURE you report — never a silent retry loop. Do not wait on long test suites in a terminal; a bounded local spot-check behind a timeout is fine, full-suite belongs to GitLab CI via `glab`.

Known environment facts so you don't rediscover them: `ext-intl` IS loaded on this host and `Normalizer` exists, but it is NOT declared in composer.json — another agent owns that. MySQL track needs `GRANT ALL PRIVILEGES ON *.* TO 'teleframe_track'@'127.0.0.1'` and a PER-LANE unique database via `TELEFRAME_MYSQL_DATABASE=tf_bytes_$RANDOM` (concurrent lanes share a default DB name and destroy each other).

You MAY nest further subagents (your children are L3, depth cap 5) if you split the work — you are explicitly permitted and encouraged to parallelise.

RETURN: a report stating (1) what you changed and where, file:line; (2) the MySQL probe output proving or disproving the fix, quoted verbatim; (3) your verdict on each contributing factor 1-5; (4) your decision on (c) with reasoning; (5) every test you ran with its exit code and output; (6) anything UNDETERMINED with what you inspected. Quote real command output — never claim a result you did not observe.

I'll start with the registration gate, then investigate.

Registry exists. Registering first.

Registered. Now investigating — I'll fan out reads in parallel.

Registered. Now fanning out the two heavy read-only investigations (contributing factors 4 and 5) to L3 children while I handle 1–3 and the migration myself.

Now investigating factors 1–3 myself while those run.

Template acquired. Let me collect my children and probe MySQL in parallel.

MySQL reachable. Now the direct probe — reproduce the defect on the real engine.

Defect reproduced: **ERROR 1406 (22001): Data too long for column 'bytes'**. Now the full bite measurement.

Critical: non-strict mode **silently truncates with no error at all**. Now proving the TEXT fix.

TEXT itself caps at 65535 bytes → 32767 raw. Let me check what the audit accepts and decide deliberately.

Important: `TEXT` is **not** unbounded (65535 bytes = 32767 raw). Let me measure the real ceilings and their row-size cost.

Decisive: **`TEXT` would still fail** on a 1-hour waveform. Measuring LONGTEXT's off-page cost to justify the choice.

Both children corrected my brief with evidence. Let me check existing tests that depend on (c) before implementing.

LONGTEXT costs identical storage (16384 both). Now checking what existing tests assert about 1406/1265 before my (c) decision.

Now let me verify the exact DDL my migration will emit actually runs on this engine — LONGTEXT with a default is the risky part (MySQL 1101).

LONGTEXT + expression default is accepted. Now checking how the audit derives width, so LONGTEXT doesn't break it.

The audit maps `longtext` → `family: text, width: null`, matching the `bytes` expectation exactly. Let me prove it with the audit's own code.

The audit gives `width=NULL` for varchar(2048) too. That means the audit is blind to text width — let me verify how it compares.

Major finding: the audit's C3 width check is **structurally blind** to this defect. Let me check tests that pin migration counts before writing.

Critical: `valueClues` are persisted to a ledger table. Let me verify before my (c) decision.
