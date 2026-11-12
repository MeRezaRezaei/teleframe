YOU ARE AT LEVEL L3. You are a READ-ONLY research agent. Your ONE job: determine EXACTLY how the "curated ship dial" ceiling works in the repo /home/me/Documents/projects/teleframe, and report it. You may spawn sub-agents at level L4 if useful.

RULES YOU OWE:
- READ-ONLY. Do NOT edit ANY file. Do NOT write files. Do NOT commit. Do NOT run migrations. Another agent owns those files and your edits would collide.
- DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Long suite = 900.
- Do not ask questions. Find and print.

DELIVERABLE — answer these precisely, with `file:line` citations and VERBATIM quoted comment text:

1. `tests/Schema/MySqlDialPortabilityTest.php` — the exact value and definition of `CURATED_DIAL_COUNT`. Quote the FULL comment block that explains what the number means and whether/how it is meant to move. Quote the assertion(s) that use it.

2. `tests/Schema/ShipDialGoldenTest.php` — how the golden set is pinned: is it a hardcoded list of filenames, a count, a hash, a fixture file, or a generated snapshot? If there is a fixture file, give its path and the exact lines that enumerate the current 32 migrations. Explain precisely what a reviewer would have to regenerate/update when a 33rd migration is added, and whether there is any SELF-REGENERATING mechanism (a script under bin/ or a test helper that rewrites it) versus a hand-maintained list.

3. Are there OTHER places in the repo (tests/, bin/, docs/, src/) that hardcode the migration count or the set of shipped migrations? Search for the literal `32` near migration/dial words, for filenames of any of the 32 migrations appearing in non-migration files, and for any constant like CURATED_DIAL_COUNT, SHIP_DIAL, DIAL_COUNT elsewhere. List every hit with file:line.

4. `docs/` — find any spec, plan, doctrine or ADR document that discusses the ship dial / curated dial / migration ceiling and says anything about whether the ratchet may be moved, and what the operator's rule for moving it is. Search for "ship dial", "curated dial", "CURATED_DIAL", "ratchet", "33rd", "ceiling" across docs/ (including docs/superpowers/specs/ and docs/superpowers/plans/). Quote the most relevant passages VERBATIM.

5. Read how the MOST RECENT migrations were added and how the ceiling tracked them — specifically `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php`, `2026_09_29_000200_create_tf_messages_rich_message_table.php`, `2026_09_29_000300_create_tf_message_search_table.php`. Quote their header comment blocks verbatim (the parts that talk about the catalog, provenance, or the dial). These three took the count from 29 to 32 — find whether there is a record (commit message, doc note, test comment) of how the dial ceiling was moved for each of them, and whether the moving was explicit/documented or silent. Use `git log --oneline -40` and `git log -p --follow` style inspection (bounded by timeout) on those files and on the two tests.

6. Verdict: is there a SANCTIONED, EXPLICIT mechanism to move the ceiling from 32 to 33 for one new REAL catalogued table? Name it exactly and quote the code/comment that sanctions it. Or state plainly that there is NO sanctioned mechanism and the only way would be an invented one.

Return a single structured markdown report with sections 1-6. Be exhaustive on quoted text — I need the verbatim comment blocks, not paraphrases. Do not modify anything.

I'll research this systematically. Let me start with the two test files and the git history in parallel.

32 migrations confirmed on disk. Let me read the two core test files and dispatch parallel research in parallel.

The ratchet doctrine is right there at lines 79-87. Now the core file plus parallel L4 research.

Need the top of that comment block plus the migration headers. Reading in parallel.

Now the git history — how the ceiling moved for each of the three migrations.

Each migration landed with a bump. Let me verify the exact diffs on the two dial tests in those three commits.

Now let me check the MirrorCatalog test's count pins while the L4 agents run.

Now collecting the two L4 research agents.

Both still running. Re-arming.

Critical finding to verify — let me confirm the 33rd file independently while collecting the second agent.

Confirmed independently: 33 files on disk, the 33rd untracked. Collecting the second agent.

Both agents complete. Verifying the one high-impact divergence claim myself.

Both L4 agents collected. Report follows.

---

# The "Curated Ship Dial" Ceiling — Complete Mechanism Report

