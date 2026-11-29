# PLAN LOG — RISKS: G1 — make the fidelity gate capable of failing

**Plan:** `.brain/plans/2026-10-13-g1-fidelity-gate.md`
**Companion logs:** `…-summary.md` · `…-changelog.md` · `…-considerations.md`

Risks live here rather than inside the summary because a summary that carries its own risks
is a summary that minimises them.

---

## R-1 — The agent adds guards, the gate stays vacuous

**Severity: HIGH · Likelihood: HIGH**

The plan says "assert `C1['pairs'] > 0`". An agent can satisfy that while `C1` still iterates
a set of zero rows for a reason unrelated to emptiness — e.g. the tenant-table filter at
`:1159-1161` skipping everything, or `--scope` excluding the check.

**Consequence:** a green gate that is still a no-op, with more code than before.

**Mitigation:** each population guard must be **poison-proven**, following the pattern already
in the suite at `:459-481` and `:482`. A guard not observed failing for the right reason is
decoration — D-010's *"A gate that has never been observed failing for the right reason is not
a gate."*

---

## R-2 — `COPYING-GAP > 0` fails CI immediately and the agent "fixes" the gate

**Severity: HIGH · Likelihood: MODERATE**

Today the committed report shows `COPYING-GAP=0` on this tree (`:488` in the gate). But D-1 is
in the **exit code**, not the count. Once COPYING-GAP affects the exit, a *new* divergence on
a branch that was already red-on-findings would turn a previously-green job red — and an
agent under time pressure may reach for the flag rather than the cause.

**Consequence:** the gate is weakened back to `UNEXPLAINED`-only, and the commit message says
"wired CI" — the exact shape D-013 records twice.

**Mitigation:** Task 1 Step 1 forces the policy decision and the decision record **before**
any code. Task 7 Step 3 mandates `CI running — watcher pending`, never "green".

---

## R-3 — The auditor drops its database while another run is using it

**Severity: HIGH · Likelihood: CONFIRMED in code, PROBABLE in practice**

`:388-389` `DROP DATABASE IF EXISTS` + `CREATE DATABASE`. Two `--engine=mysql` runs on the
same `TELEFRAME_MYSQL_DATABASE` destroy each other. The verbatim records the same hazard for
sibling FK lanes: *"nine sibling lanes run MySQL concurrently."*

**Consequence:** a red run that is an artefact of a collision, reported as a fidelity failure —
or worse, a green run whose counterpart destroyed the schema mid-check.

**Mitigation:** Task 6 requires a unique per-run database name, verified by running two
concurrently, not by inspection.

**Residual:** in CI the job is serialised by GitHub, so this bites locally and in parallel
lanes only. It is still Task 6, because the plan is executed by agents that run in parallel.

---

## R-4 — Fixing D-7's null-width paths turns the SQLite run red

**Severity: MEDIUM · Likelihood: HIGH**

`:1553` currently makes an unknown width pass. Fixing it means **SQLite will start reporting
width divergences it structurally cannot measure** — every integer column has a null width on
SQLite (`:287-295`).

**Consequence:** a large red count on the SQLite engine that is *not* a schema defect, and an
agent either drowns in noise or reverts the fix.

**Mitigation:** the plan separates "unknown width" from "wrong width" — the former must be a
**recorded non-comparison**, not a finding and not a pass. That distinction is the whole
repair. It also matches C1's existing `measurable: false` publication at `:1157`.

**Residual:** if the agent cannot implement the three-way state cleanly, **stop and report**
rather than reverting. D-024's history is three defects underneath one fix.

---

## R-5 — The ten defects are not the ten defects

**Severity: MEDIUM · Likelihood: CERTAIN**

Four read-only lanes found ten. D-010 applies to this plan exactly as it applies to any sweep:
**a hand-fixed instance is evidence the search was incomplete.**

**Consequence:** the gate is made non-vacuous for the ten, and the eleventh — the one that
matters — survives.

**Mitigation:** Task 5 Step 3 and the summary log's "honest limits" both say so. The plan is
explicit that finishing these ten is **not** completion of G1; it is the removal of the
conditions under which G1 was previously believed complete.

---

## R-6 — The sharded suite's copy of the gate stays a no-op

**Severity: MEDIUM · Likelihood: CERTAIN**

`verify-php.yml` contains zero `services:`, zero `pdo_mysql`, and no occurrence of `mysql`
(confirmed by grep, count `0`). `FidelityAuditIsCurrentTest.php:667-671` returns early when the
engine is unreachable.

**Consequence:** the strongest gate in the repo runs in the *only* CI job that cannot execute
it, and degrades silently.

**Mitigation:** Task 7 Step 2 — either move the assertion into `fidelity-audit.yml` where
MySQL exists, or make the early return loud. Recording it as a *limit* is also acceptable **only
if the early return then fails rather than passes.**

---

## R-7 — The fix is claimed before CI proves it

**Severity: MEDIUM · Likelihood: MODERATE**

Seven of eight tasks are provable locally on SQLite; Task 1's exit-code change is provable by
injecting a divergence into a local run.

**Consequence:** "G1 done" is claimed on the strength of a local run that cannot measure width
or signedness — the exact defect class D-024 was written about.

**Mitigation:** Task 0 Step 3 states plainly that SQLite `COPYING-GAP=0` closes nothing. Task 7
Step 3 requires the CI report. `AGENTS.md` and D-036 already forbid reporting CI green.

---

## R-8 — Scope creep into `src/`

**Severity: LOW · Likelihood: MODERATE**

Working inside the auditor surfaces real schema divergences. The pull to fix them is strong,
and the operator's copy-not-design doctrine makes a fix-in-place feel safe.

**Consequence:** an instrument plan becomes a schema plan, unreviewed, with a diff spanning
both.

**Mitigation:** the plan's "what this deliberately does not do" forbids touching `src/` and
requires reporting divergences instead. **D-024 is the precedent for why: acting on an
unverified mechanical verdict moved the mirror away from Telegram, twice.**