# THE FRICTION GATE — one command, and the discipline it enforces

**Recorded by:** `v1-full-l0` (orchestrator), 2026-10-16
**Why this file exists:** the operator said, verbatim — *"put yourself on my shoes and you are the
fully responsible for it to work… I need weeks of work on it for spotting frictions and solving them
I can't accept one hour work."* One hour of hand-run audits does not answer that. A command does.

## The measured defect this fixes

`composer verify` ran **four** things — scan-credentials, the full phpunit suite, phpstan,
standalone-smoke. It never ran `bin/verify-shard-partition.php`, `bin/check-public-surface.php`,
`bin/audit-fidelity.php`, `bin/reap-orphan-tests.php`, or the regeneration-idempotence gate — which
AGENTS.md itself admits is *"not currently invoked by any workflow"*. CI ran the same four
(`verify-php.yml:350`). So the gates that find frictions existed but were not assembled, and finding
friction stayed manual labour.

## What shipped

- **`bin/friction-gate.php`** — discovers its checks from the CI definitions and `composer.json`
  (modelled on `bin/ci-definitions.php`, which already solves this for CI dialects), tiers them, runs
  them under a per-check timeout, and prints a table plus a **ranked** failure list. Exit 1 on any
  failure, 0 otherwise. A check that times out is reported `TIMEOUT`, never as a pass.
- **`composer friction`** (fast tier, ~12s) · **`composer friction:full`** (adds regen idempotence).

```
$ composer friction
  standalone-smoke             fast   0          0.12
  credential-guard             fast   0          8.17
  static-analysis              fast   0          0.80
  claim-drift-report           fast   0          0.48
  shard-partition              fast   0          2.07
  orphan-reaper                fast   0          0.06
  public-surface-enumerable    fast   0          0.10
  7 ran, 0 failed, 9 ci-tier check(s) in the inventory and not run here.
  wall clock: 11.7s (tier: fast)
EXIT=0
```

## Three bugs I introduced and caught myself — recorded because that is the point

**1. A gate that lies about a live gate.** The runner reported `shard-partition` as ORPHANED — "run
here, by no CI job". I verified it by hand before believing either side: the partition proof IS in CI,
one hop away — `.github/workflows/verify-php.yml:602` runs `bin/run-phpunit-shard.php`, and
`bin/run-phpunit-shard.php:91` invokes `bin/verify-shard-partition.php`. The only mention in CI text is
a **comment** at line 23. The resolver was one level deep, so it followed nothing. Fixed by following
the hop into files that exist, recording the full chain (`reached via … -> …`) so a human can audit why
something counts as covered.

**2. My fix itself was silently a no-op.** First attempt resolved the path with `basename($from)`,
which strips `bin/` and points at a file that does not exist — so it followed nothing and the false
positive stayed, looking like the fix had not worked. Second attempt crashed on `$path[] =` because I
had destructured `$path` as a string. Both were found by running the thing, not by reading it.

**3. It invented gates that do not exist.** Following every token produced junk identities — `bin/`,
`phpstan` — which nothing claims, so the run failed on its own noise. Fixed with a guard: a hop target
must be a plausible repo script AND must exist.

## Both directions proven, not asserted

A runner nobody saw fail is not evidence.

```
# a failing check IS reported, and the run goes red
  FAILURES, ranked worst first (1)
  1. TEMP-fail-probe          FAIL        temporary probe: a failing check must be reported as a failure
  8 ran, 1 failed
EXIT=1

# a genuinely uninvoked gate IS reported orphaned
  ORPHANED — run here, by no CI job or composer script (reported, not a failure):
    TEMP-orphan-probe            [fast tier]
  7 ran, 1 failed
```

Both probes were removed afterwards and the clean tree re-verified at **exit 0, 11.7s, 0 failed, 0
orphans**. The runner also caught my own new composer scripts as UNCOVERED the moment I added them —
which is the behaviour you want: a gate named by nobody is a hole, and the runner fails on it.

## The claim-drift checker is deliberately a REPORT, not a gate

`bin/check-claim-drift.php` finds documentation asserting a surface the tree has outgrown — the class
of defect that made the cycle's top-priority "security finding" get investigated three times before
anyone discovered it was already fixed.

It flags **16** claims in `docs/` and **90** suppressed, with the suppressions listed by reason
("silence is auditable"). **At least 3 of the 16 are false**, each from the same root cause — it
resolved the wrong subject:

| document | the claim | what it matched instead |
|---|---|---|
| `docs/decisions.md:272` | "`tf_updates` has **no surrogate primary key** … no `id()` column" | an unrelated method `Users::id()` |
| `decomposition-footprint.md:40` | "There is **no reachable MySQL server**" | an existing test **file** |
| `schema/fidelity-audit.md:114` | "`acked` is **absent from** every TL source" | the .tl **files** existing |

So it currently **cannot reliably tell a true claim from a false one**. Rather than ship that as a
gate — a gate red on a clean tree is a gate you switch off, converting a missing check into a trusted
one — the default exit is now **0** and findings are labelled `REVIEW CANDIDATES`. `--strict` opts into
gating and is honest only once the false-positive rate is driven down on a corpus with known answers.

```
$ php bin/check-claim-drift.php --path=docs            → EXIT=0   (report)
$ php bin/check-claim-drift.php --path=docs --strict   → EXIT=1   (gating)
$ php bin/check-claim-drift.php --bogus                → usage error
```

## What still needs a human decision

1. **Promote claim-drift to a real gate?** Only after its false-positive rate is measured down. It is
   the check that would have saved the wasted security investigation, so it is worth the work — but
   only once it is trustworthy.
2. **Wire `composer friction` into `verify-php.yml`.** It is not in CI yet; until it is, it is a command
   you must remember, which is the failure mode we are removing.
3. **`friction:full` runs regen idempotence** and is slow. Decide whether it belongs in the PR loop or
   only nightly.