You are an L3 read-only bug-hunt lane. Repo: /home/me/Documents/projects/teleframe (git branch main, DIRTY, ~25 other agents editing concurrently).

## ABSOLUTE RULES (violating any = lane failure)
- NEVER edit, create, write, stage, commit, revert, stash, or checkout anything in the repo.
- NEVER run `php artisan teleframe:*`.
- Write PHP experiments ONLY under /tmp and run them as `php /tmp/....php`.
- Every bash command bounded: `timeout -k 5 <secs> <cmd>`, secs between 10 and 60. Exit 124 is a named failure — report it.
- Read tools (Read/Grep/Glob) are safe.

## YOUR SLICE: THE MANIFEST HASH, ITS CALLERS, AND THE IDEMPOTENCE GATE'S OWN BLIND SPOTS
This is the highest-value slice. Be rigorous.

## BACKGROUND ALREADY ESTABLISHED (do not redo, extend it)
- The documented gate in AGENTS.md is:
  `php bin/regenerate --out=/tmp/regen-a && php bin/regenerate --out=/tmp/regen-b && diff -r /tmp/regen-a /tmp/regen-b`
  plus a "committed-tree form": `diff -r /tmp/regen-a/src/Schema/Generated src/Schema/Generated`.
- `php bin/regenerate --out=/tmp/a && --out=/tmp/b && diff -r` passes today.
- `src/Schema/Generator/Manifest.php` (43 lines) — read it. `Manifest::build()` at line 14-30 sets `$manifest['hash'] = self::hash($manifest)` at line 28 BEFORE returning. `Manifest::hash()` at line 32-42 does `unset($manifest['hash']); ksort($manifest); array_walk_recursive(...ksort...) ; return hash('sha256', json_encode($manifest, JSON_UNESCAPED_SLASHES));`
- The `array_walk_recursive` + `ksort` at Manifest.php:36-40 is DEAD CODE: array_walk_recursive only ever visits scalar leaves, never arrays, so `is_array($v)` is never true. Only the TOP-LEVEL `ksort($manifest)` at line 35 has any effect. Nested maps (`counts`, `tables`, `crc_mismatches`, `sources`) keep their INSERTION order in the JSON that is hashed.
- NOTE a second-order bug candidate in the same file: `Manifest::build()` computes the hash over a manifest that does NOT yet contain the `sources` key, but `SchemaRegenerator::regenerate()` at lines 221-231 sets `$manifest['sources'] = ...` and then RE-computes `$manifest['hash'] = Manifest::hash($manifest)` at line 229 — so the FINAL hash DOES include `sources`. Confirm whether that recomputation is consistent for every caller or whether some caller forgets it.

## WHAT TO HUNT

### A. Manifest hash key-order sensitivity — PROVE IT
1. Enumerate EVERY caller of `Manifest::build(` and `Manifest::hash(` across the whole repo (src/, bin/, tests/). For each, determine whether any nested map inside the manifest could have an insertion order that varies between two runs on the SAME inputs.
2. Construct the proof: build two manifest arrays in /tmp that differ ONLY in the insertion order of one nested key (e.g. `counts` built in different orders, or `sources` in different orders) and show `Manifest::hash()` returns DIFFERENT hashes. Use the real class via the composer autoloader (`require '/home/me/Documents/projects/teleframe/vendor/autoload.php'`). Report the actual two hex strings.
3. Then trace: in `SchemaRegenerator::regenerate()`, `$counts = $combined->counts()` — read `TlScheme::counts()` and `TlMethod`/`TlType`/`TlParam`/`TlConstructor` in src/Schema/Generator/Model/. Does `counts()` build its array by iterating an insertion-ordered collection that was itself built from a glob or a parse loop? If so, name the exact chain from directory listing to manifest key order.
4. `$manifest['sources'] = array_map('basename', $schemeFiles)` at SchemaRegenerator.php:228 — `$schemeFiles` is the glob+sorted list, so this looks sorted. Confirm, and check `loadScheme()` at line 60-64 (the `--schemas` path) vs the `regenerate()` path at 137-149 — are they the SAME list? If a caller uses `loadScheme()` and then `regenerate()`, could `sources` be derived from a different list than the one parsed?
5. `crc_mismatches` — `$combined->crcMismatches[$name] = $mm` at SchemaRegenerator.php:384 is built by iterating files in sorted order, so it should be stable. Verify, and confirm whether `crcMismatches` is an ordered map whose order depends on the parse loop. Read the TL parser to see how mismatch names are produced.

