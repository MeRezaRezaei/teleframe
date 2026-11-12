You are lane `GRAPH-GAP`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: make the generated relation graph state its known gaps honestly, instead of publishing `soft 0` while six real gaps exist.

## THE DEFECT, MEASURED BY THE INTEGRATOR — THIS IS YOUR PROBLEM STATEMENT
I regenerated the graph from a clean tree and got:

```
relations by link kind | fk 265 · soft 0 · root 4
| foreign-key constraints declared BY `tf_*` tables | 470 |   (was 349)
```

`soft 0` looks like **"every relation is now enforced."** It is not. The anti-rot gate still reports **6 unconstrained single-parent relations**, all `tf_dialog_filters_* -> tf_dialog_filters`, refused with a **measured MySQL 3780** (the parent's `id` is `int`, the children's is `bigint`; see `docs/decisions.md` D-020 and the docblock of `src/Laravel/Migrations/2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php`).

**Why the graph cannot see them** — I traced it: `bin/generate-relation-graph.php` classifies each table by the FIRST declared FK it finds. Those six children have no FK to `tf_dialog_filters`, but they DO carry the tenant FK to `telegram_accounts`, so the graph publishes them as `fk -> telegram_accounts` and never counts the missing parent link. `soft` is defined in the generator as *"child of a `{prefix}_…` parent whose PK covers its own, no FK declared"* — so a table with a tenant FK can never be `soft` by construction.

**Consequence: the published document silently overstates the schema's integrity.** A reader of `docs/schema/mirror-relation-graph.md` would conclude there are no soft links and no missing constraints. That is exactly the "green suite describing a mirror nobody built" failure the plan forbids.

## YOUR GOAL
Make the gap **visible and counted** in the generated document, from a real measurement rather than a hand-written number.

## HARD CONSTRAINTS THAT SHAPE THE SOLUTION
- **`docs/schema/mirror-relation-graph.md` is GENERATED. Never hand-edit it** — `php bin/generate-relation-graph.php` overwrites it, and `tests/Schema/RelationGraphIsCurrentTest.php` fails if it drifts. **The fix belongs in `bin/generate-relation-graph.php`**, so the disclosure is regenerated rather than pasted.
- **Never hand-write a number.** The gap count must come from a real source. `MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan` already supplies what you need: `fromConnection()`, `singleParent()`, `polymorphic()`, `unconstrained()`, `counts()`. **Read that class first and use it** — if it already exposes the unconstrained set, the disclosure is a matter of wiring it into the generator's summary. Measure the count with the same connection the generator already builds; do not build a second one if you can avoid it.
- **Never regenerate a generated file from a dirty tree** (D-012). The migrations are all committed right now, so verify `git status --short src/Laravel/Migrations/` is empty BEFORE you regenerate, and if it is not, say so rather than regenerating.
- **`soft 0` must stay TRUE if it is true** — do not reclassify those six as `soft` to make the number look consistent. They are not soft links; they are *refused* links. Inventing a category to hide the discrepancy is the failure you are fixing. If you add a category, it must mean what it says.

## WHAT THE DOCUMENT SHOULD END UP SAYING
Something a reader cannot misread, to the effect of: *the anti-rot gate currently reports N single-parent relations that are mechanically FK-able and carry no constraint; each names a mechanical reason; here they are.* Plus a pointer to D-020. Keep the existing `soft` semantics intact and explain the relationship between the two figures, so `soft 0` and `N refused` cannot be read as contradicting each other.

## VERIFY BEFORE REPORTING
1. `php -l bin/generate-relation-graph.php`.
2. Regenerate and show the diff: `timeout -k 5 600 php bin/generate-relation-graph.php` then `git diff --stat -- docs/schema/mirror-relation-graph.md`.
3. **Prove your disclosure is not a constant.** Temporarily make it read a wrong value (or point it at a different source), confirm the document changes, restore. A hardcoded number in a generator is the failure mode you are fixing elsewhere in this codebase — do not introduce one here.
4. `timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/RelationGraphIsCurrentTest.php 2>&1 | tail -15`
5. `timeout -k 10 600 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u | wc -l` — the two numbers must AGREE. If the graph says N and the gate says M with N≠M, **the discrepancy is your finding to explain, not to paper over.**

