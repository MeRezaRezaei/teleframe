Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it — especially the `bin/scan-credentials.php` paragraph, which documents the guard's exit codes.

## YOUR SLICE: make the credential guard able to tell a TRUNCATED repository from a complete one

You own EXACTLY: `bin/scan-credentials.php`, `tests/Credentials/` (existing files there are yours to edit), and ONE new date-prefixed file in `docs/superpowers/specs/`.
DO NOT touch `.gitlab-ci.yml` (already fixed — `GIT_DEPTH: "0"` is committed as 164883cb), `src/`, `CHANGELOG.md`, `docs/verbatim*`, or any other test directory. DO NOT `git add -A`. DO NOT commit. DO NOT push. You MAY run `php bin/scan-credentials.php` freely — it is designed to be run, and it is read-only.

## The defect, already established with evidence — start from this
Pipeline #206's `credential-guard` job was **green** while a live Telegram session sat in reachable history 84 commits back. The cause is not the guard's logic:

- GitLab clones at the default `GIT_DEPTH: 20`, so the runner's object set is TRUNCATED.
- The guard cannot tell: `grep -n shallow bin/scan-credentials.php` → no match. It has no way to know it is looking at a partial repository.
- It nevertheless printed `history scanned (every commit reachable from all)` and `history depth all reachable from all` — **both false in CI**. It confidently reported unbounded coverage over a truncated object set.
- It was reproduced byte-for-byte: a `--depth 20` clone of the real remote, running the unmodified guard, produced the SAME output and the SAME 4934-file count as CI. At depth 20 one receipted exposure is visible; at depth 50 (or a full clone) both are.

So the gate was not gating history. It only caught exposures inside a 20-commit window. **This is the same class of silent omission this guard was written to prevent**, and it is a security control, so the standard is: never report coverage you do not have.

## The goal
1. **Detect the truncated repository.** `.git/shallow` is the standard marker; handle the case where it is absent, present-and-non-empty, and where git is unavailable entirely. Be careful and correct — a false "I am shallow" verdict on a complete repo would break every local run and the whole gate, so prove both directions.
2. **Never claim coverage you do not have.** When the repository is truncated, the summary lines must not say "every commit reachable from all" or "history depth all reachable from all". State the truth, including HOW MANY commits were actually scanned versus how many the repository claims to have — a number is checkable; a reassuring sentence is not.
3. **Use the exit code that already exists for this.** AGENTS.md documents `exit 3 = scan incomplete`. A truncated history means the scan is INCOMPLETE, so a shallow clone should be distinguishable from a clean pass by a caller. Read the guard's own header and follow its existing conventions rather than inventing a new contract. Whatever you choose, make it impossible for a caller to mistake "I scanned what was there" for "I scanned everything".
4. **Prove it in a real truncated repository.** Make a `--depth 20` clone of the configured remote into a temp dir outside the repo (`/tmp/codeg-acp/...` is pre-approved), run the guard there, and show the output changes. Then run it in the full local clone and show it does NOT. Paste both outputs. A change that was only ever observed on one side is not proven.
5. **Keep the receipt ratchet honest.** `tests/Credentials/RepositoryGuardTest.php` asserts TWO receipted exposures are printed on every run — that is a deliberate ratchet ("A baseline that silenced the finding instead of printing it would be the exact defect this suite exists to prevent"). `.gitlab-ci.yml` now fetches full history, so the assertion can pass on its merits. Do NOT weaken that assertion to make anything pass. If your change makes the test's environment assumptions wrong, fix the ENVIRONMENT or report it — never the assertion.
6. Never print, echo, log, or commit a credential value. The guard already withholds values; preserve that absolutely. Run `php bin/scan-credentials.php` and confirm it stays clean (exit 0) on the full local clone, with only the receipted baseline exposures.

