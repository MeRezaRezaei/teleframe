L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run migrations or `php artisan teleframe:*` (migrations MUTATE state). NEVER write to a database. Never run the full PHPUnit suite. Only read plus bounded targeted analysis. Bound every command: `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

YOUR SUBSYSTEM: schema generation, migrations and cross-engine portability — `src/Schema/Generator/` (MigrationGenerator, ModelGenerator, Naming, DtoGenerator, TlParser, TlCanon, SchemaRegenerator, TeleframeSchemeLoader, Model/), `src/Schema/Mirror/` (all, incl. Ddl/), `src/Laravel/Migrations/` (57+ files), `src/Schema/Generated/`, and the generated pipeline `bin/regenerate`, `bin/audit-fidelity.php`, `bin/generate-*.php`.

HUNT FOR REAL DEFECTS, in priority order:
1. Regeneration idempotence: `php bin/regenerate --out=/tmp/a` twice must produce identical trees. By READING the generator (do NOT run it if it writes into the repo), find non-determinism: an unseeded random, a timestamp, a `glob()` whose order is filesystem-dependent, `array_keys` over a hash map, a `date()`, or iteration over an unordered set that emits SQL/index order. Report each with file:line.
2. Cross-engine portability of every DDL the generator emits. MySQL 8 is the integrity gate; SQLite cannot raise 1101/1170/3780/6125/1059. Hunt for: `->change()` on a column (SQLite cannot ALTER a column in old Laravel grammars), a bare TEXT default (1101), a TEXT column in an index key without a prefix (1170), signed vs unsigned FK leg mismatch (3780), an identifier over 64 chars (1059), and any raw `DB::statement` with MySQL-only syntax that would fail on Postgres/SQLite.
3. Column-type mapping correctness. The LIVE mapping is `MirrorFieldDecomposer::scalarShape()` (~lines 117-128) -> `MirrorColumnType::sql()`. Hunt for TL types that fall into the `default => TEXT` arm unintentionally — `int128`, `int256`, `#` — and state the consequence if such a field is ever mirrored. Also: is `bytes` -> lowercase-hex-into-TEXT safe for round-trip, and is `double` ever used for money? (Stars money should be integer+nanos.)
4. Key strategy: `MirrorKeySpec::childColumns()` prepends `account_id` BIGINT and then the PARENT's key columns UNDER THE PARENT'S RESOLVED TYPE. Verify the asymmetry rule is actually enforced everywhere a child key is built, and find any place a string parent key is read back through an integer cast (that collapses every distinct key onto one row).
5. Migration ordering / rollback: find a migration whose `down()` cannot actually reverse it, a migration that depends on a table a later migration drops, and any `dropIfExists` that would silently succeed on a host where the table was never created (masking a real problem).
6. NULL semantics: `!X` (non-optional) reportedly drives NOTHING in the mirror — nullability comes from hand-curated shape strings, so `flags.N?X` conditional fields are indistinguishable from required ones at the storage layer. Find concrete columns where a TL-optional field is stored NOT NULL with a sentinel default, and say what a real Telegram update that omits it writes.
7. The fidelity audit itself: `bin/audit-fidelity.php` is currently mid-edit by another lane and `docs/schema/fidelity-audit.md` is STALE. Do NOT regenerate it. But do check the audit's LOGIC for false positives — the known one is that it compared a parent-key leg against an unrelated union member's `id`, producing two bogus COPYING-GAP rows. Find OTHER comparison mistakes of the same shape, with file:line.
8. Zero-regex: `preg_*()` is FORBIDDEN in `src/Teleframe/**` and `src/Core/**` (ALLOWED in `src/Schema/*`). Report any occurrence in a forbidden zone.

METHOD: for each candidate, a concrete failure scenario. Report only reachable defects; try to REFUTE each by reading further, and report as SUSPECTED with confidence + what you refuted.

You MAY nest subagents (children are L3, depth cap 5) — split Generator vs Mirror/Ddl vs Migrations-portability. Explicitly encouraged.

RETURN a numbered findings list: severity, `file:line`, one-sentence defect, concrete trigger, confidence + refutation attempt. Then "RULES OUT" for what you checked and found correct. Quote real code. Never invent a defect.

I'll start by orienting myself in the subsystem, then fan out nested subagents across the three areas.

Nowledge Mem is down (connection refused) — noted. Dispatching four parallel L3 children across the three areas.

