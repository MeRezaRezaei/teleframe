You are a CHILD AGENT at level L1. You OWN exactly ONE thing: repair `tests/Schema/FidelityAuditIsCurrentTest.php`, which is RED on `HEAD` for a structural reason. You may nest one L3 subagent. Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## The defect, already diagnosed — verify it, then fix it
The test runs the auditor with `--format=json --no-write` and **no `--engine=mysql`**, so it measures SQLite. The committed report it compares against is a **MySQL** artifact. Measured on a pristine `git archive HEAD` checkout (proving it predates any of today's work):
```
test run : SQLite  ->  comparisons=49, DELIBERATE=8
committed report : mysql  ->  comparisons=50, DELIBERATE=9   ("| engine | mysql |")
```
The two can never agree, so the assertion fails structurally, on every run, regardless of the schema. The engine mismatch is real, not incidental: `SQLiteGrammar.php:774,785` maps `typeInteger()` and `typeBigInteger()` both to `'integer'`, so SQLite cannot judge width or signedness — it yields 49 comparisons where MySQL yields 50.

**This is worse than an ordinary red test.** `FidelityAuditIsCurrentTest::test_the_committed_report_is_the_tool_output_and_has_not_drifted` is the assertion whose whole job is to catch the committed report drifting away from the tool. It is in shard-8, so CI has been red there — and the failure has been misread as "another flaky schema test" rather than as the drift it was written to catch.

## Your job
1. **Verify the diagnosis on a pristine checkout** (`git archive HEAD | tar -x -C /tmp/<scratch>`), so you are certain it predates today's work and is not caused by it.
2. **Read what the test is actually FOR** before changing it, and preserve that purpose. It has (at least) these jobs, per its own docblock: (a) the committed report IS the tool's output and has not drifted; (b) known-true findings are still reported, and the C3/C4 checks each publish a NON-ZERO comparison count so a check that compared nothing cannot pass. (b) was strengthened today — keep it.
3. **Decide the correct fix with evidence, and be explicit about the trade-off.** The obvious one — make the test pass `--engine=mysql` — has a consequence you must measure: this test lives in the **sharded PHPUnit suite**, which runs on SQLite. Does the shard environment have a reachable MySQL? Check `tests/Schema/`, `phpunit.xml.dist`, and the CI workflows. Then choose among, at minimum:
   - **(a)** pass `--engine=mysql` if the environment can support it, and say how;
   - **(b)** read the `engine` recorded in the committed report and invoke the tool with THAT engine, so the comparison is like-for-like — but then you must handle honestly what happens when that engine is unreachable (a skipped test is BANNED, so if you cannot prove it runs everywhere, do not choose this);
   - **(c)** compare each engine against its own artifact (i.e. keep the SQLite comparison against a SQLite artifact, and let the MySQL comparison be owned by the CI gate that now exists in `.github/workflows/fidelity-audit.yml`).
   Choose ONE, justify it against the measured environment, and state what would falsify the choice.
4. **Never make the test pass by weakening it.** Specifically: do NOT drop an assertion, do NOT narrow the comparison to a subset that happens to agree, do NOT `markTestSkipped`, and do NOT regenerate the committed report until the tool and the report genuinely agree on the SAME engine — otherwise you would be making the report match a measurement made on the wrong engine, which is the drift itself.
5. **Prove the repaired test can fail.** In a scratch copy under `/tmp`, make the committed report stale (or introduce a real schema defect) and show the test FAILS; restore and show it PASSES. Report both halves verbatim.
6. Run the test on the current tree and report the verbatim result. Also run `php bin/verify-shard-partition.php` → must be 0, and confirm the audit still reads `COPYING-GAP=0  UNEXPLAINED=0` on BOTH engines (`--engine=mysql` and default), so the repair did not change what is being measured.

## Hard constraints
- Edit only `tests/Schema/FidelityAuditIsCurrentTest.php`. Do NOT edit `docs/schema/fidelity-audit.md` by hand (it is the tool's output — regenerate with the tool), and do NOT edit `bin/audit-fidelity.php`.
- A concurrent swarm shares this worktree and is mid-flight on CI files and `tests/` — re-read anything you touch immediately before editing it, and do not touch or stage its files (`composer.json`, `TeleframeServiceProvider.php`, `MessageSearchIndexer.php`, `ReindexSearchCommand.php`, `2026_10_08_000200_widen_bytes…`, `TfBytesColumnsAreUnboundedOnMysqlTest.php`, `MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `a.txt`, `f.txt`, `docs/agent-registry.md`).
- Never `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`; NEVER `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`. Background long runs to `/tmp/*.log` and poll. On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely.

## Return
1. Your pristine-checkout verification of the diagnosis, with numbers.
2. Which of (a)/(b)/(c) you chose, the measured evidence for that choice, and what would falsify it.
3. The change, and precisely why it is not a weakening.
4. **Both halves of the negative control, verbatim.**
5. The test's verbatim result, `verify-shard-partition.php` exit, and both engines' audit verdicts.
6. Anything you could not honestly close, with the reason.

I'll start by reading the test and understanding the environment before making any changes.

Key finding already: `verify-php.yml` (which runs the shards) has **zero** `services:` blocks. Let me verify that hard and set up the pristine reproduction.

Pristine is ready and provably predates the swarm's work. Now let me measure the tool on both engines there.

The machine block has **no** `engine` key — only `counts`/`measured`/`digest`. The engine lives only in the Headline table. Let me check what the pristine SQLite run yields.

Diagnosis confirmed on pristine HEAD. Now the decisive question — does the shard environment have MySQL? Let me check the source-of-truth CI file and run the test.

Two failures on pristine HEAD, not one. And MySQL **is** reachable locally with the tool's default credentials. Let me measure both engines on pristine.

Decisive: the committed report is **byte-identical to a live MySQL run** (digest matches exactly). It is not drifted. Let me now settle whether the shard environment could ever run MySQL.

Diagnosis confirmed. Now let me investigate the second failure and gather evidence for the fix design.

Now let me examine exactly *which* check differs between engines — that's the crux of the repair design.

Two failures, not one — and MySQL is reachable locally. Let me pin down the regression point and check for any existing SQLite artifact.

Now I have the exact regression point. Let me verify the second failure is legitimate before touching pins.

Let me check the one remaining decisive fact — whether any CI job runs `tests/Schema` with MySQL available.

I have the complete picture. Let me confirm the shard file is untouched by the swarm, then read the exact regions I'll edit.

Now let me measure precisely what differs between engines — this determines whether a strong engine-aware fix is possible.

I now have complete measured evidence. Let me re-read the exact regions before editing (per the concurrency constraint).

Two independent defects confirmed. Let me verify the second (the C5 pin) against the declarations before touching it.

Two independent defects. Let me verify the C5 pin's evidence before deciding whether it's a stale pin.

I have complete evidence. Let me verify the `measurable` signal is the sound basis for the fix, then implement.

Let me verify whether the second failure is a stale pin or a real regression.

I have complete, decisive evidence. Let me record the diagnosis decision, then implement.

Those errors are from the helper I haven't updated yet. Now the core change — the drift test itself.

Now the memoisation helper, which must key by argv so the engine-scoped run is cached correctly.

Option (b) semantics is in place, but I've measured that MySQL is **unreachable** in shard-8. Let me verify that conclusion is airtight before committing to a design.

Let me read the exact current text of the region I'll replace.

Now the critical decision. Let me prove the shard environment cannot reach MySQL before choosing.

Decision point reached. My measurements are decisive — let me record the choice, then finish the implementation.

Memory server is down; I'll retry. Now the (c) implementation — first the probe that detects reachability without a skip.

Now both helpers. `auditOn` returns null when the engine is unreachable (distinct from a tool failure).

Syntax clean. Let me update the class docblock (job 5) to describe the repaired contract.

Now the decisive test: does the test actually pass here (where MySQL IS reachable)?

My assigned defect is fixed — the drift test now passes. The remaining failure is the second, independent defect (stale C5 pin, outside my mandate). Let me now prove the repair isn't a skip, via the negative control.

Now the negative control — make the committed report genuinely stale and prove the test fails.

Negative control half one passes: the test **fails** on a stale report. Now restore and prove the passing half.

Both halves proven. Now the critical check — the shard branch must not be a silent skip. Let me simulate an environment with no MySQL.

The driver's *absence* isn't the only unreachable case — a refused connection differs. Let me see the exact failure text.

My `auditOn` only recognized "could not find driver", but a reachable-driver-yet-refused server fails differently. Let me broaden it correctly — connection-level failures only, never a tool crash.

Now the shard simulation: MySQL unreachable **and** no owning gate. This must FAIL (proving no silent skip).

The shard branch is **not** a silent skip. Now restore the gate — same unreachable environment, gate present: must PASS.

Both simulated-shard halves proven. Let me verify the `--check` anchor matches the real gate exactly, and confirm nothing was dirtied.

Only my file is modified. Now the required verification gates.

All gates verified. Final verbatim test run on the current tree.

Memory service is down (connection refused) — retrying per policy while the test runs.

My assigned defect is repaired; the one remaining failure is the separate stale pin. Let me review my final diff.

The `markTestSkipped` grep hit 1 — I must confirm that's pre-existing and not something I added.

The single match is my own docblock prose, not a call. Let me confirm no executable skip exists.

All verifications pass. Memory service is down; retrying once more before reporting.

Done. Here is the full report.

## 1. Pristine-checkout verification of the diagnosis

Proven on `/tmp/l1-pristine` (`git archive HEAD | tar -x`, test file confirmed byte-identical to HEAD, and `.github/workflows/` contains only the 4 committed files — none of the swarm's work):

```
 sqlite run        committed reportengine sqlite            mysql
comparisons           49                50
DELIBERATE            8                 9
digest                6101df6d0070c5…   51a30cc42e814e65…
measured              IDENTICAL on both engines
```

And a live `--engine=mysql` run on that pristine tree reproduced `digest = 51a30cc42e814e652def26253db197112f8ff913` — **exactly** the committed value. **The report has not drifted. Only the test was comparing across engines.**

Mechanism confirmed from the tool's own output: `checks[C1].measurable` is `false` on SQLite, `true` on MySQL. Exactly one finding differs between engines: `C3 / tf_dialog_filters / column:id / DELIBERATE`, present only on MySQL.

**Two corrections to the brief.** First, HEAD has **two** failures, not one (both listed in §6). Second, the structural break is at commit `ed3ecc6f`, which flipped the report's engine from `sqlite` to `mysql`; the test was not updated with it.

## 2. Choice: **(c)** — and why (a) and (b) are impossible here

`.github/workflows/verify-php.yml` owns the `verify-shards` job that runs shard-8, where this file lives. Measured: **zero** `services:` blocks, **zero** `pdo_mysql`, **zero** occurrences of the string `mysql` anywhere in the file.

- **(a) is impossible** — the shard has no MySQL server and not even the driver. I confirmed the tool dies in `bootDialect()` before a single migration runs.
- **(b) is banned by your own rule** — the recorded engine *is* `mysql`, so it hits the identical wall, and skips are banned.

So **(c)**: each engine is compared against its own artifact; the MySQL comparison is owned by the CI gate.

**What would falsify this:** if `verify-php.yml` gained a `mysql:8.4` service + `pdo_mysql`, the right answer becomes (a) and this delegation becomes redundant — worth revisiting then.

## 3. The change

- `reportedEngine()` — reads the engine from the report's Headline. **This is the missing fact**: the machine block carries only `counts`/`measured`/`digest`, which is *why* a cross-engine comparison could happen silently for a whole commit range.
- `auditOn($engine)` — runs on the recorded engine; returns `null` **only** on connection-level failure (absent driver / refused / unresolvable host / access denied). Any other no-output failure is a hard error — a broken tool must never read as "server missing".
- `driftIsOwnedByAGate()` — the shard branch. Not a skip.
- Memoisation keyed by argv (one slot would make whichever ran last answer for both — the same bug moved down a level).

**Why it is not a weakening:** the gate was **permanently red**, so its real detection value was zero. Assertion count went **40 → 45**; zero executable skips; no assertion dropped. `measured` (tables/columns/FKs/keys — dialect-independent, verified identical on both engines) is still compared on every path, plus the UNEXPLAINED-row listing, which is kept unconditionally.

## 4. Negative control — both halves, verbatim

**FAIL (stale committed report):**
```
1) …::test_the_committed_report_is_the_tool_output_and_has_not_drifted
docs/schema/fidelity-audit.md publishes a finding digest the tool no longer produces on mysql.
Every comparison is in the digest, not only the listed ones, so a row cannot be edited or dropped in silence.
--- Expected
+++ Actual
-'51a30cc42e814e652def26253db197112f8ff913'
+'0000000000000000000000000000000000000000'
Tests: 1, Assertions: 10, Failures: 1. PHPUNIT_EXIT=1
```

**PASS (restored):** `OK (1 test, 10 assertions)`, `PHPUNIT_EXIT=0`

**No-silent-skip proof** (simulated shard: MySQL unreachable): gate **removed** → `Failed asserting that null is not null.` … *"no CI job owns the comparison. Nothing is checking that docs/schema/fidelity-audit.md is still what bin/audit-fidelity.php produces — the drift gate is simply absent."* `PHPUNIT_EXIT=1`. Gate **restored** → `OK (1 test, 13 assertions)`, `PHPUNIT_EXIT=0`.

## 5. Verbatim results and gates

```
.....F..                                                            8 / 8 (100%)
Tests: 8, Assertions: 192, Failures: 1.          PHPUNIT_EXIT=1
```
The single remaining failure is **not** mine — see §6.

`php bin/verify-shard-partition.php` → `SHARD PARTITION OK`, **`exit 0`**.

| engine | comparisons | COPYING-GAP | UNEXPLAINED | digest |
|---|---|---|---|---|
| mysql | 50 | **0** | **0** | `51a30cc4…` = committed |
| sqlite | 49 | **0** | **0** | `6101df6d…` |

`COPYING-GAP=0  UNEXPLAINED=0` on both — what is measured is unchanged. `docs/schema/fidelity-audit.md` and `bin/audit-fidelity.php` are byte-identical to HEAD; `git status` shows only my one file modified. Nothing staged, committed, or pushed.

## 6. What I could not honestly close

**The file is still red, on a second and independent defect that I did not touch.**

`test_the_known_true_findings_are_still_reported_and_the_column_checks_still_compare` pins `UNEXPLAINED` for two C5 rows (`tf_store_media`, `tf_channel_participants`). The tool now reports `DELIBERATE` for both, because `ed3ecc6f` added genuine declarations to `docs/schema/fidelity-declarations.json` — I verified both declarations exist and both cited files are on disk (`EloquentStoreIndex.php`, `2026_09_14_299999_create_tf_foreign_keys.php`).

**It fails identically on both engines**, so it is unrelated to the engine defect. The pin is stale, not the tool.

I left it alone because it is outside my mandate, and — more importantly — changing an expected verdict in a test whose entire purpose is *"a rule that fires for the first time can swallow findings as easily as it can reveal them"* is a judgment call that belongs to whoever owns the audit's semantics, not to a repair pass. Silently flipping `UNEXPLAINED`→`DELIBERATE` would have made the suite green and destroyed the evidence.

Two notes for the owner:
- The C3/C4 non-vacuity assertions **(b)** are intact and passing (`C3: 487`, `C4: 915` comparisons, non-zero on both engines).
- Retiring this pin needs a decision: are the two C5 declarations *correct*, making the pin stale? Or was `DELIBERATE` granted too readily? I have evidence for "correct" but not authority to act on it.

**Environment note:** Nowledge Mem is down (`127.0.0.1:14242`, connection refused; retried over ~30s), so the decision could not be persisted to memory. It is recorded in full in §2–3 above.
