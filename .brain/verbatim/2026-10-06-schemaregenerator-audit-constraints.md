You are lane AUDIT-TESTS, child level L2 of lane REGEN-SAFE (L1) in repo /home/me/Documents/projects/teleframe. Read-only task. Do NOT edit, create, or delete ANY file. Do NOT run `php bin/regenerate` or `artisan teleframe:regenerate` (they DELETE files). You may run single targeted phpunit test files ONLY if each command is bounded by `timeout -k 5 <secs>` and the file is small; prefer reading.

YOUR LEVEL: L2. You owe exactly ONE thing: the complete list of constraints my parent must NOT break when changing `src/Schema/Generator/SchemaRegenerator.php` to (a) pass a `MirrorShape` into `ModelGenerator` so it emits the full 265-model/422-relation layer, (b) add a coverage gate that refuses when the emitted model set is smaller than the mirror table set, and (c) refuse loudly when the shape cannot be produced.

WHAT TO DO:
1. Find every test file that exercises `SchemaRegenerator`, `RegenerateCommand`, `ModelGenerator`, `MirrorShape`, `schema-manifest.json`, or the `Generated/Models` tree. Grep `tests/` for: `SchemaRegenerator`, `teleframe:regenerate`, `RegenerateCommand`, `ModelGenerator`, `MirrorShape`, `schema-manifest`, `Generated/Models`, `constructors`, `MAX_CTOR_DRIFT`, `--force`.
2. For each such test file, list the assertions that constrain my change, with file:line and the assertion text. I specifically need to know about:
   - any assertion on `counts` keys (`tables`, `fks`, `constructors`, `models`, or any NEW key I might add) — will adding a key break it?
   - any assertion on the exact set of files under `Generated/Models` after regeneration, or on the model COUNT (e.g. `assertCount`, `assertFileExists('.../TlUser.php')`, "11 anchors", "12 models", "265")
   - any assertion that regeneration into a FRESH tmp dir produces exactly N files, or that two tmp runs are byte-identical
   - any test that calls `regenerate($sources, $tmpOut)` with a tmp out dir and would now need the mirror shape artifact to be reachable from that context (the artifact lives at the package-relative path `src/Schema/schema/mirror-shape.json`)
   - any test that asserts the ctor-count drift gate message ('30%') or relies on `--force` to bypass a gate
   - any test that runs regeneration with NO `--force` and no manifest present (gate must not spuriously fire)
3. Report the test suite topology: how `phpunit.xml` is split into shards, what the shard command is (`bin/run-phpunit-shard.php`?), and which shard would contain `tests/Schema/*` — so my parent knows where to run a targeted verification without running the full suite. Give the exact bounded command to run ONLY the Schema tests.
4. Report every place a NEW key added to the `$result['counts']` array or to the manifest JSON could break: `Manifest::build`, `Manifest::hash`, the RegenerateCommand output string, `bin/audit-fidelity.php`, `tests/Config/ConfigKeyRegistry.php`, anything reading `schema-manifest.json`.
5. Note the exact PHP version and phpunit version from composer.json, and whether `phpunit.xml` has a `failOnWarning`/`failOnRisky`/`beStrictAboutOutputDuringTests` setting that could turn a new `error_log()` warning into a test failure.

CONSTRAINTS:
- Every command carries a real timeout: `timeout -k 5 30 ...`. Do NOT run the full test suite (the host is under pressure; CI runs 8 shards).
- Never read `.env`. Never print a credential or session value. Never contact Telegram.
- Read-only. NO writes anywhere.

RETURN (plain text, this structure, terse but file:line for every claim):
A. CONSTRAINT LIST: numbered. Each item: `tests/path.php:LINE` — the assertion (quoted) — what it forbids my parent from doing.
B. TESTS THAT WILL BREAK (or are at risk) from the described change, with the exact assertion and why.
C. TESTS THAT ARE SAFE / unaffected — just names.
D. EXACT BOUNDED COMMANDS to verify only the Schema slice, and the shard that contains it.
E. Manifest/counts blast-radius list: every consumer of `counts` and of `schema-manifest.json`.
F. UNRESOLVED items — say "UNRESOLVED" and why; do not guess.

I'll start by orienting in the repo and finding the relevant test files.

Let me read the core test files and infrastructure in parallel.

Now the generator, command, MirrorShape, and manifest consumers.

Major finding — let me verify the committed state precisely.

All research complete. Report below.

---

# A. CONSTRAINT LIST — what your change must NOT break