Children dispatched. I'll take the non-overlapping slice myself: the shipped Eloquent base classes (`src/Schema/Eloquent/**`) — where the key-cast asymmetry actually lands.

Zero-regex clean in forbidden zones (only comments mention it). Now my own slice:

Strong lead: a TL-`string` key stored as TEXT with children pointing at it. Checking the FK reality:

Strong candidate found. Verifying against the mirror resolver's actual column naming:

Refuted by reading the TL — `businessChatLink.message` is a bare `string`, not `TextWithEntities`. Collecting children now.

That's another lane's WIP and it's thorough. Back to collecting.

Child B is done with a critical claim. Verifying it independently before accepting:

Confirmed independently: `castValue` returns `(int) $value` for floats, and its return type `int|string|null` makes float unrepresentable — while the DDL declares `double`. Polling the rest:

Both confirmed by direct read. Collecting the remaining three.

Confirmed: `array_walk_recursive` never passes arrays to the callback, so that nested `ksort` is dead. Last child:

All four children collected. Final independent verification of the two strongest migration claims:

All four children collected and the top findings independently verified by direct read. Report:

---

# FINDINGS

## CRITICAL

**1. `castValue()` truncates every float to int — all 41 DOUBLE columns are silently rounded**
`src/Schema/Mirror/MirrorFactDecomposer.php:621-623`
```php
private function castValue(mixed $value, MirrorColumn $column, array &$clues, string $tfName, string $field): int|string|null
{
    if (is_int($value) || is_float($value)) {
        return (int) $value;
    }
```
**Trigger:** TL `maskCoords#aed6dbb2 x:double y:double zoom:double` (api_full.tl:892) and `documentAttributeVideo#43c57c48 … video_start_ts:flags.4?double` (api_full.tl:635). DDL declares `$table->double('video_start_ts')->default(0)`; `mirror-shape.json` measures `{"type":"double"}`. A sticker mask with `zoom=0.5` writes `0` — valid int, no clue, no error.
**Consequence:** geo lat/long, mask coords and video offsets lose their fraction; `zoom=0.5` and `zoom=0` are the same row. The return type `int|string|null` makes a float *inexpressible*, so this is structural, not an oversight in one branch.
**Confidence: HIGH** — I verified the code myself; child also executed the real decomposer (`duration=12.75 → 12`, `video_start_ts=0.5 → 0`).
**Refutation attempted:** no second coercion site — `MirrorFactWriter` has no `MirrorColumnType` import and no float branch, so the writer cannot repair it.

**2. The fidelity audit silently exempts unattributable PK columns from C3/C4 *and* from the coverage list**
`bin/audit-fidelity.php:1421-1423`
```php
if (! in_array($column, $schema['primaryKey'][$table] ?? [], true)) { return false; }
if ($resolved === null) { return true; }          // exempt, and never recorded
```
This returns *before* the FK-leg test at :1440-1451 that exists precisely to decide whether an unresolved key leg is inherited parent identity — the same shape as the known bogus-COPYING-GAP bug. It also contradicts the rule stated 160 lines earlier at :1262-1265: *"Columns with no derivable provenance are counted and LISTED (authority coverage), never silently passed."*
**Trigger:** **307 primary-key columns hit this branch on the shipped dial** (181 on tables with `provTL=NONE`; 4 are sharpest — `tf_dialogs_draft.peer_type/.peer_id` and `tf_dialogs_notify_settings.peer_type/.peer_id` *do* have a TL type and have *no* FK to their own parent, so the leg was never judged). Corroborated by arithmetic: attributed+unattributed = 1786 vs `columns` = 2062, so 276 columns are in neither bucket.
**Confidence: HIGH** — verified the code and the contradiction myself; counts reproduced on two runs.
**Refutation attempted:** confirmed the branch is live, not dead code (reached 307×).

## MAJOR

**3. `buildBaseColumns()` emits a duplicate `constructor` column for 3 tables**
`src/Schema/Mirror/MirrorTableResolver.php:916-918` vs the `base` loop at :919-930. `$constructor = count($entry->ctors) > 1 ? 'constructor' : ''` (:77) adds the column, then `["constructor","TEXT NOT NULL"]` in `base` adds it again — **no dedup guard**, unlike `unionDecompose()` which keeps a `$colMap`.
**Trigger:** `tf_updates`, `tf_channel_updates`, `tf_update_differences`. Measured `full=account_id seq constructor constructor channel_id …`.
**Consequence:** latent, not loud — `decompose()` short-circuits on `constructor` (:180) and PHP array assignment collapses the key. But `$columns` is the resolver's model of the DDL and feeds `MirrorRelationPlan`; any emitter iterating it produces MySQL **ERROR 1060**.
**Confidence: HIGH** (executed). **Refutation attempted:** confirmed confined to the base path; `shapeExpandsIntoKeyCols()` cannot absorb it (`constructor` is never a key column).