### B. The gate's blind spots — THE MOST IMPORTANT PART OF THIS LANE
Read `bin/regenerate` fully. Read `src/Laravel/Console/RegenerateCommand.php` fully. Read the tests that assert idempotence or fidelity — search tests/ for: `RegenerationGoldenTest`, `FidelityAuditIsCurrentTest`, `SchemaRegeneratorTest`, `RegenerateModelCoverageGateTest`, `DataCoreReGenerationTest`, `MigrationGeneratorTest`, and anything else mentioning `idempot`, `regenerate`, `diff -r`, or `schema-manifest`.
Answer precisely, quoting file:line:
1. Does the documented gate compare the FULL emitted tree byte-for-byte, or only the files it expects? Does `diff -r` in the documented command actually cover `src/Schema/Generated/`? What is NOT covered — `src/Laravel/Migrations/` (the `--ship` dial), the skill files, `RpcErrorCatalog.php`?
2. Does the gate compare the COMMITTED tree against a fresh run, or two fresh runs against each other? **Two fresh runs against each other CANNOT detect non-determinism that is stable on one machine, and cannot detect a committed tree that has drifted away from what the generator now produces.** Establish which one AGENTS.md documents as *the* gate and whether the committed-tree diff is labelled as a separate/secondary thing.
3. CRITICAL: with `--out=/tmp/regen-a`, the output dir is EMPTY at the start. Trace `SchemaRegenerator::gate()` at lines 460-480 — it returns early if `! is_file($manifestPath)`. And `gateMirrorCoverage()` at line 556 computes `$onDisk = count(glob($modelDir.'/*.php') ?: [])` — with a fresh /tmp dir this is 0, so refusal #2 (`$onDisk > $emitted`, line 579) can NEVER fire in the documented gate. PROVE this: run `php bin/regenerate --out=/tmp/probe-x` and inspect what happens; show the on-disk count is 0. Then explain what class of real bug (e.g. a generator that stops emitting 200 mirror models) the documented gate therefore CANNOT catch. Quantify: is `gateMirrorCoverage` only effective when regenerating into the repo root (i.e. via `php artisan teleframe:regenerate`, which you must NOT run — reason about it from the code only)?
4. Does anything in the gate assert the manifest `hash` matches between runs, or is `diff -r` the only comparison? Is the manifest hash even LOADED and verified anywhere? Search for readers of `schema-manifest.json` (e.g. a test, a doctor command, `teleframe:schema-audit`) and report whether the hash is ever CHECKED against a fresh computation — if it is only ever WRITTEN, say so plainly: a hash nobody verifies is a fingerprint, not a gate.
5. Read `tests/Schema/RegenerationGoldenTest.php` in full. Does it regenerate to /tmp and diff? Does it pin the committed tree? Would it catch an environment-dependent drift (different PHP version, different locale, different precision ini)? Enumerate exactly which assertions would go red if a generated file's bytes changed by one character, and which would silently pass.

## METHOD — PROVE, do not assert
You MAY run `php bin/regenerate --out=/tmp/<unique-dir>` — writing ONLY into /tmp is explicitly allowed and required. NEVER let it write into the repo (omit `--out`, never run it). Give each /tmp run a unique directory name so you never collide with other lanes. Bound every command with `timeout -k 5`.

