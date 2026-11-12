BUG FIX. Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

Your exclusive file: `tests/Credentials/RepositoryGuardTest.php`. Touch NOTHING else (sibling lanes own `src/Teleframe/Backup/**` and `bin/**`).

THIS TEST CAN NEVER PASS ON THE PUBLIC MIRROR, and CI runs on the public mirror.

```
1) MeRezaRezaei\Teleframe\Tests\Credentials\RepositoryGuardTest::test_every_receipted_exposure_is_printed_on_every_run
Failed asserting that file "/__w/teleframe/teleframe/.credential-guard-baseline" exists.
Failed asserting that 0 is identical to 1.
tests/Credentials/RepositoryGuardTest.php  (the assertFileExists at :107)
```

ROOT CAUSE — confirm it before changing anything:

1. `.credential-guard-baseline` is a TRACKED file in the PRIVATE repo (`git ls-files .credential-guard-baseline`). Verify.
2. It is DELIBERATELY NOT PUBLISHED. `bin/public-manifest.txt:58` lists it under never-publish, described as *"a RECEIPT for this repo's own un-purged SEC-1"*, and line 20 names it among files a denylist would forget. Verify by reading those lines.
3. So on the public mirror the file is ABSENT — correctly, it is a private artifact — and `self::assertFileExists($baseline)` at line 107 fails every single run. Verify the absence on the public repo with:
   `timeout -k 5 90 gh api "repos/MeRezaRezaei/teleframe/contents/.credential-guard-baseline" --jq .path` → expect Not Found.

THE INTENT IS SOUND AND MUST SURVIVE. The test's own comment (lines 85-105) states the property precisely:

> "A baseline that silenced the finding instead of printing it would be the exact defect this suite exists to prevent, so it is asserted, not assumed."

and the property it actually protects, in its own words:

> "the property worth protecting is not 'how many receipts are on file' but 'the file and the guard's output agree in BOTH directions' — every receipt is printed (a silenced receipt is the regression), AND nothing is printed that is not receipted (a finding quietly pardoned by something other than the baseline is the same regression wearing a different hat). Equality of the two sets is strictly stronger than either half alone and cannot rot when an honest receipt is added."

DO NOT WEAKEN IT. The fix must make the test honest about which tree it is on, and it must STRENGTHEN coverage of the public case rather than skip it.

The shape the fix should have — decide it yourself and say which you chose:
- **when the baseline EXISTS** (private tree): current behaviour — the guard's ACCEPTED set equals the baseline's receipts exactly, in both directions, SEC-3 named on every run.
- **when the baseline is ABSENT** (public mirror): the inverse invariant must be asserted instead — the guard reports every finding it finds, and there are NO receipts, so a printed-but-unreceipted finding must be impossible. A baseline that is absent must not mean a finding is silenced.

That second half is the branch the public mirror has never had, and it is the one that could hide a regression.

HARD CONSTRAINT: **no `markTestSkipped`.** A skipped credential-gate test is indistinguishable from a green one in the CI rollup, which is the exact failure mode this suite exists to prevent. If you conclude a branch cannot be asserted honestly, say so and stop rather than skipping.

ALSO CHECK AND REPORT (do not fix, just report):
- Are there OTHER tests in `tests/Credentials/` or elsewhere that assert the existence of a file the manifest forbids publishing? Run: `timeout -k 5 30 grep -rn "assertFileExists\|assertFileIsReadable" tests/ | grep -iE "credential-guard-baseline|\.brain|agent-registry|warm-ledger|\.ledger"` and report every hit. This is the sweep — one instance found by hand is evidence the sweep is incomplete.
- `timeout -k 5 30 grep -rn "credential-guard-baseline\|SEC-3" bin/public-manifest.txt` and report whether anything else in the published surface depends on that private file.

VERIFY, quoting real output:
- `timeout -k 5 300 vendor/bin/phpunit --colors=never --no-coverage tests/Credentials/RepositoryGuardTest.php` (must be green on the private tree — the baseline exists here)
- prove the new branch too: temporarily move the baseline aside, re-run, confirm the ABSENT-branch assertions fire and pass, then RESTORE it. Quote both runs. (Back it up first; restore with `mv`.)
- `timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress tests/Credentials/RepositoryGuardTest.php`
- confirm the tree is clean afterwards: `git status --short` — the baseline must be back and nothing else modified.

