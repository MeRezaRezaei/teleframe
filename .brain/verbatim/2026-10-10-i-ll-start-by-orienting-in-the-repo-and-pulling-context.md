L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run anything that WRITES into the repo. If you test regeneration, write ONLY to `/tmp` and use the documented `--out=` flag; NEVER regenerate into the committed tree. NEVER run `php artisan teleframe:*`. Only read + bounded /tmp experiments. Bound every command `timeout -k 5 <secs> <cmd>` (10-60s); exit 124 is a named failure to report.

YOUR SUBSYSTEM: GENERATION DETERMINISM and the idempotence gate itself — the gate that is supposed to prove the generated tree is reproducible.

Ground truth from a prior lane (extend, don't repeat): `php bin/regenerate --out=/tmp/a && --out=/tmp/b && diff -r` passes today; no timestamp/hostname/absolute path in generated files; zero unseeded randomness found; and `Generator/Manifest.php:36-40`'s ksort is DEAD CODE (array_walk_recursive visits leaves only), currently masked by `sort($files)` at `SchemaRegenerator.php:146`.

HUNT:
1. The `sort($files)` at SchemaRegenerator.php:146 — what EXACTLY does it sort, and what ORDER are the files emitted in? Find every place a directory listing (`glob`, `scandir`, `FilesystemIterator`, `DirectoryIterator`) is consumed WITHOUT an explicit sort, or sorted with a comparator that is not a total order (e.g. `usort` with `<` on strings that can compare equal, or `ksort` with default flags on mixed int/string keys). Filesystem order is not stable across filesystems — that is exactly the bug class an idempotence gate misses on the author's machine and hits in CI.
2. Key-order sensitivity in the manifest hash: now that you know `hash()` does NOT actually normalise order, find EVERY caller that builds the manifest from a path whose key order could vary. Prove it by constructing two runs that differ ONLY in insertion order and showing the hash changes.
3. Hash inputs: does any generated artifact embed a value derived from something environmental — a locale, a timezone, a float-formatting setting (`serialize_precision`), a PHP version string, a `php_uname`, a `getenv`, a file mtime, an absolute path, a `__DIR__`-derived string, a class/function name reflection, or an unordered `get_declared_classes()`?
4. Floating-point formatting: any `double`/float emitted into a generated file or a JSON artifact. PHP's float→string depends on `serialize_precision`/`precision`, which DIFFER between ini files. A generated `0.1` printed as `0.10000000000000001` on another host is byte drift.
5. Array iteration over a PHP array whose insertion order depends on a prior `glob`/query result — same class as #1.
6. The gate's own blind spots: read `bin/regenerate` and the tests that assert idempotence (`FidelityAuditIsCurrentTest`, any regen idempotence test). Does the gate compare the FULL tree byte-for-byte, or only files it expects? Does it compare the COMMITTED tree against a fresh run, or two fresh runs against each other? **Two fresh runs against each other CANNOT detect non-determinism that is stable on one machine** — if so, that is the single most important finding in this lane.
7. Column/table ordering: does the emitted DDL order depend on a query result order (e.g. `information_schema` without ORDER BY, or SQLite `PRAGMA` vs MySQL `ORDINAL_POSITION`)? A prior lane flagged this as cross-engine divergence in `MirrorShape::tenantPair()`.

METHOD: where you claim non-determinism, PROVE it by producing two differing outputs from the same inputs (in /tmp), or by quoting the exact unsorted read. Distinguish "stable today by luck" from "unsound".

You MAY nest children (L3, depth cap 5) — split generator internals | manifest hash + gate blind spots | ordering sources (glob/sql/json/float). Explicitly encouraged.

RETURN: numbered findings (severity, file:line, defect, the drift it produces, proof, confidence+refutation) PLUS a clear verdict on whether the shipped idempotence gate can actually DETECT a real determinism bug. Then "RULES OUT".

I'll start by orienting in the repo and reading the gate plus the generator entry points.

Core files read. Dispatching three evidence-gathering slices in parallel (all read-only, no shared write region).

Now my own ground-truth run of the documented gate, so I can validate the children's claims rather than relay them.

My own run's hash (`00f0e060417d`) already differs from the committed manifest (`74810854b20e…`). Investigating whether that is real drift or another lane's dirty file.

Confirmed the drift is another lane's in-flight `mirror-shape.json` edit, not a determinism defect. Now proving the gate's core blind spot empirically.

Gate returns **0 / PASSES** while the tree demonstrably differs from committed. Now the decisive experiment: does the on-disk guard fire at all, or only when the output dir is populated?

Self-verified. Now collecting the three lanes.

Lane B contradicts the prompt's hypothesis #6 — it found a stronger gate in CI. Verifying that claim myself before relaying it.

Independently confirmed at HEAD (via `git show HEAD:`, so the dirty worktree is excluded): committed `Models/` = 258 files, HEAD's committed shape = 258 tables, but the committed manifest claims **264**. Verifying the `--ship` claim and collecting the last lane.

`--ship` confirmed a no-op: 0 generated vs 60 committed. Collecting the final lane.

All three lanes collected. Independently verifying the two most load-bearing claims (parse-order precedence, and hash order-sensitivity) rather than relaying them.

My own test **refutes** the central hash claim — nested reorder gave the same hash. Investigating before I report anything.

Contradiction — the isolated function differs but the real class doesn't. Checking what the autoloader actually loaded (the tree is dirty with ~25 lanes editing).

My ternary was inverted — the output string "nested order leaks" was the confirmation, not a refutation. Both lanes' hash claim holds. Final confirmation on the red-test claim.

All three lanes collected; every headline claim independently re-verified by me. Final report.

---

# L2 Report — Generation Determinism & the Idempotence Gate

**Lane scope:** determinism of `php bin/regenerate`, and whether the shipped gate can detect a real determinism bug.
**Tree state:** branch `main`, dirty (14 paths; `src/Schema/schema/mirror-shape.json` modified by another lane). All claims below that concern committed state were proven via `git show HEAD:` so the dirty worktree is excluded.

## Verified by me directly (not relayed)

I re-ran every headline claim. One correction: my first hash test printed an **inverted ternary** and appeared to refute the order-sensitivity finding; on re-check the hashes were in fact **different** — the claim holds.

---

## Findings

### 1. CRITICAL — `main` ships a drifted generated tree, and the pin test is RED right now
`src/Schema/Generated/schema-manifest.json` (HEAD) vs `src/Schema/Generated/Models/` (HEAD)

Committed at HEAD: **258** model files, HEAD's committed `mirror-shape.json` measures **258** tables — but the committed manifest asserts `"models": 264, "model_relations": 420, "mirror_tables": 264`. The Models tree itself is byte-identical to a fresh run; **only the manifest, which lives in the same directory, was left behind** by commit `05e1488d` ("fold six fabricated scalar child tables"), which rewrote the artifact and never regenerated it.

```
$ vendor/bin/phpunit tests/Schema/RegenerationGoldenTest.php
......F  7 / 7 (100%)
test_regeneration_is_deterministic_and_matches_committed_pin
-'a31d1062b742cf0e354c3e7755f1a4fe497f30c6c7845b238c9e72ae18cb8c71' (fresh)
+'9d224887ebef2103ced33f41dea91d4570386499372c77c97b27915e1e7669ca'  (committed)
```
Confidence: high (three independent confirmations). **Refutation considered:** the dirty worktree also moves these numbers — but the drift reproduces from `git show HEAD:` alone, so it is in the commit.

### 2. HIGH — `--ship` is a silent no-op: 0 migrations produced, 60 committed
`src/Schema/Generator/SchemaRegenerator.php:235`

`regenerate()` calls `shipMigrations($combined, [], $outputDir)` with a **hardcoded empty array**; `MigrationGenerator` is absent from the `$passes` list at `:181-187`.
```
$ php bin/regenerate --out=/tmp/lane2-ship --ship
shipped: 0 curated migrations  |  ship files generated: 0  |  committed ship files: 60
```
The entire curated ship dial is unmonitored. `regen-gates.yml:419-431` treats "zero shipped migrations" as fatal, so that step is red or not running. Confidence: high, proven by execution.

### 3. HIGH — `Manifest::hash()` canonicalises only the top level; its own guard is dead code
`src/Schema/Generator/Manifest.php:35-40`

`array_walk_recursive` visits scalar leaves only, so `is_array($v)` at :37 is never true. `counts`, `tables`, `crc_mismatches`, `sources` are hashed in **raw insertion order**.
```
h(a) = 0234f63b7589b1a9…   counts {types, constructors}
h(b) = ce26f86bca6e7dae…   counts {constructors, types} SAME? NO
```
Drift: any nested map built from an unsorted source changes the hash run-to-run on identical inputs. Also `sources` is a **list** — `ksort` cannot canonicalise it. Stable today only because upstream `sort()`s. *Latent, high.* **Refutation:** `diff -r` would still catch the byte change; this is a defence-in-depth defect, not an active one.

### 4. HIGH — the manifest records no content hash for 80% of the tree
`SchemaRegenerator.php:221-231`

`counts` holds 12 integers — no `dtos`, `data`, or `factories`. `Data/` is **3116 files with zero byte coverage**; its only defence is a ±300 count band. A silent 8.5% DTO loss (3116→2850) leaves every manifest key identical and every band green.

### 5. HIGH — `gateMirrorCoverage()` refusal #2 is unreachable under the documented gate
`SchemaRegenerator.php:556, 579`

With `--out=/tmp/<fresh>`, `$onDisk` is **0**, so `$onDisk > $emitted` can never fire. Proven:
```
$ php bin/regenerate --out=/tmp/lane2-pop   # dir pre-seeded with 3 extra models
refusing to wipe: src/Schema/Generated/Models holds 261 model file(s)
but this run emits only 258.  ← SchemaRegenerator.php:580
```
The guard only works when the output dir is already populated — i.e. `php artisan teleframe:regenerate` into the package root, **not** the `--out=/tmp` invocation that AGENTS.md and `regen-gates.yml:347-348` both use. `gate()` early-returns identically at `:463`. **Refutation:** refusal #1 (`$emitted < $mirrorTables`) partly covers it; #2 is the arm for the deliberately-narrowed-shape case, which is exactly where #1 passes.

### 6. HIGH — "later file wins" is decided by ASCII filename order, and13 ctors genuinely conflict
`SchemaRegenerator.php:137-151, 368-386`

`parseAll()` resolves ctor collisions last-writer-wins; the winner is chosen by `sort($files)` at `:146`. **1,634 ctor names are defined in >1 file; 13 carry conflicting ids** (`user`, `channel`, `message`, …). Reversing parse order changes **22 emitted DTO files**, including whole generated method parameter lists. Deterministic today only because `api_full.tl` happens to sort after `api.tl`. Rename that file and the scheme silently changes shape.

### 7. MEDIUM — `MirrorShape::load()` omits the `ksort` both reflection constructors perform
`src/Schema/Mirror/MirrorShape.php:319-332` → `ModelGenerator.php:536-549`

`fromSqlite()` (`:142`) and `fromMysql()` (`:251`) both `ksort` tables and FK groups; **`load()` — the production path — does neither.** `uniqueMethod()` gives the bare name (`a()`) to the first-visited constraint, so FK list order leaks into generated relation **method names**. Currently zero tables have >1 constraint to the same parent, so it never fires: **stable by luck, not by design.** One `usort` on `name` in `load()` fixes it at zero cost.

### 8. MEDIUM — the manifest hash is a fingerprint, not a gate
`Manifest.php:28`, `SchemaRegenerator.php:229`

**No code anywhere recomputes `Manifest::hash()` and compares it.** The only assertion, `SchemaRegeneratorTest.php:43`, compares a return value against the file just written — a tautology that would pass even if `hash()` returned a constant. (The `sources`-added-then-rehashed ordering is *correct*; `Manifest::build()` has exactly one caller.)

### 9. LOW — `mysql_server` provenance string makes `--check` fire on noise
`bin/generate-mirror-shape.php:178, 294-307, 355-356`

The live server's `SELECT VERSION()` (`"8.4.11-0ubuntu0.26.04.1"` — an apt point-release string) is stamped into the artifact, then the **whole file** is byte-compared for staleness. A different host reports `STALE` even when every measured table is identical. `load()` discards `_provenance`, so `bin/regenerate` output is unaffected — a gate that fires on cosmetics.

### 10. LOW — `usort` on length alone is not a total order
`src/Schema/Mirror/MirrorRelationPlan.php:791`

`strlen($b) <=> strlen($a)` ties pervasively among same-length `_type` columns; the winner is decided by `usort` **stability**, i.e. by input leg order. Deterministic given deterministic input.

---

## Hypotheses I tested and **refuted** (reporting these as asked)

- **Your hypothesis #6 is wrong as stated.** `regen-gates.yml:384` **does** run `diff -r /tmp/regen-a/src/Schema/Generated src/Schema/Generated` — committed-vs-fresh *is* a first-class CI step, not a secondary afterthought. Two-fresh-runs-only would have been the real finding; it is not the shipped design. My own run confirms the gate is **green while the tree is drifted** (fresh-vs-fresh `diff -r` = exit 0, fresh-vs-committed = exit 1) — so the *step* is sound and is correctly reporting Finding1.
- **`SORT_REGULAR` numeric-string hazard** at `:146` — cannot occur. Paths contain `/` and `.tl`/`.tdl` suffixes, so `is_numeric()` is false for every element; `.tl` and `.tdl` are disjoint, so the merge cannot tie. The call is sound.
- **`ksort` on mixed int/string keys** — unrepresentable in PHP 8 (decimal-string keys are cast to `int` at insert). Checked every `ksort` in the generator; none can hold a bare-numeric-string key.
- **All `information_schema` queries carry explicit total `ORDER BY`** (`TABLE_NAME, ORDINAL_POSITION`, etc.), plus `ksort` on every grouping. `columnNames()` re-derives order from the stored `ordinal` rather than trusting JSON key order — reversing/shuffling shape key order yields byte-identical models.
- **Floats: nothing reaches any generated byte.** `mirror-shape.json` and the manifest contain **zero** decoded floats (the only dotted segments are inside a version *string*). `serialize_precision=17` *does* change `json_encode` output (proven), but no float is ever encoded.
- **No timestamp, hostname, absolute path, `getenv`, `__DIR__`-derived string, `get_declared_classes()`, or unseeded randomness reaches any generated byte.** `getenv` hits are the six MySQL credentials in the producer only.
- **Trailing-newline convention is consistent** across all 258 models and both JSON emitters.
- **Write order is provably irrelevant** — nothing reads `$outputDir` while writing; no generator is self-referential.

---

## Verdict: can the shipped gate detect a real determinism bug?

**Yes — and it is currently detecting one.** The gate is stronger than AGENTS.md describes: `regen-gates.yml` compares two fresh runs *and* the committed tree against a fresh run, plus a third hash-pinned check in `RegenerationGoldenTest.php`. Finding 1 is that gate working correctly on a tree where a manifest was left stale.

**The single most important blind spot is not what you hypothesised — it is that the gate's teeth are concentrated where the tree is smallest.** The manifest hash and `gateMirrorCoverage` are both **count** gates and provably cannot see a content or ordering change; `Data/` (3116 of 3389 generated files) is covered by no byte comparison and no content hash, only a ±300 count band; refusal #2 is arithmetically dead under the documented `--out=/tmp` invocation; the `--ship` dial produces nothing; and three generated trees — the30 skill files, `RpcErrorCatalog.php`, and `src/{Core,Bot}/Methods/Generated/` — are produced by separate scripts that **no gate in this repo ever diffs**.

The one genuine non-determinism risk is structural, not active: the generator is deterministic *by construction* given its inputs, but three of its order-determining decisions are accidents rather than enforced invariants (Findings 3, 6, 7). **The gate proves the order is currently reproducible, not that it is correct.**

---

## RULES OUT

- No writes, edits, staging, commits, reverts, stashes, or checkouts were performed. `git status` unchanged by this lane.
- No `php artisan teleframe:*` was run. `bin/regenerate` was run **only** with explicit `--out=/tmp/lane2-*`; the committed tree was never a target.
- No `bin/generate-mirror-shape.php` run in any mode; that file was read only.
- `src/Schema/schema/mirror-shape.json` (dirty, another lane's in-flight edit: `nullable: true → false`) was **read only** and every committed-state claim used `git show HEAD:` to exclude it.
- All experiments wrote to `/tmp` only: `/tmp/lane2-{a,b,pop,ship}`, `/tmp/lane2-hash.php`, `/tmp/lane2-hash2.php`, `/tmp/lane2-head-shape.json`.
- Every command bounded with `timeout -k 5` (10–120s). No exit-124 failures; no retries.
- The three nested L3 lanes (ordering / hash+gate / environmental) were spawned via `delegate_to_agent` and **all three were collected to terminal state**. No child was left unwaited.
- I did not modify Finding 1's cause; diagnosis only, per the read-only brief.
