You are at LEVEL L4. You are a STRICTLY READ-ONLY research agent. Repo: /home/me/Documents/projects/teleframe

HARD RULES:
- READ-ONLY. Do NOT edit, create, or write ANY file. Do NOT commit. Do NOT run migrations. Another agent owns those files.
- Do NOT read `.env`. Do NOT run any live gate. Do NOT touch live Telegram.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Use 30 for greps, 60 for git log.
- Do not ask questions. Find and print.

TASK: Sweep the ENTIRE `docs/` tree of this repo (including docs/superpowers/specs/, docs/superpowers/plans/, docs/verbatim/ and docs/verbatim.md, docs/brain if present, and any .ledger/ directory) for every discussion of the "ship dial", "curated dial", "migration ceiling", or the CURATED_DIAL_COUNT ratchet.

Search terms (case-insensitive), across docs/ and .ledger/:
  "ship dial", "curated dial", "CURATED_DIAL", "ratchet", "33rd", "ceiling", "dial count", "32 migrations", "migration ceiling", "SHIP_DIAL"

For EVERY hit, report `file:line` and a VERBATIM quote of the surrounding passage (at least the full sentence/paragraph, not a paraphrase). Do not summarize quotes — copy the exact characters.

I specifically need to know:
1. Is there any doc that states the OPERATOR'S RULE for how the ratchet/ceiling is allowed to be moved? Quote it verbatim.
2. Is there any spec or plan document that discusses adding a 33rd migration, or the ship dial at all? Quote it.
3. Does any doc record that the count went 29 -> 30, 30 -> 31, or 31 -> 32, and what happened?
4. Any doctrine/ADR that says whether the ratchet is a freeze or may move.

If a doc is byte-for-byte verbatim archive material (docs/verbatim*, historical archives), note that it is a record rather than an instruction.

DELIVERABLE: a structured markdown report, exhaustive on VERBATIM quoted text with file:line citations for every claim. Do not modify anything.

I'll sweep the docs tree exhaustively for these terms.

Now the exhaustive term sweep:

Now let me extract full context for the critical hits:

Sweep complete. Report follows.

---

# Ship-Dial / CURATED_DIAL_COUNT Ratchet — Exhaustive Documentation Sweep

**Repo:** `/home/me/Documents/projects/teleframe` · **Level:** L4, read-only · **Nothing modified.**
**Scope swept:** all 464 files under `docs/` and `.ledger/` (recursive, case-insensitive, 10 search terms), plus `.brain/` (5 symlinks → `docs/` files, no additional hits), plus the two enforcing test files in `tests/Schema/` for the actual rule text.

`docs/brain` — **does not exist.** `docs/decisions.md` and `data/decisions.tsv` — **do not exist** (the doctrine names them as pre-dedicated; they were never created).

---

## HEADLINE (read this first)

**There is already a 33rd migration on disk and BOTH ratchet gates are RED right now.**

`src/Laravel/Migrations/` contains **33** `.php` files; the pins assert 32.

```
$ ls src/Laravel/Migrations/*.php | wc -l
33

$ timeout -k 5 180 vendor/bin/phpunit tests/Schema/ShipDialGoldenTest.php tests/Schema/MySqlDialPortabilityTest.php --no-coverage
1) ShipDialGoldenTest::test_shipped_subset_count
   curated dial must stay under 33 migrations total
   Failed asserting that 33 is equal to 32 or is less than 32.
   tests/Schema/ShipDialGoldenTest.php:88

2) MySqlDialPortabilityTest::test_curated_dial_count_is_pinned
   curated dial count drifted from 32 files
   Failed asserting that actual size 33 matches expected size 33.  [expected 32]
   tests/Schema/MySqlDialPortabilityTest.php:104

Tests: 12, Assertions: 53, Failures: 2.
```

