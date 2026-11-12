You are at LEVEL L4. You are a STRICTLY READ-ONLY research agent. Repo: /home/me/Documents/projects/teleframe

HARD RULES:
- READ-ONLY. Do NOT edit, create, or write ANY file. Do NOT commit. Do NOT run migrations. Do NOT run the test suite.
- Do NOT read `.env`. Do NOT run any live gate.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Use 30 for grep, 60 for git.
- Do not ask questions. Find and print.

TASK: Find EVERY place in the repo that hardcodes the shipped-migration count (32) or the SET of shipped migrations, OUTSIDE the files src/Laravel/Migrations/ itself.

The two files tests/Schema/MySqlDialPortabilityTest.php (has `CURATED_DIAL_COUNT = 32`) and tests/Schema/ShipDialGoldenTest.php (has `assertLessThanOrEqual(32, ...)`) are already known — report anything ELSE you find.

Search across: tests/, bin/, docs/, src/, .github/, .gitlab-ci.yml, composer.json, phpstan.neon*, pint.json, any *.sh, *.php, *.md, *.json, *.neon, *.yml.

Method — do all of these:
(a) grep for the literal `32` in files that also mention migration/dial/ship words nearby. Use:
    grep -rn --include=*.php --include=*.md --include=*.json --include=*.sh --include=*.yml --include=*.neon -E '(migration|dial|ship)' then look for 32 nearby. A practical approach: `grep -rn -E '32' tests/ bin/ src/ docs/ .github/ 2>/dev/null | grep -i -E 'migration|dial|ship|count'`  — but ALSO do a broader `grep -rn -w 32 tests/ bin/ src/ .github/` and filter by hand for anything count-like.
