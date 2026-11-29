# F16-4 — the declare-time refusal, taken. Verdict: the refusal is CORRECT.

Lane: F16-4 only. Files owned: `src/Teleframe/App/AppDefinition.php`,
`tests/App/AppCallSpecTest.php` (extended), **new** `tests/App/AppNameRepresentsOnTheWireTest.php`,
plus this file. No commit, no push, no `git add`.

Audit source: `.brain/evidence/2026-10-15-v1-6-audit.md:424-458` (§2 F16-4) and `:561` (§5 fix lane
row). Deferral record read first: `.brain/evidence/2026-10-15-fix-f16-app-framework.md:379-390`.

---

## 1. THE QUESTION, ANSWERED: YES — the host-visible refusal is correct

The audit measured the false red and preferred the declare-time refusal but declined to take it, on
the grounds that it is a **host-visible behaviour change** and wants its own lane. This is that
lane, and the decision is: **implement it.** Three measurements, not one, decide it.

### 1.1 The false red reproduces exactly as audited (`php /tmp/f16-4-probe/probe.php`, exit 0)

```
declared app name        : [my app]  call [status-ping]
activity type            : telegram.app.run-call my app status-ping
catalog parseAppCall()   : null
catalog serves()         : false
worker appCallTypes()    : ["telegram.app.run-call my app status-ping"]
worker serves that type  : true
catalog verdict          : NOT SERVED by any worker in this package — php bin/teleframe-worker
                           implements no workflow type telegram.app.run-call my app status-ping, so
                           every tick of this schedule will fail to start a workflow. …
```

A diagnostic that tells an operator their schedule ticks into nothing, about a type
`TemporalWorker::servedTypes()` already contains (`TemporalWorker.php:162-177`, `:206-217`), is a
false red in the direction that costs the most time.

### 1.2 The audit under-called it: the type mapping is NOT INJECTIVE (same probe, exit 0)

```
type('my app','status-ping') : telegram.app.run-call my app status-ping
type('my','app status-ping') : telegram.app.run-call my app status-ping
SAME TYPE STRING             : true
```

Two **different declared pairs** render the **identical** workflow type. So the pair is not
recoverable from the string — not by `explode`, not by splitting from the ends, not by anything.
This kills the audit's second option on evidence rather than on preference: "make `parseAppCall()`
split from the ends" is not a cheaper version of the fix, it is the ambiguity restated. And it
puts the defect in the same collision class `AppCallSpec`'s digest was added for
(`AppCallSpec.php:84-97` — the digest keeps the **schedule id** injective; the **type string** has
no equivalent and cannot have one).

### 1.3 It is a name-level property, so declare time is the only place it can be caught

The type string is assembled in one place (`AppCallSpec.php:56`) from `$app->name` and
`$call->name`; `AppDefinition`'s constructor is `private` (`AppDefinition.php:23-28` pre-fix), so
`define()` is the only door through which either name can reach it. A refusal placed anywhere else
— in the catalog, in the publisher, in the worker — is a refusal raised after the bad name has
already been written into a schedule payload and possibly armed server-side. Failing loudly at
declare time is therefore not just preferable; it is the only placement where the failure precedes
the damage.

### 1.4 WHAT I DECIDED DIFFERENTLY FROM THE AUDIT, and why

The audit's row says *"refuse an interior space, and trim"*. **I refuse an edge space too and trim
nothing.** Reasons, in order of weight:

1. **An edge space is the same unrepresentable type.** `'myapp '` → `telegram.app.run-call myapp  status-ping`
   → `explode(' ')` gives three tokens → `null` (measured in the probe). It is the same defect, so
   it gets the same answer; a rule that fixed only half of its own cause would be a rule with a
   hole.
2. **Trimming rewrites the host's declared row, silently.** Every consumer prints a name verbatim —
   the payload's `app`/`call` keys, the `app:{name}` responder tag (`AppResponder.php:197`), the
   `teleframe:app list` rows. A trim makes the CLI stop echoing what the operator wrote, which is a
   harder thing to debug than the false red it replaces.
3. **A trim also collapses two distinct config rows onto one `AppRegistry` key**
   (`AppRegistry.php:31-42`), turning a cosmetic slip into a "App [x] is already defined" refusal
   about a name neither row was written with.

