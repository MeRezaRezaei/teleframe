STEP 1 of brain-test-smells: find state that OUTLIVES its test. Repo: /home/codeh/Documents/projects/teleframe

THE RULE: "Anything that outlives the test — static variables, singletons, registries — is the shared-fixture smell in disguise, in the SUT *and* in the test framework." We have one confirmed instance (a test renamed a DB column and never renamed it back). Your lane finds the rest, by static analysis rather than by running.

SCOPE — READ ONLY, produce one report. Do NOT edit any file except the report.

SEARCH src/ AND tests/ for:
1. `static` properties and `static $` variables that hold mutable state — especially registries, caches, singletons, resolved-container handles.
2. Singleton accessors: `instance(`, `getInstance(`, `singleton(`, `static::`, `self::$`, `Container::getInstance()`, `Facade::getFacadeRoot()`.
3. Global/static state in the test harness: anything on `self::` or `static::` in tests/, `setUp`/`tearDown` asymmetry (state SET in setUp but never CLEARED in tearDown), and tests that mutate a shared fixture without restoring it.
4. `Schema::` mutations inside tests that are not wrapped in try/finally or a transaction — a renamed/dropped column, an added index, a dropped constraint, a TRUNCATE. These are the highest-yield: we already found one such leak.
5. Env-var mutation inside a test without restore (`putenv(`, `$_ENV[`, `$_SERVER[`).

FOR EACH FINDING report:
- file:line, what state it holds/mutates
- whether it is SET-UP-ONLY (no teardown) and therefore leaks, or is scoped
- the concrete blast radius: what would a later test in the same process see?
- the minimal fix shape (try/finally, a Creation Method, an explicit teardown, a per-process database) — a one-liner, not an implementation
- severity: does it affect only this test class, the whole area, or the whole run?

DELIVERABLE — `.brain/evidence/2026-10-17-step1-outliving-state.md`:
- a ranked table, most-dangerous first
- an explicit statement of how many candidates you inspected vs how many are real leaks, so the number is not mistaken for exhaustive
- for the top 3, the exact minimal reproduction command if one exists

CRITICAL RULES:
- Report a candidate as a candidate. Do NOT claim a leak you have not demonstrated — say "suspected" and say what would demonstrate it.
- A grep-shaped finding stated as a verdict is the failure mode this project has now hit TWICE (a 176-test false accusation, a sampled density figure). Read the code before you name it a leak.
- Never run the full suite. `timeout -k 5` on everything.

REPORT BACK: candidates inspected, real leaks (with the one you rate highest and why), and how many you could not classify.

I'll start by setting the goal, then do the static analysis.

Now the highest-yield category: `Schema::` mutations in tests.

The confirmed instance is already fixed (commit 9d8282c7). Now I hunt the same shape — DDL mutations without restore.

Real runtime DDL sites. Reading the highest-risk ones.

Found a strong candidate. Now the MySQL DB lifecycle — does it survive across classes?

Now the Ingest track — `DatabaseTruncation` means schema mutations are un-undoable. Checking what mutates there.

Pivoting to categories 1–3: static mutable state in `src/`.

Promising candidate. Verifying whether the leak has an observable cross-class blast radius.

Two real candidates. Reading `AmqpExtension` — a process-global that fakes extension availability.

`TLRegistry::register()` has no reset — and tests overwrite real constructors. Reading.

`register()` writes statics only after parsing succeeds — so the throwing test doesn't leak. But the reverse-map overwrite does. Verifying concretely.

Found a process-global container swap with no restore. Enumerating callers.

Let me verify the harness runs, then attempt a real demonstration rather than asserting one.

Reproduced: 4 leaked handlers. Now the control, to prove it's the prior file and not the probe.

Now testing candidate #2 — the unrestored global container swap — with the same differential method.

The control failed too — my probe's premise was wrong. Rewriting it to discriminate the capsule swap specifically.

Candidate #2 not demonstrated — Testbench re-establishes the container per test. Building a real repro for #3 so every command I print is verified.

Two leaks reproduced with controls. Writing the report.

Report: `.brain/evidence/2026-10-17-step1-outliving-state.md`

**Candidates inspected: 191.** 35 static-property/`static $` declarations in `src/` (18 files) · 18 singleton-accessor sites in `src/` (5 mechanisms) · 62 static properties in `tests/` (48 files) · 13 **runtime** DDL sites in `tests/` · 58 env-mutation sites (15 files) · 5 harness traits owning global state.

**Real leaks: 4** — 2 reproduced with green controls, 1 read-verified, 1 suspected.

**Highest-rated: `tests/Handler/TeleframeFacadeTest.php`.** Its `setUp()` (:46) has no `HandlerRegistry::reset()` and the file has **no `tearDown()` at all**, yet four methods register into `HandlerRegistry::$instance` — a process-global singleton that `TeleframeServiceProvider.php:126` binds as a container singleton. Reproduced differentially: probe alone reads **0 handlers (OK)**; after that one file it reads **4 handlers (fails)**. The 4 matches the 1+2+1 registrations predicted by reading the four test bodies. Blast radius is the whole process, and every later test that dispatches through the real pipeline runs those four stale closures. Two-line fix; the pattern already exists in 12 sibling files.

Also confirmed: `TLRegistryTest`/`TLCodecTest` leak two constructors into `TLRegistry`'s four statics (reproduced; but effect **measured nil** — all three land in empty slots, verified). `AmqpUploadQueueDurabilityTest:250` leaks a source-root allow-list entry with nil effect. **Suspected, not run:** `TfDialogFiltersFamilyFkOnMysqlTest.php:510-586` — two `ALTER TABLE ADD CONSTRAINT` whose `DROP` is *not* in a `finally`, textually the same shape as the confirmed instance, on a cross-process MySQL DB; needs `TELEFRAME_MYSQL=1`.

**Could not classify: 4** — within-method container reads at ~40 `capsuleFor()` call sites; the rest of the MySQL track; the rest of the Pg track; `tests/Live`+`tests/Credentials` subprocess effects.

Three things worth your attention beyond the ranked list:
- **The confirmed instance is already fixed** (commit `9d8282c7`, `try`/`finally` at :326-349) — that file's yield was zero; everything else came from hunting the *shape*.
- **~24 candidates cleared on reading**, three of them textually identical to the confirmed instance. Two were outright false positives: `MySqlDialPortabilityTest:584` is inside a heredoc, and both `$_SERVER` hits are in comments. I also discarded one of my own probes mid-lane when its control failed — a plain PHPUnit test has no `config` bound either way, so it could not discriminate.
- **The amplifier:** `tests/Ingest/Concerns/RunsMigrations.php` uses `DatabaseTruncation` — migrate once, truncate between, no rollback — so any DDL under `tests/Ingest` would be un-undoable for the whole process. Loaded gun, safety still on.
