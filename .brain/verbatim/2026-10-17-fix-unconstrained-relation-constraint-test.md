In /home/codeh/Documents/projects/teleframe, fix a second unowned failing test. This one was surfaced today by an adjacency sweep on a DIFFERENT fix, which is exactly how these accumulate: nobody owned it because nobody was looking at it.

THE FAILURE, pasted from `timeout -k 5 200 vendor/bin/phpunit tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php`:

  Tests: 2, Assertions: 13, Failures: 1
  .../tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php:235

The prior lane reported the cause as ~267 unconstrained relations on `Schema/Generated/Models\TlUser::*`, and proved it is UNRELATED to the mirror factory it had been working on (it fails identically with that factory reverted, and never loads it).

YOUR JOB — establish the truth first, then fix it properly:
1. Read the failing assertion at line 235 and get the FULL failure message, not just the location. Count precisely how many relations are reported unconstrained and on which models.
2. Decide what the test is actually asserting and whether the CODE or the TEST is wrong. These are generated-model relations, so be careful: `src/Schema/Generated/**` is @generated and must NEVER be hand-edited (regenerate via `php bin/regenerate`). If the real defect is in the schema sources (`src/Schema/schema/sources/*.tl`) or the generator, fix THAT and regenerate — do not edit the generated tree.
3. A strong possibility worth checking before you decide: this test may be enforcing a rule the generated relations were never meant to satisfy — i.e. the TEST's expectation may be too strong. Distinguish "the schema is wrong" from "the test asks for something impossible" and say which you found, with evidence. If the test is wrong, fix the test and explain why its expectation was invalid; do NOT weaken it to make it pass.
4. Sweep: are there sibling tests making the same over-strong assumption? Report either way.

PROOF, pasted: before → the failure above with the full message and the relation count; after → that file green with `Failures: 0`. Plus `timeout -k 5 200 vendor/bin/phpstan analyse --level=5 --no-progress src/Schema` exit 0 IF you touched src/Schema (otherwise say you did not touch it). Plus, if you regenerated, `diff -r /tmp/regen-a/src/Schema/Generated src/Schema/Generated` clean and idempotent on a second run.

CONSTRAINTS: every command carries `timeout -k 5 <secs>`. NEVER run the full suite — `tests/Schema` is not fast. Never hand-edit `src/Schema/Generated/**` or `src/Laravel/Migrations/**`. Do not commit. Do not touch MirrorIngesterFactory.php.

Own ONLY the files the real fix belongs in (the test, or the schema sources + generator if that is the defect) plus .brain/evidence/2026-10-16-fix-unconstrained-relations.md.

Reply with only: root cause in one line, whether the test or the code was wrong, the exact relation count, the after-test result line, what you swept, and whether you regenerated.

I'll start by setting the goal, then read the failing test.

Now let me count precisely, per model, and understand the shape.

267 exactly. Now the per-model breakdown:

Now let me measure the two populations structurally — HORIZONTAL-generated vs two-hop hand-written.

My label normalization was wrong (basename vs FQCN). Redoing the comparison:

All 254 generated offenders are exactly the HORIZONTAL-marked relations. Now the 13 hand-written ones:

The 13 hand-written are the same shape. Let me confirm the 267 = 263 horizontal + 4 true two-hop split, and survey siblings.

The 13 hand-written include 9 horizontal-shaped ones. Let me measure the structural facts rather than assume.

The DDL documents the polymorphic gap explicitly. Let me probe the live classification rather than guess — temporary diagnostic dump:

Now the sweep. Let me check the most likely sibling making the same assumption:
