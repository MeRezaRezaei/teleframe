# FIX — V1.6 app framework: the silent-wrong trigger path, then the docs that denied it

**Lane:** `fix-f16` · **Source:** `.brain/evidence/2026-10-15-v1-6-audit.md` (verdict: *mechanism measured and
green — the DOCUMENTATION of it is what is broken, plus one silent-wrong trigger path*)
**HEAD at start:** `ddd95817` — *docs(bus): document the committed-key entry contract (S1 step 7)*
**Date:** 2026-10-15 · **Frictions in the audit:** 7 · **Fixed here:** 4 · **Deliberately not fixed:** 3
**No commit, no push, no `git add`.** Every gate below is pasted, and every new gate was observed
**RED against the old code** before it was observed green.

---

## 1. WHAT WAS FIXED

| Friction | Rank | Kind | Files | Verdict |
| --- | --- | --- | --- | --- |
| **F16-1** — an overlapping trigger pattern installed green and never ran | HIGH | **CODE (silent wrong)** | `src/Teleframe/App/AppResponder.php`, `tests/App/AppResponderTriggerShadowingTest.php` | **FIXED** |
| **F16-5** — one unreachable trigger in config took down every process | MED-LOW | CODE | `src/Laravel/AppServiceProvider.php`, `src/Laravel/Console/AppCommand.php`, `tests/App/AppRefusedTriggerDoesNotKillBootTest.php` | **FIXED — as a required companion to F16-1, not optional** (§3) |
| **F16-2** — the only `define()` example in `docs/` fataled; the correction under it was stale | HIGH | DOC | `docs/usage/integration.md`, `tests/App/TelegramAppIntegrationDocExampleTest.php` | **FIXED** |
| **F16-3** — the page five docs link to as "APP FRAMEWORK" never named the capability | MED | DOC | `docs/usage/app-framework.md`, `docs/usage/README.md`, `tests/App/AppFrameworkDocNamesTheCapabilityTest.php` | **FIXED** |
| **F16-4** — a space in an app name makes the catalog print a false red | MED-LOW | CODE/DOC | — | **NOT FIXED** (§4) |
| **F16-6** — `AppRuntime` merges per-app payloads with `+=` | LOW | CODE | — | **NOT FIXED** (§4) |
| **F16-7** — no live Temporal server, no live Telegram run | RESIDUAL | — | — | **NOT FIXED — unclosable by any commit** (§4) |

### 1.1 F16-1 — THE SILENT-WRONG TRIGGER PATH (closed first, as instructed)

The shipped guard compared the match **strings**, so only two apps declaring the *identical* pattern
collided. `HandlerMatcher` is first-match-wins over **overlapping grammar**, so the ordinary shapes
installed green and dead.

**The rule now implemented, in one sentence:** *a trigger is dead exactly when some other owner's row
precedes it in dispatch order and matches every update it would have matched* — refused before
registering anything, so a refusal leaves the table untouched.

Precedence is decidable from the shipped table without replaying the matcher: `all()` sorts priority
DESC with a stable tie-break, so a row already in the table precedes a newly appended one exactly when
its priority is `>=` the new one. Containment is decidable with string functions alone (zero regex,
`src/Teleframe/App/**` is outside the `preg_*` allow-list):

| outer \ inner | `*` | `Prefix*` | `Foo` | `%s` shape |
| --- | --- | --- | --- | --- |
| **`*`** | covers | covers | covers | covers |
| **`Prefix*`** | no | covers iff `Prefix` starts with it | covers iff `str_starts_with(Foo, Prefix)` | no |
| **`Foo`** | no | no | covers iff equal | no |
| **`%s` shape** | no | no | no | covers iff equal |

The `%s` (sscanf) shape is the only undecidable one and is reported as *does not cover* — never guessed,
which leaves such a trigger behaving exactly as it does today.

**What is still allowed, on purpose** (each pinned by a test so it reads as a decision, not an oversight):