**A1. `tests/Schema/ModelGeneratorTest.php:272-279`** —
```php
self::assertSame($counts['tables'], count($files),
 'expected one model per shipped mirror table, got '.count($files).' models for '.$counts['tables'].' tables');
```
`shippedFiles()` (`:203-210`) calls `(new ModelGenerator(self::shippedShape()))->generate($scheme)` and `assertSame` compares **exact** 265. `ModelGenerator::generate()` at `src/Schema/Generator/ModelGenerator.php:165-170` is currently an **either/or ternary**. The committed tree is 265 = **254 `Tf*` + 11 `Tl*`** (disjoint name sets). **You must NOT turn `generate()` into a union.** If you do, count becomes 276 ≠ 265 and this test goes red. Merge `generateFromScheme()` + `generateFromMirrorShape()` at the **SchemaRegenerator caller level** instead. (Verified green today: 2 tests / 267 assertions pass in 5.7s.)

**A2. `tests/Schema/SchemaRegeneratorTest.php:37`** — `self::assertFileExists($out.'/src/Schema/Generated/Models/TlUser.php');`
and **`:89`** (same assertion, inside `test_regenerate_wipes_stale_outputs`).
`wipe()` (`src/Schema/Generator/SchemaRegenerator.php:398`) deletes `Generated/Models` entirely, so whatever the Models pass emits must **include the 11 `Tl*` models**. Shape-only emission ⇒ `TlUser.php` vanishes ⇒ both assertions fail.

**A3. `tests/Schema/TenantBoundaryOnGeneratedModelRelationsTest.php:10-12`** — imports `TfBusinessChatLinks`, `TfMessagesEntities`, **and** `TlMessage` from `MeRezaRezaei\Teleframe\Schema\Generated\Models`. Proof the emitted set must be the **union** (254 Tf* + 11 Tl*), never shape-only.

**A4. `tests/Schema/FactoryGeneratorTest.php:26,36`** — asserts factories contain `...\Generated\Models\TlUser::class` and `TlMessage::class`. `Tl*` classes must exist in the generated tree.

**A5. `tests/Schema/SchemaRegeneratorTest.php:41`** — `self::assertSame(0, $result['counts']['tables'], 'no tables are derived by regeneration anymore');`
**Do NOT repurpose `counts['tables']`** to mean "265 mirror tables". The mirror count must go in a **new** key. Mirrored by `src/Schema/Generator/SchemaRegenerator.php:129` (`$counts['tables'] = 0;`).

**A6. `tests/Schema/RegenerationGoldenTest.php:60-61`** — `assertSame(0, $counts['tables'], 'no generated tables (auto-gen banned)')` and `assertSame(0, $counts['fks'], ...)`. Same rule on the **committed manifest**.

**A7. `tests/Schema/RegenerationGoldenTest.php:125`** — `self::assertArrayNotHasKey('mirror', $manifest, 'mirror section must be absent post-purge');`
A **top-level** `mirror` key is forbidden. A key **inside `counts`** is fine.

**A8. `tests/Schema/RegenerationGoldenTest.php:39,167-168`** — `COMMITTED_MANIFEST_SHA256 = 'fcb5007d…'`, then `assertSame($hashA, $committed)` and `assertSame(self::COMMITTED_MANIFEST_SHA256, $committed)`.
`Manifest::hash()` (`src/Schema/Generator/Manifest.php:32-42`) `ksort`s recursively and hashes the whole JSON. **Adding any key to `counts` changes the manifest hash.** I verified the committed sha256 is currently exactly `fcb5007d…`. You must re-run a regen and re-pin, or both lines fail.

**A9. `tests/Schema/SchemaRegeneratorTest.php:106-116`** — the drift-gate test writes a manifest containing **only** `['counts' => ['constructors' => 10000]]`, then expects `TlRegenerateException` whose message contains `'30%'`.
Two rules: (a) the new model-coverage gate must **not** run before the ctor check inside `gate()` — a coverage failure would produce the wrong message; (b) the coverage gate must tolerate a **missing** `models` key (`?? 0` semantics) so it does not fire first.

**A10. `src/Schema/Generator/SchemaRegenerator.php:377`** — `if ($this->force || ! is_file($manifestPath)) { return; }` — `gate()` is skipped entirely under `--force` **and** whenever no manifest exists.
Your model-coverage gate compares *emitted vs shape*, so it **cannot live in `gate()`** — on a fresh tmp dir it would never fire. It must run **after** the generation loop (`SchemaRegenerator.php:121-127`), post-wipe.

