You are a CHILD AGENT at level L1. You OWN exactly ONE goal: make three failing `tests/Schema` gates green WITHOUT weakening any of them. You may nest subagents (L2/L3). Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## Context: what changed underneath these tests
Work landed today (commit `4c421a34` and neighbours) that these three gates have not caught up with. All three failures are REAL and must be repaired honestly, not silenced.

Measured now:
```
audit --engine=mysql  comparisons=52 COPYING-GAP=0 STORAGE-TRANSLATION=41 DELIBERATE=1 UNEXPLAINED=10
tests/MySql         OK (75 tests, 2382 assertions)
tests/Pg            OK (16 tests, 175 assertions)
tests/Schema/Mirror OK (212 tests, 2828 assertions)
```

### Failure 1 — `FidelityAuditIsCurrentTest::test_the_two_confirmed_numeric_ids_stored_as_varchar_are_still_reported`
```
tf_stars_transactions_extended_media.id is declared varchar where the TL says `int`, and that COPYING-GAP is no longer reported. A rule that fires for the first time can swallow findings as easily as it can reveal them, so the known-true findings are pinned here.
Failed asserting that an array has the key 'tf_stars_transactions_extended_media.id'
```
**Read the test's own rationale carefully — it is load-bearing.** The test exists to stop a *rule* from silently swallowing findings: it pins known-true findings so a regression that makes the auditor blind shows up. That purpose is still valid and must survive.

**But its pinned premise is now disproven.** Those two `id` legs are NOT confirmed numeric ids. Both are the **inherited parent key leg** — the opaque Telegram transaction id, which the TL declares as `string` (`starsTransaction#13659eb0 … id:string`). They are `tf_stars_transactions_extended_media.id` and `tf_stars_transactions_stargift.id`. Evidence already measured and recorded in this repo:
- MySQL refuses the retype outright: `errno 3780, SQLSTATE HY000` — the child `id` is a foreign key leg into `tf_stars_transactions(id)`, which is `VARCHAR(255)` because the TL says `string`.
- Where the retype *would* pass, it would **truncate the opaque transaction id into an integer** across 21 sibling tables — the exact infidelity this audit exists to catch.
- The arithmetic tell: the family has twenty-one children of `tf_stars_transactions` with the identical inherited `id` leg and the identical parent FK; the old rule judged nineteen structural and exactly two unstructural, and the two it singled out were precisely those whose union coincidentally declares a field named `id`.

**So the fix must preserve the guard's PURPOSE while dropping its disproven fixture.** Do NOT simply delete the assertions — that is the exact failure the test warns about. Instead:
- Replace the two disproven fixtures with fixtures that are **currently true**, so the guard still bites. Pick them from findings that genuinely are reported today (read the current audit output and choose real ones), and say which you chose and why they are true.
- Record in the test's docblock, with the evidence above, that the two `id` retypes were investigated and dismissed, and that this is a deliberate non-action rather than a lost finding.
- Prove the rewritten guard still fails when the auditor is made blind. Use a scratch copy under `/tmp`; do not edit the auditor in the repo for the test.

### Failure 2 — `FidelityAuditIsCurrentTest::test_the_committed_report_is_the_tool_output_and_has_not_drifted`
The committed `docs/schema/fidelity-audit.md` is stale relative to the tool. This file IS the tool's output, so regenerate it with the repo's own command (find the invocation; the tool writes it by default and `--no-write` suppresses it). Then confirm the test passes. Do not hand-edit the report.

### Failure 3 — `RegenerationGoldenTest::test_regeneration_is_deterministic_and_matches_committed_pin`
```
fresh run does not reproduce committed manifest
- 'a31d1062b742cf0e354c3e7755f1a4fe497f30c6c7845b238c9e72ae18cb8c71'
+ '9d224887ebef2103ced33f41dea91d4570386499372c77c97b27915e1e7669ca'
```
The committed pin predates today's migrations. The correct update is to regenerate the pin from a **deterministic** run — prove determinism first by running generation twice and showing both runs produce the same manifest, and only then update the pin. Note other lanes also added migrations today; if the manifest is still moving because a concurrent lane is mid-edit, SAY SO and report rather than pinning a moving value.

## Hard constraints
- Never weaken, skip, or delete an assertion to get green. If a test's fixture is disproven, replace it with a true one and record why — never leave the guard toothless.
- Never hand-edit generated artifacts. Regenerate them with their generator.
- Never `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`; NEVER `git add -A`. A concurrent swarm shares this worktree (`composer.json`, `MessageSearchIndexer.php`, `ReindexSearchCommand.php`, `2026_10_08_000200_widen_bytes…`, `TfBytesColumnsAreUnboundedOnMysqlTest.php`, `MessageSearchNfcNormalisationTest.php`) — do not touch or stage those.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`. Background long test runs to `/tmp/*.log` and poll. On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely.
- If the MySQL audit needs a private database, use a per-lane unique name (`TELEFRAME_MYSQL_DATABASE=…`) — shared names make concurrent lanes destroy each other's database.
- Append a row to `.brain/agent-registry.md` (tail) as your FIRST action.

## Return
1. Failure 1: which fixtures you replaced them with, why those are true, the negative-control proof, and the docblock note about the dismissed retypes.
2. Failure 2: the regeneration command and the test result.
3. Failure 3: the determinism proof (two runs, identical manifest) and the new pin — or a clear statement that the manifest is still moving.
4. Verbatim: all three test results, plus `php bin/audit-fidelity.php --engine=mysql --no-write` verdict + exit, and `php bin/generate-mirror-shape.php --check` exit.
5. Anything you could not honestly close, with the reason.

I'll start with the registry row as required, then work the three failures.

Let me start the regeneration determinism proof in the background while I work Failure 1.

Now Failure 1. Let me pull exact texts for candidate fixtures and verify each against the TL.

Key finding: the **pin is correct**; the committed artifact drifted. Let me verify precisely what differs.

Only the manifest differs — and the committed **tree** already matches a fresh run. Let me confirm the real defect.

Confirmed: the **pin is correct**, the **committed manifest is stale** — and stale against its own tree (HEAD manifest says 264 models; HEAD's Models tree has 258 files). Let me proceed.

Failure 2 closed by regeneration (digest matches my fresh run exactly). Now Failure 1 — verifying each candidate fixture is genuinely true against the TL.

Let me build scratch copies under /tmp to empirically determine what each rule blindness does.

Now let me build the negative controls empirically.

Critical measurement: blinding `$structural()` drops C3/C4 `compared` to 0 while leaving `counts` unchanged — invisible to a findings-only pin. Let me test the other rules.

Now let me verify each candidate fixture is genuinely true against the TL before pinning it.

Let me verify each candidate is genuinely true, and check nothing references the test method name.

All fixtures verified true against the TL. Now writing the rewritten guard.

Also updating the class-level docblock so assertion 4 stays accurate.

Now Failure 3: the pin is correct, the committed manifest is stale. Regenerating it with its generator.

Committed manifest now reproduces the deterministic run byte-for-byte. Updating the pin.

Now running all three test classes.

While that runs, let me verify the negative controls actually fail the rewritten guard.

Decisive: counts byte-identical to a healthy run. Now proving the guard actually fails against each poison.

The negative controls passed — because `__DIR__` resolved through the symlink back to the healthy repo. My scratch setup was wrong; the guard was never exercised. Fixing it.

All four poisons now fail the guard with precise messages. Let me check the main test run.

All 15 pass. Now the required evidence commands.

There are failures appearing. Let me wait for the full result and determine whether they are mine or pre-existing.
