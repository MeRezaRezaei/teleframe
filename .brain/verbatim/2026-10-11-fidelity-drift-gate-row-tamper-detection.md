You are a CHILD AGENT at level L2. You own EXACTLY ONE narrow goal: close a proven hole in the fidelity drift gate — the gate cannot detect a hand-edit to a listed finding's rendered markdown row. Do not widen scope.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe (use workdir parameter on every command)

## THE DEFECT (proven by a sibling lane, with its negative control)
`MeRezaRezaei\Teleframe\Tests\Schema\FidelityAuditIsCurrentTest::test_the_committed_report_is_the_tool_output_and_has_not_drifted` is supposed to prove `docs/schema/fidelity-audit.md` is byte-for-byte the tool's output and has not been hand-edited.

It cannot. The sibling lane ran this negative control:

```
Control (b): renamed a listed row's table in a scratch copy of the report
  (`tf_photos_sizes` -> `tf_photos_sizes_TAMPERED`), leaving counts/measured/digest untouched.
  changed: True (diff non-empty, exit=1)
  test result: OK (1 test, 10 assertions)   EXIT=0     <-- the gate did NOT catch it
```

Root cause, as diagnosed by the sibling:
- `bin/audit-fidelity.php:2138` — `$payload['digest'] = sha1(json_encode($findings))` hashes the **findings**, not the **rendered markdown**.
- `tests/Schema/FidelityAuditIsCurrentTest.php:723` — the loop that scans the markdown's rows checks them **only for the `UNEXPLAINED` verdict**.

So a hand-edit to any row whose verdict is `COPYING-GAP`, `STORAGE-TRANSLATION`, or `DELIBERATE` is invisible to the gate. Verified safe to close today: all 36 findings in the current report have their `` | `table` | `subject` | `` row present in the markdown, so extending the row check to all verdicts should not produce false positives — but YOU must verify that claim yourself before relying on it.