**A11. `tests/Schema/SchemaRegeneratorTest.php:66`** — `self::assertGreaterThan(10, $count);` (files in the fresh `Generated` tree). Grows from 3142 → ~3393. Safe.

**A12. `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php:372`** — `'src/Schema/Generated/Models',` scanned via `glob($directory.'/*.php')` (`:373`, **flat glob only**).
Emitted models must stay **flat** in `Generated/Models/`. A subdirectory (`Models/Mirror/…`) would silently escape this gate — coverage loss, not a failure.

**A13. `tests/Schema/RegenerationGoldenTest.php:131-134`** — `assertDirectoryDoesNotExist` on `Generated/migrations/mirror`, `Generated/Models/Mirror`, `Generated/Factories/Mirror`, `Generated/migrations`. So "Mirror" must never appear as a **directory** name.

**A14. `tests/Schema/RegenerationGoldenTest.php:151-155` + `bin/regenerate`** — `assertSame(0, proc_close($proc))`, and `bin/regenerate` calls `setCatchExceptions(false)`. A thrown `TlRegenerateException` from the new "refuse loudly" path becomes a **non-zero exit → this assertion fails**. The refuse path must not fire in a normal run.

**A15. `tests/Schema/RegenerationGoldenTest.php:174`** — `self::assertGreaterThan(3000, count($filesA));`. 3142 → ~3393. Safe.

**A16. `tests/Schema/RegenerationGoldenTest.php:102-110`** — every file under Models/Data/Factories/Validators/Requests/Events must contain `'GENERATED'`. ModelGenerator uses `CodeWriter::phpFile` (banner applied); the shape path must too.

**A17. `src/Schema/Generator/Naming.php:359-368`** — `assertUnique()` throws `RuntimeException("naming collision ({$kind}): … generated twice")`. Merging scheme (11 Tl*) + shape (254 Tf*) at the caller means **`Naming::assertUnique()` must be called on the merged array**, not per-generator, or it misses cross-set collisions.

**A18. `src/Schema/Generator/SchemaRegenerator.php:71`** — the `@return array{counts: array{types:int,constructors:int,methods:int,files:int,tables:int,fks:int,validators:int,requests:int,events:int}, …}` PHPDoc enumerates every counts key exhaustively. **Update it** or phpstan level 5 (`phpstan.neon.dist`, paths `src`, excludes `src/Schema/Generated/**` — but **`src/Schema/Generator` is NOT excluded**) will flag the return type.

**A19. Artifact reachability — SAFE, no change needed.** `MirrorShape::artifactPath()` (`src/Schema/Mirror/MirrorShape.php:337`) is `dirname(__DIR__).'/schema/mirror-shape.json'` = `src/Schema/schema/mirror-shape.json`, resolved from `__DIR__` — **package-absolute, independent of `$outputDir`**. Verified the file exists (675 194 bytes). Every tmp-dir test (`SchemaRegeneratorTest`, `SchemaFixesW04Test`) can reach it. `MirrorShape::load()` (`:321-333`) throws `RuntimeException` on unreadable/no-`tables` — so a missing artifact already refuses loudly.

---

# B. TESTS THAT WILL BREAK (or are already at risk)

| Test | Line | Assertion | Verdict |
|---|---|---|---|
| `RegenerationGoldenTest::test_committed_artifact_files_within_bands_and_marked_generated` | `:87` | `assertLessThan(50, count($models), 'models upper bound')` | **ALREADY RED.** I ran it: `Failed asserting that 265 is less than 50.` You **must** re-derive this band to the measured 265 (e.g. `assertGreaterThan(200,…)` / `assertLessThan(300,…)`) in the same commit. Deleting/weakening it is forbidden by `tests/Concerns/ShardPartitionTest` doctrine. |
| `SchemaRegeneratorTest::test_regenerate_writes_outputs_and_manifest` | `:37` | `assertFileExists($out.'/…/Models/TlUser.php')` | Breaks if the Models pass becomes shape-only. |
| `SchemaRegeneratorTest::test_regenerate_wipes_stale_outputs` | `:89` | same | same. |
| `RegenerationGoldenTest::test_regeneration_is_deterministic_and_matches_committed_pin` | `:167`,`:168` | manifest pin | Breaks on **any** new `counts` key (A8). Re-pin required. |
| `ModelGeneratorTest::test_emits_a_model_for_every_shipped_mirror_table` | `:275` | `assertSame($counts['tables'], count($files))` | Breaks only if you union inside `generate()` (A1). Currently green — do not regress it. |
| `RegenerationGoldenTest::test_committed_mirror_section_is_absent` | `:125` | `assertArrayNotHasKey('mirror', $manifest)` | Breaks only on a top-level `mirror` key. A `counts.models` key is safe. |
| `RegenerationGoldenTest` counts bands | `:60`,`:61` | `assertSame(0, $counts['tables'/'fks'])` | Breaks if you repurpose those keys (A5). |
| `SchemaRegeneratorTest::test_count_gate_blocks_and_force_bypasses` | `:115` | `assertStringContainsString('30%', $e->getMessage())` | Breaks if the coverage gate precedes the ctor gate inside `gate()` (A9). |
| `RegenerationGoldenTest::test_regeneration_is_deterministic…` | `:155` | `assertSame(0, proc_close($proc))` | Breaks if the new refuse-loudly path fires in a normal run (A14). |
| `DataCoreReGenerationTest` | `:65-67` | `assertIsInt($counts['validators'/'requests'/'events'])` | Safe for a new `models` int key. Only breaks if you add a **non-int** (e.g. an array) counts value. |