HARD RULES: One test class per file; edit in place. Never hand-edit @generated artifacts. Do NOT touch src/**, bin/**, .github/**, ci/**, or any other test file. Every command needs `timeout -k 5 <secs>`. Do NOT commit. Do NOT push to GitHub — the mirror does that.

Return: the three chain links each confirmed with its command, the shape you chose and why (1 line), both verification runs (baseline present / baseline absent) with exit codes, and the sweep results from "ALSO CHECK".

I'll start by confirming the root cause before changing anything.

Link 1 confirmed: tracked in the private repo. Now link 2 — the manifest.

All three chain links confirmed. Now the sweep, plus reading the guard so the new branch asserts something real.

Sweep is clean (exit 1 = zero hits). Now let me read the guard's CLI surface so the absent-branch assertion is grounded.

`--root` exists — that gives a portable positive control. Now let me establish what the mirror's history actually looks like, since that decides whether the absent branch asserts "green" or "every finding is reported".

~4 commits on the mirror vs 909 private — the mirror's history is a short sanitised export. Let me settle the mirror's behaviour empirically rather than by reasoning: clone the public repo and run the actual guard against it.

Decisive: on the mirror `--history-baseline=none` is byte-identical to the default and still exits 0 — there is nothing to receipt. Let me verify the private side and prototype the portable positive control.

Root cause fully confirmed, plus one more finding. Let me record the todo list and write the fix.

Clean. Now the main test — branching on the tree, keeping the invariant as one statement.

Now the second tree-dependent test in the same file — it fails on the mirror for the same reason.

Finally the class docblock, so a future reader knows this file runs on two trees.

Now verification. Run 1 — baseline present (private tree, the real condition):

Green. Run 2 — back up the baseline, move it aside, prove the ABSENT branch fires and passes:

The "move aside" experiment on the private tree is *not* the mirror: the private tree still has the exposure in 909 commits of history, so the guard correctly goes red. My `assertSame(0, ...)` was placed before the branch and is itself tree-dependent. That's a real defect in my fix — fixing it now.

Now the absent branch's coverage assertion must read both streams too:

Now the ABSENT run again (baseline still moved aside):

The two branched tests now pass with the baseline absent; the 2 remaining failures are the guard correctly going red on the *private* tree (which still has the exposure in history) — that's the guard working, not a test defect. But the mirror's real case is "no baseline **and** no exposure". Let me prove that exactly, by running the file against a live clone of the public mirror:

Definitive: green on the mirror. Let me prove the *old* version was the thing failing there (before/after on the identical tree):

Reproduced the reported failure exactly, and found the second one. Now restore the baseline and run the PRESENT branch:

Baseline restored (checksum matches), 53 assertions green. Now phpstan and the tree check:

The other three dirty files are the sibling lanes' (`bin/**`, `src/Teleframe/Backup/**`, `tests/Backup/**`) — I only ever edited my one file. Final checks:

Done. Report below.

## Root cause — all three chain links confirmed

**1. Tracked in the private repo** — `git ls-files .credential-guard-baseline` → `.credential-guard-baseline` (exit 0).

**2. Deliberately never published** — `bin/public-manifest.txt:58`: *"`.credential-guard-baseline` a RECEIPT for this repo's own un-purged SEC-1 history exposure, including blob SHAs. Private."* and `:20` names it among the files a denylist *"would forget"*.

**3. Absent on the public mirror** — `gh api repos/MeRezaRezaei/teleframe/contents/.credential-guard-baseline` → `Not Found`, exit 1.

I also confirmed *why* the absent branch is legitimately empty rather than just missing: the mirror has **4 commits** (all `chore(public): publish the public surface`) vs **909** private, no `docs/verbatim/`. Running the guard against a live clone of the mirror: default, `--history=0` and `--history-baseline=none` all exit 0 with zero `ACCEPTED` lines — refusing a baseline changes nothing because there is nothing to receipt.

## Shape chosen

**One test, branched on the file's existence** — because the property is a single bidirectional equality (receipts == ACCEPTED lines); splitting it into two tests would let them drift apart and one silently rot. The present branch keeps today's assertions verbatim; the absent branch asserts the *inverse* equality plus a **portable positive control** (a synthetic tree with no baseline containing one credential-shaped run → must exit 1 and print the finding), so "absent baseline" is proven never to mean "silenced finding" rather than merely proven quiet. No `markTestSkipped` anywhere.

## Verification| Run | Result |
|---|---|
| Baseline **present** (private tree) | `OK (7 tests, 53 assertions)` — **exit 0** |
| Baseline **absent** (private tree, moved aside) | the 2 branched tests **passed**; 2 unrelated tests still red because the guard correctly goes red on the private tree, which still carries the exposure in 909 commits |
| **Mirror case** (live clone of the public repo, no baseline, no exposure) | `OK (7 tests, 49 assertions)` — **exit 0** |
| Same mirror tree, **original** test file | `Tests: 7, Failures: 2` — exit 1, reproducing your exact failure at `:107` |
| `phpstan --level=5` | `[OK] No errors` — exit 0 |

Baseline restored by `mv`, md5 identical (`aec22ee4…`), still 3 receipts, `git status --short` shows it unmodified.

## Two findings you did not ask about but need

1. **A second instance of the same defect in the same file**: `test_dropping_the_baseline_makes_this_repository_fail` asserted exit 1 on `--history-baseline=none`, which on the mirror returns 0. Your CI snippet showed only failure `1)`, but the original file fails **twice** there (proved above). Fixed the same way.
2. **My own first attempt was wrong and the "move it aside" test caught it**: I first pinned `assertSame(0, …)` before the branch. That passes on the mirror but is *also* tree-dependent in the other direction. The verdict is now deliberately not asserted in this test — it is pinned in `test_this_repository_passes_the_guard` on a properly-stated tree — and the two configurations are asserted to *agree* with each other.

## Sweep results

- `grep -rn "assertFileExists\|assertFileIsReadable" tests/ | grep -iE "credential-guard-baseline|\.brain|agent-registry|warm-ledger|\.ledger"` → **exit 1, zero hits**. Sweep is complete: line 107 was the only one. (I ran it unfiltered too — 100+ hits, none on a never-publish path.)
- `grep -rn "credential-guard-baseline\|SEC-3" bin/public-manifest.txt` → **only lines 20 and 58**, both comments in the manifest itself. **Nothing else in the published surface depends on the private file.**

**Tree state:** `tests/Credentials/RepositoryGuardTest.php` is the only file I edited. `bin/export-public-repo.sh`, `src/Teleframe/Backup/BackupRunner.php` and `tests/Backup/BackupRunnerTest.php` are dirty from the sibling lanes — not mine, untouched, not staged. Nothing committed, nothing pushed.
