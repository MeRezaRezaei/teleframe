# Round 2 · Read-only weakness inspection — THE FIX-WAVE ITSELF (5e7e447c)

Branch main @ 5e7e447c (HEAD). Read-only scan; the only file written is this one.

Scope: review commit 5e7e447c "Add coverage for remaining inspection findings"
for NEW weaknesses introduced by the fixes. Six test suites + MirrorCatalog
assertInvariants relaxation. All 62 new tests verified green in-process
(`vendor/bin/phpunit` on the 7 files, 4596 assertions) — verdicts below assess
what would happen if the underlying code broke, not current pass/fail.

---

## Suite verdicts

| # | Suite | Verdict |
|---|-------|---------|
| 1 | tests/Laravel/Console/ConsoleCommandsCoverageTest.php | HEALTHY |
| 2 | tests/Schema/Mirror/MirrorCoreCoverageTest.php | HEALTHY (accept-only on new predicate) |
| 3 | tests/Ingest/IngestQueryCoverageTest.php | HEALTHY |
| 4 | tests/Teleframe/StoreVaultDaemonCoverageTest.php | HEALTHY (state leak below) |
| 5 | tests/Core/MTProto/TL/ParsedSignatureUserScopeTest.php | HEALTHY |
| 6 | tests/Core/Schema/TelegramMethodTest.php | HEALTHY |
| 7 | tests/Laravel/Http/TelegramWebControllerTest.php | HEALTHY |

---

## FINDINGS

### R2-FR-1 · MEDIUM — New assertInvariants reject path has zero test coverage

`tests/Schema/Mirror/MirrorCoreCoverageTest.php:130-135` covers ONLY the accept
path (`$this->catalog->assertInvariants(); self::assertTrue(true);`). There is
no test that builds a catalog whose `base[0]` is `['x', '1:N child']` or
`['', '...']` and asserts `MirrorSchemaException`. Because the predicate is
completely unwired into any negative fixture, a future regression that turned
`assertInvariants()` (src/Schema/Mirror/MirrorCatalog.php:91-105) into a no-op
would leave this suite green — the exact "would PASS even if the guard broke"
hollow pattern. The W-20 finding this commit claims to cover is accept-only.
Recommendation: add `fromEntries([...adversarial entry...])` expectException
tests for both reject conditions (shape `'1:N child'`, col `''`).

### R2-FR-2 · MEDIUM — `Model::unguard()` leaks Eloquent static to the whole process

`tests/Teleframe/StoreVaultDaemonCoverageTest.php:251` and `:276` call
`TfStoreObject::unguard()` / `TfStoreBucket::unguard()` with no `reguard()`.
Eloquent's `static::$unguarded` is a class-level static that survives app
refresh (Orchestra Testbench boots a fresh app per test but does NOT reset
guarding). After the first of these tests runs, every model in the same PHPUnit
process is silently unguarded — mass-assignment protection disabled globally,
which masks real guarded-write bugs in and can fail suites that assert
`MassAssignmentException`. It passed the mixed 7-suite run only because no later
test asserts on guarding. Recommendation: wrap in try/finally with
`Model::reguard()` (or `$guard = Model::unguarded(); ... Model::reguard($guard)`).

### R2-FR-3 · LOW — Relaxed invariants predicate: silent-accept vectors (MirrorCatalog)

Verdict on the relaxation: LOW false-positive risk, MEDIUM-assumed false-negative
softness, acceptable as shipped (old rule WAS dead code; the shipped catalog
itself had `bot_id/link/user_id/title/emoticon/...` first columns).
- (a) No false positive on the current 36 curated tables: verified all
  `base[0]` shapes programmatically (`docs/superpowers/specs/2026-09-11-telegram-mirror-catalog.json`):
  none is `''` or `'1:N child'` (`tf_saved_reaction_tags.reaction/FK→Reaction`,
  `tf_todo_lists.title/FK→TextWithEntities` pass because only the exact string
  `'1:N child'` rejects). Suite green backs this up.