(b) grep for constants: `DIAL_COUNT`, `SHIP_DIAL`, `CURATED_DIAL`, `MIGRATION_COUNT`, `SHIPPED_`, `EXPECTED_MIGRATIONS`.
(c) grep for any migration FILENAME (without .php) appearing in a NON-migration file. The 32 filenames are in src/Laravel/Migrations/. Get them with `ls src/Laravel/Migrations/ | sed 's/\.php$//'` then grep each distinctive stem (e.g. `create_tf_messages_tables`, `create_tf_mirror_gap`, `create_tf_message_search`, `create_tf_messages_rich_message`, `create_tg_update_routing_table`) across tests/ bin/ src/ docs/ excluding src/Laravel/Migrations/.
(d) Look for a FIXTURE file or snapshot that enumerates the shipped migrations: check tests/Schema/fixtures/, tests/fixtures/, any *.json/*.txt/*.md fixture, and any file with a snapshot/golden naming convention.
(e) Check whether ANY script under bin/ or any test helper REGENERATES or rewrites the golden set / the count (search bin/ for regenerate, ship, dial, golden, snapshot).
(f) Check `.gitlab-ci.yml`, `.github/workflows/*`, and composer.json scripts for any migration-count gate.

For EVERY hit report `file:line` with a VERBATIM quote of the line and enough surrounding context to judge whether it is a real constraint (a gate that would fail) or incidental (a prose mention, a date, a line number).

DELIVERABLE: structured markdown report, exhaustive, with file:line for every hit. Explicitly state which of these are ENFORCING gates (would fail the build if the count changed) versus incidental mentions. Do not modify anything.

I'll start by surveying the migrations directory and running the searches.

Migrations dir has 33 files (not 32) — noted. Now targeted searches.

I have enough. Compiling the report.

# Shipped-Migration Count / Set Audit — `teleframe`

**Scope:** every non-`src/Laravel/Migrations/` location that pins, enumerates, or narrates the shipped migration **count** or **set**. Read-only; nothing modified.

## Headline finding first

**The repo is currently at 33 migration files on disk, and the two known pins say 32.**

```
git ls-files src/Laravel/Migrations/ -> 32   (tracked)
git ls-files --others --exclude-standard        -> +1   (untracked)
ls -1 src/Laravel/Migrations/*.php | wc -l       -> 33   (on disk)
```

The extra file is **untracked in the working tree**:

```
src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php
```

Both `tests/Schema/ShipDialGoldenTest.php` and `tests/Schema/MySqlDialPortabilityTest.php` glob `src/Laravel/Migrations/*.php`, which returns **33**, so **both gates are red right now** on a clean checkout + this untracked file. (I did not run phpunit — read-only — but the arithmetic is unambiguous: `glob('*.php')` sees the untracked file.) Whoever adds the 34th must raise both pins.

---

## 1. ENFORCING gates (would fail the build if the count/set changed)

### 1.1 `tests/Schema/MySqlDialPortabilityTest.php` — KNOWN

**`tests/Schema/MySqlDialPortabilityTest.php:99`**
```php
    private const CURATED_DIAL_COUNT = 32;
```

**`:101-108`** — the enforcement site:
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
`:36` `private const MIGRATION_DIR = self::PACKAGE_ROOT.'/src/Laravel/Migrations';`

**Exact-equality gate.** Any add or delete fails. Strictly stronger than the golden test.

Incidental (prose) hits in the same file: `:39` `"Exactly 26 files in the curated dial as of 9f71e3dc …"`, `:42` `- 20 hand-authored tf_* domain migrations`, `:45` `-  5 app-owned migrations`, `:48` `-  1 cross-domain FK wiring`, `:84` `// Raised 31 -> 32 (2026-09-29, the search index):`, `:85` `// 2026_09_29_000300_create_tf_message_search_table.php.` — these are the change-log narrative. **Not enforcing.**

### 1.2 `tests/Schema/ShipDialGoldenTest.php` — KNOWN

**`tests/Schema/ShipDialGoldenTest.php:88`**
```php
        self::assertLessThanOrEqual(32, $files, 'curated dial must stay under 33 migrations total');
```
Range gate (`assertGreaterThanOrEqual(16, …)` at `:51`). **Currently red at 33.**

**`:40-46`** — the SET pin, an allow-list of filenames that must exist:
```php
    private const APP_OWNED_MIGRATIONS = [
        '2026_09_08_000100_create_tl_user_bindings_table.php',
        '2026_09_09_000200_create_telegram_apps_table.php',
        '2026_09_09_000201_create_telegram_accounts_table.php',
        '2026_09_14_000000_add_user_id_to_telegram_accounts_table.php',
        '2026_09_14_000001_create_tg_update_routing_table.php',
    ];
```
Enforced at `:113-118` (`assertFileExists` per name) and `:120-141` (no `@generated` marker on them or on the `2026_09_14_2000*` curated family). **This list is 5 long — it is NOT the 32.** It is the app-owned subset.

Also enforcing in the same file (set-shape, not count): `:91-105` requires stems `create_tf_messages_tables`, `create_tf_users_tables`, `create_tf_stars_business_tables`, `create_tf_misc_tables`; `:107-111` requires `create_tl_route_tables` and `add_tl_foreign_keys` be ABSENT; `:143-154` requires the provider line `loadMigrationsFrom(dirname(__DIR__).'/Migrations')`.

### 1.3 **NEW — `src/Schema/Generator/SchemaRegenerator.php:174-181`** ⚠️ ENFORCING, and it is the highest-risk hit

```php
    private const APP_OWNED_MIGRATIONS = [
        '2026_09_08_000100_create_tl_user_bindings_table.php',
        '2026_09_09_000200_create_telegram_apps_table.php',
        '2026_09_09_000201_create_telegram_accounts_table.php',
        '2026_09_14_000000_add_user_id_to_telegram_accounts_table.php',
        '2026_09_14_000001_create_tg_update_routing_table.php',
        '2026_09_22_000100_create_tf_accounts_table.php',
    ];
```

`:169-173` docblock: *"Ship-exempt migrations the owning app checks in (**ShipDialGoldenTest mirrors this contract**): the ship purge must NEVER delete them."*

`:226` — `} elseif (in_array($name, self::APP_OWNED_MIGRATIONS, true)) {`

**This is the load-bearing one.** `shipMigrations()` does `removeTree($dir)` — it **wipes** `src/Laravel/Migrations/` — then repopulates from the allow-list. Its docblock says `ShipDialGoldenTest::APP_OWNED_MIGRATIONS` "mirrors this contract", but **they have already diverged: this list has 6 entries, the test's has 5.** `SchemaRegenerator` gained `2026_09_22_000100_create_tf_accounts_table.php` (W-04 finding e); `ShipDialGoldenTest` never got it. Nothing catches the divergence, because no test asserts the two lists are equal — they are both only ever checked one-sidedly (Regenerator: "must survive purge"; ShipDialGolden: "must exist on disk"). A `regenerate --ship` run would therefore be *unguarded* on the other 26 curated files, and no gate currently detects the drift between the two contracts.

`.ledger/wip.md:16` documents the same mechanism and warns that a hand-authored migration added without an `APP_OWNED_MIGRATIONS` entry is silently purged.

### 1.4 **NEW — `tests/Schema/MirrorCatalogShipsInMigrationsTest.php:71`** ⚠️ ENFORCING, and it is a *derived* count that moves when you add a migration

```php
    private const DEEP_UNSHIPPED_CHILD_COUNT = 206;
```
`:295-302`:
```php
        self::assertSame(
            self::DEEP_UNSHIPPED_CHILD_COUNT,
            $deepMissing,
            'the dormant depth-2+ gap changed size (was '.self::DEEP_UNSHIPPED_CHILD_COUNT.' on 2026-09-29): '
            .'the resolver synthesized new deep children. They are still unwritten, but the count moving '
            .'means the DDL graph changed and the write path needs re-reading before anyone relies on this pin',
        );
```

`$deepMissing` is computed as catalog-minus-**`glob(SHIP_DIR.'/*.php')`** (`:315`, `:395-396`). **So adding any migration that creates a depth-2+ mirror child drops this below 206 and fails.** This is a third pin on the shipped set, wearing a different hat.

Its siblings in the same file are **also enforcing and also derived from the shipped set**, but as *names*, not counts:
- `:87-111` `test_every_catalog_table_is_created_by_a_shipped_migration` — `assertSame([], $missing, …)` over `GAP_TABLES` (`:49-59`, the 9 previously-unshipped catalog tables).
- `:201-243` `test_every_write_reachable_child_table_is_created_by_a_shipped_migration` — `assertSame([], $missing, …)` over every depth-1 child.

### 1.5 **NEW — `tests/Mirror/BareDiscriminatorColumnTest.php:446`** ⚠️ ENFORCING, also derived from the shipped set

```php
        self::assertCount(8, $curated, 'the bare-discriminator gap changed size — re-derive it from the shipped migrations');
```
`:500-504` — `$curated` is derived by scanning `glob(__DIR__.'/../../src/Laravel/Migrations/*.php')`. Comment at `:443-445`: *"a growth here is a new bare column in a hand-authored migration and wants a human, not a constant edit."* **A new migration carrying a bare discriminator column breaks this.**

### 1.6 **NEW — `tests/Mirror/UpdatesMirrorTest.php:82-95`** ⚠️ ENFORCING set pin (narrow, 2 files)

```php
    public function test_seam_points_at_the_hand_authored_dial_files(): void
    {
        $paths = UpdateIngestor::entityMigrationPaths();
        self::assertCount(2, $paths);
        ...
        $names = array_map('basename', $paths);
        self::assertSame([
            '2026_09_14_200030_create_tf_updates_tables.php',
            '2026_09_14_200031_create_tf_channel_participants_tables.php',
        ], $names);
    }
```
Backed by `src/Teleframe/Ingest/UpdateIngestor.php:216-221` (`entityMigrationPaths()` returns exactly those 2 hardcoded paths). Renaming either migration fails.

### 1.7 **NEW — `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:69-76`** ⚠️ ENFORCING set pin (7 filenames)

```php
    private const MIGRATIONS = [
        '2026_09_09_000201_create_telegram_accounts_table.php',
        '2026_09_14_200010_create_tf_messages_tables.php',
        '2026_09_14_200011_create_tf_message_entities_tables.php',
        '2026_09_14_200012_create_tf_message_medias_tables.php',
        '2026_09_14_200030_create_tf_updates_tables.php',
        '2026_09_29_000200_create_tf_messages_rich_message_table.php',
        '2026_09_29_000300_create_tf_message_search_table.php',
    ];
```
A curated **subset** (not the full set) used via `migrationPaths()` (`:482`). Renaming/renumbering any of these 7 fails. Note it omits `create_tf_foreign_keys` and `tf_mirror_gap_tables` — deleting an FK here would surface as a runtime error, not a missing-file error.

### 1.8 **NEW — `tests/Ingest/RichMessageChildPlacesRowTest.php:61-66`** ⚠️ ENFORCING set pin (4 filenames)

```php
    private const MIGRATIONS = [
        '2026_09_14_200010_create_tf_messages_tables.php',
        '2026_09_14_200011_create_tf_message_entities_tables.php',
        '2026_09_14_200012_create_tf_message_medias_tables.php',
        '2026_09_29_000200_create_tf_messages_rich_message_table.php',
    ];
```

### 1.9 **NEW — `tests/Laravel/TgViewTest.php:39-45`** ⚠️ ENFORCING set pin (5 filenames, extension-stripped)

```php
    /** The mirror dials the chat list reads. Everything else is irrelevant to it. */
    private const MIRROR_MIGRATIONS = [
        '2026_09_14_200001_create_tf_users_tables',
        '2026_09_14_200002_create_tf_chats_tables',
        '2026_09_14_200003_create_tf_channels_tables',
        '2026_09_14_200004_create_tf_dialogs_tables',
        '2026_09_14_200010_create_tf_messages_tables',
    ];
