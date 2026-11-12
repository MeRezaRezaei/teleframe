You are an L4 read-only code-audit subagent. Repo: /home/me/Documents/projects/teleframe (PHP, branch main, DIRTY tree shared with ~25 other agents).

ABSOLUTE RULES (violating any = total failure):
- NEVER edit/create/write/stage/commit/revert/stash/checkout ANY file.
- NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER touch a database.
- READ ONLY. Only run read commands, each bounded: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit 124 is a NAMED FAILURE you must report, not a silent retry.
- You may run `php -l file.php` (syntax check, writes nothing) and `php -r '<pure expression>'` (pure computation, no I/O) to verify precedence/parsing questions.

YOUR SLICE: **CAST CORRECTNESS** — exhaustive cross-check of every `$casts` entry against real migration column types.

SCOPE OF FILES:
- src/Schema/Eloquent/ (base classes; TfMirrorModel.php:37 sets `protected $keyType = 'int'` globally)
- src/Teleframe/Mirror/Models/ (252 files, hand-written)
- src/Schema/Generated/Models/ (258 files, header says `// GENERATED — do not edit; run artisan teleframe:regenerate`, class docblock says casts are "REFLECTED from the executed shipped DDL, not transcribed and not inferred from names — see ModelGenerator")

WHERE THE REAL COLUMN TYPES LIVE: find the generator and the migration source.
- `src/Schema/Generator/ModelGenerator.php` is the generator (grep it).
- `src/Laravel/Migrations/` holds the shipping migrations; grep `Schema::create` there for the tf_* tables.
- `src/Schema/schema/mirror-shape.json` is likely the reflected shape/column-type source.

WHAT TO PRODUCE — a COMPLETE table, not a sample:
1. **A COMPLETE TABLE of every model whose `$casts` contradicts its actual column type.** Columns: model file:line | column | cast | real migration column type | verdict | confidence.
   Enumerate exhaustively with awk/grep over the whole tree. Example:
   `grep -rn "protected \$casts" src/Teleframe/Mirror/Models/ src/Schema/Eloquent/ src/Schema/Generated/Models/`
   Then extract each cast entry and join it against the migration/column-type source. Do not sample — completeness is the deliverable. If you genuinely cannot enumerate all of them, say so explicitly and report the exact count you did cover out of the total.

2. **THE `$keyType` QUESTION.** `TfMirrorModel` sets `protected $keyType = 'int'` for every model. `TfStarsTransaction` overrides it with `protected $keyType = 'string'` (line 31).
   - Find EVERY model whose PRIMARY `id` column is a TL `string`/opaque type (varchar/bigstring/string in the migration or mirror-shape.json) but which does NOT override `$keyType`, or which declares a `'id' => 'int'` cast.
   - Cross-check the migration column types. Quote them.
   - For each, decide: is it actually reachable (is the id ever a non-numeric string)? A TL user id / message id is numerically-shaped so `'int'` keyType is often harmless for THOSE — the interesting cases are opaque ids (access_hash, bot token, file_unique_id, hash strings, url slugs, connection strings). Focus there.

3. **THE `TfStarsTransaction` bool CASTS.** It casts ~15 flag columns to `bool` (around lines 38-51).
   - Establish from the migration/mirror-shape what those columns' REAL types are (tinyint? int? smallint?).
   - Find the actual TL definition of those fields in the schema source (`src/Schema/schema/sources/*.tl` or the JSON catalog) and QUOTE it. Distinguish TL `true`/`#` flags (which are 0/1 by construction) from TL `Int`/`long` fields. A TL `flags:#` field can legally carry 2,4,8... — Laravel's bool cast returns true for ANY non-zero int, silently collapsing a bitmask. Determine which of the 15 are which.
   - Verdict per column.

4. **`flags`-NAMED columns cast to bool** anywhere in the layer. Same analysis.

5. Enum casts on columns whose domain is wider than the enum; `datetime` cast on an integer Unix timestamp column (or vice versa); `json` cast where the writer stores hex or a TL-encoded string.