- (b) Silent-accept: the check is exact-string equality on `'1:N child'` and
  position-local to `base[0]` (src/Schema/Mirror/MirrorCatalog.php:98-99). Any
  shape variant (`'1:N child (pivot)'`, `'children'`, flat 'TEXT' list) and any
  catalog whose real identity sits at `base[1]` with a content scalar first
  passes untouched. FK shapes (`FK→X`, a 1:1 ref) are accepted as "identity"
  while the docblock (:84-89) claims scalar/peer-only — doc/code drift by
  necessity of `tf_saved_reaction_tags`/`tf_todo_lists`, but the documented rule
  is weaker than the code. `tf_saved_star_gifts.base[0]='date'` shows the
  predicate cannot judge identity quality. LOW severity: it still blocks the
  exact W-20 pathology (1:N child at position 0). Recommendation: strengthen the
  docblock to say "not a 1:N child / not empty; names and FK/scalar variants
  tolerated", or test the reject branch (R2-FR-1).

### R2-FR-4 · LOW — Docblock removed from `fromEntries`, not `load()` (commit claim mislabels)

The diff removes `@param array<string, array{tl...,ctors...,base...,bools...,children...}> $entries`
from `fromEntries` (src/Schema/Mirror/MirrorCatalog.php:32), not from `load()`.
`load(string $jsonPath, TlScheme $scheme)` is fully type-annotated and needs no
`@param`; nothing about `load()`'s documentation is now misleading. The real
loss: `fromEntries()` entry-shape is now documented nowhere on the method.
LOW. Recommendation: re-add the structural `@param` above `fromEntries`.

### R2-FR-5 · LOW — Dry-run test cannot detect a silent regeneration failure

`tests/Laravel/Console/ConsoleCommandsCoverageTest.php:135-161` asserts exit=0,
the literal string `dry-run, repo untouched`, and byte-identity of
methods-mtproto/botapi + schema-manifest. That is a genuine, verified assertion
(generators honor argv[1] scratch dir — bin/generate-method-schema.php:124-130,
bin/generate-botapi-schema.php:45-53 — so the repo-untouched comparison is real,
NOT hollow). However the companion `:163-171` layer regex is `\d+`, so a
regression where `regenerateTo()` returns success with EMPTY/GARBAGE output
(still exit 0, layer 0, report prints) passes both tests. The tests verify "no
crash + repo untouched", not "regenerated correctly". LOW. Recommendation:
assert the layer matches the committed manifest layer, and that both artifacts
re-encode to non-empty `methods` arrays with `_generated => true`.

### R2-FR-6 · LOW — tgweb skip gate masks the whole /tg surface on CI (incl. traversal check)

`tests/Laravel/Http/TelegramWebControllerTest.php:40-42` skips whenever
`tgweb/dist` is absent. Right condition — dist IS the whole fixture — and the
non-skipped path fully exercises the controller (verified 7/7 pass with dist
present, real HTTP dispatch incl. `dispatchRaw`). No masking when dist present.
But on a clean CI checkout the ENTIRE suite is skipped, including dist-agnostic
assertions (`test_slashless_spa_path_redirects_to_trailing_slash`, and
`test_directory_traversal_is_rejected` — the security-adjacent 404 check). CI
then has ZERO coverage of the /tg route seam and the command's real controller
regression passes locally-unobserved. The `HotReloadLiveTest` precedent applies
to live processes, not to a static-file controller with skip-able dist work.
LOW. Recommendation: split dist-dependent tests from the route-logic tests, or
ship a stub index.html/build marker so the route layer stays exercised in CI.

### R2-FR-7 · LOW — assertInvariants now runs on every production `load()` (runtime coupling)

Wiring is placed AFTER full population (src/Schema/Mirror/MirrorCatalog.php:44)
— correct: no half-built catalog escapes, an invariant throw aborts `fromEntries`
before return. But `load()` is now a production choke point: every ingest/mirror
start calls it (src/Laravel/Console/IngestGateCommand.php:70,
src/Laravel/MirrorIngesterFactory.php:52). A future catalog edit whose `base[0]`
is a `1:N child` (or whose first col is `''`) now fail-stops BOTH commands at
runtime rather than surfacing in a regen/test gate. Fail-fast is defensible, but
the blast radius was quietly raised by this commit. LOW. Recommendation: confirm
the regen gate (`teleframe:regenerate` / bin/regenerate) also runs the catalog
through `fromEntries` so the failure is caught at generation time, not first
ingest.

