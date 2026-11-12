You are an IMPLEMENTER for FIX ROUND 1/5 on Task 5.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is `f523b661`, working tree CLEAN. `tests/Console tests/Ingest tests/Schema` = 657 tests / 20626 assertions / 0 errors; phpstan level 5 clean.

The generated graph's NUMBERS are all correct — the reviewer reproduced them three independent ways. The problem is that **the self-check cannot protect them**, and one false sentence survives a line above the correction.

Read the report: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-5.1-report.md

## Q1 (Critical) — the self-check passes for a document that publishes a number twice the truth

`tests/Schema/RelationGraphIsCurrentTest.php:132-155` asserts only the with/without-FK split, which is GROUP-INVARIANT, and `:85-101` compares the generator against its own output. The reviewer PROVED the gap by mutating the generator, regenerating, and running the suite:
- inverted every `1:1`↔`1:N` → **OK (3 tests, 7 assertions)**
- reverted the FK count to per-column rows — the **129/130 trap**, the exact mistake your own report is built around — and the doc published **129** and **130** constraints → **OK**
- destroyed soft-parent inference entirely (`soft 0 · root 216`) → **OK**

A gate that passes while the document publishes a number twice the truth is worse than no gate, because it reads as protection.

Fix: add assertions that compare the document's `constraints declared by all N tables` row and its `relations by link kind` row against the TEST's own grouped reflection. `foreignKeyConstraintIds()` already returns `array<int,true>`, so counting it over all tables is a small addition and closes the 129-vs-55 hole permanently. Add a cardinality assertion too, so the 1:1/1:N inversion cannot pass. The point is that the test must reflect INDEPENDENTLY of the generator's derived semantics.

Then PROVE each new assertion bites: mutate the generator the three ways above, confirm the suite goes RED each time, restore. Report all three outputs.

## Q2 (Critical) — the false claim survives one line above the correction

`docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md:152` still reads verbatim: *"A child row cannot exist without its parent row — enforced by `FOREIGN KEY`."*

Your decision to KEEP `:155` as a dated correction rather than delete it was right, and the reviewer confirmed the §7 dependency justifying it is REAL. That is precisely why `:152` is the sentence that had to be marked: it is what inherits the falsehood. Keeping `:155` is defensible; leaving `:152` unmarked is not — §7a is 870 lines BELOW it and `:152` carries no pointer, so a reader who reads §7 and stops reads a false guarantee.

Fix, line-count-neutral and one-for-one at `:152`: append a dated correction pointing at §7a. Keep the line count identical so the six external citations still resolve.

## Q3 (Important) — `:155`'s own correction text is misleading two ways

- It says the guarantee was FALSE *"below"* — but the corrected text is at the SAME line and §7a is 870 lines *after*. "below" is wrong in direction and undermines the line-count-neutrality it exists to protect. Say "as originally written here".
- It states *"**54** constraints across **266** `tf_*` tables"* — 54 is a constraint count and 213/266 are table counts; the sentence fuses the two denominators so a reader parses "54 tables carry constraints". Say "54 constraints declared by 53 of the 266 `tf_*` tables".

Both fixes must be line-count-neutral.

## Q4 (Important) — §7a's enforcement table is not a partition, and contradicts §7a itself

`spec:1084-1089` lists 5 rows summing to 54, but the rows OVERLAP and omit edges: `tf_messages_reply_markup_rows_buttons` is counted in both row 2 and row 5 (it IS vertical), and the two `tf_store_*→tf_store_buckets` constraints appear in NO row. Measured: 46 of the 55 distinct constraints are named by no row. Yet the prose at `:1093-1096` gives the correct disjoint split (45 vertical + 10 horizontal), so the document contradicts itself two paragraphs apart.

Fix: replace the table with the measured disjoint split, or state explicitly that the table is ILLUSTRATIVE and not exhaustive. Correcting the numbers is better than caveating them — measure the disjoint split yourself and publish it.

## Q5 (Minor, but three parts) — the gap-doc append

Appending rather than editing in place was CORRECT and the reviewer confirmed why (it keeps `model-relation-gap.md:251-253` and `:461-465` resolving; in-place editing would have broken `model-build-order.md:339`). Two of its new claims are wrong:
- `:486` says *"§7 **below** already conceded"* — §7 is at `:454`, ABOVE §8 at `:476`. Direction error, in the one sentence arguing the doc is careful. Fix to "above".
- `:520` asserts *"§5c's seven recommended migration changes"* are still open. Item 2 (`:402`, add `parent_position` to the buttons PK and FK it to the row) is **already done** — measured PK `(account_id,id,peer_type,peer_id,position,parent_position)` with the FK present. Your §8 correctly calls §6 defect 1 FIXED at `:500` and then leaves the same fix recommended at `:402` and listed as open at `:520`. That is a knowingly-stale open recommendation — the exact defect class this task exists for. Strike item 2 from §5c or mark it DONE, and change `:520` to "§5c's remaining six".
- `:502` claims `tf_users` (19) / `tf_chats` (4) / `tf_dialogs` (6) companions were confirmed; `tf_chats` measures **5**. Your §8 says only §1 and §1a are superseded, so §1d's `tf_chats — 4 companions` survives uncorrected and is wrong. Add §1d to the superseded list or correct the number.

## Q6 (Minor) — `relationFor()` drops secondary FKs silently