- a **different priority** — priority is the documented disambiguation lever. Note the consequence,
  stated in the docblock and in `docs/usage/app-framework.md`: a new superset app at a higher priority
  is allowed and the already-installed app stops being reached. That is the host's stated choice.
- **disjoint** patterns — two independent rows.
- **within-app** overlap (one app declaring `'*'` and an exact match) — one app's own two rows are one
  program; refusing it would break a legal shipping declaration to police a self-shadow.

**Reproduced, then fixed** (`php /tmp/f16-probe/f16-1-probe.php`, real classes, real table, real matcher,
dispatch driven through `HandlerMatcher`):

```
BEFORE (ddd95817 AppResponder)
== case 1: onMessage '*' at priority 0 FIRST, then an app with an exact match ==
  install() returned: 1  (green, no refusal)
  isInstalled(app-exact): true
  rows on the table: 2
  matcher->match(updateNewMessage): match='*' tag=NULL
  handlers that ran: ["host-catchall"]            ← the app's handler NEVER runs

== case 2: prefix 'updateNewMessage*' FIRST, then the exact match ==
  install() returned: 1  (green, no refusal)
  matcher->match(updateNewMessage): match='updateNewMessage*' tag='app:app-prefix'

== case 3: existing '*' at priority 10, app exact at priority 0 ==
  install() returned: 1  (green, no refusal)
  matcher->match(updateNewMessage): match='*' tag=NULL

AFTER (this fix)
== case 1: onMessage '*' at priority 0 FIRST, then an app with an exact match ==
  install() REFUSED: app [app-exact] trigger [updateNewMessage] at priority 0 is unreachable: an untagged
  handler already registered the match [*] at priority 0, which matches every update this trigger would
  match, and handler matching is first-match-wins, so this app's handler would never run. Give one of them
  a different priority, or a different match.
  isInstalled(app-exact): false
  rows on the table: 1
== case 2 == install() REFUSED: … already registered the match [updateNewMessage*] …
== case 3 == install() REFUSED: … already registered the match [*] at priority 10 …
== control A: two DISJOINT matches at the same priority == install() returned: 1  (allowed, correct)
== control B: a NEW app above a host catch-all == install() returned: 1  (allowed, correct)
== control C: the SAME app declaring '*' and an exact match == install() returned: 2  (exemption stands)
exit=0
```

### 1.2 F16-2 — THE DOC THAT FATALED AND THE CORRECTION THAT LIED

`docs/usage/integration.md` §4.5 passed a **plain array** for a trigger row where `define()` requires
`AppTrigger` instances, and the note under it told hosts to avoid `define()`, `list()` and `calls()`
because *"None of the three exist on `AppRuntime`"* — all three exist (`AppRuntime.php:79`, `:91`,
`:103`, added by the 2026-09-26 reachability fix). Only the `service()` half was true.

Rewritten as: two executable blocks (`TelegramApp::define(...)` and
`TelegramApp::register(AppDefinition::define(...))`, both with `AppTrigger::on(...)` rows), a sentence
stating that a trigger row is an `AppTrigger` and an array is refused at declare time, a full signature
table of the real surface (`define`/`register`/`apps`/`list`/`resolve`/`calls`/`installCalls`/`runCall`/
`read`/`answer`/`transport`/`registry`/`responder`/`schedules`), and **one** correction kept — the
`service()` warning, which is still true.

### 1.3 F16-3 — THE PAGE NAMED AFTER THE CAPABILITY

`docs/usage/app-framework.md` now leads with **§0 The declarative app framework** — `TelegramApp`
(define/register/read/answer/runCall), `AppTrigger`/`AppCall` rows, the `teleframe.app.*` config
namespace with every key named against the shipped `src/Laravel/config/app.php`, the **unreachable-trigger
refusal table**, the scheduled-call/Temporal-worker requirement, the CLI, and a pointer to
`examples/ai-read-and-reply.php`. `docs/usage/README.md`'s index row was rewritten to name both halves
instead of describing the page as only the substrate.

