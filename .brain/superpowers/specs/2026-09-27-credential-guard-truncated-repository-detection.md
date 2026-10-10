# Truncated-repository detection in the credential guard — spec (2026-09-27)

## The defect

Pipeline #206's `credential-guard` job was **green** while a receipted Telegram
session sat 84 commits back in reachable history. The guard's logic was not at
fault. The **object set it was handed** was:

- GitLab clones at the default `GIT_DEPTH: 20`, so the runner holds a
  `--depth 20` slice of the repository and nothing older;
- the guard had no way to know (`grep -n shallow bin/scan-credentials.php` → no
  match), and so printed `history scanned (every commit reachable from all)`
  and `history depth all reachable from all` — **both false in CI**;
- a byte-for-byte reproduction confirmed it: a `--depth 20` clone of the real
  remote, running the unmodified guard, produced the SAME output and the SAME
  4935-file count as the pipeline. At depth 20 **zero** receipted exposures are
  reachable, at depth 65 one is, at depth 478 both are.

So the gate was not gating history; it was gating a 20-commit window while
describing itself as unbounded. This is the same class of silent omission the
guard was written to prevent, and it was produced **by the guard itself**. For
a security control the standard is therefore one-directional: *never report
coverage you do not have.*

The CI half of the fix is already committed (`.gitlab-ci.yml` carries
`GIT_DEPTH: "0"`, 164883cb). This spec covers the half that was missing: the
guard itself must be able to tell a truncated repository from a complete one,
so that any future shallow clone anywhere is loud instead of green.

## What ships

One new section in `bin/scan-credentials.php` (`1a. TRUNCATION`) plus the
reporting that follows from it, and one new suite,
`tests/Credentials/TruncatedObjectSetTest.php`. No new option, no new
dependency, no change to any public bind key or wire key.

### Three states, and only three

| State | Evidence | History claim | Exit |
| --- | --- | --- | --- |
| `complete` | `git rev-parse --is-shallow-repository` = `false`, **or** a working git and no `.git/shallow` marker | the unbounded claim is TRUE, stated with the commit count that makes it checkable | 0 |
| `shallow` | `--is-shallow-repository` = `true`, **or** `.git/shallow` exists and is non-empty | `TRUNCATED`, with commits scanned vs commits present, `true total UNKNOWN`, and the boundary sha | 3 |
| `unknown` | git cannot be asked **and** no marker can be located (no git at all; a pre-2.5 git in a linked worktree; a `.git/shallow` that exists but names nothing) | `UNKNOWN`, explicitly a lower bound | 3 |

The fourth state — *assume complete, it probably is* — is the incident, and is
deliberately not implemented. Detection is not switchable by a flag: a gate that
can be told to stop asking is not a gate.

Two details that are easy to get wrong and are asserted anyway:

- **The marker is resolved the way git resolves it.** In a linked worktree
  `.git` is a *file*, so `<root>/.git/shallow` is the wrong path; the guard asks
  `git rev-parse --git-path shallow` first and only falls back to the literal
  path. If neither can be located, the state is `unknown`, not `complete`.
- **An old git is not a licence to claim.** A pre-2.15 git has no
  `--is-shallow-repository`. The guard then falls back to the marker on disk,
  and a functional git that reports no cut points has no cut points — so a full
  clone on an old git still passes, and a `--depth 20` clone on an old git
  still fails. Both directions are covered by tests that shim git.

### Exit-code contract

`3 = scan incomplete` already exists in the guard's header and in AGENTS.md; a
truncated history is a scan that did not finish, so it uses that code and no
new one. Two rules make the contract unambiguous for a caller:

1. **`clean` and `PASS` are never printed by an incomplete run.** They are
   claims about the whole surface. Receipted (baselined) exposures are still
   printed on every run — that ratchet does not switch off — but on an
   incomplete run the line reads `N receipted exposure(s) still reachable …
   (this run is INCOMPLETE and is NOT a pass)`.
2. **A finding still exits 1, even on an incomplete run.** Previously
   incompleteness exited 3 *before* the findings were printed. That ordering
   would have turned a shallow clone with a live credential into "exit 3" with
   no finding shown — trading one silent omission for another. The order is now
   `FAIL (1) > INCOMPLETE (3) > clean (0)`, and `$incomplete` accumulates
   reasons (a byte cap *and* a truncated object set are both true at once).

