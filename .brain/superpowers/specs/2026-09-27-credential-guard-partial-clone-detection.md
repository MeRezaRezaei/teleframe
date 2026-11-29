# Partial-clone detection in the credential guard — spec (2026-09-27)

Follows `2026-09-27-credential-guard-truncated-repository-detection.md` (164883cb
fixed the CI environment, d8afe6cd fixed the tool for SHALLOW clones). That
spec named this as a known limit:

> **Partial (`--filter=blob:none`) clones are not detected.** They are a
> different truncation (missing blobs, lazily fetched) and are not implemented
> here.

This closes it.

## The facts, established before anything was written

**A partial clone is constructible in this environment.** The previous agent
could not build one under the suite's `GIT_CONFIG_GLOBAL=/dev/null` isolation
and named it as a follow-up. The missing ingredient is one config key on the
**source** repository:

```
git -C <source> config uploadpack.allowFilter true     # git 2.19+, 2018
git clone --filter=blob:none --no-checkout file://<source> <dest>
```

Without it git prints `warning: filtering not recognized by server, ignoring`
and hands back a **complete** clone that still carries a promisor config — a
control that looks like a test subject and measures zero. Every fixture here
goes through a helper that throws on exactly that, so the failure cannot be
mistaken for a passing test.

A real partial clone on git 2.53 sets `remote.origin.promisor=true` and
`remote.origin.partialclonefilter=blob:none`; it does **not** set
`extensions.partialClone` (git 2.53 dropped it in favour of the per-remote
keys). Both spellings are read.

**A partial clone is not shallow, and says so.**
`git rev-parse --is-shallow-repository` answers `false`. The d8afe6cd check
passes it.

**`--sparse` and `--no-checkout` are NOT truncations of the object set.** Both
were checked and both measure `0` absent objects: `--sparse` limits the working
tree, `--no-checkout` leaves it empty, and in both cases every object is
present. Treating them as truncations would be a pure false positive, so they
are not.

## Why it is a WORSE case than shallow, not a milder one

| | shallow | partial |
| --- | --- | --- |
| `--is-shallow-repository` | `true` | **`false`** |
| `rev-list --objects` on an absent object | **exit 128**, loud | **exit 0**, silently omitted |
| reading an absent object | error | *fetches it* (remote up) or reports nothing (remote down) |

The shallow case fails in a way that is available to be noticed. The partial
case does not fail at all. And on a promisor clone, `git cat-file` **silently
repairs the object set** as a side effect of reading it — measured directly:

```
BEFORE any read: missing=7  total=11
$ git cat-file --batch-check < shas          # one command, remote reachable
AFTER that read: missing=0  total=11
```

So whether the guard "sees" a blob depends on whether the network happened to
be up during the scan. A gate whose coverage depends on connectivity is not a
gate.

## The incident, reproduced on a real repository

One source repository, a credential committed once and redacted afterwards
(so only a history scan finds it), three object sets, the **unmodified** guard
at `d8afe6cd`:

| object set | exit | output |
| --- | --- | --- |
| full clone | **1** | `FAIL … history@leak.txt:1: contiguous run, 400 chars` |
| partial, promisor remote reachable | **1** | `FAIL … history@leak.txt` (git fetched the blob) |
| **partial, promisor remote unreachable** | **0** | `credential-guard: clean`, `object set COMPLETE — not shallow`, `history depth all reachable from all` |

The third row is the defect: **a missing object reported as an absence of a
finding**, over a repository holding a live credential, with a green exit code
and a coverage claim the guard manufactured itself.

## What ships

Section `1a-ii` in `bin/scan-credentials.php`, plus the reporting that follows
from it, plus `tests/Credentials/PartialCloneObjectSetTest.php` (17 tests).
No new option, no new dependency, no new exit code, and `.gitlab-ci.yml` is
untouched.

### Measured, not inferred

The object set is **measured**, never inferred from config. The one command
that answers the question without changing the answer is:

```
GIT_NO_LAZY_FETCH=1 git rev-list --all --objects --missing=print
```

`--missing=print` (git 2.19) lists every reachable object and prefixes the
absent ones with `?`; `GIT_NO_LAZY_FETCH=1` stops git repairing the object set
while it is being measured. The count of `?` lines is a real, checkable
number:

```
$ GIT_NO_LAZY_FETCH=1 git rev-list --all --objects --missing=print | grep -c '^?'
7
```

On this repository the same command reports `0` across all 27,168 objects, and
costs ~0.07 s against a ~7 s scan.

### The three states, on the same machine

The state machine d8afe6cd built is **reused, not duplicated**. The partial
axis joins the shallow one as a second reason for the same verdict, and
`$markIncomplete` already accumulates reasons, so a clone that is both says
both:

| measurement | verdict | exit | words |
| --- | --- | --- | --- |
| `absent == 0` | as the shallow axis decided | 0 / 3 | `object set COMPLETE — not shallow, no object absent` |
| `absent > 0` | TRUNCATED | **3** | `object set PARTIAL — not shallow`, `history depth TRUNCATED (PARTIAL object set: N of M reachable object(s) ABSENT and NOT read (promisor remote origin, filter blob:none))` |
| could not measure (`absent === null`) | UNKNOWN | **3** | routed to the existing UNKNOWN branch, never to COMPLETE |