```
Subset, extension-stripped — a different convention from every other pin.

### 1.10 **NEW — `tests/Store/ShippedStoreSchema.php:51`** ⚠️ ENFORCING, hard path

```php
    private const MIGRATION = __DIR__.'/../../src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php';
```

### 1.11 **NEW — `tests/Mirror/RelationIntegrityTest.php:52`**
```php
    private const MIGRATION_FILE = '2026_09_14_299999_create_tf_foreign_keys.php';
```
Hard filename; `:115` `assertCount(1, $match, …)`, `:168` and `:186` assert exactly one cross-domain FK per table. **Adding a4th FK to `create_tf_foreign_keys` fails these.**

### 1.12 **NEW — single-file hard-path references (ENFORCING, `require`-at-runtime)**

Each of these `require`s a specific migration by path; renaming the file is an immediate `FileNotFoundException`:

| file:line | migration |
|---|---|
| `tests/Laravel/Console/ConsoleCommandsCoverageTest.php:47` | `2026_09_09_000200_create_telegram_apps_table.php` |
| `tests/Laravel/Http/Dashboard/TestCase.php:44` | `2026_09_09_000200_create_telegram_apps_table.php` |
| `tests/Laravel/Http/Dashboard/TestCase.php:47` | `2026_09_09_000201_create_telegram_accounts_table.php` |
| `tests/Laravel/Http/Dashboard/PassportAnonymousLoginFlowTest.php:79` | `2026_09_08_000100_create_tl_user_bindings_table.php` |
| `tests/Laravel/Http/Dashboard/PassportLoginFlowTest.php:69` | `2026_09_08_000100_create_tl_user_bindings_table.php` |
| `tests/Laravel/SessionRevocationTest.php:71,72,74` | apps, accounts, `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php` |
| `tests/Laravel/Models/TfAccountTest.php:26` | `2026_09_22_000100_create_tf_accounts_table.php` |
| `tests/Ingest/SelfOriginatedRegistryTest.php:185` | `2026_09_14_000001_create_tg_update_routing_table.php` |
| `tests/Ingest/RoutingSettingsObserverTest.php:106` | same |
| `tests/Ingest/UpdateRouterTest.php:54` | same |
| `tests/Ingest/RoutingEventGatewayTest.php:98` | same |
| `tests/Ingest/SelfOriginatedClassifierTest.php:54` | same |
| `tests/Ingest/UpdateRoutingCacheTest.php:57` | same |
| `tests/Ingest/RoutingModeWritePathTest.php:74` | same |
| `tests/Ingest/UpdateRouterRedisCacheTest.php:55` | same |
| `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:80` | `MIG_GAP = …2026_09_29_000100_create_tf_mirror_gap_tables.php` |
| `tests/Ingest/MirrorRedeliveryTest.php:44` | `ROUTING_MIGRATION = …2026_09_14_000001_create_tg_update_routing_table.php` |
| `tests/Identity/TestCase.php:40` | `2026_09_08_000100_create_tl_user_bindings_table.php` |
| `tests/Vault/TestCase.php:32,35` | apps, accounts |
| `tests/Control/AccountLifecycleObserverTest.php:120` | `2026_09_22_000100_create_tf_accounts_table.php` |
| `tests/Control/DaemonLiveReseatTest.php:56` | same |
| `tests/Control/DaemonAutoRegistrationTest.php:72,82` | `tf_accounts`, `tg_update_routing` |
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:415-417` | 3-file `shippedSchema()` list incl. `…create_tf_mirror_gap_tables.php` |
| `inspection-snapshot/wip/tests/**` | 3 stale copies of the above — **incidental**, snapshot archive |

