# Verbatim — 2026-10-05 (our job is not DESIGNING the database, it is COPYING Telegram's)

## The operator

`2026-10-05`
> set this goal and continue until verifying it is like i am saying and it is the clue to fixing this is telegram has desgined a database base on these data the only thing we should do is doing the same thing and we should use the real world facts about database design and use them and what ever breaks it means we did not implement like the telegram sice our job is not desgining its copying and this is your next verbatim and goal

## What this says, in the order it says it

1. **Set it as a goal, and continue until it is verified.** Not a task, not a lane — a goal with a stop condition that is *verification*, not delivery.
2. **The clue to fixing this is that Telegram has already designed a database based on this data.** This is the load-bearing sentence. The design is not missing and it is not ours to invent.
3. **The only thing we should do is the same thing.** Copy, not compose.
4. **Use the real-world facts about database design, and use them.** An external, checkable body of knowledge — not our taste.
5. **Whatever breaks means we did not implement like the Telegram side.** This is a diagnostic rule with a fixed direction: breakage is *evidence about our fidelity*, never evidence that the schema needs adjusting.
6. **Our job is not designing, it is copying.** Stated as a correction of the standing mistake.
7. **This is the next verbatim and the goal.**

## Why this is the sharpest version of a theme already in the archive

`docs/verbatim/2026-10-02-nf5-mirror-correctness-is-the-core.md` already said the database was ordered as a
reverse engineering of Telegram's own model, and already rejected the framing that a mirror's key is a
design trade-off to be weighed. This verbatim goes further in the one direction that matters for the work
in flight: it removes the *design* step altogether.

That is not a restatement. It changes what a failing test means.

While we were the designers, a failure was ambiguous. `tf_messages_service -> tf_messages` could be read as
"the constraint is too strict, drop it" OR as "the writer does not create the parent, fix the writer" — and
choosing wrongly invented a `tf_messages` anchor row that fabricated mirror data. The same ambiguity made a
`3780` width mismatch look like a key-width preference rather than a divergence from the source. Under this
verbatim the ambiguity is gone: the `.tl` schema **is** the database design, Telegram's own field types and
key shapes are the specification, and our mirror's job is to match them. A mismatch is then not a trade-off
— it is a measurement of how far we are from the source, and the fix is always to move TOWARD Telegram.

## The three concrete consequences, which are the goal

- **`schema/sources/TL_telegram_v227.tl` is the specification of record.** Not a source of inspiration and
  not an input to a mapping exercise — the thing we are copying. Its types, key shapes, nullability and
  cardinality are the requirement.
- **Real-world database-design fact is the second authority, and it is external.** Where Telegram's schema
  is silent or its wire shape is not directly storable, the tie-breaker is what a competent relational
  engineer knows to be true — key width uniformity, FK leg compatibility, parent-key uniqueness, naming
  budgets, referential-integrity semantics. Not our preference.
- **Every breakage is a fidelity gap and must be closed toward the source.** It is never a licence to
  adjust, relax, reinterpret or work around the schema.

## The standing mistake this names

Across this work we repeatedly *designed* where we should have *copied*: we invented a name-prefix family
match and it produced a foreign key to a sibling table; we chose `integer` for one side of a 1:1 pair and
`bigInteger` for the other in a single file; we re-derived parent-child relations from key-shape heuristics
when the catalog's constructor-to-table routing already states the truth. Each of those was a design
decision made in a vacuum, and each one produced a divergence from Telegram that had to be found later by a
lane — on the engine, or in production-shaped data.

`MirrorRelationPlan::sibling()` and the "a widen is only reachable if everything before it succeeded" ordering
rule are the two places where this session already got it right. They are the model.