**Blind spot worth knowing (does NOT break, does NOT protect you):** `RegenerationGoldenTest::test_regeneration_is_deterministic_and_matches_committed_pin` compares fresh-vs-fresh (`:173`) and manifest-vs-pin (`:167`) — it **never** compares the fresh tree to the committed tree. So today, regeneration silently dropping 265→11 models is invisible to it. Only the `:87` band catches the committed-tree size, and only as an accidental byproduct. Don't assume CI covers your change.

---

# C. TESTS THAT ARE SAFE / unaffected

`SchemaFixesW04Test` (all 4 — assert only on `src/Laravel/Migrations/*` and `$result['ship']['left']`), `MetamodelFromTeleframeTest` (calls `loadScheme()` only, `:34`, `:124` — no regeneration), `PortSmokeTest` (`class_exists`/`isFinal`/AGPL scan), `SchemaArtifactsTest`, `ScaffoldTest`, `FactoryGeneratorTest`, `MigrationGeneratorTest`, `DtoGeneratorTest`, `NamingTest`, `DataCoreReGenerationTest`, `ShipDialGoldenTest`, `RelationGraphIsCurrentTest`, `MirrorCatalogDistPackagingTest`, `MirrorCatalogShipsInMigrationsTest`, `MirrorScopedKeyCorrectnessTest`, `PeerResolutionTest`, `CatalogueBoundaryIsEnforcedTest`, `FidelityAuditIsCurrentTest`, `SchemaAuditCoverageTest`, `SkillFilesTest`, `EveryRelationConstrainsItsWholeDeclaredKeyTest`, `TenantBoundaryOnGeneratedModelRelationsTest`, `Standalone/PlainPhpLoadTest` (`:434` uses `loadScheme()` only), `Core/Schema/SchemaLayerTest`, `Core/MTProto/MirrorLayerLabelTest`, `Config/ConfigKeyRegistry` (only if you add a config key).

---

# D. EXACT BOUNDED COMMANDS

**Topology.** `phpunit.xml.dist` has **34 `<testsuite>` entries**, one per `tests/` subdirectory — including `Schema → tests/Schema` (line 21-23). It is **not** shard-based; it has no `failOnWarning`, `failOnRisky`, `beStrictAboutOutputDuringTests`, or `<php>` env block, and no `cacheDirectory`. CI shards via `ci/phpunit-shards.json` + `php bin/run-phpunit-shard.php <name>` (`.gitlab-ci.yml:375`), 8 shards in parallel, 45m each; `tests/MySql` and `tests/Pg` are owned by separate jobs.

**There is NO single "Schema" shard.** `tests/Schema` is split across **seven** shards:

| Shard | Relevant Schema files |
|---|---|
| **shard-2** | DtoGeneratorTest, EveryUpdateEndpointIsClassifiedTest, GenericRequestEnvelopeRegistryTest, MirrorCatalogShipsInMigrationsTest, MirrorScopedKeyDeclarationTest, MySqlDialPortabilityTest, SkillFilesTest, StarSubscriptionKeying…, TlMetamodelTest |
| **shard-3** | **RegenerationGoldenTest**, **DataCoreReGenerationTest**, CatalogueBoundaryIsEnforcedTest, PeerResolutionTest |
| **shard-4** | **SchemaFixesW04Test**, ShipDialGoldenTest, RelationGraphIsCurrentTest, SchemaFixesW01/W43, TlParserTest |
| **shard-5** | FactoryGeneratorTest, MigrationGeneratorTest, ScaffoldTest, MirrorResolverKeyMatchesShippedDdlTest |
| **shard-6** | **SchemaRegeneratorTest**, PortSmokeTest, SchemaArtifactsTest, AccountIsolationTest, ChatAccessHash… |
| **shard-7** | **ModelGeneratorTest**, MetamodelFromTeleframeTest, NamingTest, PeerIdToolTest, SchemaAuditCoverageTest |
| **shard-8** | MirrorCatalogDistPackagingTest, MirrorScopedKeyCorrectnessTest |