**Repo:** `/home/me/Documents/projects/teleframe` · **Level L3, read-only** · **Nothing modified, no migrations run, no `.env` read, no live gate touched.**

## ⚠️ HEADLINE FINDING (verified twice, independently)

**The ceiling is ALREADY OVER — both gates are red right now.**

```
ls src/Laravel/Migrations/*.php | wc -l   →  33
git status --short → ?? src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php
```

The 33rd file is **untracked, another agent's in-flight work**. Both pins read 32, and both glob the directory, so both fail today. **The 32→33 move you are about to make is not prospective — it is pending.**

---

## 1. `MySqlDialPortabilityTest.php` — `CURATED_DIAL_COUNT`

**Value:** `32`, at `tests/Schema/MySqlDialPortabilityTest.php:99`. Directory at `:36`:

```php
private const MIGRATION_DIR = self::PACKAGE_ROOT.'/src/Laravel/Migrations';
```

### The FULL comment block, verbatim (`MySqlDialPortabilityTest.php:38-99`)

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

> **Note the deliberate structural detail:** the raises 26→27→28 sit inside the `/** */` docblock; raises 28→29 onward are **line comments** (`//`). The block was split mid-history. Semantically identical; it just shows the churn.

### The assertion (`:101-109`) — **exact equality**, the stricter of the two pins

```php
    public function test_curated_dial_count_is_pinned(): void
    {
        $files = glob(self::MIGRATION_DIR.'/*.php') ?: [];
        self::assertCount(
            self::CURATED_DIAL_COUNT,
            $files,
            'curated dial count drifted from '.self::CURATED_DIAL_COUNT.' files',
        );
    }
```

**Is it meant to move?** Yes — explicitly. `:54-56`: *"This pin exists to make a count change LOUD, so a new curated migration must move it deliberately — never be dropped to keep the number still."*

---

## 2. `ShipDialGoldenTest.php` — how the golden set is pinned

**Answer: it is a COUNT (a `glob()` + integer compare), plus a small hardcoded 5-name allow-list. There is NO fixture file, NO hash, NO generated snapshot, and NO self-regenerating mechanism.**

`tests/Schema/fixtures/` contains exactly **one** file: `mini.tl`. There is no enumeration fixture anywhere in the repo.

### The count pin (`ShipDialGoldenTest.php:48-89`) — verbatim

```php
    public function test_shipped_subset_count(): void
    {
        $files = self::migrationFiles(self::SHIP_DIR);
        self::assertGreaterThanOrEqual(16, $files, 'curated dial must have at least 16 migrations (16 curated + 5 app-owned)');
        // Bound raised 26 -> 27 by Cycle 17 (2026-09-25): the durable backfill
        // cursor ledger, tf_backfill_cursors (2026_09_25_000300), is what makes
        // the "full account history" crawl reach message id 1 across restarts.
        // Raised 27 -> 28 by Version One (2026-09-26): Telegram Passport
        // authentication provenance on tl_user_bindings (passport_fields,
        // passport_verified_at) — the recorded evidence that a host user
        // authenticated via Telegram, and with which verified field TYPES.
        // Raised 28 -> 29 by the first-release session-revocation work
        // (2026-09-27): revoked_at on telegram_accounts, the marker that tells
        // a host which accounts need re-login.
        // Raised 29 -> 30 by Cycle 31 (2026-09-29): the nine mirror-catalog
        // tables nothing created (tf_reactions, tf_forum_topics, tf_story_items,
        // tf_wallpapers, tf_saved_reaction_tags, tf_message_entities,
        // tf_message_medias, tf_message_actions, tf_dialog_filters) plus their
        // synthetic-key child tables. MirrorCatalog::tableForCtor() resolves a
        // ctor to one of these names and inserts with no existence check, so
        // their absence turned a green migrate into a runtime no-such-table on
        // the first update carrying any of them. Guarded by
        // MirrorCatalogShipsInMigrationsTest.
        // Raised 30 -> 31 (2026-09-29, the rich-message child): tf_messages_rich_message
        // is a mirror child SYNTHESIZED by MirrorTableResolver from
        // tf_messages' `["rich_message","FK→RichMessage"]` entry, not a catalog
        // JSON key, so the catalog-name assertion could not see it — while
        // MirrorFactDecomposer::decomposeChildren() writes a row for it on the
        // first `message` update carrying rich_message:flags2.13, and no
        // shipped migration created the table. Guarded by
        // MirrorCatalogShipsInMigrationsTest::test_every_write_reachable_child_table_is_created_by_a_shipped_migration.
        // The bound is a ratchet against unbounded migration growth, not a
        // freeze — a new durable truth table legitimately moves it, and the
        // value must be raised WITH the migration, never by dropping it.
        // Raised 31 -> 32 (2026-09-29, the search index): tf_message_search, the
        // inverted index that replaced MessageSearchQuery's leading-wildcard
        // LIKE. That LIKE was a guaranteed full scan of tf_messages — the largest
        // table a real host owns — and NO index can serve a leading '%', so the
        // only way to make message search sublinear was a new table, not a new
        // index on the old one.
        self::assertLessThanOrEqual(32, $files, 'curated dial must stay under 33 migrations total');
    }
```

