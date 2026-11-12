You are measuring mutation coverage for a PHP repo at /home/codeh/Documents/projects/teleframe (Laravel + raw MTProto Telegram client). Work ONLY inside that directory. Do NOT push to any remote. Do NOT commit. Do NOT use `git stash`, `git checkout --`, or any command that touches files outside /tmp.

# CONTEXT: what has already been proven, so you do not repeat it

A previous session applied Infection (PHP mutation testing) to `src/Core/Entities/EntityParser.php` and drove it from 264 killed / 137 escaped / 65.35% Covered MSI up to 392 killed / 23 escaped / 92% Covered MSI. It found and fixed TWO real shipped defects:
1. `EntityParser.php` — an unclosed ``` fence silently deleted 3 characters of user text.
2. `phpunit.xml.dist` — `failOnWarning`/`failOnNotice`/`failOnDeprecation` were absent, so production code reading an out-of-bounds array key emitted a PHP warning and PHPUnit still exited 0. Those three attributes are now set.

# THE THREE FACTS THAT MATTER MOST FOR YOUR TASK — read carefully

**1. `--with-timeouts` is mandatory.** Without it Infection scores an infinite-loop mutant as ESCAPED (the test never returns a verdict). With it, it is a kill. Every run you do must include it. A number produced without this flag is wrong and will be discarded.

**2. Reproduce the tool's diff, never a mutation you invented.** Infection's `Increment` mutator on `$i++` produces `$i--`, not `$i += 2`. Hand-choosing an "equivalent-looking" plant proves a different claim than the one that matters and wastes probes. When you plant a mutation to check whether a test catches it, first read the exact diff Infection printed for that mutant ID.

**3. A warning that "production code read past the end of an array" is a real signal.** The phpunit gate now fails on warnings, so it should surface as a FAILURE with non-zero exit, not a soft pass.

# YOUR TASK

There are FOUR Infection config files in the repo. Measure the three that have never been run. Find them first (`infection.json5` files under the repo root — read each one to see which source directory it targets).

For EACH of the three unmeasured configs:

1. Build a phpunit.xml in /tmp that lists exactly the test files that cover that config's source directory. Start by listing the test files under tests/ and pick the ones matching the source area. Keep the list explicit — no `--filter`, no whole-suite runs.
2. Run Infection scoped to that config's source directory, with `-j4 --with-timeouts --min-msi=0 --min-covered-msi=0 --no-progress`. ALWAYS wrap in `timeout -k 5 <secs>` — size the seconds to the real expected duration. Exit 124 is a result to report, not a failure to hide.
3. **Run it at least TWICE on an unchanged scope before reporting any number.** If the two runs disagree, that is itself the finding — report the variance, do not average it.
4. Also run the SAME scope WITHOUT `--with-timeouts` once, and report the difference in escaped count. Quantify exactly how many escaped mutants are invisible loops. This is a headline number.
5. Write any temp config/logs ONLY under /tmp, never into the repo.
6. If Infection dies with SIGTERM/143 partway (this has happened before on the unscoped whole-repo run), report the exact exit code, the point it died, and your best evidence-based hypothesis for the cause. Do not silently retry forever and do not report it as a pass.

# CONSTRAINTS (hard rules for this repo)

- NEVER run the full test suite locally. Whole-directory runs are only acceptable for directories you know are fast. `tests/Ingest`, `tests/MySql`, `tests/Pg` and `tests/Schema` are NOT fast — for those, run single files.
- Every command carries `timeout -k 5 <secs>`.
- No `preg_*()` in `src/**` — if you need to write a helper script, put it in /tmp.
- Never edit an `@generated` file.
- Never invent a number. A number you did not personally see in command output does not go in your report.

# WHAT TO REPORT BACK (this exact structure)

For each of the three configs:
- source directory covered, number of covering test files, exact command run
- mutants total / killed / escaped / mutation code coverage / covered MSI
- whether two runs agreed, and the variance if not
- the without-`--with-timeouts` escaped count, and the delta
- which specific mutants escaped, grouped by file:line with mutator name (use `--show-mutations=max` and grep the output)
- your read of WHY the top 3-5 escaping mutants escaped — is it a genuine test gap, an unobservable mutation, or a hanging loop? Give the evidence for each verdict, and say "untriaged" where you have no evidence. Do NOT label a mutant "unkillable" without a concrete argument.
- anything that made you STOP short of a complete measurement, named precisely.

Be concise but complete. Evidence over prose. If a number is uncertain, say so.

I'll start by finding the four Infection configs and understanding the repo layout.

Only one `infection.json5` at root. Let me search wider — the task says there are four.

One `infection.json5` at root — not four, and it names **five** source directories. Before I report a premise mismatch, let me verify against git history and check the goal.

`infection.json5` is **untracked** and git history has **zero** infection files. Let me fix the goal mode and hunt for the "four configs" — the prior session left artifacts in `/tmp/infection`.

Now I have the key fact. The verbatim (line 5668) says *"the other four `infection.json5` directories are unmeasured"* — so the prior session counted **directories in one config**, not four config files. Let me verify reality and check the coverage driver exists.

xdebug present, Infection 0.35.8. Four never-measured dirs: `src/Bot` (2 files), `src/Schema` (52), `src/Laravel` (160), `src/Teleframe` (601). Let me map the test tree.

Mapping is clear. Let me read the phpunit config and inspect the smallest unmeasured scope (`src/Bot`) to calibrate the harness cheaply first.

Note: `src/Bot/Methods/Generated/Bots.php` is `@generated` — I must exclude `Generated/` from every source scope. Let me confirm Infection's config keys for a custom phpunit config.

Now let me establish the true covering test set for `src/Bot` and confirm the modern Infection key for a custom phpunit config.

`src/Bot` code is exercised from `tests/Bot` plus several `tests/Notify`/`tests/Laravel`/`tests/Store` files. Let me build the /tmp harness and validate the covering set with a cheap phpunit run before spending Infection time.

Live test self-skips without credentials — excluding it (it contributes no coverage). Let me write the 14-file covering set and validate it passes before spending Infection time.

Covering set green: 113 tests / 440 assertions / 11.6s. Now the harness proof (`--noop` must yield 0 killed), then the first real run.

Empty `excludes` fails schema (minItems 1) — removing the key since I scoped to `Services/` directly.

Infection already injects its own `--configuration`, so mine collides. Let me read how Infection resolves the phpunit config path.

Found it — Infection derives the PHPUnit config path from the *infection config's* directory. Let me confirm the filename it looks for.

There's a `phpUnit.customPath` config key — that's the clean route. Let me confirm it in the schema and the locator's default filenames.

`phpUnit.configDir` is the supported key. Let me wire it and re-run the harness proof.

Harness proof passes: 69 mutants, 0 killed (correct for `--noop`), MCC 100%. Note it already flags **5 timed-out** mutants. Now run 1 with `--with-timeouts`.

Run 1: **72 total / 35 killed / 32 escaped / 5 timed out / MCC 100% / Covered MSI 52%**. Now run 2, unchanged scope, to test variance.

Run 2 is **identical** to run 1 — zero variance. Now the same scope **without** `--with-timeouts`.

Unexpected: **without** `--with-timeouts` the numbers are byte-identical (still 5 timed out). Let me check what that flag actually does in 0.35.8 before concluding.

`--with-timeouts` maps to `timeoutsAsEscaped`. Let me find how that's consumed — the escaped count didn't move, which needs explaining.

Both runs identical to run 1 — suspicious. `Metrics/Calculator.php:88,134` shows the flag changes MSI *math*, so identical output means something else. Let me check for Infection's result cache (note `/tmp/infection` already had 1079 cache dirs).

The summary says **`Timed Out: 0`, `Skipped: 5`** — so those 5 are not timeouts at all. Let me read the text log to see exactly what they are.

`ShowMetricsReporter.php:104` prints the **Skipped** count with a timeout-flavoured label — a mislabel in 0.35.8. Let me find why they're skipped.

`maxTimeouts` defaults to null, so that's not it. Let me find what actually produces `SKIPPED`.

Now the mechanism is clear: `MutationTestingRunner::takingTooLong()` **skips any mutant whose estimated test time already exceeds the config `timeout`** (10s here) — never executed. Let me confirm the MSI denominator and identify those 5.

`timeouted: 0` — **zero timed-out mutants**. And `Calculator` gets denominator = total − skipped − ignored = 72 − 5 = 67, so 35/67 = 52.24% → **52%**, matching exactly. The flag is a no-op because the timed-out count is zero. Let me extract the full mutant inventory.

log.json lacks file/line in this shape — the text log has it. Let me parse `log.txt` and check which sections exist.

Complete inventory captured. Now evidence for the top escapees — let me read the source and check what the tests actually exercise.

Key evidence. Let me resolve one puzzle: `login()`'s body appears untested, yet MCC reported 100%.

Decisive evidence. One more cheap experiment: raise `timeout` to confirm the 5 skipped mutants are a timeout artifact, not untestable code.

Confirmed, and it's a headline finding. With `timeout: 60`: **Skipped 5 → 0, Killed 35 → 36, Escaped 32 → 36, MSI 52% → 50%**. Let me identify which of the 5 was killable.

Scope 1 complete and rich. Now scope 2: `src/Laravel`. Let me build the explicit covering set and probe cost with `--noop` before committing to full runs.

Laravel covering set green: **781 tests / 4078 assertions / 2m44s**. Now the `--noop` probe to get mutant count and coverage cost.

The `src/Laravel` full run blew past 40 minutes during the **initial coverage run** — this is the documented blocker. Let me capture hard evidence for the cost with a bounded, exit-code-captured probe.

Coverage initial run is only **3m45s (exit 0)** — so the 40-minute stall wasn't the initial run. Let me re-probe `--noop` with a bounded timeout to capture the real exit code and mutant count.

`--noop` fails: **JUnit report never written**. Let me diagnose that quickly since it may block every scope.

Let me pivot to a fast, well-defined sub-scope of `src/Laravel` and test whether the junit failure is systemic.

`tests/Console`: 103 tests / 553 assertions / 1m01s, green. Run 1 of the `src/Laravel/Console` scope.