The 33rd file is **untracked** (another agent's in-flight work):

```
$ git status --short
 M docs/verbatim-goals.md
 M src/Schema/schema/mirror-catalog.json
?? src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php
?? tests/Core/MTProto/Transport/VaultMtprotoAnswererReadTimeoutTest.php
```

This matches a dispatch already recorded in the working-tree `docs/verbatim-goals.md` — see §2.1.

---

## 1. THE OPERATOR'S RULE FOR MOVING THE RATCHET

### 1.1 The canonical rule text — lives in CODE, not in `docs/`

`tests/Schema/ShipDialGoldenTest.php:79-81` — **this is the single authoritative statement of the rule.** It is a comment inside `test_shipped_subset_count()`, immediately above the assertion on line 88:

```php
        // The bound is a ratchet against unbounded migration growth, not a
        // freeze — a new durable truth table legitimately moves it, and the
        // value must be raised WITH the migration, never by dropping it.
```

And the class docblock, `tests/Schema/ShipDialGoldenTest.php:24-27`:

```php
 * Grown deliberately since: tf_store tables (2026_09_20, TStore), tf_accounts
 * runtime registry (2026-09-22), and the backup-store run ledger + peer_type
 * alter (2026-09-24, 9f71e3dc) — 26 curated files today. The cap bounds
 * hand-authored curation; a legitimate addition raises it with a record.
```

**Answer to Q1: the rule is a ratchet, NOT a freeze. It may move. Two conditions: (a) a new durable truth table justifies it, (b) the value is raised WITH the migration, never by dropping/weakening the assertion. Each raise must carry a written record in the test comment.**

### 1.2 The same rule restated as an explicit operator-level doctrine — in a git commit body

`git log` on the two pin files surfaced commit **`50807758`** ("the curated-dial ratchet and the gate that reported a real command as missing"), whose message quotes the rule and applies it. Verbatim from `git show 50807758`:

```
508077582bf687ef2a7441ae30189066e38a2a21
MeRezaRezaei
Sun Sep 27 22:13:32 2026 +0200
the curated-dial ratchet and the gate that reported a real command as missing

Pipeline #328 went red on three assertions, all caused by d461bf71.

The migration ratchet moved 28 -> 29, in BOTH pins. d461bf71 added
revoked_at to telegram_accounts, and the ratchet comment in ShipDialGoldenTest
is explicit about what to do in exactly this case: "a new durable truth table
legitimately moves it, and the value must be raised WITH the migration, never by
dropping it." revoked_at is durable truth a first-release host needs — it is the
only thing that distinguishes "this account needs re-login" from "this account is
fine" — so the bound moved and both pins moved with it, leaving the redundancy
that caught the omission in the first place intact.
```

That commit also records that **both pins must move together** — the redundancy is deliberate:

```
 tests/Schema/MySqlDialPortabilityTest.php | 8 +++++++-
 tests/Schema/ShipDialGoldenTest.php       | 5 ++++-
 tests/Standalone/HostInstallGateTest.php  | 8 ++++++++
```

### 1.3 The same rule restated in the working-tree goals ledger

`docs/verbatim-goals.md:4258-4260` (uncommitted, added by another agent this cycle — Cycle 43 wave dispatch):

```
- `044bf6c8` (L2, WRITE) — `tf_chats_access_hash` child migration + catalog + the
  `mirrorPeerLookup` channel branch + **the 32-migration ship-dial ratchet** (it will fail that
  gate; instructed to move the ratchet EXPLICITLY or stop and report, never silently bump).
```

> **Provenance note:** `docs/verbatim-goals.md` is an **agent-authored goals index**, not verbatim-archive material. The Cycle 43 section is a *current, in-force dispatch record*. Treat lines 4249-4286 as **live instruction**, not history.

### 1.4 The rule restated once more, in a gate receipt

`docs/verbatim-goals.md:1155` (full paragraph, verbatim):

```
**CR-17 full-gate receipt (2026-09-25, verified):** the gate failed twice before passing, and both failures were real and mine. Run 1: 2 failures, both the curated-dial count pin — `tf_backfill_cursors` (2026_09_25_000300) made the dial 27 against a bound of 26. Run 2: 1 failure remaining, a SECOND independent pin of the same count in `MySqlDialPortabilityTest::test_curated_dial_count_is_pinned`, which the first fix had missed. Both pins now read **27**, each carrying the reason in the test, and `tests/Schema` is green at **169 tests / 13,934 assertions**. Final run: `composer verify` exit **0** — **2030 tests / 30,793 assertions / 10 skipped, PHPStan level 5 no errors**, standalone-smoke exit 0. The bounds were raised *with* the migration, never bypassed: the migration IS the feature, and a pin exists to make drift loud, so dropping it to keep the number still would have made the gate lie.
```

The governing clause: **"The bounds were raised *with* the migration, never bypassed … dropping it to keep the number still would have made the gate lie."**

### 1.5 Exhaustive negative check — no doc restates this rule

`timeout60 grep -rniE "not a freeze|ratchet against unbounded|durable truth table|raises it with a record|never by dropping it|never silently bump|never be dropped to keep|legitimately moves it" docs/ .ledger/ AGENTS.md CLAUDE.md` returns **exactly one hit**, and it is §1.3 above. **`AGENTS.md` says nothing about the ratchet.** The rule lives *only* in the two test files plus one commit body.

---

## 2. SPEC / PLAN DOCS ON THE SHIP DIAL — AND ON A 33rd MIGRATION

### 2.1 Is there any doc discussing **adding a 33rd migration**?

**No document anywhere in `docs/` or `.ledger/` mentions "33rd"** (zero hits for the literal token `33rd` across both trees). But the *act* of adding the 33rd is discussed and in flight.

`docs/verbatim-goals.md:4239-4242` — the cycle that identified the 33rd migration as the next goal:

```
lookup needs a catalog/DDL decision — a new table, against the 32-migration
ship-dial ceiling. That is the next goal, and
it is a DECISION, not a lane.
```

Full surrounding passage, `docs/verbatim-goals.md:4236-4242`:

```
`mirrorPeerLookup()` reads `tf_channels` for negative ids — but **`tf_channels` is not a
catalog table** (`'tf_channels' in mirror-catalog.json` → `False`) and nothing in `src/`
writes it. The `channel` ctor routes to `tf_chats`, which has no `access_hash` column (the
one at `200002:89` is on `tf_chats_migrated_to`). So a channel hash has nowhere to land on the
curated surface. My refusal is honest and costs zero requests; closing it needs a catalog/DDL
decision — a new table, against the 32-migration ship-dial ceiling. That is the next goal, and
it is a DECISION, not a lane.
```

And the sibling refusal that shows the rule in negative form — `docs/verbatim-goals.md:4229-4233`:

```
wrong. It measured instead: TL `long`
decodes via `unpack('P')` to a signed 64-bit PHP int — 200000 random longs gave 50.0%
negative — so every possible value already fits a signed BIGINT. **The column is correct as
shipped and a TEXT/hex migration would have been WRONG**: `access_hash` is a `long`, not
`bytes`, so hex-encoding it would turn every lookup into a string compare and lose the index.
It declined to spend a ship-dial slot on a non-defect, and said why. Recorded hazard: the
stored value is the signed projection, so re-serialising needs `& 0xFFFFFFFFFFFFFFFF`.
```

**"It declined to spend a ship-dial slot on a non-defect"** — that is the rule applied as a *refusal*: a slot is spent only for a real defect, not on a speculative change.

### 2.2 Does any spec or plan discuss the ship dial itself?

Yes — 8 plan/spec files. Verbatim passages:

**`docs/superpowers/plans/2026-09-24-backup-store-remainder-design.md:377-378`**
```
- **Regen idempotence: NOT relevant** (no generated artifacts, no schema-catalog change —
  mission contract; the one new migration is curated ship dial via `teleframe:regenerate`).
```

**`docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md:166-168`**
```
**Idempotence/regen:** no generated artifacts, no schema-catalog change — regen gates are
explicitly NOT relevant (mission contract). New reversible provider bindings + config keys +
one migration only (curated ship dial via `teleframe:regenerate`).
```
> This is the **26→27 raise**, planned in advance in a spec. The precedent for raising-with-a-record.

**`docs/superpowers/plans/2026-09-13-schema-forensic-and-remediation.md:41`**
```
| `src/Laravel/Migrations/` | 16 files: 13 `tf_*` (incl. 228 KB `tf_routes`, ~600 tables) + 3 ops tables | **the only shipped surface** (provider `loadMigrationsFrom` + ship dial) |
```

**`docs/superpowers/plans/2026-09-13-schema-forensic-and-remediation.md:72`**
```
So today: the mirror pipeline **works and is deterministic** (proven above), but its output is
committed **nowhere**, its catalog is ~4% complete, and its consumers (`SchemaRegenerator`,
ship dial, `UpdateIngestor`, `RouteIdempotency`, golden tests) all still target the old tf_* design.
```

**`docs/superpowers/plans/2026-09-13-schema-forensic-and-remediation.md:79`**
```
- Ship dial (`SchemaRegenerator::shipMigrations`) and provider `loadMigrationsFrom` only know the tf_* files.
```

**`docs/superpowers/plans/2026-09-13-schema-forensic-and-remediation.md:130`** (a *proposed* future — never executed; the mirror was purged instead)
```
- Ship dial → mirror migrations only; `src/Laravel/Migrations/` = single 16-file tf_* set removed.
```

**`docs/superpowers/specs/2026-09-09-data-core-gap-analysis.md:110`**
```
**G7 — Constraints never reach the persistence truth layer.**
Evidence: DB constraints exist only as migrated DDL; `MirrorFactWriter` merely *catches* FK/NOT-NULL violations as ingest clues (`MirrorFactWriter.php:46-48`). The 24 curated migrations are hand-dialed. Why: "declare once, generate migration" is the verbatim's own example (`:61` "if you know you need to store user you can make migration"). Risk: **must not** disturb the curated ship dialect / W-04 purge allow-list (`SchemaRegenerator.php:146-153`). Effort M, risk H — defer beyond first slice.
```

**`docs/superpowers/specs/2026-09-09-data-core-gap-analysis.md:170-173`**
```
7. **Migration coupling:** should constraint declarations eventually drive
   migration DDL (verbatim `:61` example) even though that risks the curated
   24-migration ship dialect? (Default: no in first slice.)
```

**`docs/superpowers/plans/2026-09-20-relay-obfuscated2-fix-handoff.md:102-105`** — **the 22→23 raise, documented as a gate failure that was fixed at the source**
```
  deps aws-sdk/temporal) was NOT touched; two gate failures caused by their
  untracked migration were fixed at the source:
  - `2026_09_20_000100_create_tf_store_tables.php` — PK string columns must be
    `string('id', 255)`, were 191 → fixed; curated-dial count pinned 22 → 23.
  - `StreamSealer::$pendingHeader` — dead property (onlyWritten) → removed.
```

**`docs/superpowers/plans/2026-09-08-phase2-module-merge.md:7`** (historical, pre-consolidation; counts are obsolete)
```
**Architecture:** Modules land literally at `src/Teleframe/*` per spec §5. Namespaces stay single-segment (`MeRezaRezaei\Teleframe\Ingest\...`, not `Teleframe\Teleframe\...`) via a broad PSR-4 root; the pre-existing specific roots (`Core`, `Bot`, `Laravel`, `Schema`) keep winning by longest-prefix. The `Schema` mirror generator folds into the existing `src/Schema/` namespace (`Generator\`, `Eloquent\`), the regenerated tree stays at the package root `generated/` under `MeRezaRezaei\Teleframe\Schema\Generated\`, and the curated dial stays at root `migrations/`. `TeleclientServiceProvider` is dissolved into teleframe's single `TeleframeServiceProvider`. The public face class survives Phase 2 as `MeRezaRezaei\Teleframe\Teleclient` (transitional; the composed `Teleframe` facade is Phase 3's deliverable).
```

**`docs/superpowers/plans/2026-09-08-phase2-module-merge.md:105`** (the "112 curated dial" figure is **pre-purge and long obsolete**)
```
- [x] **Step 5: Regenerate in place.** Port `bin/regenerate` (`require` stays `../vendor/autoload.php`; the `use MeRezaRezaei\Teleclient\Schema\RegenerateCommand` → `MeRezaRezaei\Teleframe\Laravel\Console\RegenerateCommand`; `Application('teleframe', '1.0.0')`; input line `teleframe:regenerate`). Run `php bin/regenerate --ship`. Commit the full regenerated `generated/` (Models, Data/, Factories, migrations, `schema-manifest.json` — now under `MeRezaRezaei\Teleframe\Schema\Generated\`) + `migrations/` (112 curated dial). `generated/` and `migrations/` are NOT gitignored in teleframe, so they are committed (same as teleclient did).
```

**`docs/superpowers/plans/2026-09-08-phase2-module-merge.md:84`**
```
### Task 1: Foundation + Schema mirror layer (composer, autoload, config, CI, generator layer, regenerated tree, curated dial)
```

**`docs/superpowers/plans/2026-09-07-phase0-standalone-foundation.md:459-463`**
```
    /**
     * Run the generated migrations into the (test) connection: the
     * curated dial plus the off-dial entity anchors. Idempotent
     * (Laravel migrate).
     */
```

**`docs/superpowers/plans/2026-09-09-data-core-metamodel-design.md:260`** — a *different* "curated dial" (the method/validator one, not the migration one)
```
    [ValidatorGenerator::class,'Validators'],   // NEW — reads DeclarationRegistry + curated dial
```

**`docs/superpowers/plans/2026-09-09-data-core-metamodel-design.md:399`**
```
- **Scale:** 2317 type DTOs would mean 2317 validators — the curated dial defaults narrow; a `--all` flag stays a later decision.
```

**`docs/superpowers/plans/2026-08-28-method-layer-schema-pipeline.md`** — 4 hits, all the *method* dial (`src/Schema/config/curated-methods.json`), **not** the migration dial:
- `:5` — `... curated dial in \`src/Schema/config/curated-methods.json\`, commands \`teleframe:schema-audit\` / \`teleframe:schema-update\`.`
- `:60` — `config/curated-methods.json                       (T4 curated dial)`
- `:523` — `- [x] **Step 1: Curated dial + failing test**`
- `:690` — `- Spec §C: derived artifacts (T1/T2), TelegramMethod+Registry (T3), generated builders + curated dial (T4), dispatch invoker separation (T7). §D: update/audit (T5), skills (T6). ✓`

**`docs/superpowers/plans/2026-09-25-consolidation-and-package-readiness.md:73-76`** — "ceiling" used of the *method* dial, not migrations
```
**B6 — The declared-but-unreachable.** Any capability the verbatim names that is
partial (e.g. the "whatever telegram activity needed" ceiling, the Passport host
routes) must either be finished or stated as a boundary in the README. An integrator
must not discover a limit by reading source.
```

**`docs/superpowers/specs/2026-09-14-mtproto-reverse-engineering-verbatim-clarification.md:21`** — the purge that removed the mirror migrations
```
- **Task 0 (purge) — LANDED + PUSHED.** Commit `f360e9bb` (feat/nf5-mirror-reverse-engineering): `git rm` 851 generated mirror artifacts + 13 legacy `tf_*` migrations; `SchemaRegenerator::mirror()` stage removed; generator-machinery (`MirrorCatalog`, `MirrorTableResolver`, `MirrorMigrationWriter`, models/DTM writers, generators command, `src/Schema/Generator/*`) deleted with `git rm`; tests that pinned the mirror surface re-baselined/removed. Ledger ruling (sealed earlier): extension surface stays BANNED
```

---

## 3. COUNT HISTORY — 29→30, 30→31, 31→32 (and everything before)

**The complete, authoritative raise history is a comment block in `tests/Schema/MySqlDialPortabilityTest.php:59-98`, mirrored in `tests/Schema/ShipDialGoldenTest.php:52-88`.** No `docs/` file records 29→30, 30→31, or 31→32 at all.

### 3.1 `tests/Schema/MySqlDialPortabilityTest.php:59-98` — verbatim

```php
    // Raised 28 -> 29 by the first-release session-revocation work
    // (2026-09-27): revoked_at on telegram_accounts is the marker that
    // distinguishes "this account needs re-login" from "this account is fine",
    // which nothing could tell before. A durable truth a first-release host
    // needs, so the bound moves WITH the migration rather than the migration
    // being dropped.
    // Raised 29 -> 30 by Cycle 31 (2026-09-29): the nine mirror-catalog tables
    // (tf_reactions, tf_forum_topics, tf_story_items, tf_wallpapers,
    // tf_saved_reaction_tags, tf_message_entities, tf_message_medias,
    // tf_message_actions, tf_dialog_filters) plus their synthetic-key child
    // tables, which the ingest path resolves by name and had never created.
    // Raised 30 -> 31 (2026-09-29, the rich-message child):
    // 2026_09_29_000200_create_tf_messages_rich_message_table.php. A mirror
    // child SYNTHESIZED by MirrorTableResolver from tf_messages'
    // `["rich_message","FK→RichMessage"]` entry rather than a catalog JSON
    // key, so MirrorCatalogShipsInMigrationsTest's name-set assertion could
    // not see it, while decomposeChildren() writes a row for it on the first
    // `message` carrying rich_message:flags2.13 and no migration had created
    // the table — no-such-table on a host whose migrate returned green.
    // Raised 31 -> 32 (2026-09-29, the search index):
    // 2026_09_29_000300_create_tf_message_search_table.php. tf_message_search
    // is the inverted index behind MessageSearchQuery, which until then ran a
    // leading-wildcard LIKE that no index can serve — a full scan of the whole
    // message history on every search. A new TABLE was required (not a new
    // index on tf_messages) because a B-tree cannot serve a leading '%'.
    //
    // None of the four anti-patterns apply to it, by construction:
    //   - MySQL-1101: it has no TEXT column at all.
    //   - MySQL-3780: account_id is unsignedBigInteger.
    //   - MySQL-1059: it declares no ->foreign() at all, so no auto FK name
    //     can be generated, let alone exceed 64 chars.
    //   - MySQL-1170: the indexed column is string('token', 255), NOT text —
    //     which is the whole reason it is 255 and not text, since a TEXT column
    //     cannot be part of a MySQL index key.
    private const CURATED_DIAL_COUNT = 32;
```

### 3.2 `tests/Schema/MySqlDialPortabilityTest.php:41-58` — the earlier raises and the two-pin contract

```php
    /**
     * Exactly 26 files in the curated dial as of 9f71e3dc (cycle-11 backup-store
     * remainder added the tf_store_backup_runs run ledger + the peer_type column
     * on tf_store_buckets):
     *   - 20 hand-authored tf_* domain migrations (incl. tf_store tables,
     *     incl. the tf_accounts runtime account registry, incl. the
     *     backup-store run ledger + peer_type alter)
     *   -  5 app-owned migrations (user_bindings, telegram_apps,
     *     telegram_accounts, add_user_id_to_telegram_accounts,
     *     tg_update_routing)
     *   -  1 cross-domain FK wiring (2026_09_14_299999_create_tf_foreign_keys)
     * ShipDialGoldenTest asserts the same set within 16..28 bounds; this
     * pins the count so a regenerate/curation slip changes the number.
     *
     * Raised 26 -> 27 by Cycle 17 (2026-09-25): the durable backfill cursor
     * ledger, tf_backfill_cursors (2026_09_25_000300), is what lets the "full
     * account history" crawl reach message id 1 across restarts. This pin
     * exists to make a count change LOUD, so a new curated migration must
     * move it deliberately — never be dropped to keep the number still.
     *
     * Raised 27 -> 28 by Version One (2026-09-26): Telegram Passport
     * authentication provenance on tl_user_bindings (passport_fields,
     * passport_verified_at). This pin is the SECOND of two — ShipDialGoldenTest
     * carries the same bound — and it caught the omission, because raising only
     * the golden test's bound left this one red on 28 files. Two pins guarding
     * one number is the correct redundancy: neither is a silent single point.
     */
```

### 3.3 `tests/Schema/ShipDialGoldenTest.php:88` — the hard ceiling assertion

```php
        self::assertLessThanOrEqual(32, $files, 'curated dial must stay under 33 migrations total');
```

### 3.4 Corroborating git history (oldest→newest on the two pin files)

```
a490e5fe three gates that could not fire, and one claim that was not true
0a61f41b the search was a full scan of the operator's whole message history
98897a39 the one table the writer built and no migration created
380aff82 the ingest path reached nine tables no shipped migration creates
50807758 the curated-dial ratchet and the gate that reported a real command as missing
78017822 feat(schema): stop advertising 36 methods this client cannot send
d178f70a feat(passport): V1.5 — make require_verified mean something, record auth provenance
1ae003ec docs: append CR-17 gate receipt and the branch-consolidation discharge
f94eecf6 refactor: verbatim-archive honesty, local reclamation, durable backfill cursor
9fc32098 Curated ship dial: pin 26 with backup-store migrations (run ledger + peer_type alter)
5bc1ab3e fix: apply the WIP-lane patches (W-07, W-12, W-13, W-14, W-15, W-37..W-41)
76d0fc38 relay(vault): auth shim + daemon auto-registration + read-only scoping
506f5bc7 feat(store): TStore archive wave 9 — media hash indexing + live UpdateStored listener
70588ec8 test(schema): guard curated dial against MySQL portability regressions (SA-G)
bae25a9e fix(schema): reinstate mirror write-path metadata infra; re-baseline ShipDial band to curated dial
ae141cbf refactor(schema): disable MigrationGenerator in regenerate; re-baseline schema goldens to purged reality (0 tables/FKs, no mirror, curated ship dial)
```

Note commit subject `9fc32098` — **"Curated ship dial: pin 26 with backup-store migrations"** — the raise and the migration are in **one commit**, the physical form of "raised WITH the migration."

### 3.5 Earlier count history in `docs/` (22, 23, 24, 26, 27)

| Count | `file:line` | Verbatim |
|---|---|---|
| 22 | `docs/subagents/ses_f56eb4e1effe1EaBGBKn2fYk95.md:22` | `- **Dial count:** exactly 22 (16 curated tf_* + 5 app-owned + 1 cross-domain FK wiring at \`299999\`), documented constant.` |
| 22→23 | `docs/superpowers/plans/2026-09-20-relay-obfuscated2-fix-handoff.md:104` | `- \`2026_09_20_000100_create_tf_store_tables.php\` — PK string columns must be\n    \`string('id', 255)\`, were 191 → fixed; curated-dial count pinned 22 → 23.` |
| 23→24 | `docs/subagents/ses_f3819b3dbffewEJdgon7n5s79v.md:25` | `- \`tests/Control/AccountLifecycleObserverTest.php\`, \`tests/Laravel/Models/TfAccountTest.php\` (ArrayRedis double). Fixed 7 phpstan level-5 findings + bumped the curated-dial count pin 23→24 in \`tests/Schema/MySqlDialPortabilityTest.php\`.` |
| 22 (WIP) | `.ledger/wip.md:16` | `\`SchemaRegenerator::shipMigrations()\` (\`src/Schema/Generator/SchemaRegenerator.php:150-181\`) does \`removeTree($dir)\` — wipes \`src/Laravel/Migrations/\` — then repopulates it from the TL-generated migration set plus exactly the 4 filenames in \`APP_OWNED_MIGRATIONS\` (user_bindings, telegram_apps, telegram_accounts, add_user_id_to_telegram_accounts). The WIP adds a **hand-authored** migration \`2026_09_22_000100_create_tf_accounts_table.php\` into that curated dir (untracked \`wip/src/Laravel/Migrations/…\`) and bumps \`MySqlDialPortabilityTest\` to \`CURATED_DIAL_COUNT = 24\`, but **never adds the filename to \`APP_OWNED_MIGRATIONS\` and touches nothing in \`src/Schema/\`** (verified: the 21-file patch contains no \`Schema/Generator\` hunk).` |
| 24 | `docs/evidence/2026-09-23-fixwave-regen.md:74` | `Count: **24** (matches the curated ship dial).` |
| 24 | `docs/verbatim/2026-09-24-notes.md:4609` | `>   - src/Laravel/Migrations/ — curated ship dialect (24 tf_* migrations, APP_OWNED_MIGRATIONS).` |
| 24 | `docs/superpowers/specs/2026-09-09-data-core-gap-analysis.md:110` | `The 24 curated migrations are hand-dialed.` |
| 25→0 (purge) | `docs/superpowers/specs/2026-09-14-teleframe-nf5-golden-rebaseline-seam.md:14` | `   the mirror-section count pins 37/400/400->0 and migration count 25->0? (mirror purged),` |
| 26 | `tests/Schema/ShipDialGoldenTest.php:26` | `alter (2026-09-24, 9f71e3dc) — 26 curated files today. The cap bounds` |
| 26→27 | `docs/verbatim-goals.md:1155` | see §1.4 above |
| **29** | `docs/verbatim.md:4266` and `docs/verbatim/2026-09-29-notes.md:1141` | `> READ-ONLY. Do NOT write/edit any file. Do not \`git add\`/\`commit\`/\`push\`/\`checkout\`/\`stash\`. Do not touch \`AGENTS.md\`. Do not re-report what \`git log --oneline -4\` describes (a \`revoked_at\` migration was added; the curated-dial ratchet is 29).` |
| **32** | `docs/verbatim-goals.md:4240-4241` | `...closing it needs a catalog/DDL\ndecision — a new table, against the 32-migration ship-dial ceiling.` |

**Note on the 29 hit:** this is the only place `docs/verbatim.md` touches the migration ratchet, and it is **not a rule** — it is an anti-redundancy instruction inside a dispatch prompt ("do not re-report what `git log` already describes"). **Record, not instruction.**

---

## 4. IS THE RATCHET A FREEZE OR MAY IT MOVE? — DOCTRINE/ADR SEARCH

**There is no ADR, no doctrine document, and no `docs/decisions.md`.** The doctrine is carried entirely by three artifacts:

| Artifact | Says | Verdict |
|---|---|---|
| `tests/Schema/ShipDialGoldenTest.php:79-81` | `"a ratchet against unbounded migration growth, not a freeze — a new durable truth table legitimately moves it, and the value must be raised WITH the migration, never by dropping it."` | **MAY MOVE.** Explicitly not a freeze. |
| `tests/Schema/ShipDialGoldenTest.php:27` | `"The cap bounds hand-authored curation; a legitimate addition raises it with a record."` | **MAY MOVE**, with a written record. |
| `docs/verbatim-goals.md:1155` | `"The bounds were raised *with* the migration, never bypassed … dropping it to keep the number still would have made the gate lie."` | **MAY MOVE**, never bypassed. |
| git body `50807758` | `"a new durable truth table legitimately moves it, and the value must be raised WITH the migration, never by dropping it."` | **MAY MOVE.** |

**But `assertLessThanOrEqual(32, …)` at `ShipDialGoldenTest.php:88` is mechanically a hard ceiling on the file count** — a 33rd file fails it until the literal is edited. The ceiling is soft *by contract*, hard *by implementation*.

### 4.1 The "record" requirement, concretely

Every historical raise shipped a **multi-line comment in BOTH pin files** naming: the new migration file, the date, the cycle/session, and the durable-truth justification. The three most recent:

- **29→30**, `ShipDialGoldenTest.php:62-70`:
```
        // Raised 29 -> 30 by Cycle 31 (2026-09-29): the nine mirror-catalog
        // tables nothing created (tf_reactions, tf_forum_topics, tf_story_items,
        // tf_wallpapers, tf_saved_reaction_tags, tf_message_entities,
        // tf_message_medias, tf_message_actions, tf_dialog_filters) plus their
        // synthetic-key child tables. MirrorCatalog::tableForCtor() resolves a
        // ctor to one of these names and inserts with no existence check, so
        // their absence turned a green migrate into a runtime no-such-table on
        // the first update carrying any of them. Guarded by
        // MirrorCatalogShipsInMigrationsTest.
```
- **30→31**, `ShipDialGoldenTest.php:71-78`:
```
        // Raised 30 -> 31 (2026-09-29, the rich-message child): tf_messages_rich_message
        // is a mirror child SYNTHESIZED by MirrorTableResolver from
        // tf_messages' `["rich_message","FK→RichMessage"]` entry, not a catalog
        // JSON key, so the catalog-name assertion could not see it — while
        // MirrorFactDecomposer::decomposeChildren() writes a row for it on the
        // first `message` update carrying rich_message:flags2.13, and no
        // shipped migration created the table. Guarded by
        // MirrorCatalogShipsInMigrationsTest::test_every_write_reachable_child_table_is_created_by_a_shipped_migration.
```
- **31→32**, `ShipDialGoldenTest.php:82-88`:
```
        // Raised 31 -> 32 (2026-09-29, the search index): tf_message_search, the
        // inverted index that replaced MessageSearchQuery's leading-wildcard
        // LIKE. That LIKE was a guaranteed full scan of tf_messages — the largest
        // table a real host owns — and NO index can serve a leading '%', so the
        // only way to make message search sublinear was a new table, not a new
        // index on the old one.
        self::assertLessThanOrEqual(32, $files, 'curated dial must stay under 33 migrations total');
```

**Pattern to copy for the 33rd:** name the file, the date, the cycle, the durable-truth reason, and — where applicable — the named guarding test.

---

## 5. DOCUMENT PROVENANCE CLASSIFICATION

### 5.1 Byte-for-byte VERBATIM ARCHIVE — **record, not instruction**

| File | Nature |
|---|---|
| `docs/verbatim.md` (431 KB) | Raw operator words. The **only** ratchet mention is `:4266` — an anti-redundancy note inside a dispatch prompt. **Record.** |
| `docs/verbatim/2026-09-29-notes.md` | Dated copy of the above; `:1141` identical. **Record.** |
| `docs/verbatim/2026-09-27-notes.md` | `:1709`, `:1844` — "receipt ratchet" hits, a **different** ratchet (the credential-guard two-receipt honesty assertion). **Record.** |
| `docs/verbatim/2026-09-25-notes.md` | `:982-1004`, `:2290-2312`, `:5533-5555`, `:7179-7201` — "cost ceilings" (goal-budget doctrine, unrelated). `:8265` — "the curated list stops being the ceiling" (the **method** dial). `:4558`, `:4609`, `:4620`, `:4661` — architecture-inventory lines. `:5158`, `:5308`, `:5344`, `:5517` — gate lists naming the dial goldens. **Record.** |
| `docs/verbatim/2026-09-24-notes.md` | `:950-972`, `:1839-1861`, `:2767-2789`, `:4228-4250` — "cost ceilings". `:4558`, `:4609`, `:4620`, `:4661` — inventory. **Record.** |
| `docs/verbatim/2026-09-04-package-decomposition.md` | `:56` — `> When in doubt between two paths, take the heavier one. The ratchet is` — **a different ratchet** (effort escalation), not migrations. **Record.** |
| `docs/verbatims/teleframe-vision.md` | Zero hits. |
| `docs/verbatim-coverage.md`, `docs/verbatim-report.md` | `:285`, `:297` — "dial 101" (a Telegram error code), not the migration dial. **Record.** |

### 5.2 `.ledger/` — historical audit record (2026-09-23/25), **stale, not instruction**

`.ledger/` is dated 2026-09-23 → 2026-09-25. Every count in it is obsolete.

`.ledger/wip.md:16` — the W-04 purge hazard, **the single most important ledger passage for the dial's integrity**:
```
`SchemaRegenerator::shipMigrations()` (`src/Schema/Generator/SchemaRegenerator.php:150-181`) does `removeTree($dir)` — wipes `src/Laravel/Migrations/` — then repopulates it from the TL-generated migration set plus exactly the 4 filenames in `APP_OWNED_MIGRATIONS` (user_bindings, telegram_apps, telegram_accounts, add_user_id_to_telegram_accounts). The WIP adds a **hand-authored** migration `2026_09_22_000100_create_tf_accounts_table.php` into that curated dir (untracked `wip/src/Laravel/Migrations/…`) and bumps `MySqlDialPortabilityTest` to `CURATED_DIAL_COUNT = 24`, but **never adds the filename to `APP_OWNED_MIGRATIONS` and touches nothing in `src/Schema/`** (verified: the 21-file patch contains no `Schema/Generator` hunk).
```
> **Live hazard, still true:** any new hand-authored migration not registered in `APP_OWNED_MIGRATIONS` (`tests/Schema/ShipDialGoldenTest.php:40-46`) will be **permanently deleted** by the next `php bin/regenerate --ship`. The new `2026_09_29_000400_create_tf_chats_access_hash_table.php` is a hand-authored file in that dir — this check applies to it.

`.ledger/wip.md:45`:
```
- **LOW-1 docs drift**: `docs/verbatim.md` "Latest verbatim — full copy" (2026-09-20, 37 entries) was replaced by the 2-entry 2026-09-22 copy. The per-day file `docs/verbatim/2026-09-20-…md` still exists (no data loss), but the index's "full copy" promise is now false. `MySqlDialPortabilityTest` docblock says "as of 601169cb" while its own class intro cites `24d7c60f`; and the new test name `test_curated_dial_has_exactly_24_migrations` repeats the count in a stub-name style — cosmetic.
```

`.ledger/fix-fa.md:70-76`:
```
## W-04 — `regenerate --ship` silently deletes hand-authored migrations (fixed)

Root cause: `shipMigrations()` did `self::removeTree($dir)` (wholesale wipe)
and re-wrote only the curated dial + a 4-file `APP_OWNED_MIGRATIONS` allow-list
as `$preserved` — every migration outside that list (routing-table and the
tenant `tf_accounts` migration included) was **silently deleted**. `ShipDialGoldenTest`
mirrors the allow-list contract; the W-04 victim was `tf_accounts`.
```

`.ledger/fix-fg.md:28-30` — the naming fix that stopped the count being baked into a test *name*:
```
- `fixes-fg-W37-verbatim-fullcopy-and-stub-name.patch` —
  `docs/verbatim.md`: 2026-09-22 entry count 2 → 3, header clarified to digest
  (full copy in `docs/verbatim/`); `tests/Schema/MySqlDialPortabilityTest.php`:
  `test_curated_dial_has_exactly_24_migrations` →
  `test_curated_dial_count_is_pinned`.
```
> This is why the assertion now reads the count from a **constant** (`CURATED_DIAL_COUNT`) rather than a test name — a design fix that makes the raise a one-line change.

`.ledger/tests.md:261-263`:
```
- **regeneration idempotence:** `tests/Schema/RegenerationGoldenTest.php`
  double-runs `bin/regenerate` and asserts deterministic identical output
  (7 tests / **3177 assertions**, runs in the Schema suite). `ShipDialGolden
  Test.php` + `MySqlDialPortabilityTest.php` cover the ship dial. Good.
```

`.ledger/round2/01-gates-hardrules.md:16` — a dead-invariant relaxation, unrelated to the count:
```
- The old rule (`first base column must be 'id' or 'peer'` by NAME) was dead code: the shipped curated dial keys tables on natural ids (`link`, `title`, `emoticon`, `peer`...) and thus internally violated its own invariant (commit message: "had drifted into dead code that the shipped catalog itself violated"). A predicate that rejects the real catalog runs never and protects nothing; the relaxed shape-level rule now actually executes and is test-covered.
```

`.ledger/arch.md:37` — a *different* ceiling (schema layer), and a **PASS / do-not-touch** ruling:
```
- Intentionality confirmed twice: AGENTS.md §Hard-rules states never "fix" it; `src/Core/Schema/SchemaLayer.php:17` comments the wire floor vs schema ceiling. **Gap is real, intended, correctly documented. PASS — do not touch.**
```

### 5.3 `docs/subagents/` — 14 files, session reports, **record, stale counts**

| `file:line` | Verbatim |
|---|---|
| `docs/subagents/ses_f2cd89a74ffec4FAw1tfcDS0F8.md:20` | `├── config/curated-methods.json    (652 B)  — the curated dial: 20 mtproto + 10 bot-http method names` |
| `docs/subagents/ses_f2cd89a74ffec4FAw1tfcDS0F8.md:28` | `│   ├── SchemaRegenerator.php      (338 ln) — orchestrator (model/DTO/factory + manifest gate + ship dial)` |
| `docs/subagents/ses_f2cd89a74ffec4FAw1tfcDS0F8.md:135` | `- **Artisan twin**: \`src/Laravel/Console/RegenerateCommand.php\` (75 ln), signature \`teleframe:regenerate\` with flags: \`--force\` (bypass ±30% ctor-drift gate), \`--schemas=\`, \`--out=\`, \`--ship\` (publish curated dial to \`<out>/src/Laravel/Migrations\`), **\`--prune\`** (with \`--ship\`: unlink stale GENERATED-banner migrations; default warns-and-leaves; never deletes allow-listed/hand-authored files).` |
| `docs/subagents/ses_f2cd89a74ffec4FAw1tfcDS0F8.md:149` | `| Migrations (shipped, hand-authored) | 24 files | curated dial (generator disabled) |` |
| `docs/subagents/ses_f321b30daffePMhCJRfa8oie1c.md:17` | `**Check 5 (MirrorCatalog relaxation): ACCEPTABLE.** The old id/peer-by-name rule was dead code the shipped curated dial already violated; natural-key tables (\`link\`, \`title\`, \`emoticon\`, \`peer\`) legitimately key on non-\`id\`/\`peer\` names. The new predicate still rejects empty-col and \`1:N child\` — the only degenerate first-Base shape — and \`FK→\`-leading is correct for fact tables. Not a real risk.` |
| `docs/subagents/ses_f40d28797ffe9j8Boh6D6GRJGQ.md:87` | `- **\`TlStory\` → \`tf_stories\` and \`TlWallpaper\` → \`tf_wallpapers\` have NO shipped migration** (src/Schema/Generated/Models vs the 22-file curated dial; \`ddlStories\`/\`ddlWallpapers\` exist in \`MigrationGenerator.php:305-342\` but the \`2026_09_14_*\` dial never emitted them — \`TtlJanitor.php:26\` confirms the purge was deliberate). No src code references these models outside generated factories, so it's latent — but instantiating either model on a default install throws "table not found".` |
| `docs/subagents/ses_f58fd807affeY2SAGfvH81wyDx.md:18` | `- Re-based both tests off the legacy generated surface (\`TlMessage\`, \`message_id\`/\`constructor_id\`/\`tl_data\`/\`message_text\`/\`created_at\`) onto the curated dial (composite PK \`(account_id, id)\`, \`peer_type\`/\`peer_id\` pair, \`date\` INTEGER, \`message\` TEXT), building queries off \`TfMessage\`.` |
| `docs/subagents/ses_f58fd807affeY2SAGfvH81wyDx.md:22` | `1. \`MessageSearchQuery::searchPgsql()\` reads a \`search_vector\` column that doesn't exist in the curated dial (zero tsvector/GIN defined) — PG track corrupt, belongs to SA-5/\`tests/Pg\`; needs a spec call.` |
| `docs/subagents/ses_f58e094f5ffeE8pXZ95KxEnnbL.md:18` | `- \`tests/Pg/PgTestCase.php\` (DOMAIN_TABLES → 16 curated parents), \`FullMirrorPgTest.php\`, \`DeferredFkTest.php\` rewritten to the curated dial; no \`src/\` changes` |
| `docs/subagents/ses_f58e094f5ffeE8pXZ95KxEnnbL.md:22` | `2. \`MessageSearchQuery.php:35-36\` (\`search_vector\` / \`message_text\`) still references columns absent from the curated dial — not exercised by \`tests/Pg/\`, so flag-only for SA-4b; no fix invented.` |
| `docs/subagents/ses_f5717900fffeQW04GXgQHiAmL1.md:26` | `- \`since()\` — behavior unchanged (\`date >= cutoff\`, already correct); docblock now explicitly states it filters the **wire \`date\`** (unix epoch), NOT an ingest timestamp, and that the curated dial has no ingest-time column.` |
| `docs/subagents/ses_f5717900fffeQW04GXgQHiAmL1.md:50` | `- No \`created_at\` column for \`since()\` (curated dial has only wire \`date\`).` |
| `docs/subagents/ses_f40c2d43bffetpkgrCFQ7gETwd.md:87` | `- **Ingest truth tables**: curated dial — \`tf_messages\` / \`tf_messages_service\` (upsert on \`(account_id, id)\`, peer children) and \`tf_updates\` + hand-authored 1:1 children (\`UpdateIngestor.php:49-106\` constants, \`writeMessage\` :246-287, \`writeUpdate\` :296-314).` |
| `docs/subagents/ses_f595fb29affekD5yUjVKDv1pSh.md:15,17` | `**Commit:** \`a5f4da9f\` — test(ingest): re-point mirror-seam harnesses at the curated dial migration` / `**Tests:** The migrate re-point works everywhere (curated dial exits 0 in all 5 harnesses); the 5-file run is \`17 tests / 30 asserts / 9 errors / 2 failures\`, and \`RoutingPeerResolverTest\` is fully green (4/4) — the rest are blocked by three branch-level DEPTH ISSUEs, not the harness.` |

### 5.4 Other `docs/` — usage / current-facing

- `docs/user-client.md:154` — `//    same three routes above — the curated list is a convenience, never a ceiling.` (**method** dial)
- `docs/skills/telegram-schema-update/SKILL.md:119` — `  source or the curated dial, not the generator.` (**method** dial)
- `docs/what-has-been-done.md:18` — `- \`MethodRegistry\` (two JSON catalogs), \`SchemaDiffer\` audit, \`SchemaLayer\` resolver + cache salt (\`65d24b7d\`). Catalogs at \`src/Schema/schema/methods-{mtproto,botapi}.json\`; curated dial at \`src/Schema/config/curated-methods.json\`. (AGENTS.md previously cited \`schema/…\` — corrected to \`src/Schema/…\` in the 2026-09-21 management pass.)` (**method** dial)
- `docs/what-has-been-done.md:80` — `| 2026-09-12→16 | NF5 mirror reverse-engineering, curated dial, proxy + deep PSR-3, queries | \`ae141cbf\`, \`1a5b0c84\`, \`24d7c60f\`, \`f64b3da2\`, \`e531f346\` |`
- `docs/repo-status.md:35` — `| \`archive/2026-09-21/feat/nf5-mirror-reverse-engineering\` | NF5 golden re-baseline feature | mirror models, curated dial, MySQL live-proof |`
- `docs/schema/model-relation-gap.md:90` — `\`Schema::table\` to a table created earlier in the same curated dial), and each parent`
- `docs/evidence/2026-09-23-cycle8-session-seed.md:158` — `## Wave-4 integration trial — 2026-09-24 (full ship dial: 0001–0005 + seed bake)`
- `docs/skills/telegram-schema-update/SKILL.md:119` — above
- `docs/usage/integration.md:280,285,295,943`, `docs/usage/passport.md:279`, `docs/scaling.md:200`, `docs/test-reports/2026-09-23-senior-inspection-round2.md:144`, `docs/superpowers/specs/2026-09-27-credential-guard-{truncated,partial-clone}-detection.md`, `docs/superpowers/specs/2026-09-14-mtproto-reverse-engineering-verbatim-clarification-controller-seam.md:28` — **all "ceiling"/"ratchet" hits are UNRELATED** (backoff ceilings, DH exponent floor/ceiling, cache byte ceilings, rate-limit ceilings, and the *credential-guard two-receipt ratchet*).

---

## 6. UNRELATED "RATCHET" HITS (disambiguation — do not confuse)

The word **ratchet** is used in this repo for **three different mechanisms**. Only #1 is in scope.

| # | Mechanism | Where | Note |
|---|---|---|---|
| **1** | **CURATED_DIAL_COUNT — the migration-dial ratchet** | `tests/Schema/{ShipDialGoldenTest,MySqlDialPortabilityTest}.php`, `docs/verbatim-goals.md:1155/4241/4259`, `docs/verbatim.md:4266`, `docs/verbatim/2026-09-29-notes.md:1141` | **The subject of this sweep.** Currently **RED at 33/32.** |
| 2 | **Credential-guard two-receipt ratchet** | `docs/verbatim.md:1765`, `docs/verbatim.md:1900`, `docs/verbatim/2026-09-27-notes.md:1709`, `:1844`, `docs/superpowers/specs/2026-09-27-credential-guard-partial-clone-detection.md:191`, `docs/superpowers/specs/2026-09-27-credential-guard-truncated-repository-detection.md:69`, `:144`, `docs/verbatim-goals.md:1706`, `:2234` | Not migrations. `docs/verbatim.md:1765`: `> 5. **Keep the receipt ratchet honest.** … Do NOT weaken that assertion to make anything pass.` |
| 3 | **Method-dial "ceiling"** | `docs/verbatim.md:1981`, `docs/superpowers/plans/2026-09-25-version-one-readiness.md:273`, `docs/user-client.md:154`, `docs/verbatim/2026-09-25-notes.md:8265`, `docs/verbatim-goals.md:1168` | `docs/verbatim.md:1981`: `> 4. **Never fake reachability.** … **Widening the declared surface to make a number look better is the failure mode to avoid**, and the ledger has already caught this repo doing it once.` |

---

## 7. BOTTOM LINE — ANSWERS TO THE FOUR QUESTIONS

1. **Is there a doc stating the operator's rule for moving the ratchet?**
   **No document.** The rule exists in **code comments only** — `tests/Schema/ShipDialGoldenTest.php:79-81` ("a ratchet against unbounded migration growth, **not a freeze** — a new durable truth table legitimately moves it, and the value must be raised **WITH** the migration, **never by dropping it**") and `:27` ("a legitimate addition raises it with a record"), restated in git body `50807758` and in `docs/verbatim-goals.md:1155`. **`AGENTS.md` is silent.** This is a documentation gap.

2. **Does any spec/plan discuss adding a 33rd migration, or the ship dial?**
   **The ship dial: yes, 8 plan/spec files** (§2.2). **A 33rd migration: no doc uses the word "33rd"** — but `docs/verbatim-goals.md:4241` names it as *the next goal* against "the 32-migration ship-dial ceiling", and the working-tree Cycle 43 dispatch at `:4258-4260` **assigns the 33rd migration (`tf_chats_access_hash`) to lane `044bf6c8` together with the ratchet**. That migration is already on disk, untracked, and both gates are red.

3. **Does any doc record 29→30, 30→31, 31→32, and what happened?**
   **No `docs/` file records any of the three.** All three are recorded **only in code comments**: `tests/Schema/MySqlDialPortabilityTest.php:59-98` and `tests/Schema/ShipDialGoldenTest.php:62-88`.
   - **29→30** (2026-09-29, Cycle 31): nine mirror-catalog tables the ingest path resolved but no migration created → green `migrate` became a runtime no-such-table on the first update carrying a Reaction/Entity/ForumTopic/StoryItem/Wallpaper. Guarded by `MirrorCatalogShipsInMigrationsTest`.
   - **30→31** (2026-09-29): `tf_messages_rich_message`, a child *synthesized* by `MirrorTableResolver` from a `children` entry rather than a catalog JSON key — so the catalog-name assertion could not see it, while `decomposeChildren()` writes a row for it. Guarded by `MirrorCatalogShipsInMigrationsTest::test_every_write_reachable_child_table_is_created_by_a_shipped_migration`.
   - **31→32** (2026-09-29): `tf_message_search`, the inverted index replacing `MessageSearchQuery`'s leading-wildcard `LIKE` (a guaranteed full scan; no index can serve a leading `%`, so a new TABLE was required, not a new index).
   - Earlier: 22→23 documented at `docs/superpowers/plans/2026-09-20-relay-obfuscated2-fix-handoff.md:104`; 23→24 at `docs/subagents/ses_f3819b3dbffewEJdgon7n5s79v.md:25`; 26→27 at `docs/verbatim-goals.md:1155`; 27→28 and 28→29 in test comments + commit `50807758`.

4. **Any doctrine/ADR saying freeze-or-may-move?**
   **No ADR exists.** `docs/decisions.md` and `data/decisions.tsv` do not exist. The doctrine lives in `tests/Schema/ShipDialGoldenTest.php:79-81` — **may move, never by dropping the assertion, always with a written record.** Enforcement is mechanically a hard ceiling: `assertLessThanOrEqual(32, …)` at `ShipDialGoldenTest.php:88` and `CURATED_DIAL_COUNT = 32` at `MySqlDialPortabilityTest.php:99`, **two independent pins by design** ("neither is a silent single point", `MySqlDialPortabilityTest.php:55-58`).

---

## 8. TWO HAZARDS THE SWEEP SURFACED (read-only findings, no action taken)

1. **Both gates are red right now.** 33 files on disk vs 32 in both pins. `tests/Schema/ShipDialGoldenTest.php` + `tests/Schema/MySqlDialPortabilityTest.php` → `Tests: 12, Assertions: 53, Failures: 2.` The untracked `2026_09_29_000400_create_tf_chats_access_hash_table.php` is the 33rd.
2. **`APP_OWNED_MIGRATIONS` purge hazard (`.ledger/wip.md:16`, `.ledger/fix-fa.md:70-76`).** `SchemaRegenerator::shipMigrations()` does `removeTree($dir)` and re-populates only the curated dial plus the 5 filenames in `APP_OWNED_MIGRATIONS` (`tests/Schema/ShipDialGoldenTest.php:40-46`). **A hand-authored migration not registered there is permanently deleted by the next `php bin/regenerate --ship`** — which is exactly how `tf_accounts` was lost once. Whether the new `000400` file is at risk depends on whether it is generated into the dial or merely placed in the directory; I did not read `src/Schema/Generator/SchemaRegenerator.php` beyond the ledger's quotation, as that is outside the doc sweep.

**Nothing was modified. No migrations run. No `.env` read. No live gate touched.** The only command with side-effect risk was the two targeted static-file-scanning PHPUnit classes (they `glob()` migration files and assert string shapes; no DB, no connection — per `tests/Schema/MySqlDialPortabilityTest.php:20-21`: "this test READS SOURCE only — no schema builder, no database, no connection").
