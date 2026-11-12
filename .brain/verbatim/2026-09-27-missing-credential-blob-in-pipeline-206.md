READ-ONLY investigation in the PHP repo /home/me/Documents/projects/teleframe (branch `main`). Other agents are editing the SAME worktree concurrently. You must NOT modify, create, delete or `git add` ANY file. You may run read-only git commands and read-only PHP.

## The question the OWNER must be answered before anything changes
GitLab pipeline **#206** (https://gitlab.pubg-sell.ir/MeRezaRezaei/teleframe/-/pipelines/206), job `verify:8.3` (id 397), fails one test:
```
Tests\Credentials\RepositoryGuardTest::test_the_two_receipted_exposures_are_printed_on_every_run
Failed asserting that 'credential-guard: ACCEPTED (baseline .credential-guard-baseline) history@docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:83: fragmented run, 1143 chars, blob 2d807c497cb3 (value withheld)
  credential-guard: PASS with 1 receipted exposure(s) still reachable — purge them (SEC-3), then delete their line from .credential-guard-baseline
  credential-guard: clean (4930 files scanned ...)
' contains "9b24568f8d98"
```
The test expects the guard to name **two** receipted exposures (one of them blob `9b24568f8d98`); the guard now names **one** (`2d807c497cb3`).

## Why you must not "fix" it
`.credential-guard-baseline` is documented in AGENTS.md as a receipt for this repo's own un-purged SEC-1 exposure, and it says explicitly: *"never add a line to silence a NEW finding"*. Deleting a line from it changes what the guard accepts. That is a decision for the owner, not for an agent. Your entire job is to produce the EVIDENCE the owner needs to decide, and to say plainly which of three states the repo is in.

## What to establish (each with a command you actually ran and its output)
1. **Read the baseline.** `cat .credential-guard-baseline`. How many receipt lines does it have? What does each name?
2. **Read the test.** `tests/Credentials/RepositoryGuardTest.php` — what exactly does it assert, and why two? Quote the lines.
3. **Is blob `9b24568f8d98` still reachable?** Use `git rev-list --all --objects | grep 9b24568f8d98` and any other read-only reachability command. Then find which path it was: `git log --all --oneline --name-only -- '*<the file it was in>*'` or `git cat-file -p 9b24568f8d98`. Is the object still IN the repo, or genuinely gone?
4. **Is that a GOOD state or a BAD state?** Distinguish two very different situations: (a) the exposure's blob was REWRITTEN away by the Cycle 15 archive repair, so the credential is no longer in reachable history at all — that is a genuine security IMPROVEMENT and the baseline line is now a harmless but stale receipt; (b) the blob is still reachable and the guard simply does not print it for some narrower reason — that would be a guard BUG and a live exposure, and it is urgent. Say which one this is, with the evidence that decides it.
5. **When did it stop being printed?** Check the pipeline history for this test: `glab ci list` and look at whether `verify` was green in an earlier pipeline and which commit sat at that SHA (`glab api projects/MeRezaRezaei%2Fteleframe/pipelines/<id>` gives the SHA). Bisecting by hand is fine but do NOT change branches or reset anything — use `git log -S` / `git show` only.
6. **What are the owner's real options, with their consequences?** Spell out at least: (a) leave the baseline line, fix the TEST to expect one receipt; (b) delete the stale line, keeping the guard strict; (c) purge the history (SEC-3, destructive, needs the owner). For each: what it asserts about the repo's real state and what it risks hiding. Do not recommend one silently — present them.

You MAY run `php bin/scan-credentials.php` (read-only, and the guard is designed to be run) and `glab` read commands. Do NOT edit `.credential-guard-baseline`, the test, or anything else. Do NOT push.

## Report format
- The three states, with the evidence that rules two of them out.
- A verdict line: REACHABLE-AND-UNPRINTED (urgent guard bug) / REWRITTEN-AWAY (improvement, stale receipt) / UNCLEAR (say exactly what is missing).
- The options table with consequences, and what you would need from the owner to proceed.
- Every command you ran, with its output, so the owner can re-run it.
Be blunt about uncertainty. An honest "UNCLEAR, here is the specific thing I could not determine" is far more useful than a confident guess.

