You are a SCOPED RE-REVIEWER for FIX ROUND 1/5 on Task 5.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. Verdict each finding ADDRESSED / NOT ADDRESSED / PARTIAL, and flag NEW breakage in THIS diff only. Be brief — 50 KB diff.

Your three inputs:
1. Brief: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-5.1-brief.md
2. Implementer report — the "Round 1 fix" section at the end: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-5.1-report.md
3. The diff ONLY (1 commit, f523b661..844c95d9): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-f523b661..844c95d9.diff

## The findings that were open

**Q1 (Critical)** The self-check could not detect the error the implementer had itself identified. `RelationGraphIsCurrentTest.php` asserted only the with/without-FK split (group-invariant) and compared the generator against its own output. PROVEN by mutation: inverting every `1:1`↔`1:N` → suite green; reverting the FK count to per-column rows (the 129/130 trap) → doc published 129/130 constraints, suite green; destroying soft-parent inference → suite green. Required: assertions comparing the doc's constraint-count and link-kind rows against the TEST's own grouped reflection, plus a cardinality assertion.

**Q2 (Critical)** `spec:152` still read verbatim *"A child row cannot exist without its parent row — enforced by `FOREIGN KEY`."* — the sentence that INHERITS the falsehood `:155` was corrected for. §7a is 870 lines below and `:152` had no pointer to it. Required: a dated correction at `:152`, line-count-neutral, one-for-one.

**Q3 (Important)** `:155` said the guarantee was FALSE *"below"* (wrong direction — §7a is *after*), and said *"54 constraints across 266 `tf_*` tables"*, fusing a constraint count with table counts so a reader parses "54 tables carry constraints". Required: both fixed, line-count-neutral.

**Q4 (Important)** §7a's enforcement table (`spec:1084-1089`) was not a partition: rows overlapped (`tf_messages_reply_markup_rows_buttons` counted twice) and omitted edges (both `tf_store_*→tf_store_buckets` in no row); 46 of 55 constraints named by no row, while the prose two paragraphs below gave the correct disjoint split. Required: replace with the measured disjoint split, or state the table is illustrative.

**Q5 (Minor, 3 parts)** The gap-doc append was judged CORRECT, but: `:486` said "§7 **below**" when §7 is above; `:520` listed §5c's seven changes as open when item 2 (buttons `parent_position` PK + FK) is already DONE; `:502`'s companion counts had `tf_chats` at 4 when it measures 5.

**Q6 (Minor)** `relationFor()` takes `$subjectForeignKeys[0]`, silently dropping secondary FKs (`tf_channel_participants` → `telegram_accounts`), with `fk 54` printed beside `constraints … 55` unreconciled. Required: emit them, or state the limit in "Honest limits".

**Q7 (Minor)** `$indexes` at `generate-relation-graph.php:141-159` computed 3 PRAGMAs per table and was never used. Required: emit or drop.

## Verify specifically

- **Q1 is the crux. The implementer claims three RED proofs.** Check that the new assertions reflect INDEPENDENTLY of the generator's derived semantics — not by re-running the generator or reusing its helpers. Then confirm the three mutations now fail: 1:1/1:N inversion, the per-column FK trap (it reports "Failed asserting that 129 is identical to 54"), and destroyed soft-parent inference. If you want to be sure, mutate and run yourself.
- **Q2/Q3 line-count neutrality.** The spec gained net +9 lines overall, so verify the claim that within the original 1–1023 range the ONLY hunks are `-152/+152` and `-155/+155`, and that the six external citations still resolve to the same targets. Several rounds of this plan were spent on citations a header edit silently shifted.
- **Q4's disjoint split must actually be disjoint and must sum correctly.** It reports 45+6+2+1+1=55. Verify by measuring.
- **Q6's reconciliation must be honest** — if it chose to state the limit rather than emit secondary FKs, check the statement is true and specific (which table, how many constraints lost, where the remainder live).
- Constraints: zero regex under `src/` (nothing should have been added there); no weakened assertions (it claims +3 tests/+8 assertions, none weakened); no `access_hash` VALUE / session / password; dial pins unmoved at 34 with 34 migration files; the generator still regenerates byte-identical.

## PARKED — do not re-raise
`MessageSearchIndexer` 0-default public signature; the `80.98%` / "136 dialogs" figures (inherited from the brief); `StreamSocketReadTimeoutTest.php:148`'s wall-clock bound; `docs/schema/model-build-order.md`'s frozen dated artifact; `MirrorResultPolicy.php:62`'s pre-existing `getAllStickers` drift; the operator-only live-mirror verification.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT edit anything.

If something lives in unchanged code and you cannot verify it from the diff, say "⚠️ Cannot verify from diff" and name it.

OUTPUT FORMAT:
A table: finding | ADDRESSED / NOT ADDRESSED / PARTIAL | evidence with file:line.
Then NEW BREAKAGE: Critical/Important/Minor, or "none".
Be concise. No praise padding.

I'll start by reading the three inputs.

Repo untouched (`git status` clean); all mutation work was done in an out-of-repo sandbox.