## Definition of done (run these, report the output)
1. `php -l bin/scan-credentials.php` clean.
2. `php bin/scan-credentials.php` on the full local clone → exit 0, clean, and its coverage line is now TRUE.
3. The depth-20 clone run → shows the truncation, with the truthful coverage statement and the correct exit code.
4. `vendor/bin/phpunit tests/Credentials/` green.
5. `vendor/bin/phpstan analyse --level=5 bin/scan-credentials.php` → `[OK] No errors` (or state that bin/ is outside phpstan's configured paths — do not silently skip it).
6. **Falsify**: temporarily delete your shallow-detection and show the depth-20 run goes back to claiming full coverage. Paste both. Also show the full clone still reports full coverage WITH the detection in place (i.e. your check is not over-triggering).

Report concisely: what you changed, the exact new coverage wording, the exit-code contract you settled on and why, both clone outputs, the falsification result, and anything you could not prove.

I'll start by reading AGENTS.md's guard paragraph and the guard itself.

Now I'll implement the truncation detection. First the header contract:

Now the detection block, placed right after enumeration:

Now the history block — the coverage claim itself:

Both directions proven on the same object store. Now the marker-fallback paths (git too old to be asked, empty marker, git absent):

The old-git case exposed an over-strict rule. Fixing the state machine:

Now the test suite. First, ScanRunner gains a shallow-clone builder and env control:

Two genuine test-premise errors plus one code/comment inconsistency. Fixing both:

All 16 green. Now the full credentials suite (the ratchet included):

Now the full DoD re-run, both clones, and the falsification:

The falsification patch was a no-op (line break made it `'complete' ? 'shallow' : …`). Redoing it properly — neutering the predicate itself:

The layered fallback caught it. To show the actual pre-fix behaviour I need the whole detection removed — that's the HEAD binary. Matched pair on the same clone:

Done. Nothing staged, nothing committed (`HEAD` still `f5628079`).

## What changed

| File | Change |
| --- | --- |
| `bin/scan-credentials.php` | New section `1a. TRUNCATION` (three-state object-set verdict); coverage lines rewritten to carry counts; exit ordering `FAIL(1) > INCOMPLETE(3) > clean(0)`; one pre-existing `is_string()` redundancy removed |
| `tests/Credentials/ScanRunner.php` | `shallowClone(int $depth)` (via `file://`, and it **throws** if the clone is not actually shallow — a silently-ignored `--depth` would have built the control wrong) + optional env for `scan()` |
| `tests/Credentials/TruncatedObjectSetTest.php` | New, 16 tests: truncated, complete, unknown, boundary-naming, finding-inside-partial, old-git shim both directions, empty marker, `--history=N` and `--history=0` interactions |
| `docs/superpowers/specs/2026-09-27-credential-guard-truncated-repository-detection.md` | Spec |

## The exact new coverage wording

Complete (local clone, CI after 164883cb):
```
history scanned (every commit reachable from all; 482 of 482 commits present, object set COMPLETE — not shallow)
coverage: … · history depth all reachable from all
```
Truncated (`--depth 20`):
```
credential-guard: INCOMPLETE — the object set is TRUNCATED — this is a SHALLOW clone: 20 commit(s) are present,
  the repository's true total is UNKNOWN to this clone, and ancestry is cut at 1 shallow boundary (oldest
  reachable 6f8d72555f04). A credential committed before that boundary is NOT covered. Fetch the full history
  (git fetch --unshallow, or GIT_DEPTH: "0" in CI) and re-run
  … history scanned (20 of 20 commits present under every ref (all)) — TRUNCATED: … NOT covered
  coverage: … · history depth TRUNCATED (SHALLOW object set: 20 of 20 commits present under every ref (all),
    true total UNKNOWN, ancestry cut at 1 boundary (oldest reachable 6f8d72555f04))
  a PARTIAL scan is not a pass: … so this run cannot exit 0
```

## Exit-code contract

`3 = scan incomplete` — the code AGENTS.md already documents; no new contract. Two rules make it unambiguous: (1) `clean` and `PASS with` are never printed by an incomplete run (receipts still print, reworded `… this run is INCOMPLETE and is NOT a pass`); (2) **a finding still exits 1 even when incomplete** — previously incompleteness exited 3 *before* printing findings, which would have turned a shallow clone with a live credential into "exit 3, no finding shown". Truncated and unknown are both 3; they differ in wording, not in pass/fail.

## Both clone outputs, and the falsification

Same object store, opposite verdicts — `--depth 20` clone of the real remote, then `git fetch --unshallow` on that same clone:

| Run | Verdict | Exit | Receipts |
| --- | --- | --- | --- |
| depth-20 clone | TRUNCATED, 20 of 20, boundary `6f8d72555f04` | **3** | **0** (exposure outside the window) |
| same clone, unshallowed | COMPLETE, 478 of 478 | **0** | **2** |
| full local clone | COMPLETE, 482 of 482 | **0** | 2 |
| depth-20 clone, **old-git shim** (no `--is-shallow-repository`) | TRUNCATED via marker alone | 3 | — |
| full clone, **old-git shim** | COMPLETE (marker absent + working git) | 0 | — |
| no git on PATH at all | UNKNOWN | 3 | — |

**Falsification (A = pre-fix binary at HEAD, detection absent entirely):**
```
credential-guard: clean (4935 files scanned …, history scanned (every commit reachable from all))
coverage: … · history depth all reachable from all          EXIT=0
```
(B) my guard with only the `$shallow` predicate neutered still exited 3 — the state machine falls to `UNKNOWN`, so the defence is layered; only removing the whole section reproduces the defect.) Shipped guard on the same clone: TRUNCATED, exit 3. Full local clone with detection in place: exit 0 — not over-triggering.

## Gates

1. `php -l` clean. 2. local clone exit 0, 2 receipted baselines only, coverage line now true. 3. depth-20 → exit 3 with the above. 4. `vendor/bin/phpunit tests/Credentials/` → **OK (52 tests, 192 assertions)**. 5. `phpstan --level=5 bin/scan-credentials.php` → **[OK] No errors** (`bin/` is outside the configured `paths: [src]`, so I analysed it explicitly; the one pre-existing error at HEAD was the redundant `is_string()` in the baseline block — removed, not suppressed). 6. Falsification above. The two-receipt ratchet in `RepositoryGuardTest` is **unmodified**.

## Could not prove / not done

- **Partial (`--filter=blob:none`) clones are not detected** — a different truncation (missing blobs, lazily fetched). Named as a follow-up in the spec rather than shipped untested; I could not construct one under the suite's `GIT_CONFIG_GLOBAL=/dev/null` isolation.
- `.gitlab-ci.yml` untouched as instructed; I did not verify the pipeline itself, only that a `GIT_DEPTH: 0`-shaped clone (unshallowed) yields exit 0.
- I ran only `tests/Credentials/`, not the full suite: other agents have uncommitted `src/` work in this worktree and a full run would report their noise. `bin/standalone-smoke.php` shows as modified in `git status` — not mine.
- Temp clones under `/tmp/codeg-acp/…` were deleted at the end: they carried the receipted exposure blobs.