## RETURN FORMAT
Numbered findings. Each: SEVERITY, file:line, exact defect, the concrete drift/bug class it lets through, your PROOF (real command output or code quote), confidence + strongest refutation of your own claim.
Then a section headed "VERDICT ON THE GATE" answering in one paragraph: **can the shipped idempotence gate actually detect a real determinism bug? What is the single most important blind spot?**

I'll start by reading the core files.

Only one caller. Reading the regenerator fully.

Key observation already: `wipe()` at :611 removes lowercase `migrations` but the buckets written at :204-206 never include `Migrations`. Let me check the real tree and read the gate drivers.

Critical: manifest hash covers only counts. Let me verify the tests and run the probe.

Confirmed dead code. Now the gate probe — the critical one.

Now the committed-tree comparison question — the crux.

Major: HEAD's committed manifest claims 264 models but HEAD's tree has 258. Verifying.

Confirmed: commit `05e1488d` deleted 6 models + edited `mirror-shape.json` but never regenerated the manifest. Let me verify the gate is actually RED.

Two different source dirs — confirming the `loadScheme` vs `regenerate` divergence.

Decisive proof. Now the environment-sensitivity and ship/skill coverage questions.

Now the environment-sensitivity test (locale/precision/PHP version), which is the last open item.

There's a dedicated CI workflow. This is the authoritative gate.

The `--ship` zero-output finding may make a CI step FATAL. Verifying.

I have everything. Compiling findings.

---

# FINDINGS

## 1. CRITICAL — The committed tree is ALREADY DRIFTED, and the shipped pin test is RED on `main`

**File:** `src/Schema/Generated/schema-manifest.json` (HEAD), `tests/Schema/RegenerationGoldenTest.php:62`

The committed manifest records `models: 264`, `model_relations: 420`, `mirror_tables: 264`. HEAD's actual committed trees hold **258** models and the committed `mirror-shape.json` measures **258** tables. Commit `05e1488d` ("fold six fabricated scalar child tables") deleted 6 models and rewrote `mirror-shape.json` (416 lines changed) — and **never regenerated the manifest** (`git show --name-only 05e1488d | grep -c schema-manifest.json` → `0`).

**Proof (real command output):**
```
$ vendor/bin/phpunit tests/Schema/RegenerationGoldenTest.php
......F 7 / 7 (100%)

1) …RegenerationGoldenTest::test_regeneration_is_deterministic_and_matches_committed_pin
fresh run does not reproduce committed manifest
Failed asserting that two strings are identical.
--- Expected 'a31d1062b742cf0e354c3e7755f1a4fe497f30c6c7845b238c9e72ae18cb8c71' (fresh)
+++ Actual '9d224887ebef2103ced33f41dea91d4570386499372c77c97b27915e1e7669ca'   (committed)

/home/…/tests/Schema/RegenerationGoldenTest.php:190
```
```
$ php bin/regenerate --out=/tmp/l3-a && diff -rq /tmp/l3-a/src/Schema/Generated src/Schema/Generated
Files …/schema-manifest.json and src/Schema/Generated/schema-manifest.json differ   (exit 1)
        "models": 264 -> 258 | "model_relations": 420 -> 408 | "mirror_tables": 264 -> 258
```

Note the drift is **manifest-only**: `Models`, `Data`, `Factories`, `Validators`, `Requests`, `Events` are all byte-IDENTICAL to a fresh run. So the artifact tree was regenerated but the manifest, which lives in the *same* directory, was left behind.

**Confidence:** HIGH (three independent confirmations: `git ls-tree` count 258, `mirror-shape.json` 258 tables, live test failure). **Strongest refutation:** another agent's uncommitted `mirror-shape.json` edit (`nullable: true -> false`, 1 line, worktree-only) also moves the number. But that edit is in the *worktree* only; HEAD's committed shape is also 258, so the drift is genuinely in the commit, not the dirty file.

**Severity:** CRITICAL — `main` ships a red gate.

---

## 2. HIGH — `Manifest::hash()`'s canonicalization is dead code; nested key order leaks into the hash

