# PLAN LOG — SUMMARY: G1 — make the fidelity gate capable of failing

**Plan:** `.brain/plans/2026-10-13-g1-fidelity-gate.md`
**Companion logs:** `…-changelog.md` · `…-risks.md` · `…-considerations.md`

## What this plan is

`G1` in the goals index reads *"Fidelity invariant proven on MySQL, not SQLite."*

**That goal is already met and nobody noticed.** `.github/workflows/fidelity-audit.yml:417-431`
runs `php bin/audit-fidelity.php --engine=mysql --check` against a `mysql:8.4` service; the
last observed run was **success**.

The plan therefore is not "add the MySQL run". It is **"prove the run that is already green
is capable of being red."** Four read-only lanes audited `bin/audit-fidelity.php` and found
ten ways it can exit 0 without having measured anything.

## The worst one, stated plainly

`bin/audit-fidelity.php:2402`:
```php
exit($counts['UNEXPLAINED'] > 0 ? EXIT_DIVERGENCE : EXIT_CLEAN);
```
**`COPYING-GAP` is not in that expression.** The file's own header at `:64-65` calls
COPYING-GAP *"A DEFECT AND IT IS THE DELIVERABLE."*

The one thing the tool names as its deliverable is the one thing that cannot fail the build.

## How the plan was produced

Four lanes in parallel — MEASUREMENT, CI, CONTEXT, PRE-EMPTIVE-RISK. The risk lane was
dispatched specifically to answer *"what would make a plan like this fail?"*, because the
previous cycle's plans were written from briefs that had gone stale. Ten findings, every one
carrying `file:line` and a verbatim quote.

## The finding that defines the plan

There is exactly **one** non-vacuity guard in 2,402 lines — for primary keys, `:1046-1053`.
There is **none** for foreign keys, and four checks iterate `foreach ($schema['foreignKeys]
as $fk)` at `:1158`, `:1225`, `:1784`, `:1858`.

**An empty FK set makes C1, C2, C5 and C6 all vacuous, prints a clean seven-row table, and
exits 0.**

That single fact is the plan. The guard that exists is the template for the ones that do not.

## Why this matters to the operator, in his own words

`.brain/verbatim/2026-10-05-notes.md:25682`:

> *"what ever comes to the system cant be a surprise of realational data but we have all of
> them in advance"*

A gate that exits 0 because it iterated nothing **is** that surprise — it reports "all data
is accounted for" precisely when it accounted for none.

## What it costs

Eight tasks. Seven are edits to one script and its existing test class. One is a CI
assertion added to a job that already exists. **No `src/` file is touched.**

## Honest limits

- **The plan cannot be fully verified locally.** `TELEFRAME_MYSQL` is unset here and the
  auditor `DROP`s and recreates its database (`:388-389`). The SQLite run in Task 0 is for
  comparison only and — per `:287-295` — **cannot measure width or signedness at all**, which
  is exactly where D-024's two worst defects lived.
- **The ten defects are what four read-only lanes found.** They are not a proof of
  completeness. D-010 applies to this plan as much as to any sweep: a defect found by hand is
  evidence the search was incomplete.
- **The plan fixes the instrument, not the schema.** If a real divergence surfaces while
  working, it is reported, not fixed here.