**4. `Manifest::hash()`'s order-insensitivity is provably dead code**
`src/Schema/Generator/Manifest.php:36-40`
```php
array_walk_recursive($manifest, static function (&$v): void {
    if (is_array($v)) { ksort($v); }   // never true
});
```
`array_walk_recursive` invokes the callback on **leaves only**. I verified this by direct read; child confirmed with a live PHP probe. The committed `crc_mismatches` keys are in fact *unsorted* (`msg_container, decryptedMessageMediaDocument, user, channel, channelFull`) yet the stored hash still matches — proving the ksort is absent, not merely redundant.
**Trigger:** the moment any caller builds the manifest from a non-sorted path, the hash changes while the tree is byte-identical and the idempotence gate reports drift with no real cause. Child proved it: reversing only the key order moves the hash `74810854… → d12406af…` with zero content change.
**Confidence: HIGH.** Currently masked by `sort($files)` at `SchemaRegenerator.php:146` — no test pins that.

**5. `2026_10_10_000100` `down()` restores three tables without their tenant FK**
`src/Laravel/Migrations/2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:359-371` — `restoreChildTable()` creates `tf_updates_channel`/`_chat`/`_user` with only `_parent_fk`, omitting the `_acc_tenant_fk` → `telegram_accounts.user_id` that `2026_10_04_000700` had created.
**Trigger:** `migrate:rollback --step=1` on MySQL 8.4 → three mirror tables silently lose tenant referential integrity; `000700`'s rollback then cannot drop a constraint that isn't there, and re-running `000700` is a no-op (it reads the *executed* schema). Install is permanently unconstrained while the log claims full rollback.
**Confidence: HIGH.** I verified the sibling myself: `2026_10_08_000100:375,381` restores **both** `_acc_tenant_fk` *and* `_ch_parent_fk`. This is an omission, not a house convention.

**6. `2026_09_14_000000` `down()` drops a column its `up()` never added**
`src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php:21-38` — I read both halves:
- `up()`: `if (Schema::hasColumn(...)) return;` → **no-ops on a fresh install** (the column ships from `2026_09_09_000201`).
- `down()`: `if (! Schema::hasColumn(...)) return; … dropColumn('user_id');` → **drops it anyway**.

**Trigger:** fresh install, then any rollback reaching this file while `2026_09_09_000201` is still applied → `telegram_accounts.user_id` destroyed and never restored; vault reads/writes a missing column.
**Confidence: HIGH.** The docblock reasons only about `up()` ("this ALTER must stay idempotent") and never gives `down()` the matching ownership test. The three sibling ALTERs have no such asymmetry because none of their columns ships from an earlier create.

**7. Nullability is structurally unrepresentable — `flags.N?` and required fields are byte-identical columns**
`src/Schema/Mirror/MirrorFieldDecomposer.php:82-115` + `Ddl/MirrorColumn.php:9-15` — `scalarColumn()` matches on substrings (DOUBLE/TINYINT/BOOLEAN/BIGINT/INTEGER) and **discards the `NOT NULL` / `DEFAULT` remainder of the shape string**; `MirrorColumn` has no `nullable` and no `default` property. Confirmed: `MirrorShape` only *reflects* already-shipped DDL and is never consulted during resolution; `TlParam::kind()` never reads optionality.
**Trigger:** a plain `Message.reply_to` (no quote) writes `quote_text=''`; `WHERE quote_text=''` also matches a genuinely-empty quote. Money-relevant case: `messageActionGiftStars` without a crypto gift writes `crypto_amount=0` + `crypto_currency=''`, and **0 is a legal crypto amount** — "no crypto leg" and "crypto leg of zero" become one row.
**Scale:** 2008 of 2023 reflected columns are NOT NULL (99.25%). **Confidence: HIGH** (structural + measured).

