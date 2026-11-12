READ-ONLY verification task in the PHP repo /home/me/Documents/projects/teleframe (git branch main). HARD RULES: do NOT edit any file, do NOT run any git write command (no add/commit/checkout/reset/stash), do NOT commit. Wrap EVERY bash command in `timeout -k 5 <secs> <cmd>`. Never run the full `vendor/bin/phpunit` or `composer verify` — only short focused suites with a file path filter if you run tests at all. Prefer static reading.

THREE commits, all about the credential guard. The MOST IMPORTANT question is marked ⚠️ — read the actual code, do not trust the commit message.

## Commits
- `164883cb` "ci(guard): a shallow clone is a disabled gate, not a speed optimisation" — claims a single-file change to `.gitlab-ci.yml` setting `GIT_DEPTH: 0`. Run `timeout -k 5 30 git show --stat 164883cb` and the diff. Report the file:line in the CURRENT .gitlab-ci.yml where GIT_DEPTH: 0 is set (quote the YAML block and its line numbers).
- `d8afe6cd` "fix(guard): the guard could not tell a truncated repository from a complete one" — claims a three-state object-set verdict COMPLETE / TRUNCATED / UNKNOWN in bin/scan-credentials.php, plus exit code 3 = scan incomplete.
- `d9c06226` "fix(guard): a partial clone made the guard report 'clean' over a live credential" — run `git show --stat d9c06226`; this is the commit that claims incompleteness previously exited 3 BEFORE printing findings (the "worst possible inversion"), and that a FINDING STILL EXITS 1 even when the scan is incomplete.

## ⚠️ THE KEY QUESTION — the PARTIAL-CLONE count and whether it is a LOWER BOUND
Read `bin/scan-credentials.php` in full (it is the production tool). Find:
1. The code that determines the object set is complete vs truncated. Report the exact function/method names and file:line.
2. **The PARTIAL-CLONE count**: what number does the tool print/report when the repository is truncated? Is it a COUNT OF WHAT IT SCANNED (i.e. a lower bound) or a total? Find the exact variable, the printf/format string, and the wording printed. Give file:line.
3. **QUOTE the comment or logic that admits the truncation** — the code comment, the printed message, or the branch that acknowledges the scan is partial. This is the single most important thing you must produce. Quote it verbatim with file:line.
4. Whether the truncated state is described as a lower bound / "at least N" / "only N of M" / or whether it is silently reported as total. Be precise about the wording actually used.
5. The exit-code contract: find where exit 1 / 2 / 3 are returned, and the ordering relative to printing findings. file:line each.
6. Whether "clean" or "PASS with" is STRUCTURALLY UNREACHABLE on a partial scan — find the code that enforces that (a guard clause, a return, a throw) and file:line.
7. Read `tests/Credentials/RepositoryGuardTest.php`. What is the "two-receipt ratchet"? Quote it, file:line. Was it modified by d8afe6cd or d9c06226, or left UNMODIFIED (the commit message claims unmodified)? Verify with `timeout -k 5 30 git log --oneline -5 -- tests/Credentials/RepositoryGuardTest.php` and `git show d8afe6cd --stat -- tests/Credentials/RepositoryGuardTest.php d9c06226 --stat -- tests/Credentials/RepositoryGuardTest.php`.
8. Does a test actually EXERCISE the truncated-repository path (a --depth clone in a temp dir), or does the test only assert the receipt ratchet? This determines whether the shallow-clone detection is guarded by a test. Be explicit and quote the test method names.

## Also: what cases were added to the guard overall?
Summarise what new scanning capability each of the three commits added to bin/scan-credentials.php (the env-variable/commit-message says it scans tracked AND untracked, binaries, fragmented runs, history from every ref). For each commit, state whether it added a NEW scanning case or only reporting/exit-code honesty. Be concrete: name the function or check added.

Return a compact report with: per commit — DEFECT / REAL-or-COSMETIC (does it touch bin/scan-credentials.php production code, or only .gitlab-ci.yml, or only tests?) / file:line / guarded-by-test yes-no with test method names. Then a dedicated ⚠️ PARTIAL-CLONE ANSWER block with the verbatim quote(s) and file:line. Do not speculate — if something cannot be verified, say so explicitly.

