# F16-6 — the latent `+=` accumulation, closed with a gate that was seen failing

**Date:** 2026-10-15 · **Lane:** `fix-f16-6-latent-accumulation`
**Audit of record:** `.brain/evidence/2026-10-15-v1-6-audit.md` §2 F16-6 (`:472-480`) and §5 (`:563`)
**Verdict:** the gate **discriminates**, the latent accumulation is **fixed**, F16-6 is **closed**.

---

## 1. WHAT THE AUDIT NAMED

`src/Teleframe/App/AppRuntime.php` merged each registered app's `AppCallSpec`
payload into one `name⇒payload` map with `+=` at two sites — `calls()` at
`:108` and `installCalls()` at `:227`. The audit's own words:

> *"The ledger recorded this as 'a latent trap … rather than a live defect' and
> that still holds: `callId()` is a function of the `(app, call)` pair … so the
> union cannot drop a key today. Recorded because `+=` on a name→payload map is
> exactly the shape that silently drops on any future collision, and the two
> lines carry no comment saying so."*

So the defect is a **code shape**, and the fix lane's own verification note
warned in advance:

> *"`array_replace` is a no-op on unique keys, so the green proves nothing on its
> own — the diff is the evidence"* (§5, `:563`).

**This lane did not accept that as a substitute for a gate.** It built one, and
then measured which class of gate can actually discriminate. The measurement
turned out to be the interesting part, so it is the first thing below.

---

## 2. TWO GATES, BECAUSE ONLY ONE CLASS OF THEM CAN DISCRIMINATE

`tests/App/AppRuntimeCallMergeTest.php` (new, 9 tests) carries both.

### Gate 1 — behavioural: the union survives the accumulation

- `test_every_declared_pair_survives_the_calls_accumulation` — **64 apps × 4
  calls = 256 merges**, deliberately adversarial naming: every app reuses the
  same call name (`status-ping`), each app's own names repeat another app's
  name, and two apps read as the same joined `app-call-a-b-c` prefix. Asserts
  the merged key set is **exactly** the union of every per-app `installSpec()`
  key, that each row's key is recomputable from *that row's own* `(app, call)`
  pair, and that each app's cadence survives under its own key.
- `test_the_accumulation_is_stable_across_repeated_invocations` — 5 rounds must
  return the identical union (an accumulator that leaked would grow; one that
  dropped on a later merge would shrink).
- `test_install_calls_hands_the_publisher_exactly_the_same_union` — the write
  side must deliver to `SchedulePublisher::install()` the same rows the read
  side previews.
- `test_no_reachable_declared_pair_collides_on_a_schedule_id` — an exhaustive
  **121-pair** grid over the adversarial naming space (`a`, `b`, `c`, `a-b`,
  `b-c`, `a-b-c`, `-a`, `a-`, `a--b`, `0`, `00`), requiring every resulting
  `callId()` to be distinct.
- `test_a_duplicate_app_name_is_refused_loud_…` and
  `test_a_within_app_duplicate_call_name_is_refused_loud` — the two loud
  refusals that close the remaining routes to a colliding key.

### Gate 2 — shape: the operator and the comment, read as tokens

- `test_the_calls_merge_site_is_not_the_silent_first_wins_plus_equal` — walks
  `AppRuntime.php` with `token_get_all`, extracts the body of `calls()` and of
  `installCalls()`, **blanks comments and string literals**, and asserts
  (a) no `T_PLUS_EQUAL` token survives in either body and (b) `array_replace`
  is called in both. Code-only, so prose can neither satisfy nor defeat it.
- `test_the_calls_merge_site_documents_the_latent_collision` — each method's
  comments (docblock + inline) must name the collision. This is the audit's
  explicit bar: *"Comment-only is acceptable only if the comment names the
  latent collision."*
- `test_the_gate_itself_reads_the_two_named_methods_and_fails_loud_otherwise` —
  anti-vacuity: both methods must resolve **and** each body must still contain
  `installSpec`, so a future rename cannot make the gate pass by finding nothing.

**A vacuous gate was built and caught during this lane, and that is recorded
here rather than hidden.** The first version of the token scan carried an
inverted condition (`! is_int($token[0])`) that skipped every array token, so it
found no `T_PLUS_EQUAL` and the assertion passed **while the `+=` was still on
line 108**. It was caught by asking what the RED actually said — the first run
failed on the *second* assertion in the same test, not the first. `token_get_all`
emits `+=` as a `T_PLUS_EQUAL` array token (constant `352`), verified directly:

```
$ php -r '… scan src/Teleframe/App/AppRuntime.php …'
T_PLUS_EQUAL at 332
T_PLUS_EQUAL at 859
T_PLUS_EQUAL const = int(352)
```

The scan was corrected before any of the numbers below were recorded.

---

## 3. THE MEASUREMENT: GATE 1 DOES NOT DISCRIMINATE THE OPERATOR

Run against the behavioural half only (`--filter` on the three union tests):