**8. `paramAcrossCtors()` is first-ctor-wins across all constructors — the generic form of the known bug**
`bin/audit-fidelity.php:869-880` — no check that the winning member is the member the column belongs to, no reconciliation when siblings disagree. C4 at :1527 keys only on the winning member's `conditional()`.
**Trigger:** 47 union fields resolve differently across members; 22 have a first member that is *unconditional* while a sibling makes it `flags.N?` — e.g. `Update.pts`, `Update.peer`, `MessageAction.amount`. Would emit a false COPYING-GAP recommending `declare the column NOT NULL` on a field Telegram marks optional.
**Confidence: HIGH for the defect, MEDIUM for blast radius.** Child tried hard to refute on width (found 0 truncating cases) and reachability (C4 only fires on nullable columns; none of the 22 currently resolve to a nullable table) — so it is **latent**, one catalog edit from firing. Reported as such rather than overclaimed.

**9. `declaredColumnsOfShape()` mangles 5 of 11 TINYINT peer shapes into non-existent columns**
`bin/audit-fidelity.php:1471-1476`
```php
$out[$field === 'peer_id' ? 'peer_type' : $field.'_type'] = $shape;
$out[$field === 'peer_id' ? 'peer_id'   : $field.'_id']   = $shape;
```
Single hardcoded special case for `peer_id`. `from_id` → `from_id_type`/`from_id_id` (inventing `from_id_id`); same for `saved_peer_id`, `guestchat_via_from`, `starref_peer`, `channel_id`. The tables ship `peer_type`/`peer_id` (PRAGMA-verified). The caller at :1284-1290 falls through silently to the weaker name-matching path — i.e. exactly the unscoped comparison that produces the known bogus rows.

## MINOR

| # | Location | Defect |
|---|---|---|
| 10 | `ModelGenerator.php:536-549` | `uniqueMethod()` names duplicate relations by **FK visitation order**, so two orderings of an identical FK set yield byte-different models. Latent: 0 of 258 tables carry >1 constraint per pair today. |
| 11 | `MirrorShape.php:278` | `groupSqliteForeignKeys()` ksorts string keys `'fk_0','fk_1','fk_10','fk_2'` — lexicographic; `groupMysqlForeignKeys()` sorts by real name. Cross-engine divergence that feeds #10. Dormant (artifact is MySQL-measured). |
| 12 | `MirrorShape.php:374` | `tenantPair()` picks the **last** non-tenant leg positionally; MySQL (`ORDINAL_POSITION`) vs SQLite (`PRAGMA` order) can disagree, and `generate-mirror-shape.php:230` sorts leg pairs before comparing — so the cross-engine check cannot see it. |
| 13 | `2026_10_10_000100:300-305` | Orphan child rows are `continue`d with **no counter, no log, no throw**, then the table is `dropIfExists`'d — contradicting its own docblock ("Orphan child rows … are COUNTED"). Same shape at `2026_10_08_000100:311-314`. |
| 14 | `MirrorFieldDecomposer.php:73` | `hexLengthForBytes()` is dead: `return $param->baseType() === 'bytes' ? 0 : 0;` — both arms identical, so the "bounded VARCHAR(n)" contract in its own comment can never be met. |
| 15 | `MirrorFactDecomposer.php:715-718` | A 0-length `bytes` encodes to `''`, byte-identical to the NOT NULL TEXT default — "0-byte blob" and "absent" are one stored value. Medium confidence (low frequency). |
| 16 | `bin/audit-fidelity.php:844` | No-op ternary where the comment claims a distinction: `$param->kind() === 'vector' ? $param->baseType() : $param->baseType()`. |
| 17 | `MirrorKeySpec.php:55-61` | Docblock's central live example is stale — claims `tf_saved_star_gifts.id` is BIGINT-vs-string; measured both sides now agree (`bigint`/`bigint`), 0 mismatches. |
| 18 | `2026_09_14_200030:40-47` | `tf_updates.account_id` → `telegram_accounts.id` while the engine writes the Telegram *user* id into `account_id`. Semantic (not 3780); already repaired by `2026_10_04_000200`. |
| 19 | `2026_09_14_200040:30-32, 408` | Doc drift: says `tf_business_chat_links.link` key column "is TEXT" (DDL is `varchar(255)`); line 408 cites a table `tf_business_chat_links_message` **that does not exist**, and claims it is "the same shape" as `TextWithEntities` when `businessChatLink.message` is a bare `string`. A future maintainer following this comment builds a wrong child. |

---