### 1.5 AND ONE NARROWING, because a guard must not be wider than its defect

**A spaced APP name is refused only when the app declares at least one call.** With no call, no type
string is ever built for that app: the name is a registry key, a tag prefix and a CLI label, and a
space is harmless in all three — the declaration *works today*. Refusing it would take down a
working app, for a defect it cannot reach, and (see §4) from provider `boot()`, i.e. for every
process. A **call** name, by contrast, exists only to be named on the wire, so it is refused
unconditionally. The guard's condition is the defect's own precondition, not an unrelated field, so
it does not move when something else changes.

---

## 2. WHAT CHANGED

`src/Teleframe/App/AppDefinition.php` only:

- `private const WIRE_SEPARATOR = ' '` — the one character, named next to the rule that uses it.
- `private static function refuseUnrepresentableName(string $app, string $subject, string $name): void`
  — throws `InvalidArgumentException`, this class's own exception, naming the app, **which** of the
  two names was bad, why (the space-delimited type, and that the pair is unrecoverable from it), and
  a replacement name that `define()` itself accepts. Zero regex (`str_contains` + `str_replace`) —
  `src/Teleframe/App/**` is outside the phpstan `preg_*` allow-list.
- Called once per declared call name, inside the existing `$calls` loop (next to the within-app
  duplicate refusal), and once for the app name **after** that loop, gated on
  `$validatedCalls !== []`.
- The `define()` docblock was corrected, because the refusal list it enumerates is now longer and a
  docblock that under-lists a refusal is how the next audit finds this again.

No silent path was added, no name is rewritten, nothing is swallowed, and no exception type is new
to this class.

### 2.1 The message a host actually sees (`php /tmp/f16-4-probe/probe-after.php`, exit 0)

```
define('my app' ,'status-ping') REFUSED  app [my app] name [my app] may not contain a space: a scheduled
  call names itself on the wire as ONE space-delimited workflow type (AppCallSpec assembles it,
  WorkflowTypeCatalog::parseAppCall() parses it back), so this name cannot be represented and the
  declared pair cannot be recovered from the type — a worker started for another pair would serve this
  schedule. Left as is, the schedule for this call is reported NOT SERVED by a worker this package had
  already registered. Rename it (e.g. [my-app]).
define('myapp'  ,'status ping') REFUSED  app [myapp] call name [status ping] may not contain a space: …
  Rename it (e.g. [status-ping]).
define(' myapp' ,'status-ping') REFUSED  app [ myapp] name [ myapp] may not contain a space: …
define('myapp ' ,'status-ping') REFUSED  app [myapp ] name [myapp ] may not contain a space: …
-- a legal name: worker and catalog still agree --
type            : telegram.app.run-call echo-bot status-ping
parseAppCall    : ["echo-bot","status-ping"]
serves()        : true
worker registers: true
-- a call-less app keeps a spaced name (no type string is ever built) --
define('my app', no calls) name [my app] calls 0
```

---

## 3. THE GATE — RED BEFORE, GREEN AFTER, pasted

Nearest test found as instructed:

```
$ timeout -k 5 30 ls tests/ | grep -iE "app|handler|boot"
App
Handler
MiniApp
bootstrap.php
```

### 3.1 BEFORE — baseline green on the two files this lane touches

```
$ timeout -k 5 180 vendor/bin/phpunit tests/App/AppCallSpecTest.php
......                                                              6 / 6 (100%)
OK (6 tests, 20 assertions)
EXIT=0

$ timeout -k 5 300 vendor/bin/phpunit tests/App
............................................................... 141 / 141 (100%)
OK (141 tests, 491 assertions)
EXIT=0
```

### 3.2 RED — the new tests, written BEFORE any source change

