You are a TASK REVIEWER for Task 5.1 of the NF5 mirror-correctness plan in /home/me/Documents/projects/teleframe. Give TWO verdicts: SPEC COMPLIANCE and TASK QUALITY. This task's whole value is that its NUMBERS are measured, so verify the numbers hardest.

Your three inputs, all files:
1. The brief: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-5.1-brief.md
2. The implementer's report: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-5.1-report.md
3. The review package (1 commit, 117 KB): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-59d45640..f523b661.diff

## The task

Phase 5: the operator ordered *"it must have all the correct relations and models and migrations and analysis in the repo in advanced."* Deliverables: a generator that MEASURES the relation graph from the executed DDL (never greps), the generated graph with at least one mermaid `erDiagram` for the core families, a self-check test that fails if the graph stops matching the schema, correction of the spec's false FK guarantee, and discoverability wiring.

## CONTROLLER-MEASURED GROUND TRUTH — the numbers must agree with this

I independently executed all 34 shipped migrations against in-memory sqlite and reflected:
```
tf_ tables created:                    266
tf_ tables WITH at least one FK:        53
tf_ tables WITHOUT any FK:             213
```
The plan's figure was "211 of 263" — stale, the counts moved with this session's work. The implementer reports **266 tf_\* tables, 53 with ≥1 FK, 213 with none**, which matches my measurement exactly. Verify it independently anyway.

## Judge hardest on these

1. **Does the generator really MEASURE rather than grep?** FKs reach this schema through shared `Blueprint` helpers (`linkChild()`, `participantLink()`, `channelUpdateLink()`, `differenceLink()`, `factKey()`), so `grep "->foreign("` UNDERCOUNTS. Confirm the generator executes the migrations and reflects with `PRAGMA`, and that no number in the generated doc is transcribed.
2. **The measurement trap.** The implementer says its first probe read **129** FKs because `PRAGMA foreign_key_list` emits ONE ROW PER COLUMN, and the truth is **55**. Verify the final doc uses 55 and that column-vs-constraint is handled correctly everywhere — including the per-table FK listings and the cardinality counts.
3. **The self-check must be able to FAIL.** `tests/Schema/RelationGraphIsCurrentTest.php` — does it actually fail if the graph drifts from the schema? The implementer flags that it shells out to the generator for byte-identity, and that two OTHER tests do independent reflection and are what would catch a broken generator. Judge whether that is an acceptable design or a weakness: a test that compares the generator against ITSELF cannot detect a generator that is wrong in a self-consistent way.
4. **The spec correction — the crux of the deliverable.** `docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md:155` read *"FOREIGN KEY constraints: on, enforced — the mirror must never allow orphan facts."* The implementer did NOT delete it, reasoning that §7's child-PK rule INHERITS its force from that sentence so deletion would hide the defect; it replaced the line with a dated correction and appended a new §7a with the measured posture. **Judge that judgement.** Is keeping a false sentence with a correction marker the right call for a spec other sections depend on, or does the false claim survive too easily? Verify §7's dependency on that line is real and not invented to justify keeping it.
5. **Line-count neutrality.** The implementer claims its spec edits are line-count-neutral (only hunk in the original 1–1023 range is `-155/+155`, plus one append) so all six external citations still resolve. VERIFY — several rounds in this plan were spent on citations that a header edit silently shifted.
6. **Out-of-scope edit, flagged by the implementer for review.** It appended a §8 correction to `docs/schema/model-relation-gap.md`, outside the deliverable list, because that doc's §1 method was grep and its numbers are now false (40→54 FKs, `tf_updates` inbound 1→17, and its §6 defect 1 is actually FIXED). Judge whether appending was right versus editing in place, and whether any of its new claims are themselves unmeasured.
7. **Honesty about incompleteness.** It states the 213 unconstrained tables remain unconstrained, the ~80 never-analysed tables are STILL never analysed, and `MirrorFactWriter fkClues` / `PeerShapeTool` remain unverified. Verify the generated doc and §7a actually SAY that rather than implying closure. The brief accepts "makes the gap visible" as the outcome — check it did not oversell.
8. Constraints: zero regex in `src/` outside the allow-list (the generator is in `bin/`, so regex is permissible there but a grep-based generator is the failure mode); no weakened assertions; no `access_hash` VALUE, session value, or DB password; dial pins unmoved at 34 with 34 migration files.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT fix anything.

If a requirement lives in unchanged code or spans tasks and you cannot verify it from the diff, say "⚠️ Cannot verify from diff" and name it.

OUTPUT FORMAT:
SPEC: ✅ or ❌, per-requirement list (met / missing / extra).
QUALITY: Approved or Changes Requested, findings each labelled Critical / Important / Minor with file:line and a concrete fix.
Be concise and specific. No praise padding.

I'll start by reading the three inputs.

Generator runs clean. Now an independent measurement, written by me, not reusing the generator's logic.

Now the spec edit and §7 dependency claim.

Now testing the self-check's red-capability myself.

Confirmed the exact trap the implementer named is **undetected** by the self-check. Restoring.

Now the model-relation-gap.md §8 append and citation resolution.