---

## 2. ENFORCING but INDIRECT (glob the whole dir; assert on content, not count)

These fail if a new migration's *content* violates their rule, and the new33rd file is already inside their blast radius:

- **`tests/Schema/MySqlDialPortabilityTest.php:178-193`** — `assertNoRuleViolations()` globs all migrations (`:180`) and enforces 4 MySQL portability rules (1101 / 3780 / 1059 / 1170). New file must satisfy all four.
- **`tests/Schema/MirrorCatalogShipsInMigrationsTest.php:87-111` and `:201-243`** — every catalog table and every write-reachable depth-1 child must have a `Schema::create` in the shipped set.
- **`tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:663`** — parses every shipped file's `Schema::create` + `primary([…])`; PK shape must match what the resolver writes.
- **`tests/Ingest/MessageChildSetParityTest.php:359`** — `shippedMigrationPaths()` globs all; empty result is a failure.
- **`tests/Ingest/ServiceMessageHasNoTextColumnTest.php:324`** — same glob pattern.
- **`tests/Mirror/MiscMirrorTest.php:85`, `StarsBusinessMirrorTest.php:132`, `MediaMirrorTest.php:78`** — glob `2026_09_14_2000*.php`, so scoped to the 16-family and immune to a 33rd file dated 2026-09-29.