**Narrowest verification (this is what you want — no full suite, no whole shard):**

```bash
# fastest signal: the two files your change directly rewrites
timeout -k 5 300 vendor/bin/phpunit --no-coverage tests/Schema/SchemaRegeneratorTest.php
timeout -k 5 600 vendor/bin/phpunit --no-coverage tests/Schema/RegenerationGoldenTest.php

# the 265-model/422-relation contract (heavy: boots sqlite + runs migrations, ~6s+)
timeout -k 5 600 vendor/bin/phpunit --no-coverage tests/Schema/ModelGeneratorTest.php

# the ship/W-04 + idempotence neighbours
timeout -k 5 600 vendor/bin/phpunit --no-coverage tests/Schema/SchemaFixesW04Test.php
timeout -k 5 600 vendor/bin/phpunit --no-coverage tests/Schema/DataCoreReGenerationTest.php

# the committed-tree gates only (fast, pure file reads, 0.009s)
timeout -k 5 180 vendor/bin/phpunit --no-coverage \
  --filter '(test_committed_artifact_files_within_bands_and_marked_generated|test_committed_manifest_counts_within_bands|test_committed_mirror_section_is_absent|test_committed_mirror_artifacts_are_absent|test_anchor_model_present|test_committed_manifest_exists_and_pins_layer_227)' \
  tests/Schema/RegenerationGoldenTest.php

# whole-shard (only if you must; 3 shards, sequential)
timeout -k 5 900 php bin/run-phpunit-shard.php shard-6
timeout -k 5 900 php bin/run-phpunit-shard.php shard-3
timeout -k 5 1200 php bin/run-phpunit-shard.php shard-7
```

⚠️ `RegenerationGoldenTest` and `DataCoreReGenerationTest` **spawn `bin/regenerate` via `proc_open`** with `--out=sys_get_temp_dir()/…` — repo-safe (tmp out only). `SchemaRegeneratorTest` / `SchemaFixesW04Test` write only to `sys_get_temp_dir()`. All bounded above.

⚠️ If you add a **new** test file under `tests/Schema`, `bin/verify-shard-partition.php` (run by `tests/Concerns/ShardPartitionTest.php`) proves the partition is total+disjoint — it will fail until you add the path to `ci/phpunit-shards.json`.

---

# E. MANIFEST / `counts` BLAST RADIUS

**⚠️ There are TWO different `schema-manifest.json` files. Do not confuse them.**

| File | Written by | Consumers |
|---|---|---|
| `src/Schema/Generated/schema-manifest.json` (1237 B) | `SchemaRegenerator::regenerate()` `:144-145` | **your blast radius** — see below |
| `src/Schema/schema/schema-manifest.json` (21 B) | `teleframe:schema-update` | `SchemaArtifacts::path()` → `src/Schema/schema/` (`src/Schema/SchemaArtifacts.php:47-51`); read by `CatalogueBoundaryIsEnforcedTest:271` via `EncodableBoundary::manifestLayer()` (`tests/Schema/Support/EncodableBoundary.php:228`), `MirrorLayerLabelTest:38`. **UNAFFECTED by your change.** |

**Consumers of `Generated/schema-manifest.json` and of `$result['counts']`:**