### R2-FR-8 · LOW — Cosmetic always-true / redundant assertions

- `self::assertTrue(true);` (tests/Schema/Mirror/MirrorCoreCoverageTest.php:134)
  is a literal no-op after the real (no-throw) assertions — harmless, but reads
  as a placeholder.
- `self::assertStringContainsString('#', $line)` (tests/Core/MTProto/TL/
  ParsedSignatureUserScopeTest.php:72) is implied by `assertTrue($sig->hasExplicitId)`
  on the line above — redundant, not harmful.
- `tests/Core/Schema/TelegramMethodTest.php`, `tests/Ingest/IngestQueryCoverageTest.php`,
  `ConsoleCommandsCoverageTest.php`: scanned for always-true assertions,
  self-catching-typo tests, and same-assumption-as-code codependency — none
  found. The Ingest/Dialog/User query expectations are semantically correct
  independently of the implementations (e.g. `ordered()` [2,3,1] matches
  documented "pinned first, then top_message desc", DialogQuery.php:30-39).

### R2-FR-9 · LOW — Secondary global state: capsule resolver + config reset

- `IngestQueryCoverageTest.php:133-134` and `StoreVaultDaemonCoverageTest.php:193-194`
  leave the LAST Capsule's Eloquent global resolver (`Model::setConnectionResolver`)
  installed after the test. Any subsequent non-app-booted Eloquent test hits a
  dead `:memory:` connection. Overwritten whenever a Testbench app boots, and
  the current ordering is safe — latent only.
- `StoreVaultDaemonCoverageTest.php:95-102` resets
  `config()->set('teleframe.vault.default_account', null)` AFTER the assertion,
  not in finally — a thrown assertion leaks the value. The putenv() tests
  (:104-128) use try/finally correctly. LOW.

---

## MirrorCatalog relaxation — verdict

**LOW risk of false positive on the shipped catalog; the predicate is now a
soft, position-1-only, exact-string guard with doc/code drift (R2-FR-3).**
Delivery points verified: wired after full population (d) ✓, no half-built
catalog; `load()`/`fromEntries` docblock: load() unaffected, fromEntries lost its
shape doc (R2-FR-4); reject path untested (R2-FR-1). Acceptable as committed;
tighten the docs and add the negative fixtures.

## Severity counts

CRITICAL: 0 · HIGH: 0 · MEDIUM: 2 (R2-FR-1, R2-FR-2) · LOW: 7

---

## R2-FR-2 disposition · FIXED

Wrapped both `TfStoreObject::unguard()` / `TfStoreBucket::unguard()` calls in
`try/finally` with a matching `reguard()` in the finally, scoped to the smallest
block (model construction + assertions only):
tests/Teleframe/StoreVaultDaemonCoverageTest.php:261-283 (object) and
:290-309 (bucket).

Added a regression guard in `tearDown()` asserting
`Model::isUnguarded() === false` so any future dangling unguard() in this suite
fails the run in-process (tests/Teleframe/StoreVaultDaemonCoverageTest.php:42-45).

Verified:
- `vendor/bin/phpunit --do-not-cache-result tests/Teleframe/StoreVaultDaemonCoverageTest.php`
  → OK (14 tests, 45 assertions).
- `vendor/bin/phpunit --do-not-cache-result tests/Teleframe tests/Store` (same
  process, Store runs AFTER this suite) → OK (189 tests, 482 assertions, 1
  pre-existing skip) — no mass-assignment guarding leak into later suites.

---

## Disposition

### R2-FR-1 · FIXED (2026-09-23, main @ 5e7e447c)

Added reject-path tests to tests/Schema/Mirror/MirrorCoreCoverageTest.php
(the W-20 suite), asserting against the code's actual behavior: the throw
fires from `fromEntries()` itself (MirrorCatalog.php:44 → assertInvariants at
:100), not from a later explicit call, and the message is
`<table>: first base column must be an identity (scalar/peer), got '<col>' => '<shape>'`.
- `test_assert_invariants_rejects_empty_first_base_column` — catalog entry with
  first base column `['', 'VARCHAR(64) NOT NULL']` throws MirrorSchemaException;
  message mentions table name (`tf_adversarial`) and the empty column.
