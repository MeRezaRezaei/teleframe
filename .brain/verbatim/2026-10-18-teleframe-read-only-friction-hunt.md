You are a READ-ONLY friction-hunt lane for a verbatim-goal cycle in the git repository at /home/codeh/Documents/projects/teleframe (a PHP/Laravel + raw-MTProto Telegram package). Read /home/codeh/Documents/projects/teleframe/AGENTS.md first — it is the repo's operating contract.

# YOUR JOB IS NOT TO READ THE VERBATIM
Two sibling lanes are doing that. Yours is the OTHER half of "make sure about goals": **the thing the verbatims talk ABOUT.** Memory is not the project. A document claiming a number, a contract that no code enforces, a gate that cannot fire, a workflow quietly rotting — those are the goals. Find them by MEASURING the tree, not by recalling what a previous session said.

# THE TREE, RIGHT NOW
- `HEAD` is clean and everything is committed and pushed. `git log --oneline -25`.
- `.brain/verbatim-goals.md` — the goals index. `[x]` done, `[ ]` open. Goals 46.81, 46.82, 46.83 were closed on 2026-10-18. Read the tail so you do not re-report them.
- `.brain/AGENTS.md`-style claims live in the repo-root `AGENTS.md`. **It is a contract full of concrete, checkable assertions** (a list of 23 console commands with line numbers, which workflows invoke which gate, zero-regex allow-list boundaries, the generated-artifact list, the credential guard's exit codes). Every one of those is a fact that can be checked. CHECK THEM. A documented claim that is false is worse than a missing one, because every later reader inherits it.
- `docs/` is the user-facing documentation. `docs/decisions.md` records decisions D-001…D-0xx. A decision record whose code no longer implements the decision is a contradiction waiting to be inherited.

# WHAT TO MEASURE — candidates in this family
1. **Claims that are false.** Pick the AGENTS.md assertions and the decisions records and actually run the check. Report every mismatch with `file:line` on both sides.
2. **Gates that cannot fire.** A gate whose command is wrong, whose script path does not exist, whose exit code means "could not check" rather than pass/fail, or whose threshold is set from a measurement nobody can reproduce. The repo has an inventory tool for exactly this: `timeout -k 5 180 php bin/friction-gate.php --list` (exit 0 when every gate the repo names is claimed by exactly one catalogue entry). Also look at `.github/workflows/*.yml` and `.gitlab-ci.yml` for jobs whose referenced script is not in the public mirror (the mirror strips to an allowlist, `bin/public-manifest.txt` — a published workflow referencing a private script is a gate that dies on the first run).
3. **Numbers that describe a tree that was never committed.** `ci/shard-timings-raw.tsv`, `ci/shard-budgets.json`, `.brain/evidence/*` — these are statements about a commit. Check whether the commit they name is the one they describe, and whether the measurement is reproducible.
4. **Dead or unreachable code paths**, duplicated logic that has drifted apart, and a critical path with no test.
5. **A TODO or a comment that outgrew its issue.** `grep -rn "TODO\|FIXME\|XXX" src/ bin/ tests/ | head -50` is a start, not an answer.

Rank by **blast radius × likelihood × cheapness** and put the WORST first. Blast radius means: how many things break or lie if this is not fixed. Likelihood means: is it happening now. Cheapness means: how much work. A red gate that gates everything beats a stale comment.

Already closed on 2026-10-18 — do NOT re-report: the publish-mirror baseline window (which silently darkened every CI gate for three days), the shard partition's 14 dropped tests, the friction gate's 4 uncovered scripts, the verbatim archive's two lost operator goal texts, the extractor's unnamed DB failure, the archive purity gate.

`verify-php` and `regen-gates` are RUNNING on GitHub right now. Run `gh run list --repo MeRezaRezaei/teleframe --limit 30` and report the ACTUAL state; do not guess at it, and do not report "CI is red" as a finding.

# RULES
- READ ONLY. Do not modify, create, commit or delete any file. Do not run the full test suite (`composer verify` or bare `vendor/bin/phpunit` are FORBIDDEN and stall 15+ minutes). Targeted runs only: `timeout -k 5 180 vendor/bin/phpunit tests/Config` and similar are fine. Every command must carry `timeout -k 5 <seconds>`.
- You CANNOT push to GitHub; `git fetch public main` (read-only) is fine.
- A finding must be a MEASUREMENT with pasted output, not an inference. "This looks wrong" is not a finding; "here is the command, here is what it printed, here is why that is wrong" is.

If you find nothing, say exactly: **"no other goal"** — and say what you checked and ruled out. That is a real answer, not a failure.

# RETURN
A ranked list. Each candidate: what it is, the pasted command output that proves it, the blast radius, and one concrete first step. Then your explicit verdict: a goal, or "no other goal".

I'll start by reading the operating contract and getting oriented.

Now let me measure. Starting with the CI state, friction gate, and the concrete AGENTS.md claims.

CI state: `verify-php` and `regen-gates` in_progress on run `39132409522`/`39132409509`; the earlier `failure` (39131149213) and `cancelled` pair are superseded. Friction gate `--list` exits 0. Now the concrete AGENTS.md assertions:

23 classes, 30 skill files, LAYER 227, layer 229 — all match. But `@generated` markers: 0 hits in `src/Schema/Generated/`. Checking that claim:

`src/Laravel/Migrations/` has **zero** generated markers while AGENTS.md:230 lists it under "Generated artifacts — never hand-edit". Measuring whether any gate actually covers it:

`src/Laravel/Migrations/` is described by `regen-gates.yml` as **hand-authored**. Now the high-blast-radius one — published workflows referencing scripts outside the mirror allowlist:

My grep may be too naive — let me read the actual manifest format.

`bin/**` is the glob — my exact-line match was a false positive. Let me verify with the real gate instead, and check the ungated claims (phpstan zero-regex enforcement, route line numbers):

phpstan allow-list matches AGENTS.md:269-272. But `DashboardRoutes.php:71-77` shows dashboard/apps/accounts routes, not presence/switch. Locating the real lines:

Zero `preg_` calls in `src/Teleframe`/`src/Core` — hard rule holds. But `DashboardRoutes.php:71-77` is wrong (actual 87/88/93), and `POST accounts/{id}/presence` doesn't exist — it's `/presence/touch`. Now the committed-number claims:

Budgets are honestly annotated. The question is whether the gate that consumes them can actually fire:

**`bin/check-test-wallclock-budget.php` exits 1 — 10 FAILs on the committed tree.** Checking whether it runs in CI, and the `Support` rationale:

**Confirmed.** The wallclock gate is red *and* runs nowhere. Verifying it's not invoked transitively (e.g. via `friction-gate.php`):

`--list` "executes no checks" — it's a wiring check, never a run. Verifying the escape hatch it advertises:

`composer friction` and `composer test-budget` exist — but no CI job. Let me pin down *which commit* turned it red:

Causal chain confirmed. Let me widen: which catalogue gates are wired, and check the TODO surface.

TODOs are all Telegram API error names — benign. Now the systemic version of the finding — which catalogue gates does CI actually *execute*?

Precise result: **4 of 10 FAST-tier gates are named by no workflow.** Confirming what `uncovered: 0` actually compares, so I don't overstate:

This is the crux — `verify-php.yml:515` says CI uses `--list` which "executes no checks", and *"Run `composer friction` locally for the checks themselves."* Measuring the state of the unwired gates:

`composer verify` = guard|test|stan|smoke — it does **not** include test-budget, invariants, or claims. Let me verify the remaining AGENTS.md claims (the 23 command names, and the D-039…D-044 bus row-key contract):

All 23 command names exist. Final check — the D-039…D-044 bus row-key contract:

## ACTUAL CI STATE (measured, not guessed)

```
in_progress   verify-php    main  39132409522  4m31s   2026-10-18T13:38:09Z
in_progress   regen-gates   main  39132409509  4m31s   2026-10-18T13:38:09Z
success  security / host-install / db-tracks / fidelity-audit
failure verify-php  39131149213  3m57s   <-- SUPERSEDED by the in-progress run above
cancelled   verify-php  39132000129 <-- superseded
```
`HEAD=5810d653`, `git status --porcelain` empty.

---

## FINDING 1 — A RED GATE THAT GATES NOTHING (worst)

`bin/check-test-wallclock-budget.php` **exits 1 on the clean committed tree**, and no workflow, no `composer verify`, and no invoked composer script runs it.

```
$ timeout -k 5 180 php bin/check-test-wallclock-budget.php areas on disk: 37   budgets declared: 37   measured: 26   unmeasured: 0
  FAIL  budget for "Bus" needs "kind" to be one of measured / assumed / operator-gated / no-suite (got 'floor')
  FAIL  budget for "Console" ... (got 'floor')
  FAIL  budget for "Handler" ... (got 'floor')
  FAIL  budget for "Ingest" ... (got 'floor')
  FAIL  budget for "Laravel" ... (got 'floor')
  FAIL  budget for "Mirror" ... (got 'floor')
  FAIL  budget for "New" ... (got 'floor')
  FAIL  budget for "Pg" ... (got 'floor')
  FAIL  budget for "Schema" ... (got 'floor')
  FAIL  budget for "Support" declares kind=no-suite but tests/Support CONTAINS TESTS
RESULT: FAIL — the suite's wall-clock cost is not under a declared, measured budget.
EXIT=1

$ timeout -k 5 180 composer test-budget
Script @php bin/check-test-wallclock-budget.php handling the test-budget event returned with error code 1
EXIT=1
```

Why nobody saw it:
```
$ for f in check-test-wallclock-budget.php ...; do grep -rlF "$f" .github/workflows/ .gitlab-ci.yml; done
NOT-IN-CI   check-test-wallclock-budget.php
NOT-IN-CI   check-identity-invariants.php
NOT-IN-CI   check-claim-drift.php
NOT-IN-CI   reap-orphan-tests.php

$ php -r '...composer scripts...'
verify = @guard | @test | @stan | @smoke      # test-budget is NOT in verify
```

And the tool that *should* catch it deliberately does not run it — `verify-php.yml:515-516`: *"`--list` executes no checks… Run `composer friction` locally for the checks themselves."* Meanwhile the catalogue entry's own `why:` reads *"a budget nobody checks is how that came back."*

**Blast radius:** maximum in this family. A gate whose stated purpose is to stop the suite re-blowing up is itself unchecked; CI is structurally incapable of going red on it. **First step:** wire `composer test-budget` into `verify-php.yml` as its own step (it is 0.1s — pure JSON validation, no suite run).

## FINDING 2 — the coverage check that certifies gates nobody runs

```
$ php bin/friction-gate.php --list
  gates named : 30 distinct identities
  claims       : 22 catalogue entries
  uncovered    : 0  orphaned     0     EXIT=0
```
`composer.json` is one of the 32 "command surfaces" it reads, so a gate named only by a *composer script nobody invokes* counts as wired. `frictionOrphanedClaims` (friction-gate.php:933-935) is documented as the inverse check and reports 0 — because composer.json names them. So 4 of 10 FAST-tier gates can be simultaneously "covered" and never executed, and `--list` prints green. **First step:** make discovery weight a workflow invocation as wired and a bare composer script as *declared-but-dead*, and report the second class.

## FINDING 3 — a committed falsehood that is also a FAIL

```
ci/shard-budgets.json:256
  "source": "tests/Support holds shared test doubles and helpers, zero test classes — a wall-clock budget is meaningless"

$ ls tests/Support/ ; tests/Support/FakeUserScopeDifferentialTest.php:64
final class FakeUserScopeDifferentialTest extends TestCase
```
The committed rationale is false, and `ae2fb8a5` ("the FakeUserScope double dropped `_offline` and `dc_id`") is what made it false — a test landed in a directory the budget declared empty. This is precisely the class of number AGENTS.md:255-258 forbids. **First step:** drop the `no-suite` rationale and measure it.

## FINDING 4 — the commit that armed Finding 1

```
$ git show e6682744 -- ci/shard-budgets.json | grep -E "^[+-].*kind"
-      "kind": "measured", ×9
+      "kind": "floor",        ×9
```
`e6682744` ("ci: stop nine corrupted runs from being published as measurements") correctly refused to call corrupted runs measurements — and simultaneously wrote a value the gate's schema rejects, turning 9 gates red with no collector. The honesty fix and the gate break landed in the same commit, and only a running gate could have seen it. **First step:** teach the gate `floor`/`unmeasured` as a legal kind that *reports* rather than a kind that *fails*, or reclassify to `assumed`.

## FINDING 5 — false route references in the contract (low blast, high inheritance)

```
AGENTS.md:210  ... routes in `DashboardRoutes.php:71-77`
$ sed -n '71,77p' src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php
 $router->get('/', [DashboardController::class, 'index'])...
  $router->get('apps', ...)  ... 'teleteframe.apps' block ...
$ grep -n 'presence\|switch' src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php
87: $router->get('accounts/{id}/presence', ...)
88: $router->post('accounts/{id}/presence/touch', ...)
93: $router->post('accounts/{id}/switch', ...)
```
Lines 71-77 are the dashboard/apps/accounts block. Also AGENTS.md documents `POST accounts/{id}/presence`, which **does not exist** — the POST is `/presence/touch`. Anyone implementing against that line codes a route that 404s.

## FINDING 6 — `@generated` marker claim overstates (minor)

AGENTS.md:220 "*Every path below carries an `@generated` marker*" — `src/Laravel/Migrations/` has **0**:
```
$ grep -rlniE "@generated|do not edit" src/Laravel/Migrations/ | wc -l
0
```
and `regen-gates.yml:580` says the opposite: *"the curated dial is hand-authored, so `--ship` is a no-op by design."* The listing is defensible; the blanket marker sentence is not.

---

## RULED OUT (measured, clean — not reported as findings)

- `friction-gate.php --list` exit 0, `uncovered: 0 orphaned: 0`
- 23 console classes **and** all 23 `teleframe:*` names resolve in `src/`
- 30 files in `src/Schema/skills/telegram-methods/` (matches "30 files"); `EncryptedConnection::LAYER = 227`; `composer extra.telegram-layer = 229`; 227-vs-229 gap intact
- phpstan allow-list is exactly `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`; **0** `preg_*` calls in `src/Teleframe/` + `src/Core/` — the zero-regex hard rule holds in code
- 17 TODO/FIXME/XXX hits, all Telegram API error names (`TODO_ITEMS_EMPTY`) or test constants — none actionable
- 3 public bind keys + `tg:stream:updates` / `tg:bus:routes` / `tg:stream:dead-letter` all present and unmoved
- `verify-shard-partition` PASS (8 shards, 4656 tests, none dropped/doubled); `check-identity-invariants` PASS 5/5; `reap-orphan-tests` exit 0; `check-claim-drift --path=docs` exit 0
- My first manifest grep reported12 MISSING scripts — **false positive of mine**: `bin/**` is the allowlist glob (manifest:99). No mirror/workflow gap.
- `RpcErrorCatalog.php:15` carries `@generated`; D-039…D-046 all exist; `CommittedRowSink` matches the committed-key contract of D-039/D-044

---

## VERDICT

**This is a goal.**

The highest-ranked item is Finding 1, and Findings 1–4 are one goal: *the wall-clock budget gate has been red and uncollected since `e6682744`, and the instrument meant to detect that class of failure (`friction-gate --list`) is structurally blind to a gate that no job executes.* One commit teaches the coverage check to distinguish "named by a workflow" from "named by a composer script nobody calls"; one commit wires `composer test-budget` into `verify-php.yml`; one commit reconciles `ci/shard-budgets.json` with the `Support` directory that now contains a test.

Findings 5 and 6 are cheap doc repairs on the same theme — the contract asserting things the tree has outgrown — and belong to this goal or the next, not a separate hunt.