---

## 3. NOT ENFORCING — prose only (narrative counts, all already STALE)

These say "32 files"/"22 files"/"26 curated" in docblocks and are **documentation, not gates**. Grouped because they are the reason a future reader may believe a number that no longer holds.

**Already-wrong docblocks in the two known test files:**
- `tests/Schema/MySqlDialPortabilityTest.php:39` — `"Exactly 26 files in the curated dial as of 9f71e3dc"` (dial is 33)
- `:42` — `20 hand-authored tf_* domain migrations`; `:45` — `5 app-owned`; `:48` — `1 cross-domain FK wiring`; `:49` — `"ShipDialGoldenTest asserts the same set within 16..28 bounds"` (the band is now 16..32)
- `tests/Schema/ShipDialGoldenTest.php:18-21` — `"16 curated hand-authored tf_* migrations … 5 app-owned migrations … 21 total"`; `:26` — `"26 curated files today"`

**Source-code comments (also stale, also non-gating):**
- `tests/Ingest/Concerns/RunsMigrations.php:34` — `"Migrate the shipped curated dial (112 migrations) plus …"` — **wrong by 79**
- `tests/Pg/PgTestCase.php:16` — `"16 create_tf_* migrations + 5 app-owned migrations"`; `:86` same
- `tests/Pg/FullMirrorPgTest.php:19` — `"5 app-owned + the Task-8 FK migration"`
- `bin/prove-mysql-curated-dial.php:8` — `"migrate the full 22-file curated dial"`; `:89-97` `$expected` is a 20-table name list (not a file count) — the assertion is `hasTable()` per name, so **name-enforcing, count-free**
- `tests/Concerns/RunsPostgresMigrations.php:16-18` — `"the FULL generated migration set (637 files, 3678 tables)"` — refers to the purged generated set, not the dial
- `src/Schema/Generator/SchemaRegenerator.php:155-168` — the `shipMigrations()` docblock; `:204` `MAX_CTOR_DRIFT_RATIO = 0.30` is a constructor-count gate on regeneration, unrelated to the dial