| # | Verdict | Evidence |
|---|---|---|
| **Q1** | **ADDRESSED** | New tests at `tests/Schema/RelationGraphIsCurrentTest.php:180`, `:231`, `:264`; independent re-derivation in `derivedRelations()` (`:457`) reading its own `reflection()` (`:377`) — no generator call, no reuse of `groupForeignKeys`. **I re-ran all three mutations myself** in `/tmp/tfmut` (generator copied, repo untouched): (A) inverting both `1:1`/`1:N` ternaries → doc published `1:1 36 · 1:N 189`, 2 failures; (B) per-row grouping → doc published **129 / 130**, failure `Failed asserting that 129 is identical to 54` — exact reproduction; (C) soft-parent rule `if (true) continue` → `fk 54 · soft 0 · root 216`, 2 failures. All RED. Counts: 3→6 tests, 7→15 `self::assert` calls, zero pre-existing assertion touched (`measuredTables`/`measuredForeignKeySplit`/`claimedTables` delegate only). |
| **Q2** | **ADDRESSED** | `@@ -152 +152 @@` — strictly one-for-one. `:152` now carries the dated CORRECTION naming §7a; §7a heading resolves at `spec:1027` (875 lines below, so the pointer is real). |
| **Q3** | **ADDRESSED** | `@@ -155 +155 @@` one-for-one. "the guarantee **below**" → "as originally written here"; "**54** constraints across **266** `tf_*` tables" → "**54** constraints declared by **53** of the **266** `tf_*` tables, the other **213** carrying none at all". Fusing removed. |
| **Q4** | **ADDRESSED** | `spec:1082-1103`. **Measured independently** (own script over executed DDL): total 55, `tf_` 54, vertical 45 (all `CASCADE`), horizontal 10 grouped `telegram_accounts 6 · tf_store_buckets 2 · tf_channels 1 · telegram_apps 1`, `on_delete` 53/1/1, 45 distinct vertical child tables, only `tf_channel_participants` multi-constraint (2). The published rows **are** a disjoint partition: 45+6+2+1+1=55, every constraint in exactly one row, both `tf_store_*→tf_store_buckets` now named, the double-counted buttons table now in the vertical row only, and the duplication of `tf_channel_participants` is stated in prose. The paragraph below (`45 vertical / 10 not`) agrees. |
| **Q5** | **ADDRESSED** (all 3) | `:486` now "§7 **above**" (`model-relation-gap.md:487`); §5c heading `:394` + item 2 re-marked DONE (2 lines for 2 lines, `@@ -402,2 +402,2 @@`) — I measured the buttons PK as `account_id,id,peer_type,peer_id,position,parent_position` with the `CASCADE` FK to `tf_messages_reply_markup_rows(account_id,peer_type,peer_id,id,parent_position)`; `:520` now "§5c's remaining **six**". Companion counts also verified by my own measurement: `tf_users 19 · tf_chats 5 · tf_dialogs 5 · tf_messages 31 · tf_channels 19` — all five published numbers correct. |
| **Q6** | **ADDRESSED** (chose "state the limit") | `bin/generate-relation-graph.php:309-315` measures the multi-constraint set, `:533-536` emits it. Statement verified true and specific: "1 of 270 tables: `tf_channel_participants`", per-constraint totals 55 vs `fk` 54 = exactly 1, and it names where the second constraint lives. `constraints … 55` is now reconciled, not left to trip a reader. |
| **Q7** | **ADDRESSED** | Dead `$indexes` loop removed (`@@ -131,39 +131,24 @@`); zero `$indexes` references remain; the Method line at `mirror-relation-graph.md:16` no longer claims `PRAGMA index_list` — so no stale claim survives in a generated file. |

**Constraints** — all verified: nothing under `src/` touched (zero-regex rule safe); `tests/Schema` `RelationGraphIsCurrentTest.php` 6/15, three named suites `660 tests / 20634 assertions` (matches report exactly), dial pins `12 tests / 55 assertions`, `34` migration files; `php bin/generate-relation-graph.php --check` → `fresh at commit c3bb84f9`, exit 0 (byte-identical regeneration); `access_hash` appears once in the diff, as a column name in a recommendation. Line-count neutrality: spec `+20 −11 = +9`, with hunks only at 152, 155 (1-for-1) and 1080/1082/1090 — nothing between 156 and 1079; all five distinct external citations (`:56 :134 :146 :172 :384`) hash-identical to `f523b661`.

## NEW BREAKAGE

**Minor — tautological assertion presented as a cross-check.** `tests/Schema/RelationGraphIsCurrentTest.php:222-233`: `$declaredByNonMirror` is accumulated in a third pass over the *same* `$reflection['foreignKeys']` that produced `$allConstraints` and `$mirrorConstraints`, so `assertSame($declaredByNonMirror, $allConstraints - $mirrorConstraints)` is an identity by construction and can never fail. The comment claims it proves "neither number is a transcription of the other" — it proves nothing. Harmless (the two real assertions in that test are load-bearing, proven by mutation B), but it inflates the assertion count with a no-op.

**Minor — §8's method sentence is now literally false.** `docs/schema/model-relation-gap.md:478` still reads "Appended rather than edited in place", but this diff made two in-place edits (`:394` heading, `:402-403`). The *purpose* survives — both are line-count-neutral, so `model-relation-gap.md:251-253`, `:461-465` and `model-build-order.md:339` still resolve — but the sentence now contradicts the diff two lines below it.

No Critical or Important new breakage.