| Mutation of the merge line | `tests/App/AppRuntimeCallMergeTest.php` (behavioural half) | exit |
| --- | --- | --- |
| **M0** baseline, unmutated `+=` | `OK (3 tests, 1033 assertions)` | **0** |
| **M1** `+=` → `array_merge($spec, X)` | `OK (3 tests, 1033 assertions)` | **0** |
| **M2** `+=` → `array_replace($spec, X)` | `OK (3 tests, 1033 assertions)` | **0** |
| **M3** `+=` → `X + $spec` (accumulator discarded) | `Tests: 3, Assertions: 9, Failures: 2` | **1** |

**M2 is the finding, and it confirms the audit's warning by measurement rather
than by assertion.** `array_replace` — the very fix the audit prescribes — is
**observationally identical** to `+=` on every reachable input, so no
behavioural test can witness the fix. M3 fails for a different reason again: it
is not a collision, it is the whole accumulator being thrown away, and the union
assertion loses 252 of 256 rows:

```
1) …AppRuntimeCallMergeTest::test_every_declared_pair_survives_the_calls_accumulation
the merged key set must be exactly the union of every per-app installSpec() key, in registry order
Failed asserting that two arrays are identical.
@@ @@
-    0 => 'app-call-join-a-status-ping-72e60eff7ba6',
-    1 => 'app-call-join-a-sweep-0-399d47b50d0a',
…
```

**So: Gate 1 discriminates mutations that change the accumulated VALUE, and is
provably blind to the three operators that differ only on a colliding key.** The
reason is not a gap in the test; it is that the colliding key is unreachable by
construction — which is why the reachability grid and the two refusal tests live
in the same file. If any of them ever fails, a reachable collision exists and
Gate 1 is promoted to the primary gate automatically, by its own failure.

---

## 4. THE RED-GREEN CYCLE (all four states are valid PHP)

`tests/App/AppRuntimeCallMergeTest.php`, 9 tests, run from the repository root:

```
1. BEFORE  (defect present: +=, no comment)                                -> EXIT=1
2. AFTER   (array_replace + collision comment)                             -> EXIT=0
3. MUTATED (valid PHP: fix reverted to +=)                                  -> EXIT=1
130:            $spec += (new AppCallSpec)->installSpec($app);
259:            $payload += (new AppCallSpec)->installSpec($app);
4. AFTER   (restored)                                                       -> EXIT=0
2e405917e8723251f239228be4713dd6  src/Teleframe/App/AppRuntime.php
2e405917e8723251f239228be4713dd6  /tmp/f16-6-codeh/AppRuntime.php.fixed
```

The RED it produces names the defect rather than a symptom:

```
There was 1 failure:

1) …AppRuntimeCallMergeTest::test_the_calls_merge_site_is_not_the_silent_first_wins_plus_equal
AppRuntime::calls() must not accumulate a name=>payload map with `+=`: on a colliding key
`+=` keeps the FIRST payload and drops the second without a word. Use the explicit
array_replace() (mutation of this line back to `+=` is what turns this gate red).
Failed asserting that an array does not contain 352.

/home/codeh/Documents/projects/teleframe/tests/App/AppRuntimeCallMergeTest.php:240

FAILURES!
```

### The gate discriminates per-site, and on the comment half alone

| Mutation | exit |
| --- | --- |
| Both sites back to `+=` | **1** |
| **Only** `calls()` back to `+=` (`installCalls()` fixed) | **1** |
| **Only** `installCalls()` back to `+=` (`calls()` fixed) | **1** |
| Operator fixed, **collision comment deleted** | **1** |
| Restored | **0** |

The first three prove the gate is not satisfied by "one of the two sites was
fixed". The fourth proves the documentation requirement has its own teeth, so
the audit's "or add the comment" branch is gated too, not waved through.

**One discarded mutation is disclosed:** an earlier reversion attempt used a
partial `sed` pattern and left a stray `)`, producing `Errors: 3` from a parse
error. That exit code was a syntax error, not a gate signal, and it is excluded
from every table above. Every number reported here comes from a mutation whose
PHP was verified valid (`php -l` equivalent via the run itself loading the class).

---

## 5. THE FIX

`src/Teleframe/App/AppRuntime.php`, 2 lines changed + 2 docblocks. Nothing else
in `src/` was touched.

```php
-            $spec += (new AppCallSpec)->installSpec($app);
+            $spec = array_replace($spec, (new AppCallSpec)->installSpec($app));
```
```php
-            $payload += (new AppCallSpec)->installSpec($app);
+            $payload = array_replace($payload, (new AppCallSpec)->installSpec($app));
```

Both docblocks now name the latent collision, which is the half of the audit's
finding that was missing entirely: what collides (the `name⇒payload` key), what
the merge does when it does (`+=` keeps the first payload and drops the second,
silently), why it cannot happen today (`callId()` keys on the `(app, call)` pair
plus a 12-hex sha256 digest; the registry refuses a duplicate app name; a
within-app duplicate call name is refused at declare time), and which gate fails
if any of that stops being true.

