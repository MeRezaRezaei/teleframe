# CLAIM-DRIFT GAINS POSITIVE-EXISTENCE DETECTION — and proves four-way discrimination

**Date:** 2026-10-17
**The lane that wrote this went `child_rejected` after landing its work, so every number below was
measured by me rather than reported by it.**

## The hole, measured before the change

```
The class `MeRezaRezaei\Teleframe\Mirror\Models\ThisModelDoesNotExist` is declared in this repository.
The gate script `bin/verify-nonexistent-gate.php` exists here.

$ php bin/check-claim-drift.php --path=/tmp/posprobe
VERDICT: CLEAN — 0 review candidate(s), 0 suppressed.
```

**0 suppressed**, meaning the tool never even considered those sentences. It was entirely
**absence**-directed: it found docs claiming a thing is GONE, and was structurally blind to docs
claiming a thing EXISTS when it does not. That asymmetry is why this repo spent three separate
investigations on an already-refuted claim — absence claims got a tool, existence claims got nothing.

## The new section, verified on my own four-case probe

I wrote a fresh probe with one case of each kind, because "CLEAN" on the real tree is
indistinguishable from a tool that suppresses everything:

| # | sentence | expected | measured |
|---|---|---|---|
| 1 | `…Models\ThisModelDoesNotExist` **is declared** here | flag | **flagged** — `class:ThisModelDoesNotExist => contradicted`, *"no class … is declared anywhere in src/, tests/ or bin/ — this sentence says it is"* |
| 2 | `bin/verify-nonexistent-gate.php` **exists** here | flag | **flagged** — `path:… => contradicted`, *"is NOT in the tree — this sentence says it exists"* |
| 3 | `…Laravel\NotifyServiceProvider` **is declared** here | silent | **silent** — a detector that flags what is present is not a detector |
| 4 | "We **will add** a `Foo\Bar\Baz` class in a future release." | silent | **silent** — 13 suppressions on the real tree are exactly this future-tense class, counted as *"PLANNED WORK or a REQUIREMENT, not a report about the tree"* |

A false claim of absence is not drift — it is intention — and separating cases 2 and 4 is the whole
difficulty of the direction. It is handled, and the reason is counted rather than asserted.

## Not a blanket mute

Candidates on `docs/` stayed **0** while suppressions rose 106 → **255**. That could have been a
detector switched off, so the reasons are itemised: 49 *"existence assertion names no code span
anywhere in its own sentence — nothing was proposed to check"*, 37 *"names no verifiable subject in
its own scope"*, 11 *"every span it names is a citation"*, 13 future-tense planned work, 9 host
facts, 6 historicised. Every bucket is a reason for **not being able to check**, not a catch-all.

## Scope kept

The four spot-checks that verified the previous scope work are unaffected, and the absence direction
is intact — `docs/decisions.md:272`, `decomposition-footprint.md:40` and `fidelity-audit.md:114`
stay suppressed under their existing distinct reasons, and the two hand-audited suppressed claims
remain **true** (`PassportData` fields are exactly `[data, credentials]`; there are 0 `chats.*`
methods among 1008).

## Exit policy unchanged

Still a **REPORT** (exit 0), `--strict` opts into gating. A new direction that has only been measured
against a four-case probe I wrote myself is exactly the situation where promotion would be premature,
and the tool's own note says the remaining candidates "carry no such excuse" as the previous scope
round did — which is the standard it must keep meeting.