### The exact wording

Complete object set (the local clone, the CI job after 164883cb):

```
history scanned (every commit reachable from all; 482 of 482 commits present, object set COMPLETE — not shallow)
coverage: … · history depth all reachable from all
```

Truncated object set (a `--depth 20` clone):

```
credential-guard: INCOMPLETE — the object set is TRUNCATED — this is a SHALLOW clone: 20 commit(s) are
  present, the repository's true total is UNKNOWN to this clone, and ancestry is cut at 1 shallow
  boundary (oldest reachable 6f8d72555f04). A credential committed before that boundary is NOT covered.
  Fetch the full history (git fetch --unshallow, or GIT_DEPTH: "0" in CI) and re-run
  … history scanned (20 of 20 commits present under every ref (all)) — TRUNCATED: this is a SHALLOW
    clone, the true total is UNKNOWN, and ancestry is cut at 1 shallow boundary (oldest reachable
    6f8d72555f04); every commit before that boundary was never fetched, so a credential committed
    there is NOT covered
  coverage: … · history depth TRUNCATED (SHALLOW object set: 20 of 20 commits present under every
    ref (all), true total UNKNOWN, ancestry cut at 1 boundary (oldest reachable 6f8d72555f04))
  a PARTIAL scan is not a pass: it cannot rule out a credential outside what it reached, so this run
    cannot exit 0
```

`20 of 20` and the boundary sha are checkable against
`git rev-list --all --count` and `cat .git/shallow`; `true total UNKNOWN` is
honest, because a truncated clone genuinely cannot know how much history it is
missing — inventing a total would be the defect again. `every commit reachable`
and `history depth all reachable` are **absent** from every truncated run, and
that absence is asserted.

## Known limits (stated, not hidden)

- **`--history-refs=HEAD` inside a shallow clone.** The truncation is reported
  for the refs actually scanned; the count is the count for those refs.
- **A `--history=N` window inside a shallow clone** reports both bounds: the
  chosen one and the tighter shallow boundary. Only the chosen one would be a
  second false claim on top of the first.
- **`--history=0` in a shallow clone exits 0.** Nothing was reached, so nothing
  is claimed, and there is nothing incomplete about a scan that never claimed to
  look. The depth line says `none (history NOT SCANNED …)`.
- **Partial (`--filter=blob:none`) clones are not detected.** They are a
  different truncation (missing blobs, lazily fetched) and are not implemented
  here; a blob filter that cannot reach the network would silently scan an
  empty object set. Left as a named follow-up rather than shipped untested.
- **A `PASS` on a truncated run can still be a false green in one specific
  shape:** a caller that greps for the substring `PASS with` and ignores the
  exit code. The wording on incomplete runs does not contain `PASS with`, and
  the exit code is 3, so both the string and the code say "not a pass".

## Proof

- Full local clone → `exit 0`, `object set COMPLETE — not shallow`, `482 of 482`.
- Real `--depth 20` clone of `gitlab.pubg-sell.ir/MeRezaRezaei/teleframe.git`
  into a temp dir → `exit 3`, TRUNCATED, 20 of 20, boundary `6f8d72555f04`.
- The **same** clone after `git fetch --unshallow` → `exit 0`, COMPLETE, 478 of
  478, and both receipted exposures reappear (they are absent from the depth-20
  run). Detection is not over-triggering: the same binary, same file, opposite
  verdict.
- Falsified (detection removed — the pre-fix binary at HEAD) on the same
  depth-20 clone → `credential-guard: clean …`, `every commit reachable from
  all`, `history depth all reachable from all`, `exit 0`. The defect, verbatim.
- `tests/Credentials/` green, 52 tests. `RepositoryGuardTest`'s two-receipt
  ratchet is unmodified: it passes on its merits now that CI fetches full
  history.
- `phpstan analyse --level=5 bin/scan-credentials.php` → `[OK] No errors`
  (`bin/` is outside phpstan's configured `paths`, so it is analysed
  explicitly; one pre-existing `is_string()` redundancy in the baseline block
  was removed to get there).