## WHAT TO DO
1. Read `bin/audit-fidelity.php` around line 2138 and read `tests/Schema/FidelityAuditIsCurrentTest.php` fully, especially the drift test and the row-scanning loop near line 723. Understand exactly what is compared today.
2. Reproduce the sibling's control (b) yourself, in a scratch copy under /tmp, and confirm the gate is currently blind. Report `changed:` output verbatim.
3. Close the hole STRICTLY — extend the markdown row check to cover every verdict, not just `UNEXPLAINED`. Do not weaken or remove any existing assertion.
4. Verify no false positives: run the full `tests/Schema/FidelityAuditIsCurrentTest.php` against the UNMODIFIED, freshly-regenerated report. It must be green. If extending to all verdicts produces a real mismatch on the current report, STOP and report it rather than loosening the check.
5. Consider whether the `digest` construction itself should cover the rendered markdown. If you judge that is the better place to close it, do that instead and explain why. Note the digest is written INTO the report, so changing its formula changes the committed artifact — if you change it you MUST regenerate `docs/schema/fidelity-audit.md` with `php bin/audit-fidelity.php --engine=mysql` (and `--no-write` for SQLite) and say so loudly in your report, because a sibling lane just regenerated it.
6. PROVE THE REPAIR — BOTH HALVES. (a) Show the class passing BEFORE your change against the untampered report. (b) NEGATIVE CONTROL: re-run the exact control (b) tamper (rename a listed row's table, counts/measured/digest untouched) against your fixed gate and show it now FAILS. Then restore and show it passes again. If your control prints "changed: False" it was a no-op and proved nothing — redo it. Ideally run a SECOND control: tamper a `COPYING-GAP` row (not just UNEXPLAINED) and show it is caught. Report all halves verbatim.

## HARD RULES (these matter more than a green suite)
- This fix ADDS protection. Do not weaken, skip, or delete any existing assertion to keep the suite green.
- Never hand-edit `docs/schema/fidelity-audit.md` — it is a generated artifact. Only `php bin/audit-fidelity.php` writes it.
- Every change must be machine-verified; if your control prints `changed: False` it proved nothing.

## HARD VERIFICATION YOU MUST RUN AND REPORT WITH EXIT CODES
- `timeout -k 5 600 php bin/audit-fidelity.php --engine=mysql --no-write` -> COPYING-GAP=0, UNEXPLAINED=0, exit 0
- `timeout -k 5 600 php bin/audit-fidelity.php --no-write` (SQLite) -> same
- `timeout -k 5 600 vendor/bin/phpunit tests/Schema/FidelityAuditIsCurrentTest.php` -> OK (8 tests)
- `timeout -k 5 300 php bin/generate-mirror-shape.php --check` -> exit 0
- `timeout -k 5 300 php bin/scan-credentials.php` -> exit 0
- If MySQL is needed use a PER-LANE database name: `TELEFRAME_MYSQL_DATABASE=tf_lane_fidelitygate`. A sibling lane reported the shared database `teleframe_fidelity` being corrupted by concurrent runs — this is exactly why the per-lane name is mandatory.

## HARD CONSTRAINTS — VIOLATING ANY IS A FAILURE
- A concurrent swarm shares this worktree. Do NOT touch or stage: `composer.json`, `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Laravel/Console/ReindexSearchCommand.php`, `src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`, `tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php`, `tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`, `docs/schema/endpoint-coverage.md`, `tests/Schema/ChatAccessHashChildPlacesRowTest.php`, `tests/Schema/EveryUpdateEndpointIsClassifiedTest.php`, `tests/Schema/RegenerationGoldenTest.php`, `.github/workflows/host-install.yml`.
- Other lanes are concurrently editing: `tests/Ingest/*`, `tests/Mirror/*`, `tests/Console/BackfillDiscoveryPersistTest.php`, `tests/Backfill/*`, `src/Laravel/Console/BackfillCommand.php`, `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`, `tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php`. Leave them alone.
- You MAY edit: `tests/Schema/FidelityAuditIsCurrentTest.php`, `bin/audit-fidelity.php` (only if you change the digest formula, and then you MUST regenerate the report), and `docs/schema/fidelity-audit.md` ONLY via its generator.
- NEVER run: `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`, `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`. NOTE: the machine is heavily loaded right now (load ~8, many concurrent PHPUnit processes); size your `tests/Schema/Mirror` bounds generously, up to 900s, and never treat a short bound as a defect.
- On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop.
- FIRST ACTION: append one line to `.brain/agent-registry.md` (append with `>>`, do not rewrite) recording agent id, level L2, rung, parent goal-close-ten, assigned artifact, start time.

## RETURN
1. Your independent reproduction of the blindness, with verbatim `changed:` output and the test result.
2. What you changed and WHY you chose that closure point (test-side row check vs digest formula).
3. Whether `docs/schema/fidelity-audit.md` changed, and if so exactly how and by which generator.
4. Verbatim negative-control halves, including the second control if you ran it.
5. Every gate verdict and exit code.
6. Any risk that extending the check to all verdicts could produce false positives, and your evidence that it does not today.
7. Anything you could not honestly close, with the reason.

I'll start with the registration, then read the code.

Registered. Now let me read the relevant code — the digest construction and the drift test's row-scanning loop.

The digest line differs from the brief — let me read the actual context.

MySQL is reachable with the default password. Baseline run of the test class first:

Baseline green. Now I'll reproduce the blindness in an isolated mirror tree (never hand-editing the real artifact):

Now the negative control in the mirror (real artifact untouched):

Blindness reproduced independently. Now verify the "all 36 findings have their row" claim myself:

Verified independently: all 36 findings have their row present (0 missing) — extending the loop is safe today. Now the fix, strictly test-side:

Now update the stale comment block that documented the hole as open (lines 689-709):

The two comment blocks now duplicate. Let me tighten them and correct one claim I made (the delegated branch does not run this loop):

Now the decisive proof. Copy the fixed test into the tampered mirror and re-run the SAME control:

The control now FAILS (exit 1, 38 assertions vs 10 before). Restore and confirm green again:

Green again (46 assertions — 36 row checks + 10 before). Now the SECOND control: tamper a `DELIBERATE` row's **subject** (the sibling only covered a table rename):

Both controls caught. Restore the mirror and run the full verification battery:

Now the full verification battery on the real tree:

All gates green. Cleaning up the mirror and closing the registry row:

Hole closed and proven closed. Report:

## 1. Independent reproduction of the blindness

Built an isolated mirror (`/tmp/opencode/mirror`, real files only for `docs/` and `tests/`, everything else symlinked) so the real artifact was never hand-edited.

```
Control (b): renamed a listed STORAGE-TRANSLATION row's table tf_photos_sizes -> tf_photos_sizes_TAMPERED  (counts/measured/digest untouched)
changed: True (diff exit=1, 4-line diff)
test result: OK (1 test, 10 assertions)   EXIT=0     <-- BLIND, confirmed
```

## 2. What I changed, and why that closure point

**Test-side row check only.** `tests/Schema/FidelityAuditIsCurrentTest.php:734` — removed the `if ($finding['verdict'] !== 'UNEXPLAINED') continue;` guard so the row assertion runs for **all four verdicts**. `bin/audit-fidelity.php` untouched.

Why not the digest formula: the digest is computed at `bin/audit-fidelity.php:2139` **before** the markdown is rendered and is then written *into* that markdown (`:2365-2371`). A digest over the rendered document is self-referential — the document contains the hash of itself. It could only be built over a partial document, which is strictly weaker than a targeted row assertion and forces a regeneration of a shared artifact a sibling lane had just rewritten.

The row check also complements rather than duplicates the digest: the digest covers the finding **set**, the row check covers the **document**. Neither sees the other's half.

No existing assertion was weakened, skipped or removed. I only corrected two stale comments that documented the hole as open (and one claim about `driftIsOwnedByAGate` I had initially written wrongly — that branch does *not* run this loop, so I removed the claim rather than leave it false).

## 3. Did the report change?

**No — not by me.** I never wrote it; all tampering was in the throwaway mirror. Its `git diff` (6+/20−) is the sibling lane's regeneration, digest unchanged at `b62575f3ded2d9016921388bf022aa3886636511`. Since I did not change the digest formula, no regeneration was required or performed.

## 4. Negative controls (verbatim)

**Control (b), same tamper, fixed gate:**
```
changed: True (diff exit=1)
' [UTF-8](length: 56641) contains "| `tf_photos_sizes` | `key:account_id+id+position` |" [ASCII](length: 52).
FAILURES!  Tests: 1, Assertions: 38, Failures: 1.  EXIT=1
```
**Control (c), NEW — a `DELIBERATE` row's *subject* (`column:id` → `column:id_TAMPERED`):**
```
changed: True (diff exit=1)
' [UTF-8](length: 56641) contains "| `tf_dialog_filters` | `column:id` |" [ASCII](length: 37).
FAILURES!  Tests: 1, Assertions: 11, Failures: 1.  EXIT=1
```
**Restored:**
```
diff exit=0   changed: False
OK (1 test, 46 assertions)   EXIT=0
```
The assertion count itself is the proof: 10 before → 46 after (the extra 36 are exactly the 36 findings now checked).

## 5. Gates

| Gate | Exit | Result |
|---|---|---|
| `audit-fidelity.php --engine=mysql --no-write` | **0** | COPYING-GAP=0 UNEXPLAINED=0, digest `b62575f3`, 36 findings |
| `audit-fidelity.php --no-write` (SQLite) | **0** | COPYING-GAP=0 UNEXPLAINED=0, 35 findings |
| `phpunit tests/Schema/FidelityAuditIsCurrentTest.php` | **0** | OK (8 tests, **196** assertions, up from 160) |
| `generate-mirror-shape.php --check` | **0** | clean |
| `scan-credentials.php` | **0** | ACCEPTED, 3 receipted baseline exposures |

MySQL used the per-lane database `tf_lane_fidelitygate` throughout; the shared `teleframe_fidelity` was never touched.

## 6. False-positive risk

I verified the sibling's claim myself rather than relying on it — parsed all 36 findings from a fresh run and tested each against the pristine markdown: **0 rows missing** (9 DELIBERATE, 27 STORAGE-TRANSLATION). The full class then ran green at 196 assertions.

Residual risk, stated honestly: if a future verdict's rows were **summarised rather than listed** in the report, this assertion would fire on a clean tree. That is the correct direction to fail — the document would genuinely not be what the tool renders — but it is a real coupling between the test and the report's rendering shape. I recorded it in the code comment rather than leaving it implicit.

## 7. Not closed

The row assertion pins only the `` | `table` | `subject` | `` prefix, not the row's trailing columns ("what Telegram declares", "what we do", "the fact"). An edit confined to *those* columns of a listed row is still not caught. I did not widen to that: it needs a per-bucket column-shape contract (the four buckets render different column counts and headers), which is a design decision beyond this goal's scope. Flagging it as the known remaining half of the hole.
