# PLAN LOG — CHANGELOG: G1 — make the fidelity gate capable of failing

**Plan:** `.brain/plans/2026-10-13-g1-fidelity-gate.md`
**Companion logs:** `…-summary.md` · `…-risks.md` · `…-considerations.md`

## Changed: G1's own acceptance command checks nothing

The goals index states the acceptance as
`timeout -k 5 120 php bin/audit-fidelity.php --no-write … → EXIT=0`.

`bin/audit-fidelity.php:2384-2400`:
```php
if ($options['write'] || $options['check']) {
```
`--no-write` sets `$write = false` and never sets `check`, so **the whole block is skipped**.
That command **prints a report and compares nothing** against the committed
`docs/schema/fidelity-audit.md`. Only `--check` compares, at `:2389-2394`.

An agent that ran the acceptance line literally would have satisfied it against a report the
tool never looked at.

## Changed: the missing guards, and the one that exists

| population | non-vacuity guard | line |
|---|---|---|
| primary keys | ✅ exists, `exit(EXIT_USAGE)` | `:1046-1053` |
| **foreign keys** | ❌ **none** — counted at `:2084`, never asserted | — |
| `C1['pairs']`, `C2['pairs']`, `C5['edges']`, `C6['edges']` | ❌ **none** | — |

Four checks iterate `foreach ($schema['foreignKeys'] as $fk)` — `:1158`, `:1225`, `:1784`,
`:1858`. Empty set ⇒ all four vacuous ⇒ exit 0 ⇒ clean-looking table.

**The plan's central move is to make each of these look like `:1046-1053`.**

## Changed: `--scope` accepts anything

`:167-175` takes any string; `:1138-1140` filters with `in_array(..., true)`.
`--scope=C1,C8` where `C8` does not exist runs **nothing** and exits 0. The seven-row table at
`:2168-2175` carries no "in scope" indicator, so a silently narrower run is indistinguishable
from a full one.

## Added: D-8, a skip that defeats the tool's own coverage counter

`:1502-1510` skips a structurally-unresolvable key column **before** it can be counted in
`$unattributed`, because `$structural()` returns `true` at `:1422-1424`. This directly
contradicts the principle stated at `:1266-1271`:

> *"Columns with no derivable provenance are counted and LISTED (authority coverage), never
> silently passed: a column nobody can attribute to a wire field is a column nobody has
> checked against Telegram."*

## Added: D-9, the residual D-024 instance

`declaredDescent()` at `:1664-1675` returns `declared => true` from the **resolver's own
ancestry first**, and the TL *"can only add to it"* — it is never consulted to **contradict**.
An FK the resolver happened to parent correctly **auto-passes C5 with no cross-check.**

D-024's own rule: *"A tool that says '255 unexplained, drop these constraints' is a hypothesis
about 255 constraints, not a verdict."* An FK that passes C5 because the resolver agrees with
itself is the same shape.

## Added: D-10, the auditor drops its database

`:388-389` `DROP DATABASE IF EXISTS` + `CREATE DATABASE` on `TELEFRAME_MYSQL_DATABASE`
(default `teleframe_fidelity`). Two concurrent runs on one name destroy each other. The
verbatim carries the identical rule for the FK lanes.

## Unchanged — deliberately

- **No new fidelity check is added.** The instrument has seven. It is *vacuous*, and an eighth
  check in a suite that cannot prove it ran is more decoration.
- **D-024 is not re-decided.** That decision verified the recommendations against the engine.
  This plan fixes the gates.
- **No `src/` file is touched.** Schema divergences found while working are reported, not
  fixed here.

## Decisions this plan makes

| # | decision | rejected alternative |
|---|---|---|
| P-1 | Target vacuity, not coverage | add more checks |
| P-2 | `COPYING-GAP > 0` → a **distinct** non-zero exit (recommended option b) | fold it into `EXIT_DIVERGENCE` — loses the D-024 distinction between *copying gap* and *unexplained* |
| P-3 | Scope each population guard to its own check | one global "something was measured" guard — would fire on every `--scope=C1` run |
| P-4 | Add the CI non-vacuity assertion **inside** `fidelity-audit.yml` | a new job — the existing one already has the MySQL service |
| P-5 | Fix the tool and its test only | touch `src/` on any divergence found — out of scope for an instrument plan |

## Measurement provenance

Every figure came from a command a lane ran, read-only, against a tree verified clean
(`git status --short` → empty, HEAD `7578e0b8`). Confirmed independently by the risk lane:
`grep -cE "mysql|pdo_mysql|services:" .github/workflows/verify-php.yml` → `0`;
`grep -c audit-fidelity composer.json` → `0` (the audit is **not** in `composer verify`);
`.gitlab-ci.yml` has exactly one job, `publish-public`, and runs no tests.