> **This is the single most important line in the entire mechanism** — `ShipDialGoldenTest.php:79-81`, quoted in §6.

### The 5-name allow-list (`:40-46`) — **NOT the 32**

```php
    private const APP_OWNED_MIGRATIONS = [
        '2026_09_08_000100_create_tl_user_bindings_table.php',
        '2026_09_09_000200_create_telegram_apps_table.php',
        '2026_09_09_000201_create_telegram_accounts_table.php',
        '2026_09_14_000000_add_user_id_to_telegram_accounts_table.php',
        '2026_09_14_000001_create_tg_update_routing_table.php',
    ];
```

Enforced two ways: `:113-118` `assertFileExists` per name; `:120-141` asserts no `@generated` marker on these **or** on the `2026_09_14_2000*` curated family (`:132` `glob(self::SHIP_DIR.'/2026_09_14_2000*.php')`).

**The 32 are never enumerated anywhere.** The count is `count(glob('*.php'))` — see `:156-160`:
```php
    /** @return int count of *.php migration files in dir */
    private static function migrationFiles(string $dir): int
    {
        return count(glob(rtrim($dir, '/').'/*.php') ?: []);
    }
```

### What a reviewer must do to add a 33rd — precisely

**Two hand-edits, both in test files, both in the SAME commit as the migration.** Nothing else:

1. `MySqlDialPortabilityTest.php:99` — `32` → `33`, **and** prepend a `// Raised 32 -> 33 (...)` block naming the file, date, cycle and durable-truth reason.
2. `ShipDialGoldenTest.php:88` — `32` → `33` in `assertLessThanOrEqual`, **and** prepend the matching `// Raised 32 -> 33 (...)` block.

**Nothing to regenerate. No script rewrites either value** — confirmed: no `bin/` script, no test helper, no CI job. `bin/regenerate` is a thin artisan driver over `SchemaRegenerator::shipMigrations()`, which does `removeTree($dir)` and repopulates from the TL-generated set plus `APP_OWNED_MIGRATIONS` — **it never touches the two test files or either integer.** The docblocks are **hand-written change logs**, which is precisely why they have drifted (`MySqlDialPortabilityTest.php:39` still says *"Exactly 26 files"*; `:49` says *"16..28 bounds"*; `ShipDialGoldenTest.php:18-21` says *"21 total"*).

The **only** mechanical aid is historical: `.ledger/fix-fg.md:28-30` records renaming `test_curated_dial_has_exactly_24_migrations` → `test_curated_dial_count_is_pinned`, deliberately moving the number *out of the test name* into a constant.

---

## 3. Every other place that hardcodes the count or the set

### 3a. ENFORCING count pins — **two more, both derived from the shipped set**

| file:line | pin | breaks when |
|---|---|---|
| `tests/Schema/MirrorCatalogShipsInMigrationsTest.php:71` | `private const DEEP_UNSHIPPED_CHILD_COUNT = 206;` | a migration creates a depth-2+ mirror child |
| `tests/Mirror/BareDiscriminatorColumnTest.php:446` | `self::assertCount(8, $curated, 'the bare-discriminator gap changed size — re-derive it from the shipped migrations');` | a migration adds a bare discriminator column |