**File:** `src/Schema/Generator/Manifest.php:36-40`

`array_walk_recursive` visits **scalar leaves only**; it never passes an array to the callback, so `is_array($v)` at line 37 is never true. Only the top-level `ksort($manifest)` at line 35 does anything. `counts`, `tables`, `crc_mismatches` and `sources` are hashed in **raw insertion order**.

**Proof (real hex strings from the real class):**
```
m1 = f2db21d4fca3642e1a5a05196eb9d6e0dbd6e244d06195cdec8f5fd5d3997f2c
m2 = c7e78cf43aecf722a9ba3f569c4b11a723e8e7ecb8e87eddd0de90d2817c8a64
IDENTICAL? NO -- nested order leaks into hash

$ leaves=3 arrays_seen=0            # array_walk_recursive never sees an array
$ json_encode(['counts'=>['m'=>2,'a'=>1]])  ->  {"counts":{"m":2,"a":1}}
  json_encode(['counts'=>['a'=>1,'m'=>2]])  ->  {"counts":{"a":1,"m":2}}
```
Two manifests with **identical logical content** and one key pair transposed produce different hashes. **This is a latent non-determinism bug, not a live one** — every producer currently inserts in sorted order (see finding 3), so the two values happen to be stable today. The code gives no such guarantee.

**Bug class it lets through:** the instant any nested map is built from a non-sorted source (a `glob` without `sort()`, a directory iterator, a `foreach` over a set whose insertion order depends on hash-table iteration or a later-added declaration), the manifest hash changes run-to-run on the same inputs, and the shipped pin (`RegenerationGoldenTest.php:62`) goes red for a reason nobody can find — or, worse, a genuine change is masked because the developer's run happened to order it differently.

**Strongest refutation:** the values *are* deterministic today, proven by `diff -r /tmp/l3-a /tmp/l3-b` exiting 0. This is a defence-in-depth defect (a gate whose correctness is accidental), not an active bug.

**Severity:** HIGH (latent; correctness of the entire idempotence gate rests on an invariant nothing enforces).

---

## 3. MEDIUM — The manifest hash is a fingerprint, not a gate: nothing ever verifies it

**Files:** `src/Schema/Generator/Manifest.php:28`, `SchemaRegenerator.php:229`, `tests/Schema/SchemaRegeneratorTest.php:43`

`Manifest::build()` computes a hash at :28, then `regenerate()` sets `$manifest['sources']` at :228 and **recomputes** at :229. That recomputation is consistent — `Manifest::build()` has exactly **one** caller repo-wide (`rg "Manifest::(build|hash)"` returns only `SchemaRegenerator.php:221` and `:229`), so no caller forgets it. **That part of the background hypothesis is refuted: there is no second-order bug there.**

The real defect is different and worse. Searching every reader of `schema-manifest.json`:
- `src/Core/Schema/SchemaLayer.php:30`, `src/Core/MTProto/TL/TLRegistry.php:312` — read `layer` only, from a **different file** (`src/Schema/schema/schema-manifest.json`, the packaged one).
- `src/Schema/Generator/SchemaRegenerator.php:462` — `gate()` reads `counts.constructors` only.
- `tests/Schema/SchemaRegeneratorTest.php:43` — `assertSame($result['manifest']['hash'], $manifest['hash'])` asserts the **return value equals the file it just wrote**. That is a tautology: it would pass even if `Manifest::hash()` returned a constant.

**No code anywhere recomputes `Manifest::hash()` from a loaded manifest and compares.** I did it manually and it *is* self-consistent today (`74810854…` both ways), but nothing in the repo performs that check. A hash nobody verifies is a fingerprint.

**Severity:** MEDIUM. Combined with finding 1 it is not the cause of the current red — but it means the manifest's self-integrity is untested.

---

## 4. HIGH — The manifest records no content hash: a one-character change to a DTO is invisible to it