I'll start by examining the three commits and the production tool.

All three commits verified against the working tree. No files were edited; the only write I performed was reading (`php bin/scan-credentials.php` is read-only). Note: `AGENTS.md` has a **pre-existing uncommitted** +77-line operating-doctrine block, unrelated to the guard.

---

# PER-COMMIT VERDICTS

## `164883cb` — "a shallow clone is a disabled gate, not a speed optimisation"

| | |
|---|---|
| **Classification** | **COSMETIC / environment-only** — touches `.gitlab-ci.yml` **only**. Zero lines in `bin/scan-credentials.php`. |
| **file:line** | `/home/me/Documents/projects/teleframe/.gitlab-ci.yml:37-38` (in the current file). Diff was `+16` lines: 14 lines of comment + the 2-line block. |
| **Guarded by a test** | **NO** — and by construction it cannot be. A YAML CI variable has no PHPUnit surface. The only test that depends on it is `RepositoryGuardTest` (below), which is environment-sensitive. |

The YAML block, verbatim, **lines 24-38** of the current `.gitlab-ci.yml`:

```yaml
24: # A SHALLOW CLONE IS A DISABLED GATE, not a speed optimisation.
25: #
26: # bin/scan-credentials.php scans git HISTORY for committed session strings. At
27: # the default depth 20 the runner's object set is truncated, so the guard could
28: # not see an exposure 84 commits back — while still printing
29: # "history depth all reachable from all". Pipeline #206 was GREEN on the
30: # credential-guard job with a live Telegram session sitting outside the window,
31: # and the only visible symptom was an unrelated test asserting a receipt that
32: # the truncated clone could not reach.
33: #
34: # GIT_DEPTH: 0 fetches the full history, so the guard's coverage claim becomes
35: # true and the receipt ratchet in tests/Credentials/RepositoryGuardTest.php can
36: # pass honestly. Clone time is the cost; a gate that cannot see is not a gate.
37: variables:
38:   GIT_DEPTH: "0"
```

`GIT_DEPTH: "0"` is at **`.gitlab-ci.yml:38`**, a top-level `variables:` map (line 37) — so it applies globally, not just to the `credential-guard` job. This is the *only* occurrence of `GIT_DEPTH` as a real setting anywhere in the repo (the other grep hits are prose).

---

## `d8afe6cd` — "the guard could not tell a truncated repository from a complete one"

| | |
|---|---|
| **Classification** | **REAL** — **+226 lines in `bin/scan-credentials.php` production code**, plus a new test file. |
| **New scanning case** | **Yes** — a genuinely new check: the *shallow / object-set-completeness* axis. Not a reporting change. |
| **Guarded by a test** | **YES** — new `tests/Credentials/TruncatedObjectSetTest.php`, **16 test methods**, all building real `--depth N` clones in temp dirs via `ScanRunner::shallowClone()`. |

Production code added (the names are closures — the script has no functions/classes):

- **`.php:385`** — `$truncation = ['state' => 'n/a', 'boundary' => 0, 'oldest' => ''];` (the three-state verdict carrier).
- **`.php:479-536`** — the determination block `if ($isCheckout && $history !== 0)`. Inside it:
  - `.php:481` `$verdict = trim($git($root, ['rev-parse', '--is-shallow-repository']));`
  - `.php:486-504` marker resolution via `rev-parse --git-path shallow` (worktree-safe) + `.git/shallow` fallback
  - `.php:510` `$shallow = $verdict === 'true' || ($marker !== null && filesize($marker) > 0);`
  - `.php:517` `$gitWorks = trim($git($root, ['rev-parse', '--git-dir'])) !== '';`
  - **`.php:529-535`** — the verdict itself:
    ```php
    $truncation = [
        'state' => $shallow
            ? 'shallow'
            : ($verdict === 'false' || ($gitWorks && $marker === null && $markerResolved) ? 'complete' : 'unknown'),
        'boundary' => count($boundaryShas),
        'oldest'    => $boundaryShas === [] ? '' : substr($boundaryShas[0], 0, 12),
    ];
    ```
- **`.php:713-715`** — the new `$markIncomplete` accumulator closure (an *accumulator*, not an assignment: `$incomplete === null ? $why : $incomplete.'; '.$why`).
- **`.php:872/897/918`** — the three reporting branches (shallow / unknown / complete).
- **`.php:1125`** — the exit-ordering fix: `exit(0)` → `exit($incomplete === null ? 0 : 3);`