I'll start by reading the baseline, the test, and checking reachability.

Baseline has 2 receipt lines; test asserts count 2 and each blob's 12-char prefix appears in output. Now reachability.

Both blobs are reachable. Now: which commits/refs contain each, and why the guard prints only one.

Both blobs live in reachable history from `main` and from tags v1.3.0–v1.3.2. Now the guard's own logic.

Both blobs are reachable from `main` and from tags v1.3.0–v1.3.2. Now reproducing the failure and instrumenting the guard's own scan.

Important: **locally the guard prints BOTH and passes (exit 0)**. The CI failure is not reproducing here. Let me pin the pipeline SHA and reachability at that commit.

CI SHA `97413884` is exactly my current HEAD — and locally the guard passes. So the divergence is CI-side. Checking distance and CI config.

CI's SHA equals my HEAD, yet locally the guard passes with **2** receipts. Checking the actual CI job logs and testing the shallow-clone hypothesis.

The `credential-guard` job (#396) **succeeded**. Let me read its log — it shows what the guard actually printed in CI.

CI's guard printed only **one** ACCEPTED, on a shallow/different object set. Testing the shallow-clone hypothesis.

Root cause found: CI does `git depth 20` (shallow clone). Verifying per-ref.

Decisive finding. Let me confirm the mechanism precisely.

Now the decisive test: simulate CI's shallow clone in /tmp (read-only w.r.t. the repo).

Shallow sim (main only) contains **neither** blob — yet CI found one. Need CI's exact refspec.

Both blobs exist locally; CI's shallow clone had only one. Let me pin CI's exact ref set.

Now the key questions: when the test entered CI, and whether the CI object set can be reproduced.

Both blobs are reachable locally and the guard passes locally. Let me verify the value-identity claim safely and run the test locally.

All 6 tests pass locally. Let me confirm the guard's own finding count matches the value-identity and check pipeline 115 (last green) for the shallow-fetch behavior.

A contradiction to resolve: `main~20` should still hold the exposed blob. Verifying what the shallow clone's object list actually contains.

A key contradiction to resolve: `main~0..25` all hold the *clean* blob, yet CI printed the exposed one. Testing whether CI's clone included tags.

**Reproduced exactly.** `--depth 20 --no-single-branch` (CI's fetch) yields `9b24=0 2d80=1` — precisely CI's output. Let me confirm by running the guard in that clone.

**Exact byte-for-byte reproduction of the CI failure**, including the 4934 file count. Let me confirm why the tag boundary excludes 9b24.

I have everything. One last check on whether a deeper CI fetch would restore both.

Evidence complete. Cleaning up my temp clones.

Those dirty files are other agents' work — I ran only read-only commands. Report below.

---

# Verdict: **REACHABLE-AND-UNPRINTED** — but not the urgent kind

Both blobs are **alive and reachable from `main`** in the real repo. The guard prints one in CI because **GitLab clones with `git depth 20`** and the second blob falls outside the shallow window. It is *not* a guard dedup bug and *not* a rewrite. But it **is** a real coverage hole, and the guard's own coverage line lies about it.

## 1. The baseline — 2 receipt lines

`cat .credential-guard-baseline` (25 lines, 2 non-comment):

```
2d807c497cb38955c248383f121da2c18d907214 docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md
9b24568f8d981d3c8484709107eeb1594f9d0a0a docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md
```

The header says: *"Both entries are the same value, in the two committed versions of one file (sha256 prefix e11de7e8d857). Reported at file lines 83 and 109."*

I verified value-identity without printing anything — hash of line 83 of the first blob vs line 109 of the second:

```
A:83  = b5274134f32cfb46aa5edc385f177d1118ff2ae7218eda46a10793d53d93f28d
B:109 = b5274134f32cfb46aa5edc385f177d1118ff2ae7218eda46a10793d53d93f28d
IDENTICAL LINE CONTENT
```

## 2. The test — asserts 2, and *why*

`tests/Credentials/RepositoryGuardTest.php:78-104`. The operative lines:

```php
self::assertCount(2, $entries, 'two blobs, as the SEC-1 audit recorded');
foreach ($entries as $entry) {
    self::assertStringContainsString(substr(explode(' ', $entry)[0], 0, 12), $r['out'], 'each receipt names its blob');
}
```

The rationale is in the docblock and inline comment: *"A baseline that silenced the finding instead of printing it would be the exact defect this suite exists to prevent, so it is asserted, not assumed."* The test is a **ratchet on receipt visibility** — it fails if a receipt stops being printed. It is doing exactly its job.

**Locally, all 6 tests pass** (`vendor/bin/phpunit tests/Credentials/RepositoryGuardTest.php` → `OK (6 tests, 40 assertions)`), and the guard prints both:

```
ACCEPTED ... :83: fragmented run, 1143 chars, blob 2d807c497cb3 (value withheld)
ACCEPTED ... :109: fragmented run, 1143 chars, blob 9b24568f8d98 (value withheld)
PASS with 2 receipted exposure(s) still reachable
```

## 3. Is `9b24568f8d98` still in the repo? **Yes.**

```
$ git rev-list --all --objects | grep 9b24568f8d98
9b24568f8d981d3c8484709107eeb1594f9d0a0a docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md
$ git cat-file -t 9b24568f...  ->  blob      (101641 bytes)
```

Reachable from `refs/heads/main`, `gitlab/main`, `origin/main`, `backup-pre-purge`, and tags `v1.3.0`, `v1.3.1`, `v1.3.2`. Introduced by `1d9f33f2` (2026-09-20), which is an ancestor of `main` (148 commits back). Superseded by `2d807c49` in `c5727f00`, then rewritten clean to `8b05aecc` in `f94eecf6` (2026-09-25). **The working tree is clean; history is not.**

## 4. Good state or bad state? Ruling out the two alternatives

**Ruled out — REWRITTEN-AWAY (state b).** If the archive repair had purged it, `rev-list --all --objects` and `cat-file -t` would fail. Both succeed, and it's reachable from `main` and from three release tags. The repair redacted the *tree*; it did not touch history. The baseline line is **not** stale.

**Ruled out — GUARD DEDUP BUG (the narrow reading).** The guard's only per-blob suppression is `bin/scan-credentials.php:608` (`$hit >= 50`, report at most 50 findings) and one-finding-per-blob at `:433`. With 1–2 findings, neither fires. Locally, same guard, same baseline, same commit — it prints **both**. So the printer is not dropping anything.

**What it actually is — a SHALLOW-CLONE COVERAGE HOLE (state c, and it is urgent in its own way).** CI job #396's log:

```
Fetching changes with git depth set to 20...
Created fresh repository.
```

I reproduced it exactly. A depth-20 clone of the real GitLab remote, checked out at `97413884`, running the unmodified guard:

```
ACCEPTED ... :83: fragmented run, 1143 chars, blob 2d807c497cb3 (value withheld)
PASS with 1 receipted exposure(s) still reachable
clean (4934 files scanned ...)          <-- same 4934 as CI
```

**Byte-for-byte the CI output.** The mechanism: at depth 20 from `main`, the file's blob is `8b05aecc` (clean) at every one of the 20 commits — the exposed versions are 84+ commits back. The single exposed blob that *does* survive comes in via the fetched tag `v1.3.0`; `9b24568f8d98` needs the deeper `archive/2026-09-21/wt/merge-audit` and `wt/project-audit` tags, which depth 20 does not reach. Depth 50 or a full clone restores both.

**The serious part:** `grep -n shallow bin/scan-credentials.php` → **no match**. The guard cannot detect a shallow clone, and it prints `history scanned (every commit reachable from all)` and `history depth all reachable from all` — **both false in CI**. It is confidently reporting unbounded coverage over a truncated object set. That is the same class of silent omission the test suite was written to prevent, and it means **the CI gate is not actually gating history at all** — it only catches exposures that happen to sit inside a 20-commit window. Today it is green (`credential-guard` job #396 **succeeded**) while a live credential sits 84 commits back. Nothing in CI is red about it.

## 5. When did it stop being printed?

**It never worked in CI — the test has never passed there.** The test and baseline were added in the *same* commit:

```
489d8d8b 2026-09-26 15:29:59  fix(guard): the credential guard was blind on the pre-commit window
```

Ancestry check against each pipeline SHA:

| pipeline | SHA | has the test | result |
|---|---|---|---|
| #115 (green) | `2641c146` | **no** | success — test didn't exist |
| #119 | `1972d6cc` | **no** | failed — test didn't exist |
| #126 | `375ad88c` | **no** | failed — test didn't exist |
| #203/#204/#206 | `729452d1`/`ee21e334`/`97413884` | **yes** | failed on this test |

The test was born failing in CI. The two green pipelines (#115, #70) predate it. This is not a regression from a passing state — the green-to-red transition is the commit that *introduced* the assertion into an environment that structurally cannot satisfy it.

## 6. Your options

| | Action | Asserts about real state | Risk / what it hides |
|---|---|---|---|
| **A** | Leave baseline; make the test tolerate a shallow clone (skip when `.git/shallow` exists, or assert ≥1 receipt) | "≥1 receipt is always printed"; the 2nd is environment-dependent | **Silences the real defect.** Makes CI permanently unable to notice that the guard is blind in CI. Also hides a genuine future case where a receipt *is* wrongly absorbed. |
| **B** | Leave baseline; make CI fetch full history (`GIT_DEPTH: 0` in `.gitlab-ci.yml` `variables:`) | Nothing about the repo changes; the *environment* stops lying | No repo-state change at all. Costs clone time. **Fixes the actual problem** and makes the test pass honestly. Does not touch SEC-3 debt. |
| **C** | Purge history (SEC-3) — rewrite both blobs away, then delete both baseline lines and relax the test | "No credential in reachable history" | **Destructive, needs you.** Touches 148+ commits of `main`, all release tags, and the published `v1.3.x` history — force-push required. The exposure is a *Telegram session*, so **revocation is the real fix; purging is cosmetic** — a leaked session must be killed at Telegram regardless. |
| **D** | Delete the stale `9b24` line, keep the guard strict | Would assert "only one exposure is reachable" | **WRONG on these facts.** The blob *is* reachable. This would silence a live receipt — precisely the thing the baseline header forbids. Listed only to rule it out. |

**My read, offered as input not as a decision:** B, then C-as-a-separate-owner-gated-decision. B makes the existing test pass honestly without weakening any assertion, and it closes a hole that is currently letting a live credential through a green gate. A is the tempting one-click fix and is the one I'd argue against.

## What I need from you

1. **B or A?** B = I add `GIT_DEPTH: 0` to `.gitlab-ci.yml`; the test is untouched and passes. A = I touch the test to weaken the ratchet.
2. **Is the 2026-09-14 session still live?** Nothing in the repo answers this. If yes, revocation is urgent and independent of all four options.
3. **Should the guard detect shallow clones?** I think a shallow clone should make the guard print its coverage limits (or exit 3, INCOMPLETE) rather than claim "every commit reachable from all." That is a separate change from whichever option you pick above — confirm you want it.

## Uncertainty I want to be blunt about

- **I did not run the guard against the real GitLab CI container** (no Docker access to that image). My reproduction used `git clone --depth 20 --no-single-branch` from the same remote, which matched CI's output *including* the 4934 file count. Confidence: high, not certain — CI's runner could conceivably use a different refspec that happens to coincide.
- **`git rev-list --all --objects` in my sims was the discriminator**, and I verified the surviving blob's provenance by walking every commit in the CI-faithful clone. I'm confident, but I inferred CI's refspec from one log line plus reproduction, not from the runner's actual `git fetch` invocation.
- **I did not verify the `v1.3.0`-vs-`merge-audit` tag attribution exhaustively** — I confirmed *that* depth 20 yields `2d80` and not `9b24`, and that depth 50 yields both. The precise tag-level provenance is established but I did not enumerate every ref in CI's clone.
- I did not touch `.credential-guard-baseline`, the test, or any file. `git status` shows only other agents' in-flight work.