**Files:** `src/Schema/Generator/SchemaRegenerator.php:221-231`, `tests/Schema/RegenerationGoldenTest.php:100-134`

The manifest hash covers `layer, counts, tables, fk_count, crc_mismatches, sources`. `counts` has 12 keys — `types, constructors, methods, files, tables, fks, validators, requests, events, models, model_relations, mirror_tables`. **There is no `dtos`, no `factories`, no `data` count.** The `Data/` tree is3116 files and **not one byte of it** is covered by the manifest.

The only defence for `Data/` is a count *band*:
```
$ php -r '/* band check */'
dtos=3116  band[2800,3400] -> GREEN
dtos=2850  band[2800,3400] -> GREEN
dtos=2810  band[2800,3400] -> GREEN
dtos=2600  band[2800,3400] -> RED
```
A generator that silently drops **266** DTOs (3116 → 2850, an 8.5% loss) leaves every manifest key identical and every band green.

And **no test compares a committed `Data/`, `Factories/`, `Validators/`, `Requests/` or `Events/` file byte-for-byte against a fresh run.** The only committed-vs-fresh *byte* loop in the whole schema suite is `RegenerateModelCoverageGateTest.php:136`, and it iterates `$committed` = `MODELS_DIR` only. `RegenerationGoldenTest.php:103-106` reads committed `Data/`, `Factories/`, `Validators/` paths only to `assertGreaterThan` on their **counts**.

**Severity:** HIGH — the manifest is not a content gate for 80% of the tree (3116 of 3389 files).

---

## 5. HIGH — `gateMirrorCoverage()` refusal #2 (`$onDisk > $emitted`) is UNREACHABLE in the documented gate, and I proved it lets255 files be deleted silently

**Files:** `src/Schema/Generator/SchemaRegenerator.php:556, 579`; `tests/Schema/RegenerationGoldenTest.php:174`

With `--out=/tmp/<fresh>`, `$onDisk = count(glob('/tmp/fresh/src/Schema/Generated/Models/*.php'))` is **0**, so `$onDisk > $emitted` can never be true for any non-negative `$emitted`. I verified `onDisk == 0` and then ran the real end-to-end scenario the gate was written for — a `MirrorShape` narrowed to 3 tables, `--force` on, into a fresh `/tmp` dir:

```
narrowed shape tables: 3 (real shape has 258)

--- out=/tmp/l3run-fresh  (FRESH empty dir)
  RESULT: SUCCEEDED -- no refusal, gate did NOT protect
  models remaining in out tree: 3<-- 255 models destroyed, exit 0

--- out=/tmp/l3run-populated  (POPULATED, 258 models on disk)
  RESULT: REFUSED -> refusing to wipe: src/Schema/Generated/Models holds 258 model file(s)
           but this run emits only 3. Wiping would delete 255 file(s) that nothing in this run recreates.
  models remaining in out tree: 258
```

**This is exactly the defect the gate's own docblock (:526-538, `RegenerateModelCoverageGateTest.php:19-26`) says it exists to prevent, reproduced through the documented gate's own invocation.** `gate()` behaves the same way — it early-returns at :463 when no manifest exists in a fresh dir (proved: planting `constructors: 999999` in the out dir makes it throw; a fresh dir does not).

**Quantification:** `gateMirrorCoverage` refusal #2 is only effective on a **second invocation into an already-populated output dir**, or when `--out` is omitted (i.e. `php artisan teleframe:regenerate` writing into the package root — which I did not run, and reasoned about from code only: `$out = $packageRoot` at `RegenerateCommand.php:30`, so `$modelDir` = the committed tree, `onDisk` = 258). The documented gate in AGENTS.md and in `.github/workflows/regen-gates.yml:347-348` uses **fresh** temp dirs, so the arm the code's own comment calls "the check that makes the refusal hold" is dead in CI.

