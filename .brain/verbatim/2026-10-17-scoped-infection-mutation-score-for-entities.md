MEASURE A MUTATION SCORE — the one question brain-test-proof exists to answer. Repo: /home/codeh/Documents/projects/teleframe

CONTEXT: Infection 0.35.8 is installed (`vendor/bin/infection`) and Xdebug is the coverage driver. NO mutation score has ever been measured for this repo. That is the gap.

THE BLOCKER YOU MUST WORK AROUND HONESTLY: Infection's INITIAL test run executes the whole suite, and `tests/Config/DeclaredKeyCoverageTest` is RED (173 actual vs 176 expected declared config keys -- a pre-existing three-way drift between the test's hardcoded counts, src/Laravel/config/teleframe.php, and ConfigKeyRegistry). So a full-suite Infection run will abort before mutating anything.

DO NOT "FIX" tests/Config -- that needs a product decision about whether vault-factory wiring exists, which is out of your scope. Instead, scope the run, which is what brain-test-proof step (a) prescribes anyway: "limit analysis to the code that you are changing".

METHOD, in order, and do NOT skip step 1:

1. HARNESS PROOF FIRST — the non-negotiable gate. The healthy result is that EVERY mutant ESCAPES. ANY kill reported by this run means the toolchain is lying to you and you must stop and say so.
   Infection has no `--only-covered` in 0.35 (that is the 0.26 name). Correct flags: `--noop`, `--dry-run`, `--skip-mutation` does not exist. Run:
     timeout -k 5 900 vendor/bin/infection --noop --no-progress -j4 --min-msi=0 --min-covered-msi=0 src/Core/Entities
   PASTE THE OUTPUT. If anything is KILLED in a --noop run, that is a finding in itself — report it, do not proceed to a score.
   NOTE: the initial test run may still fail on tests/Config. If it does, say so and move to step 2 rather than reporting a score you cannot trust.

2. SCOPE IT. Pick ONE small, high-value target and measure it properly:
   - `src/Core/Entities` is the target of choice: it is where the real shipped Telegram protocol defect lived (the messageEntityPre rtrim bug and its two siblings), and `tests/Core` runs in ~56s.
   - If Infection's initial run insists on the whole suite, write a minimal `infection.json5` with a `testFramework: phpunit` source/`tests` mapping scoped to that directory, or pass `--filter`. VERIFY the scoping worked by confirming the initial test run's test count dropped.

3. REPORT THE TWO NUMBERS, not one. Raw MSI (`--min-msi`) rises when you cover MORE code, which is the trap. The number that means anything is COVERED MSI (`--min-covered-msi`), because it rises only when the tests you already have start noticing changes. Report both and say which one you would gate on and why.

4. READ THE SURVIVORS. Every survivor is a demonstrated hole: the tool changed the code in a named way and the whole suite passed. List the top survivors by mutator family, and for each say whether it is a REAL GAP (nothing observes this behaviour) or an UNKILLABLE (equivalent mutant, config literal, logging call). brain-test-proof's operator rule: a survivor you cannot place in a row and cannot dismiss is a REAL GAP -- "I do not understand this mutant" is not an explanation, because the demonstration has already happened.

5. DO NOT write tests or fix code. Measurement and reading only. Report what is missing; a later step writes it.

CRITICAL:
- `timeout -k 5` on everything, sized to the run. exit 124 is a named result.
- Never run the full suite. Never `composer verify`.
- Do NOT commit. Do NOT edit tests or src.
- If Infection cannot produce a trustworthy number here, say exactly what blocked it. A blocked measurement reported honestly is worth more than a number you cannot defend -- this session has already produced four wrong numbers that each had to be corrected.

REPORT BACK: the --noop output, the scope you used and proof it took effect, raw MSI and covered MSI, the survivor list by mutator family with real-gap vs unkillable verdicts, and an honest statement of what you could not measure.