```
$ timeout -k 5 180 vendor/bin/phpunit tests/App/AppNameRepresentsOnTheWireTest.php     # src untouched
There were 5 failures:
1) …test_an_app_name_carrying_the_wire_separator_is_refused_at_declare_time
   Failed asserting that exception of type "InvalidArgumentException" is thrown.
2) …test_a_call_name_carrying_the_wire_separator_is_refused_at_declare_time
   Failed asserting that exception of type "InvalidArgumentException" is thrown.
3) …test_a_leading_or_trailing_space_is_refused_rather_than_trimmed_away
   define(' myapp') must refuse the edge space rather than trim it
4) …test_the_refusal_names_the_offending_row_and_a_legal_replacement
   a spaced name on both halves must be refused
5) …test_a_refused_name_never_reaches_the_type_string
   define() accepted a name the wire type cannot represent
Tests: 8, Assertions: 13, Failures: 5.
EXIT=1

$ timeout -k 5 180 vendor/bin/phpunit tests/App/AppCallSpecTest.php                    # src untouched
1) …AppCallSpecTest::test_a_name_holding_the_wire_separator_is_refused_so_no_type_string_is_built
   Failed asserting that exception of type "InvalidArgumentException" is thrown.
Tests: 9, Assertions: 80, Failures: 1.
EXIT=1
```

The three tests green in that RED run are the ones that must **not** change: the blank-name refusal,
the constructor privacy that makes `define()` the only door, and the call-less app keeping its name.
A red run that also took those down would have been a too-wide guard.

### 3.3 GREEN — after `AppDefinition.php`

```
$ timeout -k 5 180 vendor/bin/phpunit tests/App/AppNameRepresentsOnTheWireTest.php
OK (7 tests, 19 assertions)
EXIT=0

$ timeout -k 5 180 vendor/bin/phpunit tests/App/AppCallSpecTest.php
OK (9 tests, 81 assertions)
EXIT=0

$ timeout -k 5 300 vendor/bin/phpunit tests/App
OK (160 tests, 1747 assertions)
EXIT=0
```

`141 → 160` accounts for exactly this lane's 10 tests **plus 9 from a concurrent lane**:
`tests/App/AppRuntimeCallMergeTest.php` (9 tests, OK) appeared in the worktree during this lane,
with `src/Teleframe/App/AppRuntime.php` modified beside it — the F16-6 lane. Neither file is mine
and neither was read for edit.

### 3.4 The new behaviour is ASSERTED, not implied

`tests/App/AppNameRepresentsOnTheWireTest.php` (new, 7 tests): the app-name refusal; the call-name
refusal; edge spaces refused *rather than trimmed*; the message names the app, the offending half
and a replacement that `define()` then accepts; **a call-less app keeps a spaced name** (the guard
is not wider than the defect); `define()` is the only construction path (reflection: the
constructor is private — if that ever changes the guard has a hole); the blank-name refusal is
unchanged.

`tests/App/AppCallSpecTest.php` (extended, +3 tests) — the audit's own ask, *"a test asserting worker
and catalog AGREE for every name either path accepts"*:

- `test_worker_and_catalog_agree_for_every_name_define_accepts` — over **9** accepted name shapes
  (`echo-bot`/`a-b`/`a.b`/`UPPER.Case-App`/`9lives`/`x`/`échó-bot`/…), and for every one of them
  asserts the four-way agreement the false red broke: the producer and
  `WorkflowTypeCatalog::appCallType()` build the same string; `parseAppCall()` recovers **exactly**
  the declared `[app, call]`; `serves()` is true; a `TemporalWorker(appCalls: [[app, call]])` both
  registers that exact type and serves it. 81 assertions, and it is a property over the accepted
  set, not a single probe.
- `test_two_accepted_pairs_that_read_the_same_dashed_string_still_render_different_types` — pins
  *why* the guard exists rather than restating it: the schedule id joins the pair with `-`, so
  `('a-b','c')` and `('a','b-c')` collide there and the digest is what saves them; the type joins
  with a space, so they do **not** collide there — and stop not colliding the moment one spaced name
  is admitted (§1.2).
- `test_a_name_holding_the_wire_separator_is_refused_so_no_type_string_is_built` — the producer's
  side of the same input, next to the composer that builds the type.

### 3.5 Out-of-dir consumers, run narrow

Four files outside `tests/App` build `AppDefinition`s (`tests/Standalone/PlainPhpLoadTest.php`,
`tests/Store/WorkerTickReachabilityTest.php`, `tests/Store/TemporalWorkerRegistrationTest.php`,
`tests/Laravel/Console/ConsoleCommandsCoverageTest.php`); every name they declare is space-free, and
they were run rather than assumed:

```
$ timeout -k 5 300 vendor/bin/phpunit tests/Standalone/PlainPhpLoadTest.php tests/Store/WorkerTickReachabilityTest.php tests/Store/TemporalWorkerRegistrationTest.php tests/Laravel/Console/ConsoleCommandsCoverageTest.php
OK (99 tests, 408 assertions)
EXIT=0
```

---

## 4. GATES (each pasted, each `timeout -k 5`)

```
$ timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/App
 [OK] No errors
EXIT=0

$ timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress tests/App
 [ERROR] Found 36 errors
EXIT=1

$ timeout -k 5 300 php bin/standalone-smoke.php
… ✓ RequireTelegramUserSession constructs plain-PHP + refuses a session-less call
EXIT=0

$ timeout -k 5 180 php bin/scan-credentials.php
credential-guard: clean (5734 files scanned …, 931 of 931 commits present, object set COMPLETE)
EXIT=0
```

**ON THE `tests/App` phpstan EXIT 1 — read this before calling it a failure.** Per-file breakdown of
those 36:

| file | errors | owner |
| --- | --- | --- |
| `AppCallSpecTest.php` | **0** | **this lane** |
| `AppNameRepresentsOnTheWireTest.php` | **0** | **this lane** |
| `AppCommandTest.php` | 6 | pre-existing |
| `AppFrameworkDocNamesTheCapabilityTest.php` | 6 | F16-3 lane (untracked) |
| `AppHotReloadReseatTest.php` | 3 | pre-existing |
| `AppRefusedTriggerDoesNotKillBootTest.php` | 1 | F16-5 lane (untracked) |
| `AppScheduleDriverTest.php` | 8 | pre-existing |
| `FakeDispatcherAppTest.php` | 1 | pre-existing |
| `TelegramAppDocblockReadExampleTest.php` | 2 | pre-existing |
| `TelegramAppFacadeContractTest.php` | 4 | pre-existing |
| `TelegramAppIntegrationDocExampleTest.php` | 5 | F16-2 lane (untracked) |