The audit's own verification grep, before and after:

```
BEFORE:  grep -c TelegramApp docs/usage/app-framework.md   → 0
         grep -c 'teleframe\.app' docs/usage/app-framework.md → 0
         grep -c 'examples/'  docs/usage/app-framework.md → 0
AFTER:   grep -c "TelegramApp\|teleframe\.app\|examples/" docs/usage/app-framework.md → 21
         config keys named, each verified present in src/Laravel/config/app.php:
         teleframe.app.apps · teleframe.app.transport · teleframe.app.schedules
         teleframe.app.schedules_dsn · teleframe.app.schedules_task_queue
```

---

## 2. GATES — every command pasted, every new gate observed failing first

### 2.1 The nearest existing test, BEFORE any change

```
$ timeout -k 5 300 vendor/bin/phpunit tests/App
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.3.33
...............................................................  63 / 116 ( 54%)
.....................................................           116 / 116 (100%)
Time: 00:00.452, Memory: 65.00 MB
OK (116 tests, 385 assertions)
---EXIT:0
```

(The audit recorded this suite as transiently 116-with-1-failure under the sibling `s1-bus-inversion`
lane. In this worktree that sibling's test fix has already landed, so the baseline is green.)

### 2.2 RED FIRST — the F16-1 tests against the OLD `AppResponder`

```
$ cp /tmp/f16-probe/AppResponder.OLD.php src/Teleframe/App/AppResponder.php   # git show HEAD:
$ timeout -k 5 300 vendor/bin/phpunit tests/App/AppResponderTriggerShadowingTest.php
.......FFFF.E                                                 17 / 17 (100%)

1) …::an_app_trigger_behind_a_host_catch_all_is_refused
a trigger that can never win the catch-all must be refused, not installed dead
2) …::an_app_trigger_behind_a_prefix_row_is_refused
Failed asserting that exception of type "InvalidArgumentException" is thrown.
3) …::an_app_trigger_behind_a_higher_priority_catch_all_is_refused
Failed asserting that exception of type "InvalidArgumentException" is thrown.
4) …::a_refusal_is_recorded_for_the_reporting_surface
the install must be refused
1) …::a_clean_install_records_no_refusal
Error: Call to undefined method …\App\AppResponder::refusals()

ERRORS!
Tests: 17, Assertions: 34, Errors: 1, Failures: 4.
---EXIT:2
```

### 2.3 GREEN — the same file after the fix

```
$ timeout -k 5 300 vendor/bin/phpunit tests/App/AppResponderTriggerShadowingTest.php
.................                                                 17 / 17 (100%)
Time: 00:00.008, Memory: 34.50 MB
OK (17 tests, 46 assertions)
---EXIT:0
```

### 2.4 RED FIRST — the F16-5 tests against the OLD provider + command

```
$ git show HEAD:src/Laravel/AppServiceProvider.php > src/Laravel/AppServiceProvider.php
$ git show HEAD:src/Laravel/Console/AppCommand.php    > src/Laravel/Console/AppCommand.php
$ timeout -k 5 300 vendor/bin/phpunit tests/App/AppRefusedTriggerDoesNotKillBootTest.php
EEEE                                                                4 / 4 (100%)

1) …::test_a_refused_trigger_does_not_throw_out_of_provider_boot
InvalidArgumentException: app [second-reader] trigger [updateNewMessage] at priority 0 is unreachable:
the tag [app:first-reader] already registered the match [updateNewMessage] …

/home/codeh/Documents/projects/teleframe/src/Teleframe/App/AppResponder.php:218
/home/codeh/Documents/projects/teleframe/src/Teleframe/App/AppResponder.php:135
/home/codeh/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php:142
/home/codeh/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php:85
…/Illuminate/Foundation/Bootstrap/BootProviders.php:17
ERRORS!
Tests: 4, Assertions: 0, Errors: 4.
---EXIT:2
```

That stack **is** the finding: the refusal escapes `provider boot()` and kills the process. All four
tests error before reaching an assertion, which is exactly what "artisan included" means in practice.

### 2.5 GREEN — after the provider/command guard

```
$ timeout -k 5 300 vendor/bin/phpunit tests/App/AppRefusedTriggerDoesNotKillBootTest.php
....                                                                4 / 4 (100%)
OK (4 tests, 18 assertions)
---EXIT:0
```

`teleframe:app list` output the gate asserts on (real run, refused + healthy rows side by side):

```
+---------------+------+----------+-------+---------------------+
| name          | mode | triggers | calls | status              |
+---------------+------+----------+-------+---------------------+
| first-reader  | user | 1        | 0     | installed           |
| second-reader | user | 1        | 0     | REFUSED — see below |
+---------------+------+----------+-------+---------------------+
1 app(s) refused:
  - app [second-reader] not installed: app [second-reader] trigger [updateNewMessage] at priority 0 is
    unreachable: the tag [app:first-reader] already registered the match [updateNewMessage] at priority 0,
    which matches every update this trigger would match, and handler matching is first-match-wins, so this
    app's handler would never run. Give one of them a different priority, or a different match.
```

### 2.6 RED FIRST — the F16-2 doc gate against the OLD doc

```
$ git show HEAD:docs/usage/integration.md > docs/usage/integration.md
$ timeout -k 5 300 vendor/bin/phpunit tests/App/TelegramAppIntegrationDocExampleTest.php
1) …::test_every_documented_example_block_executes
docs/usage/integration.md §4.5 block #1 throws InvalidArgumentException: app [echo-bot] trigger list may
only contain AppTrigger instances, got array at index 0 — the doc example must run.
2) …::test_no_documented_trigger_row_is_a_plain_array
3) …::test_the_section_makes_no_claim_that_define_list_or_calls_are_missing
   … does not contain "none of the three exist"
Tests: 4, Assertions: 14, Failures: 3.
---EXIT:1
```

### 2.7 GREEN — after the doc rewrite

```
$ timeout -k 5 300 vendor/bin/phpunit tests/App/TelegramAppIntegrationDocExampleTest.php
....                                                                4 / 4 (100%)
OK (4 tests, 20 assertions)
---EXIT:0
```

### 2.8 RED FIRST — the F16-3 doc gate against the OLD docs

```
$ git show HEAD:docs/usage/app-framework.md > docs/usage/app-framework.md
$ git show HEAD:docs/usage/README.md      > docs/usage/README.md
$ timeout -k 5 300 vendor/bin/phpunit tests/App/AppFrameworkDocNamesTheCapabilityTest.php
1) …::the_page_names_the_declarative_layer
2) …::the_page_documents_the_capability_the_owner_named
3) …::the_page_documents_the_unreachable_trigger_refusal
4) …::every_config_key_the_page_names_exists_in_the_shipped_config
Failed asserting that an array is not empty.
5) …::every_facade_method_the_page_shows_exists_on_the_runtime
Failed asserting that an array is not empty.
6) …::the_usage_index_row_names_the_declarative_layer
   …contains "TelegramApp" …
Tests: 6, Assertions: 14, Failures: 6.
---EXIT:1
```

### 2.9 GREEN — after the doc rewrite

```
$ timeout -k 5 300 vendor/bin/phpunit tests/App/AppFrameworkDocNamesTheCapabilityTest.php
......                                                              6 / 6 (100%)
OK (6 tests, 37 assertions)
---EXIT:0
```

### 2.10 The whole V1.6 surface, AFTER every change in this lane

```
$ timeout -k 5 300 vendor/bin/phpunit tests/App
...............................................................  63 / 141 ( 44%)
............................................................... 126 / 141 ( 88%)
...............                                                141 / 141 (100%)
Time: 00:00.478, Memory: 67.00 MB
OK (141 tests, 491 assertions)
---EXIT:0
```

116 → 141: **+25 tests** (11 F16-1 cases incl. 2 decisions pinned, 4 F16-5 boot cases, 4 F16-2 doc
cases, 6 F16-3 doc cases).

### 2.11 Static analysis on the touched packages

```
$ timeout -k 5 240 vendor/bin/phpstan analyse --level=5 --no-progress \
    src/Teleframe/App src/Laravel/AppServiceProvider.php src/Laravel/Console/AppCommand.php
Note: Using configuration file /home/codeh/Documents/projects/teleframe/phpstan.neon.dist.
 [OK] No errors
---EXIT:0
```

### 2.12 The neighbouring substrate and the schedule worker (after)

```
$ timeout -k 5 300 vendor/bin/phpunit tests/Handler
............................................................    186 / 186 (100%)
Time: 02:09.203, Memory: 87.00 MB
OK (186 tests, 392 assertions)
---EXIT:0

$ timeout -k 5 300 vendor/bin/phpunit tests/Store/WorkerTickReachabilityTest.php \
    tests/Store/TemporalWorkerRegistrationTest.php
.....................................                             37 / 37 (100%)
OK (37 tests, 230 assertions)
---EXIT:0
```

`tests/Handler` has **no** before-reading in this lane — it is reported as a post-change green only, and
is stated as such rather than implied to be a before/after pair.

### 2.13 Whole-tree gates

```
$ timeout -k 5 180 php bin/scan-credentials.php
credential-guard: clean (5726 files scanned (git working tree (tracked + untracked)), min run 200,
fragment on, history scanned (every commit reachable from all; 931 of 931 commits present,
object set COMPLETE — not shallow, no object absent))
---EXIT:0

$ timeout -k 5 120 php bin/standalone-smoke.php
…
  ✓ RequireTelegramUserSession constructs plain-PHP + refuses a session-less call
---EXIT:0
```

**The smoke gate is GREEN here.** The audit recorded it red at `ddd95817` and charged to the sibling
`s1-bus-inversion` lane (`src/Teleframe/Bus/**`); that lane's work is present in this worktree, so the
gate now passes. Reported as measured, not assumed, and charged to no one.

---

## 3. WHY F16-5 WAS FIXED THOUGH IT WAS NOT "TOP" — IT WAS NOT OPTIONAL

The audit ranked F16-5 medium-low **as it stood**: the only way to reach a refusal was two apps
declaring the *identical* match. F16-1 widens the guard to ordinary configs — a host `onMessage()`
catch-all plus an app is the case the audit itself calls "an ordinary thing to do" — and
`installTriggers()` had **no try/catch** around `install()`. So fixing F16-1 alone would have converted
a silent wrong into a **process-killing exception** for an ordinary config. Shipping the guard without
the guard-guard would have been a net regression in blast radius.

What was done:

- `AppResponder` records the refusal as the module's own **`AppException`** naming the app and the
  trigger, BEFORE it propagates — `refusals()` / `refusalFor($name)` (the app name is a **field**, not a
  substring of the message, so a name that is a prefix of another cannot match).
- `AppServiceProvider::installTriggers()` installs each app under its own guard: the refusal is recorded,
  the remaining apps still install, **`boot()` survives**.
- `teleframe:app list` gained a `status` column (`installed` / `REFUSED — see below`), prints each
  refusal, and exits **non-zero**. `teleframe:app register` reports the same refusals instead of letting
  `InvalidArgumentException` escape `handle()` (which catches `RuntimeException`, **not**
  `InvalidArgumentException` — the old path left artisan with a bare stack trace and no app names).
- The refusal is **neither silent nor fatal**, which is the point.

`DaemonCommand::installApp()` already caught this (`DaemonCommand.php:1006-1020`, "Never throws: a
shadowed trigger … must not take the daemon's rotation down") and was left untouched — it is also a file
another lane has in flight.

---

## 4. WHAT WAS DELIBERATELY **NOT** FIXED, AND WHY

### F16-4 — a space in an app name prints a false red (MED-LOW)

**Not fixed. It is a false red in a *diagnostic string*, not a wrong behaviour**: the schedule would
still run, because the activity reads `app`/`call` off the **payload**
(`AppRunCallWorkflow.php:44-45`), not out of the workflow type string. The audit measured it as "rare,
and in the safe direction". The audit's preferred fix is a **declare-time refusal** of names carrying an
interior space (`AppDefinition.php:41-43` currently rejects only blank). That is a **host-visible
behaviour change** — a config row that works today would start throwing — and it belongs in its own lane
with its own decision record and its own test ("worker and catalog AGREE for every name either path
accepts"), not smuggled in beside a silent-wrong fix. It is named here so it stays visible, not
forgotten. It is genuinely cheap for whoever picks it up: `AppDefinition::define()` plus
`tests/App/AppCallSpecTest.php`.

### F16-6 — `AppRuntime` merges per-app payloads with `+=` (LOW)

**Not fixed.** It is latent, not live: `callId()` is a function of the `(app, call)` pair
(`AppCallSpec.php:114-122`) and within-app duplicate call names are refused at declare time
(`AppDefinition.php:88-94`), so the union cannot drop a key today. The audit itself notes the
`array_replace()` swap "is a no-op on unique keys, so the green proves nothing on its own — the diff is
the evidence", which means the change carries **no gate**. A one-line change that cannot be gated in a
lane whose whole argument is that unverified gates are the problem is the wrong trade here. Recorded, not
fixed.

### F16-7 — no live Temporal server, no live Telegram run (RESIDUAL)

**Not fixable by any commit**, as the audit states. The chain is crossed from producer to transport with
a real SDK encode/decode round trip and the real worker registration
(`tests/App/AppCallScheduleProducerConsumerTest.php`), but "a Temporal *server* dispatches it on the
cadence" and "`UserAccountScope::getHistory()` against Telegram" both need an environment this repo does
not have. What closes it is the sibling `env-roadrunner` node plus a funded live account — an operator
decision, already recorded as owner-gated. Nothing in this lane changed its status; it is named so the
score for V1.6 is not read as higher than it is.

---

## 5. ONE EXISTING TEST FIXTURE CHANGED — DISCLOSED

`tests/App/AppResponderTest::test_uninstall_counts_only_this_apps_tagged_rows_and_never_removes_rows`
put a foreign `'*'` catch-all at **priority 0** and then installed an app whose first trigger is also
priority 0. Under the corrected rule that app trigger genuinely cannot win — the fixture had been
creating a dead registration all along, and the suite went red on the fix:

```
1) …AppResponderTest::test_uninstall_counts_only_this_apps_tagged_rows_and_never_removes_rows
InvalidArgumentException: app [echo-bot] trigger [updateNewEcho-bot0] at priority 0 is unreachable:
the tag [watchdog] already registered the match [*] at priority 0, …
```

The fixture's **subject** is the tagged-row count, not the ordering, so the foreign catch-all was moved
to **priority −1** (one step below), which keeps the foreign-tagged-row scenario intact and uses the
documented priority lever. The test's assertions (`count 3`, `removed 2`, table never shrinks) are
unchanged. No production behaviour was relaxed to make a test pass.

---

## 6. FENCES, COMPLIANCE, AND THINGS THIS LANE DID NOT TOUCH

- **No `git add`, no commit, no push.** `git status` still shows the sibling lanes' work in
  `src/Teleframe/Bus/**`, `tests/Bus/**`, `tests/Ingest/**`, `bin/**`, `src/Laravel/config/**`,
  `src/Teleframe/Backup/**`-adjacent files and `docs/usage/store-backup.md`, all untouched by this lane.
- **This lane's diff, exactly:**
  `src/Teleframe/App/AppResponder.php` · `src/Laravel/AppServiceProvider.php` ·
  `src/Laravel/Console/AppCommand.php` · `docs/usage/app-framework.md` ·
  `docs/usage/integration.md` · `docs/usage/README.md` · `tests/App/AppResponderTest.php` (fixture, §5) ·
  `tests/App/AppResponderTriggerShadowingTest.php` · **new** `tests/App/AppRefusedTriggerDoesNotKillBootTest.php`
  · **new** `tests/App/TelegramAppIntegrationDocExampleTest.php` ·
  **new** `tests/App/AppFrameworkDocNamesTheCapabilityTest.php` · **new** this evidence file.
- **`tests/App/AppReachabilityIntakeTest.php` also shows as modified in `git status` — it is NOT this
  lane's.** Its diff removes the `Teleclient` argument from an `IngestConsumer` construction: the
  sibling `s1-bus-inversion` lane's Bus-shape work, present in the worktree before this lane started.
- **Never touched:** `src/Teleframe/Bus/**`, `src/Teleframe/Ingest/**`, `tests/Bus/**`, `tests/Ingest/**`,
  `bin/**`, `src/Teleframe/Backup/**`, `src/Laravel/config/**`, `src/Laravel/Migrations/**`, `tests/Live/**`,
  `LiveEndpointPolicy`, the Temporal server at `127.0.0.1:7233`, `src/Teleframe/App/AppCallSpec.php`,
  `src/Teleframe/App/AppDefinition.php` (F16-4 not taken), and every `@generated` path.
- **No `@generated` file was edited.** Nothing under `src/Schema/Generated/**`, `src/Laravel/Migrations/**`,
  `src/Schema/schema/**`, `src/Schema/skills/**` or the generated method files was read for edit or
  written.
- **The full suite was NOT run** — never `composer verify`, never a bare `vendor/bin/phpunit`. Only
  `tests/App` (the whole V1.6 surface, 0.48s), `tests/Handler`, and two single `tests/Store` files were
  run, each with `timeout -k 5 <secs>`.
- **Layer gap reported as intentional, and NOT "fixed":** the schema artifacts catalogue **Layer 229**
  (`composer.json` `extra.telegram-layer`) while the wire speaks **Layer 227**
  (`EncryptedConnection::LAYER`). That gap is deliberate; this lane touched no schema or wire file.
- **No live gate was run.** No session string, no network, no credentials were used; the probe and tests
  are plain-PHP and offline.

---

## 7. CONFIDENCE

- Every fix has a **RED-before / GREEN-after** pair pasted above, run from the repository root, each with
  `timeout -k 5`. No fix is claimed on the strength of a passing green alone.
- The three doc gates are **content gates, not presence gates**: the F16-2 one *executes* the example
  extracted from `docs/usage/integration.md` itself (no hand-copied duplicate that could drift), the
  F16-3 one verifies every `teleframe.app.*` key against the shipped config file and every
  `TelegramApp::method(` against `AppRuntime`, and the README row is pinned so the index cannot drift
  back to describing the page as substrate-only.
- **The judge is not this lane.** The independent VERIFY node re-runs `tests/App`, `tests/Handler`, the
  two doc gates and phpstan against this diff; the F16-4 deferral and the §5 fixture change are the two
  judgement calls it should look at hardest.
- **Stated limits:** the guards are as good as the containment relation they implement, which is exact
  for the three regex-free forms and deliberately declines to decide the `%s`/sscanf shape (equality
  only — the case the shipped guard already covered). The refusal surface is now wider, which is why
  §3 was not optional. And F16-7 remains: nothing here proves a live Temporal server fires a schedule, or
  that Telegram accepts what `read()`/`answer()` send.