**Claim verified — the "worst possible inversion" is real and was fixed here.** At `d8afe6cd^:bin/scan-credentials.php`, line **657** was a bare `exit(3)` immediately after the INCOMPLETE notice, i.e. **before** the findings partition and before any FAIL output. A shallow clone containing a live credential would have answered `exit 3` with nothing found. `d9c06226^` (i.e. post-fix) has the ternary at 892 and `exit(1)` last.

---

## `d9c06226` — "a partial clone made the guard report 'clean' over a live credential"

| | |
|---|---|
| **Classification** | **REAL** — **+269 lines in `bin/scan-credentials.php` production code**, plus a new test file and +156 lines of fixture. |
| **New scanning case** | **Yes** — a **second, distinct** truncation axis: the *partial / promisor* (`--filter=blob:none`, `tree:0`) object set, which `--is-shallow-repository` structurally cannot see. |
| **Guarded by a test** | **YES** — new `tests/Credentials/PartialCloneObjectSetTest.php`, **18 test methods**, all building real promisor clones via `ScanRunner::partialClone()` / `partialCloneWith()`. |

Production code added:

- **`.php:422`** — `$partialObjects = ['absent' => null, 'total' => null, 'promisor' => [], 'filter' => ''];`
- **`.php:424-447`** — promisor-config read: `extensions.partialClone`, `remote.*.promisor`, `remote.*.partialCloneFilter` via `git config --local --list`.
- **`.php:449-458`** — the measurement. **`.php:456`** is the load-bearing line:
  ```php
  $enumerated = $git($root, ['rev-list', '--objects', '--missing=print', ...$revScope], ['GIT_NO_LAZY_FETCH' => '1']);
  ```
  `GIT_NO_LAZY_FETCH=1` is the anti-self-repair measure. Supporting: **`.php:270-296`** extended the `$git` closure to accept a merged `$env`.
- **`.php:460-476`** — the `?`-prefix tally into `$absent` / `$total`, with an explicit *unmeasurable* case (`$enumerated === '' && $hasCommits` → `absent = null`).
- **`.php:811-866`** — three reporting sub-branches: absent>0 (TRUNCATED), unmeasurable-on-a-promisor (UNKNOWN), promisor-but-all-present (disclosed, **not** fatal — deliberate over-trigger guard).
- **`.php:926-928`** — `$objectWord = $partialPrimary ? 'object set PARTIAL — not shallow' : 'object set COMPLETE — not shallow, no object absent';` — the complete-word is *chosen by the measurement*, so "COMPLETE" cannot print over a partial set.
- **`.php:943-947`** — the depth-line override, applied *after* every branch, with an explicit note about the read-after-write hazard of placing it earlier.
- **`.php:897`** — extended the UNKNOWN branch condition with `|| $partialObjects['absent'] === null`, so an unmeasurable set routes to UNKNOWN, never COMPLETE.

**Exit ordering untouched** by this commit (verified in the diff: no `exit(...)` line changed). It reuses d8afe6cd's `$markIncomplete` — the commit message's "reused … rather than adding a parallel one" is accurate.

---

# ⚠️ THE PARTIAL-CLONE ANSWER

## 1. What determines complete vs truncated

No named functions/classes — the script is procedural with closures. Two arrays, each computed in its own block:

| Axis | Declared | Computed | Verdict expression |
|---|---|---|---|
| shallow / marker | `.php:385` | `.php:479-536` | **`.php:529-535`** (`$truncation['state']` = `'shallow'` \| `'complete'` \| `'unknown'`) |
| partial / promisor | `.php:422` | `.php:424-477` | **`.php:811`** (`if ($partialObjects['absent'] !== null && $partialObjects['absent'] > 0)`) |

The two are deliberately **not** merged: `.php:815` `$partialPrimary = $truncation['state'] !== 'shallow';` and `.php:944-946` let a `--depth 1 --filter=blob:none` clone report **both**.

## 2. The PARTIAL-CLONE count — exact variable and format strings