- `test_assert_invariants_rejects_1n_child_first_base_column` — first base
  column `['parent_participants', '1:N child']` throws MirrorSchemaException;
  message mentions table name, column, and the degenerate shape.
- `test_assert_invariants_accepts_natural_key_first_base_column` — explicit
  accept fixture keyed on `link`/`title` loads fine via `fromEntries`, asserts
  `has()` + ctor resolution (personalizing the previously accept-only coverage
  beyond the committed 36-table catalog).

Suite: `vendor/bin/phpunit --do-not-cache-result tests/Schema/Mirror/MirrorCoreCoverageTest.php`
→ OK (17 tests, 59 assertions). `php -l` clean on the edited test file.

New assertion counts: 17 tests / 59 assertions for this suite (previously
14 tests / 53 assertions, re-verified against HEAD); +3 tests / +6 assertions
from the dispose.
---

## Dispositions — R2-FR-5..FR-9 (2026-09-23, verification pass)

### R2-FR-5 — LOW — ACCEPTED-DEBT (test-strength debt)
Reality re-checked: layer regex still `\d+` at HEAD
(`ConsoleCommandsCoverageTest.php:170`). The existing dry-run assertions are
genuine (exit 0 + byte-untouched repo comparison is real, per this register's own
verification); only strengthening — pin layer to the committed manifest value and
assert non-empty `methods` arrays — is missing. Low value: a silent-EMPTY
regeneration would surface immediately in the regen idempotence gate (run1 vs
run2 diff + manifest hash). Strengthening deferred; accepted.

### R2-FR-6 — LOW — ACCEPTED-DEBT (CI skip-gate debt)
Reality re-checked: `setUp()` still skips wholesale when `tgweb/dist` is absent
(`TelegramWebControllerTest.php:40-41`). The skip condition is correct (dist IS
the whole fixture — W-05's fix), and locally with dist present the suite runs
7/7 including the traversal check. The gap is CI-only: dist-agnostic route +
directory-traversal tests don't run on a clean checkout. Splitting the suite (or
shipping a stub marker) deferred; accepted — local gates cover it today.

### R2-FR-7 — LOW — ACCEPTED-DEBT (runtime-coupling debt)
Reality re-checked: wiring unchanged at HEAD; `bin/` still never references
`MirrorCatalog` (grep empty), so the recommended regen-gate check is not in
place. Fail-fast at ingest start is defensible (no half-built catalog escapes);
the blast radius (bad catalog fail-stops `ingest`/`ingest:gate` at runtime rather
than at generation) is a deliberate trade of the relaxation. Adding a catalog
`fromEntries`/`assertInvariants` call to the regen gate deferred to the
MirrorCatalog cosmetic batch; accepted for now.

### R2-FR-8 — LOW — ACCEPTED-DEBT (cosmetic assertion debt)
Reality re-checked: `assertTrue(true)` still at `MirrorCoreCoverageTest.php:134`
and the redundant `'#'` assert still at `ParsedSignatureUserScopeTest.php:72`.
Both are harmless no-ops after real assertions — the suites' teeth come from the
R2-FR-1 reject fixtures and the `hasExplicitId` assert, not from these lines.
Drop deferred to the next touch of those files; accepted.

### R2-FR-9 — LOW — ACCEPTED-DEBT (latent global-state debt)
Reality re-checked: both leaks still present at HEAD — Capsule connection
resolver left installed (`IngestQueryCoverageTest.php:133-134`) and
`default_account` reset after the assertion, not in `finally`
(`StoreVaultDaemonCoverageTest.php:107-111`). Both are latent-only per this
register's own analysis: the resolver is overwritten whenever a Testbench app
boots and current suite ordering is safe; the config leak fires only if an
assertion throws between set and reset. `tearDown()` covers the unguard case
(R2-FR-2). Hardening deferred; accepted.