## L1 CONTRACT
You own `bin/generate-relation-graph.php` and the regenerated `docs/schema/mirror-relation-graph.md` only. Do NOT touch any migration, any test other than reading it, the dial pins (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`), `src/Teleframe/Ingest/UpdateIngestor.php`, or `tests/MySql/**`. **Do not `git commit`** — the integrator commits. You MAY nest L2 subagents.

## OTHER HARD CONSTRAINTS
- Every command carries a real timeout, sized to its real duration. Exit 124 is a NAMED failure you report.
- **NEVER poll a log waiting for a run.** Foreground + bounded `timeout`, read output once. (The previous wave was stopped for exactly this.)
- **Do not touch MySQL.** No `TELEFRAME_MYSQL=1`. Do not run the full dial against MySQL; that is CI's job on one runner.
- **Never weaken an assertion, never `markTestSkipped`, never delete a test.**
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase.
- Never read `.env`, never print a session value or a real credential. Never contact Telegram.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `bin/` is not `src/`, but prefer string functions anyway.
- An external error (429, dropped stream, timeout) is NOT a stop — retry about every 10 seconds, then report.

## REPORT BACK
- The root cause you confirmed in the generator's classification code, with line references.
- **Where the gap count comes from** — the exact source and method, and why it is measured rather than transcribed.
- The regenerated document's new disclosure, quoted.
- Your "not a constant" proof.
- `RelationGraphIsCurrentTest` result, and the graph-vs-gate number agreement.
- Whether you added a link category or reused an existing one, and why that is the honest choice.
- `git status --short` for your two files.

I'll start by reading the problem sources: the generator, the plan class, and the gate test.

Migrations clean. Now reading the two key sources.

Now the gate test — this defines the number I must agree with.

Now D-020 and the dialog_filters migration, plus the test-case base. I'll dispatch a parallel L2 to independently measure the refused set while I read.

Migrations clean. Now a probe to get real numbers before writing code, plus D-012.

Key finding: SQLite renders both `integer` and `bigInteger` as `INTEGER` — so the type-width reason is **not derivable** from this engine. Let me check the currentness gate before designing.

Now let me check whether `REFUSED` is a cross-migration convention (that decides whether the reason is derivable or must be pointed to).

`REFUSED` is a cross-migration convention — that's a real machine-readable source. Let me verify it and check for stale membership.

Everything I need is confirmed. Now the edit — measuring from `MirrorRelationPlan` on the generator's own connection, and sourcing each reason from the migration that refused it.

Now capture the migration objects (so `REFUSED` can be reflected rather than parsed), and add the measurement block.

Now the core measurement: the unenforced single-parent set, taken from `MirrorRelationPlan` on the connection the generator already built.

LSP noise (stale autoload, per AGENTS.md). Let me verify the classes really autoload, then write the emit.

All four autoload. Now the emit: headline rows, a dedicated disclosure section, and the `soft 0` reconciliation.

Now the main disclosure section, placed right after the three-link-kinds table so a reader meets it before the diagrams.

I left a stray `)` on the "constrained." line and a mangled string on the `elsewhere` line. Fixing both.

Parses now. The reason column is very long prose — I need a `selfRefusal()` helper that summarizes it per relation rather than dumping 600 chars into a table cell.

Clean (only stale-autoload noise). Now append the full reasons and update the Honest-limits bullet.

Now the Honest-limits bullets, so the limitation is stated in the section a reader reaches for when auditing trust.

The `use` block reverted — my first edit was applied to a file that a later write overwrote, or the edit targeted a stale copy. Re-adding it.

Two defects to fix: the cell truncates mid-sentence at `tf_dialog_filters.` (the type mechanism is cut off), and there's a doubled word. Fixing both.

The full-reason blockquote also needs pipe escaping for the same reason. Let me check and fix.

The cell now names the actual mechanism. Now the "not a constant" proof — point the count at a different source and confirm the document moves.

Now two independent falsification tests: (a) invert the constraint predicate so the count must jump, and (b) point the source at a different class entirely.

Tamper A: **6 → 207**. The number is computed, not constant. Now Tamper B — point the source at a different method of the same class.

Both tampers move the number (6→207, 6→8) and the "no reason recorded" counter correctly fires. Restoring and regenerating.

Clean revert, byte-identical output. Now the two required gates, in parallel.

`RelationGraphIsCurrentTest` green (7/7). Now the graph-vs-gate number agreement.

Gate red on exactly those 6 — which D-020 says is correct and load-bearing. Now confirming I broke nothing else: the gate's other assertions, phpstan, and the wider Schema suite.

Only the pre-existing expected failure (1 of 4) — the control half and the other two still pass. Now phpstan and the wider Schema suite.

Output got truncated at 42%. Let me capture the full summary.