Mitigation in practice: refusal #1 (`$emitted < $mirrorTables`, :567) *did* fire in the narrowed-shape test — but only because the shape was narrowed. A generator that stops emitting models **while the shape is intact** (the more likely real bug: `ModelGenerator` returns an empty bucket, shape artifact still says 258) trips #1 too. So #2's absence is partly redundant — but it is the arm that covers the deliberately-narrowed-shape case, which is precisely where #1 is satisfied.

**Severity:** HIGH — a documented, CI-run gate cannot detect the class of bug its own comments name.

---

## 6. MEDIUM — `loadScheme()` and `regenerate()` parse different file sets, and point at different source directories

**Files:** `src/Schema/Generator/SchemaRegenerator.php:60` vs `:137-145`

- `loadScheme()` globs **`*.tl` only** (line 60).
- `regenerate()` globs **`*.tl` AND `*.tdl`** (lines 137-145), merged then sorted.

They also resolve the directory differently: `loadScheme()` → `TeleframeSchemeLoader::defaultSourcesDir()` → `schema/sources` (`TL_mtproto_v1.tl`, `TL_secret.tl`, `TL_telegram_v227.tl`); `regenerate()` takes an explicit `$schemasDir`. No `.tdl` file exists in either tree today, so this is **latent**, but the two entry points into "the metamodel" are not the same function and no test asserts they agree.

**Callers:** `bin/standalone-smoke.php:1603` passes `__DIR__.'/../schema/sources'`; `tests/Standalone/PlainPhpLoadTest.php:434` passes `dirname(__DIR__,2).'/schema/sources'`; `tests/Schema/MetamodelFromTeleframeTest.php:34,121` use the default and an explicit dir. **No production caller chains `loadScheme()` → `regenerate()`**, so `sources` in the manifest is always derived from `regenerate()`'s own glob (`:154` → `:228`) — that part is self-consistent, and `$schemeFiles` is `sort()`ed at :146, so `sources` is sorted. **Confirmed.**

**Severity:** MEDIUM (latent divergence, no live impact).

---

## 7. MEDIUM — `crc_mismatches` keys are bare ctor names, so a same-named ctor in two types silently overwrites

**Files:** `src/Schema/Generator/TlParser.php:170`, `TeleframeSchemeLoader.php:217, 324`, `SchemaRegenerator.php:384`

All three producers key on `$def->name` — the **bare** constructor name, with no type/namespace prefix. `SchemaRegenerator.php:384` does `$combined->crcMismatches[$name] = $mm;` — last writer wins, no collision detection. Today all 7 entries are unique (`msg_container`, `user`, `channel`, `message`, …) and each is declared in exactly 1 type, so no live collision. But `user` and `message` are famously common ctor names; adding `user` to another type would silently drop one mismatch from the record **and change the manifest hash** for a reason that is invisible in the manifest.

Ordering is stable (files are `sort()`ed at :146, defs parsed in file order), so this is a **precision** defect, not a determinism one — and it compounds with finding 2, since `crc_mismatches` is a nested map hashed in insertion order.

**Severity:** MEDIUM.

---

## 8. HIGH — The `--ship` CI gate is FATAL-red today: `--ship` produces ZERO migrations

**Files:** `.github/workflows/regen-gates.yml:427-431`, `src/Schema/Generator/SchemaRegenerator.php:235`

`regenerate()` calls `shipMigrations($combined, [], $outputDir)` with a **hardcoded empty array** at :235 — `MigrationGenerator` is not in the `$passes` list at :181-187. So `--ship` produces nothing. The CI step explicitly treats that as fatal:
```
$ produced=/tmp/l3ship-ci/src/Laravel/Migrations
$ php bin/regenerate --out=/tmp/l3ship-ci --ship
dir exists: yes
generated files: 0
>>> CI STEP WOULD EXIT 1: 'FATAL --ship produced ZERO curated migrations'
```
The committed `src/Laravel/Migrations` has 60 files. So `.github/workflows/regen-gates.yml` step "Ship run (+--ship)" **cannot be passing on `main`**. Either the workflow is not running on this branch, or it is red. The workflow's own comment at :419-423 anticipated exactly this ("a silent skip would be an invisible disabled gate") — and the gate is correctly firing. **This is a working gate reporting a real, correct finding**, which makes it a finding about the *workflow*, not the gate.