**`DOMAIN_TABLES` — `tests/Pg/PgTestCase.php:38-55`** (16 table names). Consuming assertion `tests/Pg/FullMirrorPgTest.php:40-53` is `hasTable()` per name — **name-enforcing, and PG-track-only** (`TELEFRAME_PG=1`, default-skipped). It is stale in the sense that the dial now creates far more than these 16; it does not fail, it just under-covers.

**Docs / handoffs / ledger (pure prose, no gate anywhere):**
`HANDOFF.md:59` (`"scans the 22 curated migration files"`), `:62`, `:76`, `:85`, `:180`, `:301`; `.ledger/wip.md:16`, `.ledger/fix-fa.md:73-91`, `.ledger/tests.md:262-263`, `.ledger/fix-fg.md:28`; `docs/schema/model-build-order.md:26-31` (`"| tf_* tables declared in src/Laravel/Migrations/ | **264** |"` — a TABLE count, not a file count, and derived by a documented grep a reader can re-run), `:53`; `docs/verbatim-goals.md:1155` (`CR-17 full-gate receipt: … Run 1: 2 failures, both the curated-dial count pin`), `:3858`; `docs/superpowers/specs/2026-09-14-teleframe-nf5-golden-rebaseline-seam.md:17`, `…/2026-09-15-teleframe-nf5-golden-re-baseline-controller-seam.md:13,24,28`, `…/2026-09-15-teleframe-nf5-schema-golden-re-baseline-verbatim-6.md:6`; `docs/superpowers/plans/2026-09-20-relay-obfuscated2-fix-handoff.md:104` (`curated-dial count pinned 22 → 23`); `docs/subagents/*` (~15 files, historical session logs); `docs/test-reports/2026-09-22-senior-inspection.md:139,312`; `docs/evidence/2026-09-22-relay-fake-auth-shim.md:64`; `docs/verbatim/*` (operator's own words — **must not be edited**, `.gitattributes` marks them `-whitespace`); `inspection-snapshot/tracked-diff.patch:2045-2046` and `inspection-snapshot/fixes-for-main/fixes-fg-W37-…patch:40` (stale `CURATED_DIAL_COUNT = 23 → 24` patches in the snapshot archive).

---

## 4. Searched and found NOTHING (negative results, stated explicitly)

- **No fixture, snapshot, or golden FILE enumerating the migration set.** `tests/Schema/fixtures/` contains exactly one file: `mini.tl`. The only other `fixture*` dirs are `tests/Message/fixtures`, `tests/Core/MTProto/Transport/fixtures`, `tests/Core/Wire/fixtures`, plus `tgweb/node_modules/**` (vendored). `src/Schema/Generated/schema-manifest.json` is the closest thing — I read it in full: `"tables": []`, `"fk_count": 0`, `"counts": {…"tables": 0, "fks": 0…}`. **It carries no migration count at all.**
- **No count in CI.** `.gitlab-ci.yml` (219 jobs, 50 KB): the only migration-adjacent lines are `:10` `"pg -> … full 637-migration"` (describes the *purged generated* set), `:223-232` the `regen-idempotence` job (`bin/regenerate` ×3, `diff -r`, `git status --porcelain -- src/Schema/Generated`), and `:694` a coincidence of the word "dial". **No `.github/workflows/` directory exists.** No migration-count gate in CI.
- **`composer.json` scripts** (`:84-98`): `verify = guard → test → stan → smoke`. No count gate.
- **`phpstan.neon.dist:10-13`** — excludes `src/Laravel/Migrations/**` wholesale (`"the curated dial copies … carry schema-DSL schema() builder calls phpstan can't see statically"`). No count.
- **`pint.json`** — no migration references at all.
- **No `*.sh`** in the repo references the dial or a count. `bin/build-tgweb.sh`, `bin/warm-local.sh` — nothing.
- **`bin/` contains no regenerator of the golden set or the count.** `bin/regenerate` is a thin artisan driver; the wipe-and-repopulate lives in `SchemaRegenerator::shipMigrations()` (§1.3). `bin/prove-mysql-curated-dial.php` is a live gate, not in CI, and is name-based not count-based. Nothing rewrites `CURATED_DIAL_COUNT` — the docblocks at `MySqlDialPortabilityTest.php:65-99` and `ShipDialGoldenTest.php:52-87` are hand-written change logs, which is why they have drifted.

---

## 5. Summary table

| # | location | kind | breaks on add? | breaks on rename? | breaks on delete? |
|---|---|---|---|---|---|
| 1 | `tests/Schema/MySqlDialPortabilityTest.php:99,104` | **count, exact** | ✔ | ✔ | ✔ |
| 2 | `tests/Schema/ShipDialGoldenTest.php:88` | **count, ≤32** | ✔ | ✔ | ✔ |
| 3 | `tests/Schema/ShipDialGoldenTest.php:40-46` | set (5 files) | — | ✔ | ✔ |
| 4 | **`src/Schema/Generator/SchemaRegenerator.php:174-181`** | set (6 files) — **DIVERGED from #3** | — | ✔ | ✔ (silently, on `--ship`) |
| 5 | **`tests/Schema/MirrorCatalogShipsInMigrationsTest.php:71`** | **derived count 206** | ✔ if depth-2+ child created | ✔ | ✔ |
| 6 | **`tests/Mirror/BareDiscriminatorColumnTest.php:446`** | **derived count 8** | ✔ if bare discriminator added | ✔ | ✔ |
| 7 | `tests/Mirror/UpdatesMirrorTest.php:84-95` | set (2 files) | — | ✔ | ✔ |
| 8 | `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:69-76` | set (7 files) | — | ✔ | ✔ |
| 9 | `tests/Ingest/RichMessageChildPlacesRowTest.php:61-66` | set (4 files) | — | ✔ | ✔ |
| 10 | `tests/Laravel/TgViewTest.php:39-45` | set (5 files, no ext) | — | ✔ | ✔ |
| 11 | `tests/Store/ShippedStoreSchema.php:51` | 1 file | — | ✔ | ✔ |
| 12 | `tests/Mirror/RelationIntegrityTest.php:52` | 1 file | — | ✔ | ✔ |
| 13 | 24 hard-path `require`s (§1.12) | 1 file each | — | ✔ | ✔ |

**Three findings worth escalating, beyond the exhaustive list:**

1. **Both known count pins are already red** — the dir holds 33 files because `2026_09_29_000400_create_tf_chats_access_hash_table.php` is untracked-but-on-disk.
2. **There are two more count pins, both derived from the shipped set** — `MirrorCatalogShipsInMigrationsTest.php:71` (206) and `BareDiscriminatorColumnTest.php:446` (8). Adding a migration that creates a depth-2+ mirror child, or a bare-discriminator column, fails one of them *in addition to* the two known pins. Neither is documented anywhere as being a dial-count gate, so a lane raising 32→33 will hit them unexpectedly.
3. **`SchemaRegenerator::APP_OWNED_MIGRATIONS` (6) has silently diverged from `ShipDialGoldenTest::APP_OWNED_MIGRATIONS` (5)** — the regenerator's own docblock claims the test "mirrors this contract", and no test checks that they match. `shipMigrations()` wipes the directory, so on `regenerate --ship` the divergence means the purge's safety net is unverified. A one-line assertion comparing the two lists would close it — that is a write, so I did not make it.