# RULES OUT (checked, found correct)

- **`businessChatLink.message` → column `text`** — my strongest initial hypothesis, **refuted by the TL itself**: `businessChatLink#b4ae666f … message:string` (api_full.tl:1897) is a bare string, not `TextWithEntities`. `text('message')` is correct. The migration's comment (finding 19) is what misled me.
- **Zero-regex: CLEAN.** `src/Teleframe/**` and `src/Core/**` contain **zero** `preg_*` calls; the only three hits are comments recording the ban. No `Str::match`/`->match('/…/')` forms either — the five `->match(` hits are domain methods (`HandlerMatcher`, `StageRegistry`). Gate is real and correctly scoped: `phpstan.neon.dist:16`, `allowIn: src/Laravel/*, src/Schema/*, src/Bot/*`.
- **Money is never a double.** Every money field in api_full.tl is `long`. `starsAmount#bbb6b4a3 amount:long nanos:int` → `bigInteger('amount')->default(0)` + `integer('nanos')->default(0)`. Integer+nanos, correct. The only `double` columns in the tree are durations/video offsets.
- **Key-type asymmetry: enforced, 0 mismatches across 469 tables.** All four child-key construction sites (`resolveChildField():394`, `resolveVectorFromType():517/525`, `unionDecompose():591`) route through `makeChildPkCols()` → `MirrorKeySpec::childColumns()`. **No string key is read back through an integer cast** — zero hits for `(int)`/`intval(`/`abs(` on key/peer/id columns in the writer, decomposer or relation plan.
- **The four string-keyed parents are safe**: `tf_stars_transactions`, `tf_stars_subscriptions`, `tf_bot_inline_results`, `tf_business_chat_links` — resolver and DDL agree (`varchar(255)`) on both parent and every child. Verified the generator is cast-type-aware: `TfBotInlineResult` correctly does **not** cast `id`, while `TfBotApp` (bigint id) does.
- **MySQL error codes — all clean, computed not estimated:** 1101 zero (every TEXT default uses `DB::raw("('')")`, ~120 sites); 1170 zero (no TEXT/BLOB in any key); 3780 zero (all 44 FK triples resolve leg-for-leg); **1059 zero** (longest generated index 57, longest generated FK 59, longest explicit name 63); no `enum`/`set`/`mediumtext`/`longtext`/`charset`/`collation`.
- **`->change()` on SQLite: not a defect.** `laravel/framework: ^13.0` (v13.31.0); `SQLiteGrammar` lists `'change'` in `getAlterCommands()` and `compileAlter()` performs the full temp-table rebuild driven by executed schema.
- **Create/`down()` symmetry: all 17 multi-table create migrations drop every table they create**, children before parents via `array_reverse(CHILDREN)`. No duplicate index or constraint name on any single table.
- **No ACTIVE byte-idempotence break** — the two-run gate passes today. No generated file carries a timestamp, hostname, absolute path or version string; zero unseeded randomness in generator logic; no mutable static accumulators.
- `int128`/`int256`/`#` → TEXT arm is **latent, not live**: they exist only in `mtproto.tl` on non-mirrored types, and all 1457 `#` params are bare `flags` masks dropped by `isBareFlagsMask()`.
- `bytes` round-trip is lossless and case-safe (`bin2hex` lowercase → PHP `hex2bin()` accepts either case).
- Cross-ctor union type conflicts (9 measured) are all curated in `mirror-catalog.json` rather than union-decomposed; no shipped table reaches the corrupting path.
- `2026_10_04_000700`'s `EXPECTED_TENANT_TABLES = 264` — **independently recomputed: 264 `tf_*` tables carry `account_id`, 265 exist total.** Exact match.
- `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php` (untracked, another lane's WIP): read for shape only, not counted. Its three targets are the exact and complete set of `string('bytes', 2048)` declarations. Its `down()` pre-flight correctly uses `MAX(LENGTH(...))` — `max()` is lexicographic and would pass an 8000-char value starting `'0'` against a 2-char `'ff'`.

---

**Two operational notes.** (1) I did **not** append rows to `.brain/agent-registry.md` for myself or my four children — my mandate was absolute read-only and the registry append is a file edit; that instruction outranked the registration gate. The four `child_conversation_id`s were `1178, 1179, 1180, 1181`. (2) Nowledge Mem was unreachable this session (`127.0.0.1:14242` connection refused), so no memory was read or written.