**Variables:** `$partialObjects['absent']` (the count) and `$partialObjects['total']` (the denominator), assigned at **`.php:474-475`** from the `?`-line tally in the loop at **`.php:462-473`**; surfaced as locals `$absent` / `$objectsTotal` at **`.php:812-813`**.

**Three printf/sprintf format strings, all `%d of %d`, absent-first:**

**`.php:820-826`** (summary line, primary/not-shallow path):
```
' — TRUNCATED: this is a PARTIAL (promisor) clone%s: %d of %d reachable object(s) are ABSENT from this clone and were NOT read, so a credential committed into any of them is NOT covered. Git does not report an absent object as an error, it reports it as nothing, which is indistinguishable from an object with nothing in it'
```

**`.php:833-838`** (the coverage/depth line):
```
'TRUNCATED (PARTIAL object set: %d of %d reachable object(s) ABSENT and NOT read%s)'
```

**`.php:839-844`** (the INCOMPLETE reason, → `$markIncomplete` → stderr):
```
'the object set is PARTIAL — this is a promisor/partial clone: %d of %d reachable object(s) are ABSENT from this clone and were not read%s. Git does not report an absent object as an error, it reports it as nothing, so a credential committed into one of them is silently NOT covered. Re-clone without --filter (or run git fetch --refetch / git config --unset remote.origin.promisor) and re-run'
```

**It is a COUNT OF WHAT IT ENUMERATED, not a total.** `N` = lines of `rev-list --objects --missing=print` prefixed `?`; `M` = all enumerated lines. Because a `tree:0` clone cannot enumerate blobs beneath an absent tree, `N` is provably a **lower bound on the truly-missing set**.

## 3. ⚠️ THE VERBATIM QUOTE THAT ADMITS THE TRUNCATION

**Runtime output (what an operator actually sees), `.php:840`:**
> `the object set is PARTIAL — this is a promisor/partial clone: %d of %d reachable object(s) are ABSENT from this clone and were not read%s. Git does not report an absent object as an error, it reports it as nothing, so a credential committed into one of them is silently NOT covered.`

**The branch that acknowledges partiality, `.php:811`:**
```php
if ($partialObjects['absent'] !== null && $partialObjects['absent'] > 0) {
```

**The in-file admission that the count is a lower bound, `bin/scan-credentials.php:84-85`** (verbatim):
> ```
> //   * objects a PARTIAL/promisor clone does not hold — the count is printed
> //     with the number measured, and it is a lower bound on the unseen, exit 3;
> ```

**The spec's admission, `docs/superpowers/specs/2026-09-27-credential-guard-partial-clone-detection.md:203-206`** (verbatim):
> ```
> - **The count is a lower bound on the damage, not an exact total.** A `tree:0`
>   clone cannot even enumerate the blobs beneath its absent trees, so `N of M`
>   understates how much is really missing. The wording says "reachable", which
>   is true, rather than "of everything", which would not be.
> ```

**And the "silent omission" rationale in the code, `.php:398-401`** (verbatim):
> ```
> // loop moves on. Both outcomes are reported as the same thing: nothing found.
> // That is the dangerous shape named in the brief: a missing object reported as
> // an ABSENCE OF A FINDING.
> ```

## 4. Is it described as a lower bound, or silently as a total?

**Precise, and it differs by axis — this is the key nuance:**

| Axis | Runtime wording | Uses "lower bound"? |
|---|---|---|
| **shallow** | `true total is UNKNOWN` (`.php:876`), `the repository's true total is UNKNOWN to this clone` (`.php:895`), `%d of %d commits present` (`.php:876/886`) | **Effectively yes** — the denominator is explicitly *not* presented as a total, and the code comment at **`.php:375`** says `History reach is a LOWER BOUND`. |
| **partial** | `%d of %d reachable object(s) are ABSENT` (`.php:822/828/834/840`) | **NO — the words "lower bound", "at least", "only N of M" appear NOWHERE in the partial runtime output.** The lower-bound fact exists only in the source comment (`.php:85`) and the spec (`:203`). |
| **UNKNOWN** | `so this count is a LOWER BOUND, not a claim of full coverage` (`.php:909`), `the count above is a lower bound` (`.php:914`) | **Yes, literally.** |