1. `src/Schema/Generator/SchemaRegenerator.php:147` — `$result = ['counts' => $counts, 'manifest' => $manifest]` — the producer.
2. `src/Schema/Generator/SchemaRegenerator.php:381` — `gate()`: `(int) ($prev['counts']['constructors'] ?? 0)`. **Only key read from the previous manifest.** Safe.
3. `src/Schema/Generator/Manifest.php:23` — `'counts' => $counts` — opaque pass-through. `hash()` at `:32-42` recursively `ksort`s → **any added key changes the hash**. Safe structurally; hash value changes.
4. `src/Laravel/Console/RegenerateCommand.php:36,40` — reads `$result['counts']` keys `files`, `types`, `constructors`, `methods`, `tables`, `fks`. **Key access, not iteration** → a new key does not break it. But if you want the new count in output you must edit `:39-40`; leaving it means `models` never reaches the console. Also note `:40` reads `tables`/`fks`, which must stay `0` (A5/A6).
5. `tests/Schema/RegenerationGoldenTest.php:55-74` — reads `counts['constructors'|'methods'|'tables'|'fks'|'validators'|'requests'|'events']`. `assertArrayHasKey` on three keys; no exact-key-set assertion. **A new key is SAFE here.**
6. `tests/Schema/DataCoreReGenerationTest.php:60-67` — `assertArrayHasKey` × 3 + `assertIsInt` × 3. **A new int key is SAFE.**
7. `tests/Schema/SchemaRegeneratorTest.php:40,41,107,119` — see A5, A9.
8. `tests/Schema/MetamodelFromTeleframeTest.php:45-46,124` — reads `$scheme->counts()` (TlScheme), **not** the manifest. UNAFFECTED.
9. **`bin/audit-fidelity.php` — SAFE.** Its `'counts'` at `:2015` is a **completely different payload** (its own JSON report: `tables_with_primary_key`, `UNEXPLAINED`, …), consumed at `:2169` and `:2282`, and by `FidelityAuditIsCurrentTest.php:85-88,289,415,439,457`. It never reads `Generated/schema-manifest.json`. No overlap.
10. **`tests/Config/ConfigKeyRegistry.php` — SAFE unless you add a config key.** `:179` lists `teleframe.schema_sources`. `tests/Config/DeclaredKeyCoverageTest.php:28-64` fails if a key in `src/Laravel/config/` is not classified. `MirrorShape::artifactPath()` is a hardcoded constant — do **not** introduce `teleframe.schema_mirror_shape` without a registry row.
11. `src/Core/Schema/SchemaLayer.php`, `src/Core/MTProto/TL/TLRegistry.php`, `src/Laravel/Console/SchemaUpdateCommand.php` — all reference the **catalogue** manifest (`src/Schema/schema/`). UNAFFECTED.

**Verdict on the `counts` question:** adding a key (e.g. `models`, `relations`, `mirror_tables`) does **not** break any `assertArrayHasKey`/`assertIsInt` assertion. It **does** change the manifest hash → A8 re-pin. It **does** require the PHPDoc at `SchemaRegenerator.php:71` → A18. It **must not** reuse `tables` or `fks` → A5, A6.

---

# F. UNRESOLVED

1. **UNRESOLVED — whether `bin/generate-mirror-shape.php --write-models` is the sanctioned alternative.** `bin/generate-mirror-shape.php:318,371` already does `(new ModelGenerator)->generateFromMirrorShape($mysqlShape)` and `--write-models` prints "run: php bin/generate-mirror-shape.php --write-models" (`:371`). How the committed 265 got there, and whether your `SchemaRegenerator` change should instead *delegate* to that script, is a design fork I cannot resolve read-only. I did **not** run it (it boots both engines, incl. MySQL).

2. **UNRESOLVED — whether `regenerate()` should load the artifact via `MirrorShape::load(MirrorShape::artifactPath())` or accept an injectable shape.** `tests/Schema/ModelGeneratorTest.php:182-213` deliberately builds the shape by **executing the shipped migrations on live SQLite** rather than reading `mirror-shape.json`, and its docblock (`:167-177`) says a transcribed list "is a second copy of the DDL and a second copy drifts". The committed artifact is MySQL-measured (`ModelGenerator.php:56-60`), so loading it in `SchemaRegenerator` makes the two paths disagree on casts. Whether that is acceptable (documented as SQLite-vs-MySQL vocabulary, per `castFor()` `:113-160`) is a judgement I am not making for you.

3. **UNRESOLVED — whether `tests/Schema/{EveryRelationConstrainsItsWholeDeclaredKeyTest, TenantBoundaryOnGeneratedModelRelationsTest, FidelityAuditIsCurrentTest, AccountScopeFailOpenProofTest}.php` are run by CI at all.** I computed that they are covered by **no** shard path in `ci/phpunit-shards.json`. Two of the four are untracked new files. If `bin/verify-shard-partition.php` passes today, my glob-vs-directory comparison may be missing an entry; if it fails, the partition is already broken. I did **not** run it (it shells PHPUnit collection). **Verify this before relying on CI to catch a `Tf*`/`Tl*` union regression** — run `timeout -k 5 120 php bin/verify-shard-partition.php` yourself.