`MirrorCatalogShipsInMigrationsTest.php:295-302`:
```php
        self::assertSame(
            self::DEEP_UNSHIPPED_CHILD_COUNT,
            $deepMissing,
            'the dormant depth-2+ gap changed size (was '.self::DEEP_UNSHIPPED_CHILD_COUNT.' on 2026-09-29): '
            .'the resolver synthesized new deep children. They are still unwritten, but the count moving '
            .'means the DDL graph changed and the write path needs re-reading before anyone relies on this pin',
        );
```
`$deepMissing` is catalog-minus-`glob(SHIP_DIR.'/*.php')` (`:315`, `:395-396`) — **so it moves when you add a migration.**

`BareDiscriminatorColumnTest.php:443-445` comment: *"a growth here is a new bare column in a hand-authored migration and wants a human, not a constant edit."*

⚠️ **Neither is documented anywhere as a dial-count gate.** A lane raising 32→33 will meet these unexpectedly.

### 3b. ENFORCING set pins (hand-maintained filename lists — rename/delete only)

| file:line | entries |
|---|---|
| `tests/Schema/ShipDialGoldenTest.php:40-46` | 5 (app-owned) |
| `tests/Schema/ShipDialGoldenTest.php:91-105` / `:107-111` | 4 required stems / 2 required-absent stems |
| `tests/Mirror/UpdatesMirrorTest.php:82-95` | 2, `assertSame` on exact names |
| `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:69-76` | 7 |
| `tests/Ingest/RichMessageChildPlacesRowTest.php:61-66` | 4 |
| `tests/Laravel/TgViewTest.php:39-45` | 5, **extension-stripped** (different convention) |
| `tests/Store/ShippedStoreSchema.php:51` | 1 hard path |
| `tests/Mirror/RelationIntegrityTest.php:52` | 1 filename |
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:415-417` | 3 |

Plus **24 hard-path `require`s** across `tests/Laravel/`, `tests/Ingest/`, `tests/Identity/`, `tests/Vault/`, `tests/Control/` (full table in the L4 sweep). `tests/Pg/PgTestCase.php:38-55` `DOMAIN_TABLES` — 16 table names, `hasTable()` per name, PG-track only.

### 3c. ⚠️ `src/Schema/Generator/SchemaRegenerator.php:169-181` — the purge allow-list

```php
    /** Ship-exempt migrations the owning app checks in (ShipDialGoldenTest
     *  mirrors this contract): the ship purge must NEVER delete them.
     *  Mirrors ShipDialGoldenTest::APP_OWNED_MIGRATIONS plus the W-04
     *  victim tf_accounts migration (W-04 finding e: register the filename
     *  before merge). */
    private const APP_OWNED_MIGRATIONS = [
        '2026_09_08_000100_create_tl_user_bindings_table.php',
        '2026_09_09_000200_create_telegram_apps_table.php',
        '2026_09_09_000201_create_telegram_accounts_table.php',
        '2026_09_14_000000_add_user_id_to_telegram_accounts_table.php',
        '2026_09_14_000001_create_tg_update_routing_table.php',
        '2026_09_22_000100_create_tf_accounts_table.php',
    ];