`bin/generate-relation-graph.php:200` takes `$subjectForeignKeys[0]`; `:194-197` filters self-references. With one table carrying two constraints today (`tf_channel_participants` → `telegram_accounts`) this costs one edge, and the graph prints `fk 54 · soft 171 · root 45` beside `constraints … 55` with no reconciliation. Either emit secondary FKs as extra rows, or add one line to "Honest limits" stating that a table with more than one constraint shows only the first and where the remainder live.

## Q7 (Minor) — `$indexes` at `bin/generate-relation-graph.php:141-159` is computed and never used

The brief asked for index reflection; the graph emits no index data. Either emit it or drop the dead loop — it currently runs 3 PRAGMAs per table for nothing.

## Constraints

- **Keep the spec edits LINE-COUNT-NEUTRAL.** Six external citations resolve into that file and several rounds of this plan were spent on citations a header edit silently shifted. Verify after every edit: the only hunks in the original 1–1023 range must remain `-155/+155` and your `:152` one-for-one, plus the single append.
- **Every number you publish must be one you measured in this task.** Two independent mechanisms where the stakes are high — that discipline is why your numbers were right.
- **Never weaken an assertion.** Q1 makes the gate STRONGER.
- **No `access_hash` VALUE, session value, or DB password.** `access_hash` as a column name is fine.
- Dial ratchet: you add no migration, so both pins stay 34.
- Zero regex in `src/` outside the allow-list — you add nothing under `src/`.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags. Wrong order makes timeout eat the flag (exit 125).
- Stage explicit paths; NEVER `git add -A`. Commit on top of `f523b661` — do not amend.
- **Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.** Operator-only, never automated.

## Tests you must run and report

- `timeout -k 10 400 vendor/bin/phpunit tests/Schema/RelationGraphIsCurrentTest.php`
- **the three Q1 mutation proofs** — each must now go RED, with output
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — must stay 0 errors
- `timeout -k 10 1800 vendor/bin/phpunit` — whole suite. `tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php:148` is a KNOWN pre-existing load-sensitive flake; report it if it fires, do not fix it.
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`
- `timeout -k 5 120 php bin/standalone-smoke.php`
- re-run the generator and confirm it is byte-identical to the committed doc

APPEND a "Round 1 fix" section to the SAME report: per finding, what changed with file:line, the covering test, the command, its output, and the three Q1 RED proofs.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, per-finding addressed/open, and the three Q1 RED proof outputs. Under 18 lines.

I'll start by reading the report and the relevant files.

Now the generator (Q6, Q7):

Now Q1 — the strengthened gate:

Now the reflection helpers:

Now the claimed-row parsers and the property:

Now the three Q1 mutation proofs:

Now the spec edits (Q2, Q3, Q4) — line-count-neutral:

Now Q5 — the gap-doc corrections:

Now the full gates:

Now append the Round 1 section to the report and commit:

**Status:** COMPLETE — all 7 findings addressed. **Commit:** `844c95d9` (parent `f523b661`, no amend); worktree clean; report Round-1 section appended.

**Tests:** self-check 6 tests/15 assertions OK; three named suites 660 tests/20634 assertions/0 errors; whole suite 4036/44547/0 failures (StreamSocket flake did not fire); phpstan L5 `[OK] No errors`; standalone-smoke exit 0; credential guard exit 0; regenerate byte-identical (`1a6788ee…`, `--check` exit 0); dial pins 34/34.

**Per finding:** Q1 addressed (3 new tests; +3 tests/+8 assertions, none weakened). Q2 addressed (`spec:152` one-for-one). Q3 addressed (both, line-count-neutral). Q4 addressed (measured disjoint 45+6+2+1+1=55). Q5 addressed (all 3, line-count-neutral). Q6 addressed (measured multi-constraint set published in Honest limits). Q7 addressed (dead `$indexes` loop dropped + Method claim corrected). None open. Spec hunks in1–1023: only `-152/+152`, `-155/+155`; six citations hash-identical.

**Q1 RED proofs:**
```
(A) invert 1:1<->1:N (2 sites) -> | 1:1 36 · 1:N 189 |
  There were 2 failures:
  1) test_the_graphs_link_kind_and_cardinality_rows_match_an_independent_reflection
     the graph's "relations by cardinality" is not what an independent reflection of the same DDL says
  2) test_every_graph_row_matches_an_independent_derivation
     tf_users_color: cardinality is `1:N` in the graph, `1:1` by reflection …  [224 rows]
  Tests: 6, Assertions: 13, Failures: 2.

(B) revert FK count to per-column PRAGMA rows -> | … BY `tf_*` tables … | 129 |  … all 270 tables | 130 |
  There was 1 failure:
  1) test_the_graphs_constraint_counts_match_a_fresh_grouped_measurement
     the graph's "constraints declared by tf_* tables" is not the grouped reflection — if it equals
     the PRAGMA row count, the graph is counting columns and not constraints
     Failed asserting that 129 is identical to 54.

(C) destroy soft-parent inference -> | fk 54 · soft 0 · root 216 |  | 1:1 35 · 1:N 19 |
  There were 2 failures:
  1) test_the_graphs_link_kind_and_cardinality_rows_match_an_independent_reflection
     the graph's "relations by link kind" is not what an independent reflection of the same DDL says
  2) test_every_graph_row_matches_an_independent_derivation
     tf_attach_menu_bots_icons: parent is `—` in the graph, `tf_attach_menu_bots` by reflection …
```