`absent === null` happens when the git is too old for `--missing=print` and
rejects the flag. An empty stdout there is indistinguishable from an empty
repository, so it is distinguished by also asking `rev-list --count` and only
treating it as unmeasurable when the repository *has* commits. **An unmeasured
object set is never reported as complete** — that would be the original defect
wearing a new hat.

### A promisor config alone is disclosed, not fatal

A partial clone whose blobs have all been fetched has `absent == 0` and
nothing is missing from it right now. It is **allowed to pass**, because the
verdict keys on the measurement and a gate that cried wolf on a
fully-materialised `--filter` clone would be switched off by anyone using it for
speed. It is still **disclosed** — `promisor/partial clone (remote origin) but
all N reachable object(s) are present` — because that completeness is a
property of the current network, not of the clone, and the next `git gc` or a
network failure takes it away.

The config is still read (`extensions.partialClone`, `remote.*.promisor`,
`remote.*.partialclonefilter`) for two reasons: the operator needs to know
*why* in order to fix it, and it is the fallback evidence when the measurement
cannot run.

### Both truncations, never one

`git clone --depth 20 --filter=blob:none` is an ordinary thing to write in CI.
Reporting only the shallow boundary would name the truncation the operator can
see and hide the one they cannot, so the depth line carries both:

```
history depth TRUNCATED (SHALLOW object set: 1 of 1 commits present under every
ref (all), true total UNKNOWN, ancestry cut at 1 boundary (oldest reachable
026fe78afb62)); TRUNCATED (PARTIAL object set: 6 of 8 reachable object(s)
ABSENT and NOT read (promisor remote origin, filter blob:none))
```

### Exit-code behaviour, unchanged where it matters

`FAIL (1) > INCOMPLETE (3) > clean (0)` is untouched. A finding inside a
partial scan is still a finding — asserted with a partial clone whose working
tree holds a live credential beside an unreadable history, which exits 1 while
still disclosing the truncation. An incomplete run still never prints `clean`
or `PASS with`.

## Proof

Real repositories, the actual remote's shape, before and after:

- **Full clone of this repository** → `exit 0`, `object set COMPLETE — not
  shallow, no object absent`, `489 of 489 commits present`, both receipted
  exposures printed, `0` lines mentioning partial/truncated. Not over-triggered.
- **Partial clone, promisor remote unreachable** → `exit 3`, `7 of 11 reachable
  object(s) are ABSENT`, no `clean`, no `PASS with`, no
  `history depth all reachable`, no `object set COMPLETE`.
- **Partial clone, promisor remote reachable** → `exit 3` on the same clone
  family. The verdict is the state the scan *started* from; the scan's own
  lazy fetching does not launder it into a pass.
- **`tree:0`** (trees absent too, so `rev-list` cannot even enumerate the blobs
  beneath them) → `exit 3`, `filter tree:0` named.
- **Shallow AND partial** → `exit 3`, both reasons on the INCOMPLETE line.
- **Partial clone with every object fetched** → `exit 0`, not over-triggered.
- **Falsified**: the detection neutered (`if (false)` in place of the
  measurement branch, nothing else changed) on the same clone → `exit 0`,
  `credential-guard: clean`, `object set COMPLETE` — the incident, verbatim.
- `tests/Credentials/` green, **69 tests / 253 assertions** (52 before). The
  two-receipt ratchet in `RepositoryGuardTest` is **unmodified** and still
  passes on its merits; so does every shallow-clone assertion in
  `TruncatedObjectSetTest`.
- `php -l` clean; `phpstan analyse --level=5 bin/scan-credentials.php` →
  `[OK] No errors` (phpstan found two dead checks in the first draft — a
  redundant `?? 0` and a `=== null` that the branch above had already excluded
  — both removed rather than suppressed).

## Known limits, stated not hidden

- **A promisor clone whose objects are all present exits 0.** Deliberate; see
  above. It is disclosed on every run.
- **The count is a lower bound on the damage, not an exact total.** A `tree:0`
  clone cannot even enumerate the blobs beneath its absent trees, so `N of M`
  understates how much is really missing. The wording says "reachable", which
  is true, rather than "of everything", which would not be.
- **`--history=0` in a partial clone exits 0.** Nothing is reached, so nothing
  is claimed — the same reasoning the shallow path already uses.
- **A reachable promisor remote can still make the scan slow.** The guard's
  history pass fetches blobs on demand when it can. That is a cost, not a
  correctness problem: the verdict is already TRUNCATED, and the exit code is
  3 either way.
- **A corrupt pack on an ordinary clone is still only caught if it makes
  `rev-list` fail.** `--missing=print` reports absent objects, so most such
  damage is now caught, but silent corruption that leaves the object readable
  is out of scope for any amount of object counting.