```

**I verified this myself** — the two lists differ (6 vs 5), but the divergence is **deliberate and documented in the comment itself** ("plus the W-04 victim tf_accounts"). Not an accident. `shipMigrations()` wipes the dir (`.ledger/wip.md:16`); the purge protection is a `@generated`-banner check (`:186-188` `GENERATED_BANNER`) plus the allow-list at `:226`.

### 3d. Stale prose counts (NOT enforcing) — the traps

- `tests/Schema/MySqlDialPortabilityTest.php:39` `"Exactly 26 files …"` · `:42` `20 hand-authored` · `:45` `5 app-owned` · `:49` `"within 16..28 bounds"`
- `tests/Schema/ShipDialGoldenTest.php:18-21` `"21 total"` · `:26` `"26 curated files today"`
- **`tests/Ingest/Concerns/RunsMigrations.php:34`** — `"Migrate the shipped curated dial (112 migrations) plus …"` — **wrong by 79**
- `bin/prove-mysql-curated-dial.php:8` — `"migrate the full 22-file curated dial"` (assertion is `hasTable()` per name — name-enforcing, count-free)
- `tests/Pg/PgTestCase.php:16,86`, `tests/Pg/FullMirrorPgTest.php:19`, `tests/Concerns/RunsPostgresMigrations.php:16-18` (`"637 files, 3678 tables"` — purged generated set)
- `HANDOFF.md:59,62,76,85,180,301` — `"scans the 22 curated migration files"`
- `docs/schema/model-build-order.md:26-31` — `264` (a TABLE count, not files)

### 3e. Negative results, stated explicitly

- **No CI gate.** `.gitlab-ci.yml` (219 jobs) has no migration-count check; `:223-232` is the regen-idempotence job. **No `.github/workflows/` exists.** `composer.json:84-98` `verify` has no count step. `phpstan.neon.dist:10-13` excludes `src/Laravel/Migrations/**` wholesale.
- **No fixture, snapshot, or hash** enumerating the set. `src/Schema/Generated/schema-manifest.json` reads `"tables": []`, `"fk_count": 0` — carries no migration count.
- **No `bin/` script regenerates the golden set or the count.**

---

## 4. `docs/` — the doctrine, and where it is *absent*

### The operator's rule lives in CODE, not in docs

`grep` across `docs/` + `.ledger/` + `AGENTS.md` for the rule's distinctive phrasing returns **one** hit outside the test files. **`AGENTS.md` says nothing about the ratchet.** There is **no ADR**, and **`docs/decisions.md` / `data/decisions.tsv` do not exist**.

**Four statements of the rule, all verbatim:**

**(a) The canonical one** — `tests/Schema/ShipDialGoldenTest.php:79-81`:
```php
        // The bound is a ratchet against unbounded migration growth, not a
        // freeze — a new durable truth table legitimately moves it, and the
        // value must be raised WITH the migration, never by dropping it.
```

**(b) The class docblock** — `ShipDialGoldenTest.php:24-27`:
```php
 * Grown deliberately since: tf_store tables (2026-09_20, TStore), tf_accounts
 * runtime registry (2026_09_22), and the backup-store run ledger + peer_type
 * alter (2026-09-24, 9f71e3dc) — 26 curated files today. The cap bounds
 * hand-authored curation; a legitimate addition raises it with a record.
```

**(c) In a git body** — commit `50807758` *"the curated-dial ratchet and the gate that reported a real command as missing"*:
> `The migration ratchet moved 28 -> 29, in BOTH pins. … the ratchet comment in ShipDialGoldenTest is explicit about what to do in exactly this case: "a new durable truth table legitimately moves it, and the value must be raised WITH the migration, never by dropping it." … so the bound moved and both pins moved with it, leaving the redundancy that caught the omission in the first place intact.`

**(d) In a gate receipt** — `docs/verbatim-goals.md:1155`:
> `The bounds were raised *with* the migration, never bypassed: the migration IS the feature, and a pin exists to make drift loud, so dropping it to keep the number still would have made the gate lie.`

### The 33rd migration is already discussed in docs

`docs/verbatim-goals.md:4236-4242` (verbatim):
> `**tf_channels** is not a catalog table ('tf_channels' in mirror-catalog.json → False) and nothing in src/ writes it. … So a channel hash has nowhere to land on the curated surface. My refusal is honest and costs zero requests; closing it needs a catalog/DDL decision — a new table, against the 32-migration ship-dial ceiling. That is the next goal, and it is a DECISION, not a lane.`

And the sibling refusal showing the rule in **negative** form, `docs/verbatim-goals.md:4229-4233`:
> `**The column is correct as shipped and a TEXT/hex migration would have been WRONG** … It declined to spend a ship-dial slot on a non-defect, and said why.`

**A slot is spent only for a real defect, never speculatively.**

The working-tree Cycle-43 dispatch, `docs/verbatim-goals.md:4258-4260` — **note this is `M` (uncommitted), live instruction:**
> `- 044bf6c8 (L2, WRITE) — tf_chats_access_hash child migration + catalog + the mirrorPeerLookup channel branch + **the 32-migration ship-dial ratchet** (it will fail that gate; instructed to move the ratchet EXPLICITLY or stop and report, never silently bump).`

### Historical count records in `docs/` — 29→30, 30→31, 31→32 are recorded **NOWHERE in docs/**

All three exist **only as code comments**. Earlier raises: 22→23 at `docs/superpowers/plans/2026-09-20-relay-obfuscated2-fix-handoff.md:104`; 26→27 at `docs/verbatim-goals.md:1155`.

**A spec DOES show the sanctioned pattern** — the 26→27 raise was planned in advance, `docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md:166-168`:
> `**Idempotence/regen:** no generated artifacts, no schema-catalog change — regen gates are explicitly NOT relevant (mission contract). New reversible provider bindings + config keys + one migration only (curated ship dial via teleframe:regenerate).`

Other ship-dial mentions (all historical/stale counts): `docs/superpowers/plans/2026-09-13-schema-forensic-and-remediation.md:41,72,79,130`; `docs/superpowers/specs/2026-09-09-data-core-gap-analysis.md:110,170-173` (`"The 24 curated migrations are hand-dialed."`); `docs/verbatim/2026-09-24-notes.md:4609`; `.ledger/wip.md:16`, `.ledger/fix-fa.md:70-76`, `.ledger/fix-fg.md:28`, `.ledger/tests.md:261-263`.

**Provenance note:** `docs/verbatim.md:4266` is the only ratchet mention in the verbatim archive, and it is **not a rule** — it is an anti-redundancy instruction: *"Do not re-report what git log --oneline -4 describes (a revoked_at migration was added; the curated-dial ratchet is 29)."* **Record, not instruction.** The archive is byte-for-byte and must not be edited.

**Disambiguation — "ratchet"/"ceiling" name three unrelated mechanisms here:** (1) the migration dial; (2) the **credential-guard two-receipt ratchet** (`docs/verbatim.md:1765`: *"Keep the receipt ratchet honest. … Do NOT weaken that assertion to make anything pass."*); (3) the **method-dial "ceiling"** (`src/Schema/config/curated-methods.json` — `docs/verbatim.md:1981`: *"**Widening the declared surface to make a number look better is the failure mode to avoid**"*). Do not conflate.

---

## 5. How the three most-recent migrations were added, and how the ceiling tracked them

**All three landed in ONE commit together with the bump to BOTH pins.** Not silent — explicit, dated, and justified in-comment. `git show` confirms:

| commit | migration | diff on the two pins |
|---|---|---|
| `380aff82` *"the ingest path reached nine tables no shipped migration creates"* | `2026_09_29_000100_create_tf_mirror_gap_tables.php` | `CURATED_DIAL_COUNT = 29` → `30`; `assertLessThanOrEqual(29,…)` → `(30,…)` |
| `98897a39` *"the one table the writer built and no migration created"* | `2026_09_29_000200_create_tf_messages_rich_message_table.php` | `30` → `31`; `assertLessThanOrEqual(30,…)` → `(31,…)` |
| `0a61f41b` *"the search was a full scan of the operator's whole message history"* | `2026_09_29_000300_create_tf_message_search_table.php` | `31` → `32`; `assertLessThanOrEqual(31,…)` → `(32,…)` |

Each migration's file header is a substantial rationale block. Verbatim, `2026_09_29_000100_create_tf_mirror_gap_tables.php:8-13`:
```php
/**
 * NF5 mirror — the catalog tables no shipped migration created.
 *
 * `src/Schema/schema/mirror-catalog.json` declares 36 top-level tables. Until
 * this migration, 27 of them had a `Schema::create` in the shipped set and
 * nine did not: tf_dialog_filters, tf_forum_topics, tf_message_actions,
 * tf_message_entities, tf_message_medias, tf_reactions,
 * tf_saved_reaction_tags, tf_story_items, tf_wallpapers.
 *
 * Why that was a production outage and not a cosmetic gap: `MirrorIngesterFactory`
 * resolves a decoded TL constructor to a table name through
 * `MirrorCatalog::tableForCtor()` and inserts with NO existence check, …
```

`2026_09_29_000200_create_tf_messages_rich_message_table.php:8-12`:
```php
/**
 * NF5 mirror — `tf_messages_rich_message`, the one direct mirror child of a
 * catalog parent that the shipped dial never created.
 *
 * `mirror-catalog.json` declares `rich_message` on `tf_messages` as a child
 * fact (`["rich_message", "FK→RichMessage"]`). `MirrorTableResolver` materialises
 * that entry as a child table NAMED `{parent}_{field}`, …
```

`2026_09_29_000300_create_tf_message_search_table.php:9-13`:
```php
/**
 * TF-INV — the tf_message_search inverted index (one row per message token).
 *
 * Replaces the leading-wildcard LIKE in MessageSearchQuery. That query could
 * not be served by ANY index: a B-tree only helps a pattern with a known
 * prefix, so every search scanned the operator's entire message history — and
 * tf_messages is the largest table a real host owns, growing without bound.
```
…and it explicitly closes with the portability gate (`:55` `MYSQL PORTABILITY (MySqlDialPortabilityTest)`), which is why the `CURATED_DIAL_COUNT` comment got the four-anti-pattern addendum.

**Was the moving explicit or silent? Explicit.** Same commit, both pins, dated rationale comment, plus a commit body explaining the defect that justified the slot. `0a61f41b`'s body also records a **deferral being overturned**: *"The deferral reason recorded across four cycles — that the fix needs a migration on the file set Cycle 31 regenerates — was never true. … Four cycles went to a non-blocker."*

---

## 6. VERDICT — is there a SANCTIONED, EXPLICIT mechanism to move 32→33?

# ✅ YES. It is named, it is sanctioned in code, and it has a six-step precedent.

**The mechanism is the "raise-with-the-migration ratchet"**, sanctioned verbatim at `tests/Schema/ShipDialGoldenTest.php:79-81`:

```php
        // The bound is a ratchet against unbounded migration growth, not a
        // freeze — a new durable truth table legitimately moves it, and the
        // value must be raised WITH the migration, never by dropping it.
```

and qualified at `ShipDialGoldenTest.php:27`: *"a legitimate addition raises it with a record."*

**It is NOT an invented mechanism. It has been exercised six times** (26→27, 27→28, 28→29, 29→30, 30→31, 31→32), each in a single commit with the migration.

### The procedure, distilled from the six precedents

1. **Justify the slot by a durable-truth defect.** The three most recent: a green `migrate` that was a runtime no-such-table on first write; a resolver-synthesized child no migration created; a full table scan no index could serve. A non-defect is grounds to **decline** — `docs/verbatim-goals.md:4231`: *"It declined to spend a ship-dial slot on a non-defect."*
2. **`MySqlDialPortabilityTest.php:99`** — `32` → `33`, plus a `// Raised 32 -> 33 (<date>, <cycle>): <reason>` block.
3. **`ShipDialGoldenTest.php:88`** — `assertLessThanOrEqual(32,…)` → `(33,…)`, plus the matching comment block.
4. **Move both pins in the SAME commit.** `MySqlDialPortabilityTest.php:55-58`: *"Two pins guarding one number is the correct redundancy: neither is a silent single point."* Raising one alone is precisely the omission that `d178f70a` had to fix.
5. **Never satisfy the gate by weakening it** — deleting the assertion, widening the band, or dropping the migration. `docs/verbatim-goals.md:1155`: *"dropping it to keep the number still would have made the gate lie."*
6. **Check the two undocumented derived pins** (§3a): `MirrorCatalogShipsInMigrationsTest.php:71` (206) and `BareDiscriminatorColumnTest.php:446` (8). Neither is labelled as a dial gate; both move when a migration creates a deep child or a bare discriminator.

### Caveats you must weigh before acting

- **The move is already half-made.** `2026_09_29_000400_create_tf_chats_access_hash_table.php` is untracked on disk; the dial is 33; both gates are red. The correct action is to **complete the sanctioned ratchet for that migration**, not to start a new one — and it is another agent's in-flight file (`git status` also shows their dirty `mirror-catalog.json`).
- **Documentation gap.** No doc, spec, ADR or `AGENTS.md` line states this rule. It exists only in test comments, one commit body, and one gate receipt. If the rule is to survive, it belongs in a doc — that is a write, and outside my read-only remit.
- **Stale prose is everywhere** (`RunsMigrations.php:34` says 112; `MySqlDialPortabilityTest.php:39` says 26). Do not treat any of those numbers as the truth; `CURATED_DIAL_COUNT` and `assertLessThanOrEqual` are the only two that bite.

**Nothing was modified. No migrations run. No `.env` read. No live gate touched.** Both L4 sub-agents were read-only and collected.