METHOD — THIS IS THE MOST IMPORTANT PART:
Much of this layer is generated. A defect in generated code is only REAL if:
(a) **REGENERATION PRESERVES IT** — the generator emits the same thing. Read `src/Schema/Generator/ModelGenerator.php` and confirm each defect is baked into generator output, not a hand edit. If the generator would emit correct code, the defect is INERT — say so explicitly.
(b) **THE SHIPPED DIAL EXHIBITS IT** — the migration that actually ships creates that column type. Check `src/Laravel/Migrations/`.
For every suspicion, ACTIVELY TRY TO REFUTE IT. State the refutation attempt and its outcome.

Classify every finding as exactly one of:
- GENERATED-AND-SHIPPING (survives regeneration AND the shipped dial exhibits it) — real defect
- GENERATED-AND-INERT (real code shape, but unreachable / never written / never read) — lower severity
- HAND-WRITTEN defect (src/Teleframe/Mirror/Models/* is hand-written; src/Schema/Generated/Models/* is generated)

RETURN FORMAT (dense, no preamble):
1. The complete casts-vs-column-type table.
2. Numbered findings: SEVERITY (critical/high/med/low) · file:line · the quoted declaration · the concrete value that triggers it · GENERATED-AND-SHIPPING vs GENERATED-AND-INERT vs HAND-WRITTEN · confidence · refutation attempt + outcome.
3. "RULES OUT" — suspicions you chased and killed, each with the one-line kill reason. This section matters as much as the findings.
Be rigorous and honest. A short list of confirmed real defects beats a long list of speculation. Do not pad.

I'll start by mapping the generator, migration source, and the model layer.

Now the three-way join: shape → generator castFor → actual model `$casts`, plus independent migration parse.

3400/3412 match the reflected shape. Now I must verify the shape itself against the migrations independently, and resolve those 12.

Migration parser works. Now the decisive check: shape vs migration-derived column types, for every column.

My migration parser broke on the closure-paren. Rewriting with brace matching.

Chain calls like `->unsignedInteger('port')->nullable()` broke my parser. Rewriting the chain parser and handling `->change()`.

Parser now sees all 2023 columns. My signedness mapping was wrong — Laravel's `bigInteger()` is **signed**. Fixing and inspecting the actual DSL.

Confirmed: `bigInteger()` is signed (matches shape). Now fixing signedness and inlining helper-method column declarations.

Down to 83 (1944/2023 columns now agree). Resolving the remaining diffs and the helper-based `id` columns.

`factKey($table,'id')` uses a variable column name — that's why those `id`s went missing. Substituting helper arguments.

Key items to verify: the `tf_saved_star_gifts` key retype, and the ~13 remaining MISSING.

Now verifying each of the 55 remaining by direct grep — categories A/B/C look like parser limits. Checking the MISSING ones.

All 36 remaining are parser-resolution gaps whose declared types match. **Zero shape-vs-migration contradictions.** Now the `$keyType` question.

Found the core issue. Now checking Laravel's actual use of `$keyType`, plus `TfMessageSearch` and the dropped-table models.

`whereIntegerInRaw` is the destructive path. Now: reachability — are these models actually used?

`whereIntegerInRaw` does `(int)` — destructive. Now a full reachability sweep of the hand-written string-key models and the dropped-table models.

Zero non-model references for every string-key model. Now checking the writer path and tests.

Writer uses the query builder (`$db->table()->upsert()`), bypassing `$keyType` entirely. Now the test reachability + the flags question.

Decisive TL quote obtained. Now sweeping parts 4 & 5: flags-named bools, enums, datetime/int, json.

Found something real: `TfUpdate` still has `channel()/chat()/user()` relations to models whose tables the shipped dial **drops**. Verifying.

# 1. COMPLETE TABLE — every `$casts` entry vs. its real migration column type

**Coverage (exhaustive, not sampled):** 510 model files (258 generated + 252 hand-written) + 10 in `src/Schema/Eloquent/` = **520 scanned**. **507 files declare `$casts`; 3,412 cast entries enumerated** (all of them). Joined against `mirror-shape.json` (258 tables / 2,023 columns), which was **independently re-derived from `src/Laravel/Migrations/*.php`** (269 migrations parsed, Laravel Blueprint DSL → MySQL `COLUMN_TYPE`, helper-method + `self::factKey($table,'id')` inlining, `->change()` handling).

**Result: 3,400 / 3,412 cast entries match their column type exactly. 12 entries cannot be resolved — all on 3 tables that no longer exist.**

| # | model file:line | table | column | cast | real migration column type | verdict | confidence |
|---|---|---|---|---|---|---|---|
| 1 | `src/Teleframe/Mirror/Models/TfUpdateChannel.php:23` | `tf_updates_channel` | `account_id` | `int` | **table dropped** | table gone | high |
| 2 | ↑ | `tf_updates_channel` | `seq` | `int` | **table dropped** | table gone | high |
| 3 | ↑ | `tf_updates_channel` | `position` | `int` | **table dropped** | table gone | high |
| 4 | ↑ | `tf_updates_channel` | `channel_id` | `int` | **table dropped** | table gone | high |
| 5 | `src/Teleframe/Mirror/Models/TfUpdateChat.php:23` | `tf_updates_chat` | `account_id` | `int` | **table dropped** | table gone | high |
| 6 | ↑ | `tf_updates_chat` | `seq` | `int` | **table dropped** | table gone | high |
| 7 | ↑ | `tf_updates_chat` | `position` | `int` | **table dropped** | table gone | high |
| 8 | ↑ | `tf_updates_chat` | `chat_id` | `int` | **table dropped** | table gone | high |
| 9 | `src/Teleframe/Mirror/Models/TfUpdateUser.php:23` | `tf_updates_user` | `account_id` | `int` | **table dropped** | table gone | high |
| 10 | ↑ | `tf_updates_user` | `seq` | `int` | **table dropped** | table gone | high |
| 11 | ↑ | `tf_updates_user` | `position` | `int` | **table dropped** | table gone | high |
| 12 | ↑ | `tf_updates_user` | `user_id` | `int` | **table dropped** | table gone | high |

**The other 3,400 are CORRECT.** No `datetime`↔int inversion (all 7 `datetime` casts map to the only 7 `timestamp` columns), no `json` cast (the shape contains **zero** json columns), no enum casts anywhere in the layer.

**Independent migration cross-check: 1,987 / 2,023 shape columns typed-and-compared, ZERO contradictions.** The 36 my parser could not auto-resolve were each verified by grep and all match (map-array column factories, raw-SQL `ALTER`, and `Schema::table(self::CONST)` forms).

---

# 2. Findings

### F1 — SEVERITY **high** · `src/Teleframe/Mirror/Models/TfUpdate.php:71,76,81` · three relations into dropped tables · **HAND-WRITTEN**
```
71: public function channel(): Builder   { return $this->child(TfUpdateChannel::class); }
76: public function chat(): Builder      { return $this->child(TfUpdateChat::class); }
81: public function user(): Builder      { return $this->child(TfUpdateUser::class); }
```
`src/Laravel/Migrations/2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:245-247` drops all three tables unconditionally and folds their columns onto `tf_updates` (confirmed present in shape: `tf_updates.channel_id/chat_id/user_id` = `bigint`). **Trigger:** `TfUpdate::chat()->create([...])` → `SQLSTATE[42S02]: no such table: tf_updates_chat`. `tests/Mirror/UpdatesMirrorTest.php:215,226,229` does exactly this and is **not skipped**.
*Refutation attempted:* checked whether the fold migration is excluded from the ingest surface — `UpdateIngestor::migrationPaths()` returns the whole `src/Laravel/Migrations` dir and `RunsMigrations` migrates it in `sqlite :memory:`. Not excluded. **Refutation failed; finding stands.** (Note: this is a model-vs-dial defect, adjacent to the casts slice — it is the only defect the 3,400-row table surfaced.)

### F2 — SEVERITY **med** · `src/Schema/Eloquent/TfMirrorModel.php:37` · `$keyType = 'int'` on 42 `varchar` primary keys · **GENERATED-AND-INERT / HAND-WRITTEN-but-inert**
`TfMirrorModel` sets `protected $keyType = 'int'`; `ModelGenerator::renderModel()` (src/Schema/Generator/ModelGenerator.php:552-612) never emits `$keyType`, so **regeneration preserves it for all 258 generated models**. 42 shipped tables have a `varchar(255)` column in their primary key:

| table | PK col | type | models |
|---|---|---|---|
| `tf_stars_transactions` (+19 `_` children) | `id` | `varchar(255)` | `TfStarsTransaction*` / `TfStarsTransactions*` |
| `tf_stars_subscriptions` (+5 children) | `id` | `varchar(255)` | `TfStarsSubscription*` / `TfStarsSubscriptions*` |
| `tf_bot_inline_results` (+7 children) | `id` | `varchar(255)` | `TfBotInlineResult*` / `TfBotInlineResults*` |
| `tf_business_chat_links` (+2 children) | `link` | `varchar(255)` | `TfBusinessChatLink*` / `TfBusinessChatLinks*` |
| `tf_message_search` | `token` | `varchar(255)` | both (but `$primaryKey='account_id'`) |

Only the 4 hand-written **roots** override `keyType='string'`; all 33 hand-written **children** and all 42 generated models inherit `'int'`.
*Concrete damage if reached:* `Relation::whereInMethod()` (vendor/…/Relations/Relation.php:509) returns `whereIntegerInRaw` when the related model's key is its PK and `getKeyType()` is int; `Query\Builder::whereIntegerInRaw()` (line 1571) does `$value = (int) enum_value($value)`. A TL string id like `'13659eb0…'` → `0`, collapsing every distinct key onto one row — exactly the destructive direction `MirrorKeySpec`'s own docblock names.
*Refutation attempted (three ways) — **killed it:*
1. **Write path** — `MirrorFactWriter` uses `$db->table($table)->upsert()` (src/Schema/Mirror/MirrorFactWriter.php:1363,1435), the query builder. `$keyType` is never consulted. Inert on ingest.
2. **App read path** — a full-tree reference sweep found **zero** non-model references to any of the ~80 string-key classes. They are referenced only by sibling relation declarations.
3. **Test path** — `tests/Mirror/StarsBusinessMirrorTest.php` uses `TfStarsTransaction::create()`, `->sole()`, `->where('id', 'opaque_server_string_12345')` — all explicit-column or `where()`, never `whereKey()`/eager-load. It passes because it never takes the `whereIntegerInRaw` branch.
**Verdict: real code shape, currently unreachable. GENERATED-AND-INERT for all 258 generated models; HAND-WRITTEN-but-inert for the 33 children.** It becomes live the instant anyone eager-loads `TfStarsTransaction::with('amount')` or calls `find()` with an array. Low cost to fix (generator emits `$keyType` when `castFor(PK) === 'string'`).

### F3 — SEVERITY **low** · `TfMirrorModel.php:37` + all `bigint unsigned` columns · `bigint unsigned` → `int` cast · **GENERATED-AND-INERT**
`castFor()` maps `bigint` → `int`. 262 columns are `bigint unsigned` (incl. every `account_id`). PHP ints are signed 64-bit, so a value above `PHP_INT_MAX` would not survive. The generator's own docblock (ModelGenerator.php:75-80) records this as a known, accepted limit. Telegram ids and account ids are ~10¹⁰ — far below 2⁶³. **Not a defect**; documented and unreachable in practice.

---

# 3. "RULES OUT"

- **TfStarsTransaction's 15 `bool` casts collapse a bitmask** — **KILLED.** `src/Schema/schema/sources/api_full.tl:1936` (and `api.tl:1940`) quotes: `starsTransaction#13659eb0 flags:# refund:flags.3?true pending:flags.4?true failed:flags.6?true gift:flags.10?true reaction:flags.11?true stargift_upgrade:flags.18?true business_transfer:flags.21?true stargift_resale:flags.22?true posts_search:flags.24?true stargift_prepaid_upgrade:flags.25?true stargift_drop_original_details:flags.26?true phonegroup_message:flags.27?true stargift_auction_bid:flags.28?true offer:flags.29?true`. Each of the 15 is an **individual TL `true` field at a distinct bit index**, not a shared bitmask value — TL `true` is 0/1 by construction. The columns are `$table->boolean(...)` → `tinyint(1)` (2026_09_14_200040:150-161), confirmed `tinyint(1)` in the shape. `bool` cast is **correct for all 15**.
- **`flags`-named columns cast to bool anywhere** — **KILLED, vacuous.** Zero columns named `flags`, `*_flags`, or `flags_*` exist in the shape's 2,023 columns. The bitmask is decomposed into per-field booleans at the schema layer and never stored as a raw integer.
- **Enum casts wider than their domain** — **KILLED, vacuous.** Zero `::class` casts in either model layer; the entire layer's cast vocabulary is `{int, integer, boolean, bool, string, float, datetime}` (1,590 / 501 / 765 / 126 / 383 / 8 / 7).
- **`json` cast over hex or TL-encoded bytes** — **KILLED, vacuous.** The shape contains **0 json columns** and 0 `array` casts. `bytes` columns are `text` and correctly cast `string`.
- **`datetime` cast on a Unix-timestamp integer** — **KILLED.** Exactly 7 `datetime` casts; exactly 7 `timestamp` columns (`tf_accounts`, `tf_backfill_cursors`, `tf_store_backup_runs` created_at/updated_at, `tf_ingest_clues.seen_at`). All TL `date:int`/`expires:int`/Unix columns are `int`/`bigint` → `int`. No inversion.
- **`tf_saved_star_gifts_*` child `id` is `varchar` in the shipped dial (would be a string-key defect)** — **KILLED.** `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php:243` does `$blueprint->bigInteger(self::KEY_COLUMN)->change()` on all 16 in `up()`. The shape's `bigint` is correct; my parser was reading only the original `string($key,255)` create. (This is the case `MirrorKeySpec`'s docblock already calls out.)
- **`bytes` columns are `varchar(2048)` (truncation risk vs the `string` cast)** — **KILLED.** `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php` widens all three to `TEXT` via `ALTER TABLE … MODIFY bytes TEXT`. Shape `text` is correct.
- **`tf_dialog_filters.id` is `int`, so `'id' => 'int'` is right** — **KILLED.** `2026_10_04_001100_widen_tf_dialog_filters_id_to_bigint.php:257` does `bigInteger(KEY_COLUMN)->change()`. Shape `bigint` correct.
- **`TfMessageSearch` casts its opaque `token` to an integer** — **KILLED.** Read the file: `$primaryKey = 'account_id'`, `$casts = ['account_id' => 'integer', 'id' => 'integer']`. `token` is deliberately **not** cast. Docblock states the composite-key behaviour is PARTIAL and addresses rows by the natural key.
- **Generated models have hand-edited casts** — **KILLED.** `ModelGenerator::renderModel()` derives each cast solely from `castFor($shape->columnType($table,$column))` (ModelGenerator.php:612-618). Replaying that exact function over all 2,023 shape columns against all 3,400 resolvable model cast entries yields **0 mismatches**. The generated tree is byte-equivalent to generator output.
- **`mirror-shape.json` is stale vs. the migrations** — **KILLED.** 1,987 columns independently re-derived from the Blueprint DSL; every one agrees. 36 parser gaps each grep-verified individually.

---

**Bottom line:** the cast layer is clean. The one real defect in scope is **F1** (three hand-written relations into dropped tables, exercised by an unskipped test). **F2** is a genuine generator-level inconsistency (42 `varchar` PKs against a global `keyType='int'`) that is real code shape but currently unreachable from every path I could find — it is one eager-load away from being live.