Critical: line 152 still carries the false guarantee verbatim. Now verifying the six external citations.

Now gates and constraint verification.

Now verifying the "unmeasured new claims" in the gap-doc §8 append.

§5c item 2 is a now-FIXED defect still listed as an open recommendation. Let me check whether §8 flags it.

I have everything. Final verification of the one remaining claim — the "measured at commit" stamp being migrations-scoped.

**SPEC: ❌** (one requirement missing, one incomplete)

| # | Requirement | State |
|---|---|---|
| 1 | `bin/generate-relation-graph.php` exists | **met** — `bin/generate-relation-graph.php:1-578` |
| 2 | Measures, not grep | **met** — executes all 34 migrations against `:memory:` (`:48-72`), reflects `PRAGMA table_info/foreign_key_list/index_list` (`:97,146,150`). No number transcribed |
| 3 | Per table: parent, join, cardinality, FK-or-not, polymorphic/soft | **met** with one silent loss — `:200` `$subjectForeignKeys[0]` keeps only the *first* FK; `tf_channel_participants`'s second constraint (→`telegram_accounts`) never appears. Undisclosed |
| 4 | ≥1 mermaid `erDiagram` for core families | **met** — 5 diagrams, one per family (`:459-495`) |
| 5 | `measured at commit <sha>` header | **met** — `c3bb84f9`, the migrations' own last commit; I confirmed it is stable under non-migration commits |
| 6 | `docs/schema/mirror-relation-graph.md` generated | **met** — 771 lines, 270 rows, regenerates byte-identical |
| 7 | Self-check test | **met as a staleness gate, insufficient as a correctness gate** — see Q1 |
| 8 | Correct the spec's false FK guarantee | **PARTIAL** — `:155` corrected, but the false sentence it depends on at `:152` was left verbatim |
| 9 | `:146` blanket `(account_id, id)` rule | **already done pre-existing** — `:148` carries a dated correction; correctly not re-litigated |
| 10 | `:94` disjoint-id-spaces falsehood | **already done pre-existing** — `:96` carries a dated correction |
| 11 | `:149`/`:147` FK guarantee → reality or honest split | **partial** — §7a splits them, but §7 `:152` still asserts enforcement (see Q2) |
| 12 | `docs/index.md` row | **met** |
| 13 | `README.md` line | **met** |
| 14 | `llms.txt` path | **met** |
| 15 | Line-count neutrality | **met** — verified `@@ -155 +155 @@` and `@@ -1023,0 +1024,106 @@`; all six external citations resolve identically pre/post |
| 16 | Zero regex in `src/` | **met** — `git diff --numstat -- src/` empty; the only `preg_*` is in `tests/` |
| 17 | No weakened assertions | **met** — 654→657 tests, 20619→20626 assertions, +3/+7 all mine; full suite 4033/44539/16 skipped, exit 0, reproduced |
| 18 | No `access_hash` value / session / password | **met** — column names only; credscan exit 0, standalone-smoke exit 0 |
| 19 | Dial pins at 34 / 34 | **met** — 34 files; `MySqlDialPortabilityTest.php:134`, `ShipDialGoldenTest.php:135` both green |
| 20 | Gap-doc §8 append (out of scope, flagged) | **extra** — reviewer judgement, Q5 |

**Ground truth reproduced independently.** My own probes (written separately, not reusing generator logic): 34 migrations, 270 tables, **266 `tf_*`**, **53 with ≥1 FK**, **213 without**. Three mechanisms agree — `PRAGMA` constraint groups (55), case-insensitive `sqlite_master` DDL text (55), and my own grouping. Also confirmed: 18 distinct targets, 45 vertical / 10 horizontal, 67 polymorphic tables, `tf_messages` inbound 2 / `tf_channels` 1 / `tf_dialogs`,`tf_users`,`tf_chats` 0, 266 `Schema::create('tf_…')` literals. **Every published number is correct.**

**QUALITY: Changes Requested**

**Q1 — Critical — the self-check cannot detect the exact error the implementer identified.** `tests/Schema/RelationGraphIsCurrentTest.php:132-155` only asserts the with/without-FK *split*, which is group-invariant, and `:85-101` compares the generator against its own output. I proved the gap by mutating the generator two ways, regenerating, and running the suite:

- Inverted every `1:1`↔`1:N` → **OK (3 tests, 7 assertions)**
- Reverted the FK count to per-column rows (the **129/130 trap**, which is the mistake the whole report is built around) → doc published **129** and **130** constraints, and **OK (3 tests, 7 assertions)**. Same for destroying soft-parent inference entirely (`soft 0 · root 216`) → **OK**.

The implementer's report §8.6 concedes this as a design choice and asserts "the other two tests do their own independent reflection and are the ones that would catch a generator that stopped emitting." That is true for *table emission* only. Fix: add a fourth assertion comparing the document's `constraints declared by all 270 tables` row and the `relations by link kind` row against the test's own grouped reflection — `foreignKeyConstraintIds()` already returns `array<int,true>`, so `count()` over all tables is a two-line addition and closes the 129-vs-55 hole permanently.