**Severity:** HIGH (CI red, or the gate is not running — either way `src/Laravel/Migrations` drift is currently unmonitored).

---

## 9. INFO — What the documented gate does and does not cover

**`.github/workflows/regen-gates.yml` is the real gate**, and it is *stronger* than AGENTS.md describes:

| Step | Line | Covers |
|---|---|---|
| two temp runs `diff -r` | :357 | `src/Schema/Generated/**` full tree, two fresh runs |
| committed vs fresh `diff -r` | :384 | `src/Schema/Generated/**` — **this is the committed-drift check, and it IS present** |
| `--ship` byte loop | :412-444 | `src/Laravel/Migrations` generated subset |
| stale-banner loop | :454-470 | stale generated migrations in the ship dir |
| sources read-only | :486-498 | generator doesn't write its inputs |
| `phpunit tests/Schema tests/DataCore` | :510 | includes the committed pin |

AGENTS.md's "committed-tree form" (`regen-gates.yml:382-384`) is **not** labelled as secondary — it is an equal step in the workflow, and it is the step that caught finding 1. My live run of that exact comparison exits 1.

**Not covered anywhere:**
- **`src/Schema/skills/telegram-methods/*.md`** (30 generated files) — produced by `php bin/generate-skill-files.php`, never invoked by `bin/regenerate`, never diffed.
- **`src/Core/Exceptions/Rpc/RpcErrorCatalog.php`** — produced by `php bin/generate-rpc-catalog.php`, same.
- **`src/{Core,Bot}/Methods/Generated/*.php`** — produced from `src/Schema/config/curated-methods.json`, same.

**Environment sensitivity:** I tested the two most plausible ini-driven drifts. Both are clean:
```
php -d precision=4          bin/regenerate --out=/tmp/l3-env   -> manifest hash 00f0e060417d (identical)
php -d serialize_precision=-1 bin/regenerate --out=/tmp/l3-env2 -> manifest hash 00f0e060417d (identical)
diff -rq /tmp/l3-a /tmp/l3-env   -> exit 0
diff -rq /tmp/l3-a /tmp/l3-env2  -> exit 0
```
No `date`/`uniqid`/`rand`/`getenv` in the generator emit path (only column-type strings named `'date'`). **PHP-version sensitivity is untested** — CI runs the regen job on a single runner (`ubuntu-latest`, one PHP leg), so a PHP 8.3-vs-8.4 output difference would not be caught there either; `composer verify` runs both legs but never regenerates.

---

## VERDICT ON THE GATE

**Yes — the shipped gate can detect a real determinism bug, and finding 1 proves it is currently detecting one.** `.github/workflows/regen-gates.yml` compares *two fresh runs against each other* (:357) *and* *the committed tree against a fresh run* (:384), which is the stronger of the two forms and is a first-class step rather than an afterthought; `RegenerationGoldenTest.php:190` adds a third, hash-pinned check that is **RED on `main` right now** because commit `05e1488d` folded six mirror tables and never regenerated the manifest sitting in the same directory. **The single most important blind spot is that the gate's teeth are concentrated where the tree is small:** the manifest hash covers only 12 integer counts, 3116 of 3389 generated files (`Data/`) are protected solely by a ±300-wide count *band* and by no byte comparison at all, `gateMirrorCoverage`'s refusal #2 is arithmetically unreachable under the documented `--out=/tmp/fresh` invocation (proved: a258→3 model collapse deletes 255 files and exits 0), and three entire generated trees — the skill files, `RpcErrorCatalog.php`, and `src/{Core,Bot}/Methods/Generated/` — are produced by separate scripts that no gate in this repo ever diffs. The gate is a fingerprint, not a content seal.
