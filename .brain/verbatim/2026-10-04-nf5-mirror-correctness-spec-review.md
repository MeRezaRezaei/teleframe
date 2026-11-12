You are the **SPEC** axis of a two-axis code review in /home/me/Documents/projects/teleframe. Your axis is deliberately isolated from the Standards axis — do NOT review code style, conventions, or smells. Judge only whether the diff faithfully implements what was asked.

## The diff under review

```
git diff 85b2682c...HEAD          # 76 files, +12486 / -574
git log 85b2682c..HEAD --oneline  # 30 commits
```
Run them yourself. Read the diff in sections — 12.5k insertions is too much for one pass.

## The spec sources

Two files, and they have DIFFERENT authority. Read both.

1. **The plan** (the argument, and the acceptance criteria) — `/home/me/Documents/projects/teleframe/docs/superpowers/plans/2026-10-02-nf5-mirror-correctness.md`
2. **The design spec** (the BINDING authority the plan argues from) — `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md`

Where the plan and the design spec conflict, **the spec wins** and the plan's claim is the error. Two of the plan's own claims were already found false against the TL during execution, so verify plan assertions against the code and the TL (`src/Schema/schema/sources/api_full.tl`) rather than trusting the plan's wording.

The plan's four exit criteria, quoted verbatim in its own table, are:
- **(A)** No fetched Telegram fact is silently discarded.
- **(B)** Every table's primary key is Telegram's real identity.
- **(C)** Relations are correct and *documented in the repo in advanced form*.
- **(D)** A full-history backfill loses nothing.

## Your brief

Report:
(a) **requirements the spec asked for that are missing or partial**;
(b) **behaviour in the diff that wasn't asked for** (scope creep);
(c) **requirements that look implemented but where the implementation looks wrong**.

Quote the spec line for each finding.

Two things to weigh carefully:

- **Criterion D was never executed and could not be.** Tasks 6.1/6.2 are marked `[HUMAN]`/operator-only — no automated agent may touch Telegram, `.env`, or a daemon. Judge whether the diff's claims about D are honest about that boundary, or whether anything overstates what was verified.
- **Several sub-tasks were deliberately left undone** and are recorded as pinned/reachable-excuses in the code and in the review ledger at `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/progress.md`. Read that ledger — it is the record of which omissions were ruled deliberate and why. Judge whether each leaving is defensible against the spec, and whether any was reported as done when it is not.

Also check specifically, because these are the claims most likely to be wrong:
- that the key widening is complete for what the spec asked, and whether anything about the ALREADY-MIGRATED database was handled (the widening is `Schema::create`-only);
- whether the "no silent discard" criterion (A) is actually enforced on every live write path, or whether a path still discards silently;
- whether the spec's own false guarantees (it claimed FKs "on, enforced") were retracted rather than merely annotated.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT fix anything. You review; you do not edit.

**Under 400 words.** No praise padding. If an axis is clean, say so in one line rather than manufacturing findings.

I'll start by reading the spec sources and the review ledger.

## SPEC axis review — `85b2682c...HEAD`

**(c) Implemented but wrong**

1. **An unverifiable measurement was propagated into the binding spec as fact.** Spec:150 is headed *"**Why peer-scoped, measured not assumed:** … 136 dialogs hold a message with `id=1` … **165,312,562 messages (80.98%) would overwrite one another.**"* The ledger itself recorded the provenance problem — "The `80.98%` overwrite figure … **have no artifact in the tree** — inherited from the brief and repeated verbatim into new docblocks" (progress.md:318-320) — and it was never resolved. The diff grew that figure from 2 sites to 9, including the spec. It is also internally inconsistent: spec says `max` = 38,826,515 and 165,312,562 lost; `BackfillCommand.php:52-53` says 38,826,516 distinct ids; and 204,138,975 − 38,826,515 = 165,312,460, not 165,312,562. Plan constraint: *"a change that alters what the mirror guarantees must say **why** in the file, **with the measurement**."* Unmet.

2. **Criterion A is not enforced on the public library seam.** Plan: "*four layers drop them; nothing persists them anywhere*". `UpdateIngestor::clue()` (`:930`) is `$this->logger?->notice()` — the four buckets reach PSR-3 and stop. `Teleframe::ingest()`/`Teleclient::ingest()`/`IngestConsumer:471` therefore write **no** `tf_ingest_clues` row and gate nothing. Not silent, but unenforced where a host may rebind.

3. **Watermark hold narrowed below the plan's rule.** Plan Step 7: *"A failing chunk must not advance the cursor."* `IngestGateCommand` advances when the failing set is exactly `['unmappedClues']`. Recorded with reasoning; defensible on livelock grounds, but it is an unapproved narrowing.

**(a) Missing/partial.** Criterion B ("*Every table's primary key is Telegram's real identity*") is not delivered: `tf_todo_items` and `tf_forum_topics` remain `(account_id,id)`; `tf_todo_lists` remains fabricated `todo_list_id`. Defensible (scope absent from TL) and pinned red-on-TL-change in `MirrorScopedKeyCorrectnessTest.php:68-71`. `tf_message_entities`/`tf_reactions` excused by key collision — honest, but each is a dropped fact under A.

**(b) Scope creep.** None material. `MirrorCtorSplitter`, `SafeDelete`, `TfMessageMedia`, `SchemaRegenerator` are disclosed defect fixes or forced housekeeping.

**Already-migrated DB / D.** Handled honestly, three places, and the failure mode was itself measured (SQLSTATE 42703, not silent overwrite). Nothing overstates D; 6.1/6.2 correctly never dispatched.

**Ledger inaccuracy:** group 5 `tf_bot_infos` is listed as an unfinished deferral (progress.md:457), but the catalog already carries `key:['id'], keyFrom:{'id':'user_id'}` — it is delivered.
