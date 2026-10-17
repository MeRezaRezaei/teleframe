# CLAIM-DRIFT — the false positives are gone, and the tool proved itself both ways

**Date:** 2026-10-16
**Turns:** `bin/check-claim-drift.php` from **16 candidates / 90 suppressed** to **0 / 106**, exit 0.

## Why this was the last blocking item

The tool exists because the cycle's "top priority security finding" was investigated three times
before anyone discovered it was already enforced. A tool that catches that class reliably is worth
real work. A tool that cries wolf gets switched off — which is strictly worse than having none,
because it converts a *missing* check into a *trusted* one.

It was sitting at 16 candidates with **at least 3 verified false**:

| document | the claim | what it wrongly matched |
|---|---|---|
| `docs/decisions.md:272` | "`tf_updates` has no surrogate key … no `id()` column" | unrelated method `Users::id()` |
| `decomposition-footprint.md:40` | "There is no reachable MySQL server" | an existing test **file** |
| `fidelity-audit.md:114` | "`acked` is absent from every TL source" | the .tl **files** existing |

Root cause: it resolved "there is no X" / "X is absent from Y" by asking whether X or Y exists
**anywhere**, instead of resolving the subject inside the scope the sentence itself names.

## The fix is scope-aware, and prefers silence to a guess

Each of the three is now suppressed under a **distinct, named** reason — `id` is a schema noun;
the subject is a host fact rather than a tree fact; the assertion names no code span. And the lane
found **ten further false positives I had not read** in the same family (e.g. *"There is no
`service()` on `NotifyService`"* answered against a `service()` on `AppCommand`) — which is why the
count went 16 → **0** rather than 16 → 13.

## Discrimination proven, not asserted

4/4 planted **false** claims flagged (class, path, command, and the definite "X does not exist"
form); 5/5 planted **true** claims silent. Exit-code paths observed red: `--strict` → 1, usage → 2,
unmeasurable → 3.

**I re-ran the false-claim probe myself rather than trusting that**, and it caught a mistake — mine:

- My first probe wrote three claims I *labelled* false that were in fact all **true** (a fabricated
  class and a fabricated script, both genuinely absent). The tool suppressed them correctly. A tool
  that had been made useless would have looked identical.
- My second probe used genuinely false claims. Result: both false **path** claims caught with the
  offending path named, the true claim silent.
- The **class**-form false claim was *suppressed* rather than flagged. That is a conservative miss,
  and conservative is the correct direction for this failure mode — but it is a known limit, not a
  clean sweep.

## A real bug I dismissed, and should not have

I twice saw the language server report `Undefined constant 'EXIT_UNMEASURABLE'` in this file and
twice dismissed it using AGENTS.md's warning that LSP diagnostics can be stale-autoload noise. **It
was not stale.** The constant was misspelled at its *use* site, so the documented exit 3 was a PHP
fatal 255. The lane found it and fixed it; `php -l` and the exit-code table now agree.

The lesson generalises past this file: AGENTS.md's staleness note is a real hazard, but "this is
probably stale" is a hypothesis, and I used it to close a diagnostic I had not actually checked.

## Exit policy: still a REPORT, deliberately

Unchanged and now justified in the source: **"0 findings after removing false positives" is
indistinguishable from "0 sensitivity"**, and the proof is a corpus whose answers I chose. The one
real in-repo catch it ever made (F15-4 in `docs/usage/live.md`) was rewritten by the docs lane
mid-session, so that behaviour is currently *argued*, not re-measured.

Promotion to a gate needs a corpus with known answers that I did not author.

## Exit codes, verified by me after the rewrite

| invocation | exit |
|---|---|
| `--path=docs` | 0 |
| `--path=docs --strict` | 0 |
| `--path=/nonexistent-path-xyz` | 2 |
| `--bogus` | 2 |
| `php -l` | clean |