**A real, small gap:** the file's own header at **`.php:73-74`** promises *"every one of these is printed in the summary line, so a 'clean' result is never read as more than it is"* — and then, two lines later at **`.php:85`**, says the partial count *"is a lower bound on the unseen"*. **The lower-bound qualifier is not printed.** What reaches the operator is `"7 of 11 reachable object(s) are ABSENT"`, with `"reachable"` as the only hedge (which is what the spec relies on at `:205`). The number is honest and the "NOT covered / were NOT read" phrasing is strong, but a reader is not told the count *understates* the real absence. **No test asserts the lower-bound wording** — `grep -i "lower bound"` across `tests/Credentials/*.php` returns **zero hits**. So this specific disclosure is untested.

## 5. The exit-code contract — exact locations and ordering

| Code | file:line | Notes |
|---|---|---|
| `exit(2)` usage error | **`.php:169`** | inside the `$usage` closure (`.php:163-170`) |
| `exit($incomplete === null ? 0 : 3)` | **`.php:1125`** | end of the "no failing findings" branch |
| `exit(1)` findings | **`.php:1157`** | last line of the file |

**Ordering relative to printing — verified:** the INCOMPLETE notice is emitted to **stderr** at **`.php:1074-1078`**, *before* the findings partition (`.php:1082-1090`). Critically, **`.php:1074-1078` deliberately does NOT exit** — its comment at **`.php:1068-1073`** says so verbatim:

> ```
> // An incomplete run says so on stderr, ALWAYS, before anything else: the
> // reason, both coverage lines, and the rule that makes it exit 3. It does NOT
> // exit here — a finding found inside a partial scan is still a finding, and
> // answering 3 to a caller who needs to know about a live credential would be
> // the same class of omission this whole check exists to stop. The exit code
> // below resolves in the order FAIL > INCOMPLETE > clean.
> ```

Findings are then printed at **`.php:1128-1156`** and the run exits 1 at **`.php:1157`**. The gate that makes FAIL outrank INCOMPLETE is the single condition at **`.php:1092`**:
```php
if ($failing === [] && $envFindings === []) {
```
Non-empty findings **fall straight through** the 0/3 branch to the FAIL block. So `FAIL(1) > INCOMPLETE(3) > 0` is structurally enforced, not merely documented. Confirmed empirically by two tests (below).

## 6. Is `clean` / `PASS with` structurally unreachable on a partial scan?

**YES — three guard clauses, all keyed on `$incomplete === null`:**

- **`.php:1121`** — `if (! $quiet && $incomplete === null) {` gates both `printf("credential-guard: clean …")` (`.php:1122`) and the coverage line (`.php:1123`). Comment at `.php:1118-1120`: *"'clean' is a claim about the WHOLE surface, so it is only ever printed by a run that reached the whole surface."*
- **`.php:1110-1116`** — a ternary inside the `printf`, not a guard clause: `$incomplete === null ? "credential-guard: PASS with %d receipted exposure(s)…" : "credential-guard: %d receipted exposure(s) still reachable, printed as a receipt … (this run is INCOMPLETE and is NOT a pass)"`.
- **`.php:1125`** — `exit($incomplete === null ? 0 : 3);`

No `throw`, no early `return`. Enforcement is **predicate + ternary**, which is equivalent but worth naming precisely.

**Every path that sets a truncation also calls `$markIncomplete`** — I traced all four: shallow `.php:894` · unknown/unmeasurable `.php:915` · partial-absent `.php:868-870` · promisor-unmeasurable `.php:853`→868. There is no truncation branch that fails to mark.

## 7. The "two-receipt ratchet" in `RepositoryGuardTest.php`

**Method: `test_the_two_receipted_exposures_are_printed_on_every_run`, `tests/Credentials/RepositoryGuardTest.php:77-101`.** The ratchet assertion itself, **lines 97-100**, verbatim:

```php
        self::assertCount(2, $entries, 'two blobs, as the SEC-1 audit recorded');
        foreach ($entries as $entry) {
            self::assertStringContainsString(substr(explode(' ', $entry)[0], 0, 12), $r['out'], 'each receipt names its blob');
        }
```

with the intent stated at **lines 79-82**:
> ```
> // .credential-guard-baseline exists because SEC-3 (revoke + purge) is
> // user-gated and still open. A baseline that silenced the finding
> // instead of printing it would be the exact defect this suite exists to
> // prevent, so it is asserted, not assumed.
```

