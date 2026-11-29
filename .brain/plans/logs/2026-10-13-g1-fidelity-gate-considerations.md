# PLAN LOG — CONSIDERATIONS: G1 — make the fidelity gate capable of failing

**Plan:** `.brain/plans/2026-10-13-g1-fidelity-gate.md`
**Companion logs:** `…-summary.md` · `…-changelog.md` · `…-risks.md`

Kept separate from the risks file because these are the **judgements a reader must be able to
disagree with**, not the failure modes.

---

## C-1 — The plan refuses its own headline task

`G1` says *"prove the fidelity invariant on MySQL."* The natural plan is: run the audit on
MySQL, wire it into CI, close any divergences.

**All three of those already exist.** `fidelity-audit.yml:417-431` runs
`php bin/audit-fidelity.php --engine=mysql --check` on a `mysql:8.4` service. It passed. The
commit log would say "G1 done" and would be *technically true and substantively false* — because
the gate's own header names COPYING-GAP as *"A DEFECT AND IT IS THE DELIVERABLE"*, and
COPYING-GAP **cannot fail the build** (`:2402`).

**The judgement:** a goal index entry that says "prove X" is not satisfied by a green check
labelled X. It is satisfied by a check that can go red. The previous cycle repeated this
pattern — the shard partition was green-adjacent while six test files ran **nowhere**, and the
console reported success while doing nothing. Three instances in one day is a pattern, not a
coincidence.

**How to disagree:** read `:2402` and `:1046-1053` side by side. If you conclude a run with
500 COPYING-GAPs *should* exit 0, then D-1 is a design choice rather than a defect and Task 1
should be dropped — but that choice needs recording in `.brain/decisions.md`, not assuming.

---

## C-2 — Recommendation: a *distinct* exit code for COPYING-GAP

The plan offers two options for D-1 and recommends (b).

**The judgement:** `COPYING-GAP` and `UNEXPLAINED` are different failure kinds, and D-024
proved that conflating them is dangerous — the tool said "255 unexplained, drop these
constraints", both buckets were wrong, and acting on either would have moved the mirror
**away** from Telegram. A single exit code erases that distinction; a distinct code preserves it
for whoever reads the CI log next.

**The cost of this choice, stated plainly:** it adds an exit code, and anything parsing exit
codes must learn it. That is a real cost, paid for a distinction only one recorded incident has
yet needed. If the executing agent judges the surface area not worth it, option (a) is
defensible — **but it must be a recorded decision, not a silent collapse.**

---

## C-3 — Population guards must be scoped per check

The plan requires `C1['pairs'] > 0`, `C2['pairs'] > 0`, `C5['edges'] > 0`, `C6['edges'] > 0`.

**The judgement:** a single global "something was measured" guard would fire on every
`--scope=C1` run, because C2/C5/C6 would be zero *by design* — the scope filtered them out.
That trains the team to pass `--scope=` everything, which is how a gate dies quietly.

So each guard is scoped to its own check. This is slightly more code and is the right call:
**a guard that fires on correct usage is a guard people disable.**

---

## C-4 — "Unknown" and "wrong" must become three states, not two

D-7's repair is the one with the most design in it. `:1553` currently folds
`$ours['width'] === null` into `widthOk = true`. Fixing that naively makes SQLite report every
integer column as a divergence.

**The judgement:** the correct repair is a **three-state** result — *matches*, *diverges*,
*not measurable* — which C1 already publishes as `measurable: false` at `:1157` and prints as
`NOT MEASURABLE ON THIS ENGINE` at `:2173`.

The two-state version is the trap. It is exactly the shape D-024 recorded at `:1314-1326`:
*"Neither raised — PHP emits a warning and carries on — so the effect was not a crash but a
SILENTLY DISABLED RULE."* And `:1340-1342`: *"a rule that has never run cannot have been
reviewed, and fixing the defect that was hiding it did not reveal a clean rule — it revealed a
second defect underneath."*

---

## C-5 — No `src/` file is touched

**The judgement:** working inside the auditor surfaces real divergences, and the pull to fix
them is strong — the operator's copy-not-design doctrine makes an in-place fix feel safe, and
some of the findings will look one-line.

They are not one-line. D-024's own precedent: the tool recommended a primary key change that
was wrong twice over, and its repair (`$structural()`) **was itself wrong** — `:1347-1391`
records it proposing `ALTER TABLE … MODIFY id BIGINT NOT NULL` on two tables, which MySQL
**rejects with 3780** and which, had it been accepted, would have truncated Telegram's opaque
transaction id.

So: report, don't fix. An instrument plan that becomes a schema plan has lost its review
boundary.

---

## C-6 — What completing this plan does and does not mean

**Closed:** the conditions under which G1 could be, and was, believed complete while measuring
nothing — the exit code, the FK non-vacuity, the scope validation, the two null-width passes,
the uncounted key column, the self-agreeing C5, the shared database.

**Not closed:** whether the shipped schema actually matches Telegram on width and signedness.
That question is currently **unanswerable from a local run** (SQLite cannot express it) and
**unproven in CI** (the audit job runs it, but nothing asserts the run was non-vacuous — which
is exactly what Task 7 adds).

**The honest statement after this plan is finished:** *"the gate can now fail, and we have run
it"* — not *"the schema is faithful."* Those are different claims, and the first is what was
actually false.

---

## C-7 — The instrument already has an unusually strong test

Worth recording, because it changes what the agent has to build. `FidelityAuditIsCurrentTest.php`
is 1015 lines and runs the tool as a subprocess, asserting **properties rather than the tool's
own tally** (`:43-47`). It already has:

- `:223` — the primary key is actually read on this engine (the `$keysRead` guard)
- `:482` — C3 and C4 `compared > 0`, **poison-proven**
- `:594` — a clean scope exits 0 **and** an injected divergence exits 1 — **both exit codes proven**
- `:278` — no UNEXPLAINED row recommends a destructive action — the D-024 regression gate
- `:636` — committed report equals a fresh run, field by field, plus digest, plus per-row markdown

**The judgement:** the pattern for everything this plan asks for is already in that file,
written down, working. The agent's job is mostly to extend a proven idiom — which is a much
smaller ask than designing a non-vacuity discipline from scratch, and worth knowing before
starting.