I'll start by loading the skill that owns this question, then verify the environment before touching anything.

Goal set. Now step 1 — harness proof with `--noop`. First, a quick look at the config so I understand what Infection will pick up:

Now the non-negotiable harness gate:

Exit 1 on the `--noop` — I need the full output, not the tail. Re-running with complete capture:

**Exit143 is SIGTERM — not a test failure.** The operator's premise (red `tests/Config`) is not what stopped this run. Diagnosing before I touch the score:

`tests/Config` is confirmed red (2 failures) — but that is **not** what killed the run. The run died on signal 15. Hunting the actual killer:

Many SIGTERM handlers get armed process-wide. Let me pin down which suite actually sends it — bounded, one dir at a time:

Supervisor is clean. The fork-based tests use `@posix_kill($pid, ...)` in teardown — if `$pid` is ever `0`, that signals the **entire process group**. Checking those teardowns:

Pivoting to the critical path — I have enough to report the unscoped blocker honestly. Checking scoping levers and who actually tests `EntityParser`:

Found the right scoping lever: `--map-source-class-to-test` filters the initial test run to only tests covering the filtered source. Also checking for a stale Infection cache that could poison a first-ever measurement:

No `.infection` cache — clean slate, so nothing stale can poison this. Now the scoped harness proof:

**Harness proof PASSES: 0 killed, 326 escaped, exit 0.** Now I need hard proof the scoping took effect. Infection wrote a junit log for the initial run — reading it:

Junit is cleaned up on success. Getting direct proof by making Infection's own initial run write its test list:

**Critical finding.** `--map-source-class-to-test` maps `EntityParser` → PHPUnit filter `EntityParserTest` — so it ran **one** test file and silently excluded the other four that genuinely cover the target, including the regression test for the very `rtrim` bug in question. That would understate the score. Building an honest scope instead:

38 tests in 0.138s — that's faster than expected for a 39KB property test. Verifying each file really contributed:

All five files contribute (5+7+3+7+16=38). Now building an explicit scope. Infection writes its *generated* phpunit config to `/tmp/infection/` — that file is the proof of what actually ran:

Confirmed: Infection keeps all testsuites in the generated config and scopes via CLI `--filter`. I'll use an explicit config instead — no duplicate-filter fragility:

XML comments can't contain `--`. Fixing:

Scope config: **38 tests, green, 0.27s**. Now the harness proof against it — the healthy result is *everything escapes*:

`phpUnitConfig` isn't a valid key in 0.35.8. Checking the actual schema rather than guessing:

`phpUnit.configDir` is the real key. Verifying the filename Infection looks for:

It looks for `phpunit.xml` in `configDir`. Renaming and fixing the config:

`source.directories` resolves relative to the config file. Using absolute:

**Harness proof PASSES on the honest scope: exit 0, 0 killed, 392 escaped.** Note 392 mutants vs 326 under the narrow mapping — the narrow scope was under-crediting coverage, as suspected. Now proof the scoping took effect:

Infection wipes its tmpdir on success. To capture the proof, I'll deliberately trip PHPUnit's runner-warning path (Infection sets `failOnWarning`) so it dumps the executed command and leaves the config on disk:

No `--filter` argument at all — the scope now comes purely from the config. Reading Infection's own generated file, which survives on failure:

**Scoping proven.** Infection's own config ran exactly 5 files / **38 tests**, versus **5138** for the full suite. Now the real measurement. Checking available log formats first:

`perMutator` and `json` give me exactly the survivor breakdown and mutated source I need. Building the measurement config:

**Measurement complete.** 404 mutants, 264 killed, 137 escaped. Getting exact numbers and the breakdown:

Exact numbers secured. **MSI = 65.35, Covered MSI = 65.35** (identical, because mutation code coverage is 100%). Now reading the source so I can classify survivors honestly:

Now the survivor analysis. Extracting every escaped and timed-out mutant with its diff:

Diffs are truncated and lack line headers. Extracting full mutation text so I can read what actually changed:

All data in hand. Final cleanliness verification before reporting:

One entry appeared that wasn't in my first snapshot — `src/Teleframe/Handler/InMemoryCache.php`. I made no repo edits, so I need to account for it rather than gloss it:

Tree is byte-identical to session start (that entry was a stale stat-cache artifact; `git diff --raw` proved it). Saving the non-obvious toolchain findings so they aren't rediscovered:

Let me nail down the remaining families precisely rather than guess, and verify one equivalence claim empirically:

##1. Harness proof — the `--noop` output

First, an uncorrected premise: **the unscoped run did not abort on `tests/Config`.** It died on a signal.

```
$ timeout -k 5 900 vendor/bin/infection --noop --no-progress -j4 \
 --min-msi=0 --min-covered-msi=0 src/Core/Entities
 [ERROR] Project tests must be in a passing state before running Infection.
 PHPUnit reported an exit code of 143.
         '/home/codeh/Documents/projects/teleframe/vendor/bin/phpunit'
         '--configuration' '/tmp/infection/phpunitConfiguration.initial.infection.xml'
         '--exclude-source-from-xml-coverage' '--coverage-xml=/tmp/infection/coverage-xml'
         '--log-junit=/tmp/infection/junit.xml'
 STDOUT: ............. 61 / 5138 ( 1%) ... 305 / 5138 (  5%) ...
real1m11.586s   EXIT: 1
```

**143 = SIGTERM**, at ~6% of 5138 tests, reproduced twice at different random seeds. That is not a test failure. `tests/Config` *is* independently red (`Tests: 76, Failures: 2` — 173 vs 176 keys plus 3 orphaned `backup.sets.default.*`), but SIGTERM arrives first. **Fixing `tests/Config` alone would not unblock an unscoped Infection run.** I did not localise the sender; that needs a full-suite run, which AGENTS.md forbids.

Per your instruction I moved to scoping rather than report an untrustworthy score.

The scoped `--noop` — the gate that matters:

```
$ vendor/bin/infection -c /tmp/tf-mut/infection-entity.json5 --noop --no-progress -j4 \
    --min-msi=0 --min-covered-msi=0
392 mutations were generated:
     0 mutants were killed by Test Framework
     392 covered mutants were not detected
         Mutation Code Coverage: 100%
         Covered Code MSI: 0%
Time: 32s.   EXIT: 0
```

**Zero kills. Exit 0. The harness is telling the truth.** (392 here vs 404 in the real run: `--noop` emits one noop per opportunity, collapsing duplicates.)

## 2. Scope, and proof it took effect

`--map-source-class-to-test` is a **trap here.** It maps `EntityParser` → PHPUnit `--filter EntityParserTest`, running **1 of the 5** covering files and silently dropping the oracle property test, the trailing-whitespace regression test for the very `rtrim` bug, and both Message tests. It reported 326 mutants — under-crediting. Rejected.

Instead, explicit configs (`/tmp/tf-mut/phpunit.xml` + `infection-measure.json5`; no repo files touched). Schema note: `phpUnitConfig` **is not** a valid key in 0.35.8 — it is `phpUnit.configDir`, pointing at a dir holding `phpunit.xml`; and `source.directories` resolve against the *config file's* dir, so they must be absolute.

Scope = every test file in the repo exercising `EntityParser`, each verified green individually: `EntityParserTest` (5), `EntityIndependentOraclePropertyTest` (7), `EntityLengthExcludesTrailingWhitespaceTest` (3), `EntityParserW17Test` (7), `MarkdownEntityParserTest` (16).

**Proof** — Infection's own generated initial-run config, captured on disk:

```xml
<testsuite name="EntityParserScope">
  <file>.../tests/Core/EntityParserTest.php</file>
  <file>.../tests/Core/EntityIndependentOraclePropertyTest.php</file>
  <file>.../tests/Core/EntityLengthExcludesTrailingWhitespaceTest.php</file>
  <file>.../tests/Message/EntityParserW17Test.php</file>
  <file>.../tests/Message/MarkdownEntityParserTest.php</file>
</testsuite>
```

No `--filter` argument in the executed command. `OK (38 tests, 219 assertions)` — **5138 → 38**, a 99.3% drop, versus 1m11s → 0.3s.

## 3. The two numbers

```
$ vendor/bin/infection -c /tmp/tf-mut/infection-measure.json5 -j4 \
    --min-msi=0 --min-covered-msi=0 --with-timeouts
404 mutations were generated:
     264 mutants were killed by Test Framework
     137 covered mutants were not detected
Mutation Code Coverage: 100% Covered Code MSI: 65%      Time: 35s
```

```json
{"totalMutantsCount":404,"killedCount":264,"escapedCount":137,
 "timeOutCount":3,"notCoveredCount":0,
 "msi":65.35,"coveredCodeMsi":65.35,"mutationCodeCoverage":100}
```

| | value |
|---|---|
| **Raw MSI** (`--min-msi`) | **65.35%** |
| **Covered MSI** (`--min-covered-msi`) | **65.35%** |

**Gate on covered MSI.** They coincide here *only* because mutation code coverage is 100% — zero not-covered mutants, so the denominators are the same. The trap is dormant for this file today; it is not a licence. Delete one test and raw MSI falls for a reason unrelated to assertion quality; add uncovered source and raw MSI falls for a reason unrelated to assertion quality. Covered MSI cannot move for either reason.

Start **below** current and ratchet: `--min-covered-msi=60` with a decimal, never an integer (the ~1-point integer blind spot). Never `--ignore-msi-with-no-mutations`. **Always pass `--with-timeouts`** — not hygiene, necessity: the 3 timeouts are infinite loops (`$i--`, `$i -= 2`) that Infection's default scores as **kills**. Without the flag this reads 267/404 = 66.09%, and3 of those "kills" are the harness killing a hung process, not a test asserting anything.

## 4. Survivors — 140 (137 escaped + 3 timed out), 47 distinct lines, 34 families

| family | n | verdict |
|---|---|---|
| DecrementInteger 22 · IncrementInteger 21 · Plus 11 · LessThan 10 · LessThanNegotiation 4 | **68** | **REAL GAP** (one root cause) |
| MatchArmRemoval | 11 | **REAL GAP** |
| Break_ | 8 | **REAL GAP** |
| LogicalAnd 7 · LogicalAndNegation 3 · LogicalAndAllSubExprNegation 2 · LogicalAndSingleSubExprNegation 1 · Identical 6 · NotIdentical 2 · IfNegation 1 | 22 | **REAL GAP** |
| Assignment 2 · ArrayItemRemoval 2 · CastInt 2 · PlusEqual 2 · MethodCallRemoval 1 · ReturnRemoval 1 · UnwrapSubstr 1 · UnwrapArraySlice 1 · Continue_ 1 | 14 | **REAL GAP** |
| UnwrapArraySplice 2 · ProtectedVisibility 2 | 4 | **REAL GAP** |
| FunctionCallRemoval (`libxml_clear_errors`) 1 | 1 | **UNKILLABLE** |
| BitwiseOr 1 · ConcatOperandRemoval 1 | 2 | **UNKILLABLE** |
| UnwrapStrToLower 1 | 1 | **UNKILLABLE (equivalent — verified)** |
| UnwrapTrim 2 | 2 | **REAL GAP** |

**The two big ones, concretely:**