**UNMODIFIED — the commit message is accurate.** Verified three ways:
- `git log --oneline -8 -- tests/Credentials/RepositoryGuardTest.php` → **one line only**: `489d8d8b fix(guard): the credential guard was blind on the pre-commit window`. Last touched *before* all three commits.
- `git show d8afe6cd --stat -- tests/Credentials/RepositoryGuardTest.php` → **empty**.
- `git show d9c06226 --stat -- tests/Credentials/RepositoryGuardTest.php` → **empty**.
- (Also empty for `164883cb`, which mentions the file in prose but does not touch it.)

And it passes on its own merits right now: I ran the guard against this repo (read-only) and got **exit 0**, `ACCEPTED … blob 2d807c497cb3` and `blob 9b24568f8d98`, `PASS with 2 receipted exposure(s)`, `506 of 506 commits present, object set COMPLETE — not shallow, no object absent`.

## 8. Does a test actually EXERCISE the truncated path, or only assert the ratchet?

**It genuinely exercises it — in temp dirs, with real clones. This is not a ratchet-only test file.** `RepositoryGuardTest` scans *this* repo only; the truncation paths live in two sibling files that build throwaway repositories.

**`tests/Credentials/TruncatedObjectSetTest.php` (16 methods)** — the fixture is `ScanRunner::shallowClone(int $depth)` at `tests/Credentials/ScanRunner.php:131-142`, a real `git clone --quiet --depth N --no-tags file://…` which then **asserts the clone really is shallow** (`.php:136-139`) — a deliberately paranoid check so a silently-ignored `--depth` cannot fake the subject. The shallow-path methods:

- `test_a_shallow_clone_exits_three_instead_of_zero` (`:106`)
- `test_a_shallow_clone_never_prints_the_unbounded_coverage_claim` (`:117`) — asserts `'credential-guard: clean'` and `'PASS with'` are **absent**
- `test_the_truncated_run_states_how_many_commits_it_actually_scanned` (`:132`)
- `test_the_truncated_run_names_the_boundary_it_stops_at` (`:147`)
- **`test_a_secret_older_than_the_shallow_boundary_is_invisible_in_the_window_and_found_outside_it` (`:163`)** — the incident reproduced in miniature: exit 3 + blob absent at depth 2, vs **exit 1 + `history@leak.txt` found** on the same source scanned whole
- `test_an_incomplete_run_still_reports_a_finding_as_a_finding` (`:193`)
- `test_a_complete_repository_still_claims_its_full_coverage` (`:221`) · `test_the_complete_claim_carries_the_count_that_makes_it_checkable` (`:236`) · `test_a_full_clone_of_a_real_repository_is_not_called_shallow` (`:247`)
- `test_with_no_git_at_all_the_run_refuses_to_claim_any_coverage` (`:260`)
- `test_a_shallow_marker_alone_convicts_when_git_is_too_old_to_ask` (`:275`) · `test_a_missing_marker_acquits_when_git_is_too_old_to_ask` (`:287`) · `test_an_empty_shallow_marker_is_not_proof_of_completeness` (`:298`) — these use a `git` shim on `PATH` (`.php:84-100`)
- `test_the_depth_line_and_the_summary_line_agree_in_a_truncated_run` (`:314`) · `test_a_bounded_history_scan_inside_a_shallow_clone_still_says_truncated` (`:328`) · `test_turning_history_off_in_a_shallow_clone_makes_no_history_claim_to_contradict` (`:342`)

**`tests/Credentials/PartialCloneObjectSetTest.php` (18 methods)** — fixture `ScanRunner::partialClone()` / `partialCloneWith()` / `buildPartialClone()` at `tests/Credentials/ScanRunner.php:165-226`, which sets `uploadpack.allowFilter true` on the **source** and then independently verifies `remote.origin.promisor` and `missingObjects() > 0`, destroying the clone and throwing otherwise. The partial-path methods:

- **`test_a_partial_clone_whose_promisor_is_unreachable_does_not_report_clean` (`:121`)** — THE test. Broken promisor remote → asserts exit **3**, no `clean`, no `PASS with`, `INCOMPLETE`, `PARTIAL`.
- `test_the_same_repository_as_a_full_clone_still_fails_on_the_finding` (`:141`) — the control: same source, full clone, exit **1**.
- `test_the_partial_run_states_how_many_objects_are_actually_absent` (`:159`) — asserts `"{$absent} of {$total} reachable object(s) are ABSENT"` against the fixture's own `GIT_NO_LAZY_FETCH=1` measurement. **This is the test that pins the `%d of %d` wording — it does not pin "lower bound".**
- `test_the_partial_run_names_the_promisor_remote_and_its_filter` (`:176`)
- `test_a_partial_run_never_prints_the_unbounded_coverage_claim` (`:192`) · `test_the_depth_line_carries_the_truncation_not_merely_a_pointer_to_it` (`:209`)
- `test_a_finding_in_a_partial_clone_still_exits_one` (`:234`) · **`test_a_readable_finding_in_a_truncated_run_is_reported_before_the_verdict` (`:249`)** — exit **1** *and* `INCOMPLETE` printed. This is the direct regression test for the inversion.
- `test_a_complete_repository_is_not_called_partial` (`:293`) · `test_a_full_clone_of_the_real_repository_is_not_called_partial` (`:305`) · `test_a_partial_clone_whose_objects_are_all_present_is_not_called_truncated` (`:321`)
- `test_a_shallow_and_partial_clone_reports_both_truncations` (`:365`)
- `test_a_reachable_promisor_remote_does_not_hide_the_truncation` (`:402`) · `test_the_measurement_survives_a_promisor_remote_that_answers` (`:413`)
- `test_a_tree_filtered_clone_is_detected_too` (`:431`) · `test_a_sparse_checkout_is_not_a_truncation` (`:445`) · `test_history_off_makes_no_history_claim_to_contradict` (`:461`)

**Coverage verdict: both truncation axes are guarded by real, fixture-based tests in both directions (truncated AND complete/over-trigger).** I did not execute these suites — verification is static, per the read-only instruction. Nothing in the static reading is unverifiable; the one thing I cannot confirm without running them is their *current pass/fail state*.

---

# SUMMARY: new scanning capability per commit

| Commit | New scanning **case**? | What was actually added | Production code touched |
|---|---|---|---|
| `164883cb` | **No** | `GIT_DEPTH: "0"` in CI. Environment repair, not detection. | **none** (`.gitlab-ci.yml` only) |
| `d8afe6cd` | **YES** — shallow/marker axis | `$truncation` 3-state verdict (`.php:385/529-535`); `rev-parse --is-shallow-repository` + `--git-path shallow` cross-check (`.php:481-510`); boundary-sha capture (`.php:519-527`); `$markIncomplete` accumulator (`.php:713`); `exit(0)`→`exit($incomplete===null?0:3)` (`.php:1125`); `clean`/`PASS with` gating (`.php:1110-1121`). The `FAIL>INCOMPLETE>0` ordering was a **genuine inversion fix**, not cosmetics. | `bin/scan-credentials.php` (+226) |
| `d9c06226` | **YES** — partial/promisor axis | `$partialObjects` measurement via `rev-list --objects --missing=print` under `GIT_NO_LAZY_FETCH=1` (`.php:456`, tally `.php:462-476`); promisor/filter config read (`.php:428-447`); `$env` support in the `$git` closure (`.php:270-296`); measurement-keyed `objectWord` so COMPLETE cannot print over PARTIAL (`.php:926-928`); depth-line override after all branches (`.php:943-947`); unmeasurable→UNKNOWN routing (`.php:897`). **No new exit code, no reordering** — reuses d8afe6cd's machinery. | `bin/scan-credentials.php` (+269) |

Both `d8afe6cd` and `d9c06226` are real production fixes to a security control, each adding a distinct truncation axis, each with bidirectional fixture-based tests, and each **leaving the two-receipt ratchet untouched**. `164883cb` is correctly scoped as an environment fix and correctly declines to weaken the ratchet.

**The one substantive gap found:** the partial-clone count's *lower-bound* nature is disclosed in a source comment (`.php:85`) and the spec (`:203-206`) but **not in the printed output**, and **no test asserts it** — despite the header at `.php:73-74` claiming every listed omission "is printed in the summary line."