**Zero behaviour change on every reachable input** — §3's M1/M2 measurement is
that proof, not an assumption: `array_merge` (M1) and `array_replace` (M2) were
both green against the same 256-pair union, so `array_replace` cannot have
altered any observable result.

---

## 6. GATES — each run, each pasted

```
$ timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/App
Note: Using configuration file /home/codeh/Documents/projects/teleframe/phpstan.neon.dist.
 [OK] No errors
EXIT=0
```

```
$ timeout -k 5 300 vendor/bin/phpunit tests/App          # nearest test dir: ls tests/ | grep -iE "app|handler"
...............................................................  63 / 161 ( 39%)
............................................................... 126 / 161 ( 78%)
...................................                             161 / 161 (100%)
Time: 00:00.433, Memory: 67.00 MB
OK (161 tests, 1748 assertions)
EXIT=0
```

```
$ timeout -k 5 300 php bin/standalone-smoke.php
…
  ✓ ReadOnlyScope is off by default, an open frame marks it read-only
  ✓ ReadOnlyVaultDispatch refuses a write in scope, passes reads
  ✓ ScopeTelegramReadOnly middleware constructs plain-PHP (fake auth resolver)
  ✓ RequireTelegramUserSession constructs plain-PHP + refuses a session-less call
EXIT=0
```

`bin/standalone-smoke.php` is **green**, where the audit recorded it red at
`ddd95817` for a sibling lane's in-flight `src/` edits
(`2026-10-15-v1-6-audit.md:565-567`). That sibling's work has since landed in
the shared worktree; nothing in this lane touched it, and it is reported here
because the audit flagged that gate as not-mine-to-absorb.

The `161 tests` figure is `tests/App` at HEAD-plus-siblings, not a count this
lane produced: sibling fix lanes added `AppFrameworkDocNamesTheCapabilityTest`,
`AppRefusedTriggerDoesNotKillTheBootTest` and
`TelegramAppIntegrationDocExampleTest` to the same directory while this lane
ran. This lane contributes 9 of them.

**A sibling's concurrent edit landed inside `tests/App` during the final
re-run.** `tests/App/AppCallSpecTest.php` was unmodified at session start and
was modified mid-lane, and `AppNameRepresentsOnTheWireTest.php` appeared as a
new file, so the directory total moved **161 → 160** between the two runs above.
Both readings were green; this lane's own file was 9/9 green in both:

```
$ timeout -k 5 180 vendor/bin/phpunit tests/App/AppRuntimeCallMergeTest.php
.........                                                           9 / 9 (100%)
OK (9 tests, 1176 assertions)
EXIT=0
```

The 160/161 movement is therefore a sibling lane's, not this lane's, and is
recorded rather than smoothed over.

---

## 7. SCOPE AND LIMITS

- **Files owned and touched — exactly three:**
  - `src/Teleframe/App/AppRuntime.php` (the file the audit names for F16-6)
  - `tests/App/AppRuntimeCallMergeTest.php` (new)
  - `.brain/evidence/2026-10-15-fix-f16-6-latent-accumulation.md` (this file)
- **Not touched:** `src/Teleframe/Bus/**`, `tests/Bus/**`, `tests/Ingest/**`,
  `src/Teleframe/Backup/**`, `src/Laravel/config/**`. Those paths carry
  modifications in `git status`, and every one of them is a sibling lane's
  pre-existing edit — `src/Laravel/config/{notify,store-backup,teleframe}.php`,
  `src/Teleframe/Backup/{BackupRunner,TelegramVault}.php`,
  `src/Teleframe/Bus/*` and the `tests/Bus` / `tests/Ingest` files were already
  modified in the first `git status` of this session, before this lane made any
  change.
- **Not committed**, as instructed. Nothing was pushed; neither the GitLab
  mirror nor GitHub Actions was consulted, so no CI claim is made here.
- **Stated limit, unchanged from the audit's own:** this proves the merge is
  `array_replace` and that the collision is unreachable *offline*. It proves
  nothing about a live Temporal server accepting a schedule, which is F16-7 and
  stays open.
- **The claim this file makes is about a shape, not a runtime outcome.** A reader
  who wants the runtime outcome is told by §3 that no such test can exist while
  the collision is unreachable, and by Gate 2 what to do when that changes.

---

## 8. WHAT A REVIEWER SHOULD CHECK

1. That `tests/App/AppRuntimeCallMergeTest.php` fails when the `+=` is present
   — §4, `EXIT=1`, and the R1–R4 table for per-site and comment coverage.
2. That the token scan is not vacuous — the anti-vacuity test, plus §2's record
   that a vacuous version of it was built and caught in this lane.
3. That §3's M2 finding is real: `array_replace` and `+=` are indistinguishable
   here, which is why the gate is a shape gate and the comment is load-bearing.
4. That the footprint is three files, two of them code/test — `git status --short` §7.