- **68 survivors — scanner lookahead bounds.** `$i + 1 < $len` → `$i + 0`/`$i - 1`, `$i + 2 < $len` → `$i + 3`, `$j + 2 < $len` → `$j + 1`, `$chars[$j + 2]` → `$chars[$j + 0]`, `$closeBracket + 1 < $len`, `$k = $closeBracket + 1`, `$i = $closeParen + 0`. One gap: **no test drives the markdown scanner with a delimiter in the last 1–2 characters of input.** The corpus always has content on both sides, so every end-of-string boundary is invisible.
- **11 survivors — unmapped HTML tags.** Dropping `'strong'`, `'em'`, `'ins'`, `'s'`/`'del'`, `'pre'`, `'tg-spoiler'`, `'tg-emoji'`, `default => null`. **No test feeds an alias or deprecated HTML tag, no `<pre>` in HTML at all, and no unmapped element** (`<div>`) to hold `default` down. `<pre>` is the exact entity type of the shipped defect.

**Notable specific holes:** the 3 infinite loops (`$i--`, `$i -= 2`) are real gaps, and are precisely the mutants default settings flatter. `$tagName === 'a' || hasAttribute('href')` surviving means `<a>` without `href`, and any non-`a` element carrying `href`, are unobserved. `(int) $emojiId` → `$emojiId` surviving means `document_id` is never asserted as an int on either the markdown or the `<tg-emoji>` path — and it is an int64 on the wire. `$utf16Offset += getUtf16Length($blockContent)` → `=` surviving means **no markdown pre-block followed by a second entity** — the exact offset-advance half of the D6 rule. And `ProtectedVisibility` ×2 survived while `PublicVisibility` was killed 3/3: something enforces "must be public" and nothing enforces "must be protected".

**Genuinely unkillable, 4 total:** `libxml_clear_errors()` (process-global hygiene, unobservable); `BitwiseOr`/`ConcatOperandRemoval` on the `loadHTML` flags and the `<body>` wrapper (removing them changes nothing for parsed output); and `strtolower()` at EntityParser.php:346, which I verified is an **equivalent mutant** — DOMDocument returns `b`, `strong`, `tg-emoji` already lowercase for that input, so the call is a no-op.

## 5. What I could not measure

- **Not the suite. The covering subset.** 65.35% is *the 5 files that touch `EntityParser`*, not all 5138 tests. A test elsewhere that incidentally kills an `EntityParser` mutant was excluded, so the true figure for this file is **≥ 65.35%**. Unscoped measurement is blocked twice over (red `tests/Config`; SIGTERM at ~6%), and I could not localise the SIGTERM sender without a forbidden full-suite run.
- **One file.** `src/Core/Entities/EntityParser.php` only. The other four dirs in `infection.json5` (`src/Bot`, `src/Laravel`, `src/Schema`, `src/Teleframe`) are unmeasured — and by AGENTS.md's own report they cannot be run locally at all, so CI cannot own this either until the SIGTERM is found.
- **"Killed" means killed by a test only.** `killedByStaticAnalysis: 0`. Since PHPStan is installed, running it as a second killer would lift this number with **zero new tests** — know that before treating 65.35 as a test-quality figure.
- **Boundary check not run** (`tests/Core` alone vs all five files), so I cannot say whether this logic sits under a fast test or a slow one elsewhere.

No tests written, no code fixed, no commits. `git status` is byte-identical to session start — the one entry that appeared mid-run, `src/Teleframe/Handler/InMemoryCache.php`, was a stale stat-cache artifact; `git diff --raw` showed it identical to HEAD throughout.

<goal_continuation>
<progress_budget>
turns_remaining: 999
tokens_remaining: 1844049
cost_remaining_usd: 100.00
elapsed_seconds: 513
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Continuing is the default and finishing is the exception. Do not end this turn to
address the operator: a reply, a summary, a verdict or a next step is not
completion and is not a reason to stop. Only two things end a turn — `[goal:complete]`
when the goal's own stop condition is met and verified, or `[goal:blocked]` when you
genuinely cannot proceed without the operator. Otherwise take the next concrete step
in this same turn, using tools, and let the loop call you again.
</goal_continuation>