Zero are in the two files this lane owns, and a refusal can only ever *add* errors in the file that
declares it — so the 36 are all pre-existing. CI's phpstan scope is **`src` only** (`composer
verify` → `phpstan analyse --level=5 --no-progress src`), so this directory-level run is extra
diligence rather than a gate, and the honest report is: **`src` clean (0), `tests/App` dir red on
other lanes' files, my files clean (0).** Nothing was relaxed to make them green.

One honest note on how this was reached: the first version of the new test file carried a
`self::assertTrue(true)` inside a `catch`, which phpstan flagged as
`staticMethod.alreadyNarrowedType`. That test asserted nothing beyond what test #1 already asserts,
so it was **deleted** rather than silenced — a tautology is not a gate.

---

## 5. THE BLAST RADIUS, STATED PLAINLY (this is the behaviour change the audit flagged)

A `teleframe.app.apps` config row whose **app name** holds a space **and** declares a call now
throws `InvalidArgumentException` out of the lazy registry closure
(`AppServiceProvider.php:174-185`), which `installTriggers()` resolves at `boot()`
(`AppServiceProvider.php:152`). Unhandled, that takes down every Laravel process, `php artisan`
included — the F16-5 shape.

Three things make this the right side of that trade, and none of them is "it is only a diagnostic":

1. **It is the same failure class the closure already has.** `appDefinition()` throws
   `RuntimeException` for a non-array row and for a missing name (`AppServiceProvider.php:178`,
   `:317`), and `define()` already throws for a blank name — all of them from the same closure, on
   the same path. This row was *already* a malformed config row that the guard had failed to notice;
   moving it from the wrong bucket to the right one invents no new blast radius.
2. **F16-5's guard does not cover it, deliberately.** That lane made a refused **install**
   (trigger shadowing — a property of several apps coexisting, decided at install time)
   reported-but-not-fatal. A name the wire grammar cannot represent is not an install condition; it
   is a malformed declaration, and the provider's own docblock states the posture for those:
   *"A malformed config row is a CONFIG ERROR and stays loud."* Swallowing this one would put the
   broken name back into the payload and restore the false red, reported at `teleframe:app list`
   instead.
3. **The refusal is narrower than the defect class it removes**, because of §1.5: the common case
   (a spaced app name with no scheduled call) still boots.

If an operator would rather have the whole app-row grammar checked without a boot-time fatal, that
is a change to `AppServiceProvider` — a file this lane does not own, and one where the F16-5 lane
just landed. Recorded as a decision for the operator, not taken here.

---

## 6. RESIDUALS THIS LANE DID NOT CLOSE (named, not absorbed)

1. **`AppCallSpec.php:89` now states something false**: *"the names are arbitrary non-empty strings
   (AppDefinition::define only rejects a blank one)"*. The digest's reasoning is still correct; the
   parenthetical is not. `AppCallSpec.php` is explicitly fenced off by the audit (§5 "Do not touch"),
   so it was **not** edited. One-line fix for whoever owns it: replace the parenthetical with a
   pointer to `AppDefinition::refuseUnrepresentableName()`.
2. **The worker CLI can still be handed an unrepresentable pair.**
   `bin/teleframe-worker:315-340` builds `[$app, $call]` from argv and hands it to
   `TemporalWorker(appCalls: …)`, which registers `WorkflowTypeCatalog::appCallType($app, $call)`
   unvalidated (`TemporalWorker.php:170-172`, `:206-217`). So `--app='my app' --call=status-ping`
   still reproduces the same disagreement from the other direction: a registered type the catalog
   reports NOT SERVED. Closing it needs the same rule applied at the CLI boundary
   (`bin/teleframe-worker` / `TemporalWorker`), neither of which this lane owns. This is why §3.4's
   agreement test walks the **declared** pairs only.
3. **`WorkflowTypeCatalog::parseAppCall()` was left exactly as it is.** That is deliberate: it is
   the honest parser (it declines what it cannot take apart), and §1.2 shows there is no correct
   version of it for spaced names — the ambiguity is in the data, not the parse.

## 7. FENCES COMPLIANCE

- **Touched, exactly:** `src/Teleframe/App/AppDefinition.php` ·
  `tests/App/AppCallSpecTest.php` · **new** `tests/App/AppNameRepresentsOnTheWireTest.php` · this
  evidence file.
- **Not touched:** `src/Teleframe/App/AppCallSpec.php`, `WorkflowTypeCatalog.php`,
  `TemporalWorker.php`, `bin/teleframe-worker`, `src/Laravel/AppServiceProvider.php`,
  `AppResponder.php`, `AppRuntime.php` — and every fenced path: `src/Teleframe/Bus/**`,
  `src/Teleframe/Ingest/**`, `tests/Bus/**`, `tests/Ingest/**`, `src/Teleframe/Backup/**`,
  `src/Laravel/config/**`, every `@generated` path.
- **No `git add`, no commit, no push.** `AppRuntime.php` and `AppRuntimeCallMergeTest.php` in
  `git status` are the **F16-6 lane's**, not this one.
- **No full suite.** Never `composer verify`, never a bare `vendor/bin/phpunit`. Only
  `tests/App` (fast, 0.55s), one narrow file, four out-of-dir files, `tests/Standalone/…`, phpstan on
  one package plus one test dir, the whole-tree smoke, the whole-tree credential guard. Each with
  `timeout -k 5`.
- **No live gate, no credentials, no network, no session string, no Temporal server** was touched.
  The probes are plain-PHP and offline, under `/tmp/f16-4-probe/` — outside the repository.

## 8. CONFIDENCE

- Every claim above carries a pasted command or a `file:line`; §1.1 and §1.2 are the audit's own
  probe plus one measurement the audit did not take.
- The refusal is proved **RED before / GREEN after** (§3.2, §3.3), not by a green alone, and the
  too-wide-guard cases are proved green in the RED run itself.
- **The judge is not this lane.** The two judgement calls to look at hardest are §1.5 (the guard is
  gated on the app declaring a call — the one place a reviewer could call it too narrow or too
  clever) and §5 (a config row can now take down `boot()`, which is why §1.5 exists).
- Stated limits: this closes the false red for every name that reaches the wire through
  `AppDefinition`, and nothing else. It does not prove a live Temporal server fires a schedule
  (F16-7, still open and unclosable by a commit).