**Q2 — Critical — the false claim survives one line above the correction.** `2026-09-11-telegram-mirror-schema-nf5-design.md:152` still reads verbatim: *"A child row cannot exist without its parent row — enforced by `FOREIGN KEY`."* The §7 dependency the implementer claims justifies keeping `:155` is **real** — that sentence is what `:152` inherits from — which is exactly why `:152` is the thing that had to be fixed. Keeping `:155` as a correction marker is defensible; leaving the inheriting sentence unmarked is not. §7a is 870 lines below `:155`, and `:152` carries no pointer to it. A reader who reads §7 and stops reads a false guarantee. Fix (line-count-neutral, one-for-one at `:152`): append `— **CORRECTED 2026-10-02: not enforced for 213 of 266 tables; see §7a.**` to that bullet.

**Q3 — Important — `:155`'s correction text is itself misleading.** `:155` says *"the 'on, enforced' guarantee **below** was FALSE when written"* — but the corrected text is at the same line and §7a is 870 lines *after*. "below" is wrong in direction and undermines the line-count-neutrality achievement it is protecting. Fix: "in this line" or "as originally written here". Also `:155` states "**54** constraints across **266** `tf_*` tables" — 54 is the constraint count and 213/266 the table counts; the sentence fuses the two denominators in a way a reader will parse as "54 tables carry constraints". Fix: "54 constraints declared by 53 of the 266 `tf_*` tables".

**Q4 — Important — the "45 child → own-parent constraints" row in §7a's enforcement table is not a partition.** `spec:1084-1089` lists 5 rows summing to 54, but the rows overlap and omit edges: `tf_messages_reply_markup_rows_buttons` is counted in both row 2 and row 5 (it *is* vertical), and the two `tf_store_*→tf_store_buckets` constraints appear in no row. I measured: 46 of the 55 distinct constraints are not named by any row. The prose at `:1093-1096` gives the correct disjoint split (45 vertical + 10 horizontal), so the document contradicts itself two paragraphs apart. Fix: delete the table's overlapping rows and replace with the measured disjoint split, or state explicitly that the table is illustrative, not exhaustive.

**Q5 — Minor — the gap-doc append was the right call; two of its new claims are not measured.**
- *Appending over editing in place was correct* — §8 is the file's third dated correction block, and `@@ -472,0 +473,57 @@` leaves `model-relation-gap.md:251-253` and `:461-465` resolving. Editing in place would have broken `model-build-order.md:339`.
- `model-relation-gap.md:486` says *"§7 **below** already conceded"* — §7 is at `:454`, *above* §8 at `:476`. Direction error, in the one sentence arguing the doc is careful. Fix: "above".
- `model-relation-gap.md:520` asserts *"§5c's seven recommended migration changes"* are still open. Item 2 (`model-relation-gap.md:402`, add `parent_position` to the buttons PK and FK it to the row) is **already done** — I measured `tf_messages_reply_markup_rows_buttons` PK as `(account_id,id,peer_type,peer_id,position,parent_position)` with the FK present. §8 correctly calls §6 defect 1 FIXED at `:500` and then leaves the same fix recommended at `:402` and listed as open at `:520`. That is a knowingly-stale open recommendation, which is the defect class this task exists for. Fix: strike item 2 from §5c or mark it DONE, and change `:520` to "§5c's remaining six".
- `model-relation-gap.md:502` claims "`tf_users` (19) / `tf_chats` (4) / `tf_dialogs` (6)" companions were confirmed; I measure `tf_chats` at **5**. §8 says only §1 and §1a are superseded, so §1d's `tf_chats — 4 companions` survives uncorrected and is wrong. Fix: add §1d to the superseded list or correct the number.

**Q6 — Minor — `relationFor()` drops additional FKs silently.** `bin/generate-relation-graph.php:200` takes `$subjectForeignKeys[0]`; `:194-197` filters self-references. With one table carrying two constraints today this costs one edge, and the graph prints `fk 54 · soft 171 · root 45` beside `constraints … 55` with no reconciliation note. Fix: either emit secondary FKs as extra rows or add one line to "Honest limits" stating that a table with N>1 constraint shows only the first and where the remainder live.

**Q7 — Minor — `$indexes` at `bin/generate-relation-graph.php:141-159` is computed and never used.** The brief asked for index reflection; the graph emits no index data. Either emit it or drop the dead loop (it also runs 3 PRAGMAs per table for nothing).

**Verified clean, no findings:** provenance stamp design (migrations-scoped, not `HEAD` — correct and the reason the gate survives its own commit); the 129→55 column-vs-constraint correction itself, correctly grouped by constraint `id` and correctly stated in both docs; honest-limits language in both documents — the generated doc's `:536-539` and §7a's closing paragraph and gap-doc `:527` all say the ~80 tables remain unanalysed and that the 213 remain unconstrained, in those words, no overselling; `MirrorFactWriter fkClues`/`PeerShapeTool` named as unverified in three places; the `299999:36-38` → `58-59` citation correction, which I confirmed against the migration source; discoverability wiring as pure insertions.
