You are an IMPLEMENTER for Task 5.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe (PHP 8.3 / Laravel 11 / PHPUnit 12).

READ FIRST — your requirements:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-5.1-brief.md

## Why this task exists

The operator ordered, verbatim: *"it must have all the correct relations and models and migrations and analysis in the repo in advanced."* Today it is not, and the gap is measured.

**What exists:** `docs/schema/model-relation-gap.md` — genuinely good, `file:line`-cited, honest about its own limits.

**What is missing, all measured:**
- **No relation graph and not one diagram.** Zero `erDiagram`, zero mermaid anywhere in `docs/`, `README.md`, or `AGENTS.md`. Cardinality is conveyed only in prose.
- **~80 of ~266 tables were never analysed** — the doc concedes it.
- **The spec promises an integrity guarantee the schema does not provide.** `docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md:155` reads *"FOREIGN KEY constraints: **on, enforced** — the mirror must never allow orphan facts."* I measured it against the EXECUTED shipped DDL just now:
  ```
  tf_ tables created:                    266
  tf_ tables WITH at least one FK:        53
  tf_ tables WITHOUT any FK:             213
  ```
  (The plan said "211 of 263" — the counts moved with this session's work. **Measure it yourself; do not transcribe my numbers either.**) An auditor who trusts that spec believes a guarantee that does not exist. This is the same defect class as the `tf_messages` key: **a document asserting a safety the code does not provide.**
- **The numbers CANNOT be obtained by reading the migrations naively.** FKs come from shared `Blueprint` helpers (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`), so `grep "->foreign("` UNDERCOUNTS. They must be MEASURED by executing the migrations and reflecting. This is why the brief requires a generator.
- **Discoverable from nowhere.** No row in `docs/index.md`, zero mentions in `README.md`, absent from `llms.txt`.

## Your deliverables

1. **`bin/generate-relation-graph.php`** — it must MEASURE, not grep: execute the shipped migrations in order (use the pattern in `tests/Store/ShippedStoreSchema.php`, which already boots the shipped DDL against in-memory sqlite), then reflect with `PRAGMA`/Doctrine for primary keys, indexes and foreign keys. That is the only way to see FKs emitted from shared helpers. Emit per table: parent, join columns, cardinality (`1:1` / `1:N`), FK-or-not, and whether the parent link is polymorphic or soft. Plus at least one mermaid `erDiagram` for the core families (`tf_messages`, `tf_dialogs`, `tf_users`, `tf_chats`/`tf_channels`). Header every generated file with `measured at commit <sha>` so staleness is visible.
2. **`docs/schema/mirror-relation-graph.md`** (generated).
3. **`tests/Schema/RelationGraphIsCurrentTest.php`** — the self-check: count the tables the generator claims vs the tables the shipped migrations actually create, and assert they are equal. Without it the graph rots silently — which is exactly how `model-relation-gap.md` came to report a fixed defect as open two hours after the fix.
4. **Correct the spec's false claims.** `:155` (the FK guarantee) must either become reality or state honestly which relations are enforced in the database and which in application code. **Do not leave a guarantee the schema does not provide.** Note `:96` has ALREADY been corrected (the "disjoint id spaces" premise) — read it, and do not re-litigate it.
5. **Make it discoverable**: a row in `docs/index.md`, a line in `README.md`, the path in `llms.txt`.

## MEASURED state

- HEAD `59d45640`, working tree CLEAN. `tests/Console tests/Ingest tests/Schema` = 654 tests / 20619 assertions / 0 errors, 1 pre-existing skip. phpstan level 5 clean.
- 34 migration files; both dial pins at 34 (`CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php:134`, `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php:135`).
- Whole suite is 4030 tests with ONE pre-existing load-sensitive wall-clock flake at `tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php:148` (asserts `elapsed < 2.0`, trips ~2.02s under parallel load, passes standalone). **Not yours — report it if it fires, do not fix it.**
- `docs/verbatim-goals.md` is the tracked verbatim goals archive: you may ADD to it, never rewrite history in it.

## Constraints

- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Your generator is `bin/`, outside `src/`, so regex is permissible there — but a generator that greps is the failure mode the brief names, so do not.
- **Never weaken an assertion.** Comment density with a CORRECT measurement is a REQUIREMENT — a comment carrying a wrong number is a defect, and this session has found many. **Every number in the generated graph and in your prose must be one you measured in this task**, with the command that produced it.
- **If you edit a file's header, RE-RESOLVE every `file:line` citation pointing into that file** — editing a header shifts the lines and manufactures staleness. Several rounds in this plan were spent on exactly that.
- **No `access_hash` VALUE, session value, or DB password.** `access_hash` as a column name is fine.
- Dial ratchet: you add no migration, so both pins stay 34.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags. Wrong order makes timeout eat the flag (exit 125).
- Stage explicit paths; NEVER `git add -A`. Commit on top of `59d45640` — do not amend.
- **Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate` / `teleframe:daemon`.** Operator-only, never automated.

## Honest partial completion

A partly-done task reported honestly is acceptable; one reported done that is not, is a failure. `model-relation-gap.md` concedes ~80 tables were never analysed — Task 5.1's generator makes that VISIBLE rather than fixing it, and that is the accepted outcome. Say so plainly rather than implying the gap is closed.

## Report

WRITE YOUR FULL REPORT to:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-5.1-report.md
Include: the measurement commands and their raw output for every number you publish; the table/FK counts you measured and how they differ from the plan's; exactly what you changed in the spec and why each change is the honest one; and the discoverability edits.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, your MEASURED table/FK counts, what you changed in the spec, and anything you could not complete. Under 18 lines.

I'll start by reading the brief and the required context.

My measurement matches the brief. Let me look at the table landscape to design parent inference.

Now I'll write the generator.

Found it: line 370 ends with `,` where it needs `;`.

Two real bugs: unescaped pipes break the table, and over-eager polymorphic detection steals the parent link. Fixing both.

Now update the tally loop, the table columns, the link-kind table and the mermaid labels.

Now the mermaid section and the per-table rows.

Now an independent cross-check of the FK count via a different mechanism (sqlite_master DDL text, not PRAGMA).

Two independent mechanisms agree. Now the self-check test.

Now the self-check test.

Now verify the test actually fails when the doc rots — a green gate that cannot go red is worthless.

The gate goes red on both counts. Now the spec — but first I must find every citation pointing into it, since editing a line shifts everything below.

Before writing the correction I must measure every fact I'm about to assert.

Now the spec correction — line-count-neutral, so no `file:line` citation anywhere shifts.

Line count unchanged at 1023 — no citation shifts. Now append §7a at the end.

My citation `299999:36-38` resolves to the wrong content. Let me find the real lines.

Now add the measured correction to `model-relation-gap.md` (appended at the end, so its own line citations stay valid).

Now discoverability. Let me look at the three target files.

Now regenerate (the doc must reflect the final commit-independent state) and run the gates.

The `--check` gate is currently HEAD-sensitive, so any unrelated commit would break it. That is a gate that rots the repo. Fixing the provenance to the migrations themselves.

Let me prove the gate survives an unrelated commit, then run the full gates.

Now the full gates.

Full suite next (bounded) — the known flake matters for an honest report.

While that runs, let me write the report.

Suite is at 43%. Let me verify the diff and citation integrity while it finishes.

Proven: exactly one line replaced at `:155`, and 106 appended after `:1023`. No citation inside the original1–1023 range can have shifted. Let me verify the other edited files' citation integrity.

All edits are pure insertions. Checking the suite.

Full suite green: **4033 tests (4030 baseline + my 3), 44539 assertions, 0 failures**, known flake did not fire.

Now review the full diff before staging.

My expected-pipe count was wrong (8 columns → 9 pipes). Let me check properly: consistency *within* each table block.

All 4 markdown tables are structurally consistent. Verifying the mermaid diagrams parse and that no FK target is dangling.

All 5 diagrams well-formed (79 edges, every reference declared). Let me render one to confirm mermaid actually accepts the syntax.

Mermaid renders it — the syntax is valid, not just well-shaped. Let me verify the largest diagram too.

Both render. Now the final verification pass, then commit.

The gate survived the commit — the provenance design worked. Recording the sha in the report.

**Status: COMPLETE.** Commit `f523b661` (on `59d45640`, no amend). Report: `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-5.1-report.md`

**Tests:** full suite `4033 tests / 44539 assertions / 0 failures / 16 pre-existing skips` (baseline 4030 + my 3, none removed); `tests/Console tests/Ingest tests/Schema` = 657 (654+3), 20626 assertions (20619+7); phpstan level 5, credential guard, standalone smoke all exit 0. The known `StreamSocketReadTimeoutTest` flake did **not** fire.

**Measured counts** (cross-checked by two independent mechanisms — `PRAGMA` reflection and `sqlite_master` DDL text — which agreed exactly): 34 migrations executed → 270 tables, **266 `tf_*`**, **53 with ≥1 FK**, **213 with none**; **54** constraints declared by `tf_*` (55 by all 270; the extra is `telegram_accounts→telegram_apps`); 53 CASCADE / 1 RESTRICT / 1 SET NULL; 18 distinct targets; 45 of 55 vertical, all CASCADE; links fk 54 · soft 171 · root 45; 1:1 189 · 1:N 36; 67 tables polymorphic. Plan said 263/211 — mine are 266/213, same80.1% vs 80.2% ratio. Inbound for `tf_messages`/`tf_channels`/`tf_dialogs`/`tf_users`/`tf_chats` = 2/1/0/0/0, all five confirmed. I also found a trap the brief didn't name: my first probe read **129** FKs because `PRAGMA foreign_key_list` emits one row per *column*; the truth is 55.

**Spec:** `:155`'s "*on, enforced — never allow orphan facts*" replaced by a 1-line correction naming the number that disproves it, pointing at a new **§7a** appended at EOF giving the measured enforcement posture. I did *not* delete the sentence: §7's child-PK rule inherits its force from it, so deletion would have hidden the defect. I did not make it true either — that's ~200 constraints of dial work plus MySQL portability review, so it's stated honestly as incomplete. `:96`/`:149` untouched. Edits were line-count-neutral (verified: only hunk in the original 1–1023 range is `-155/+155`, plus one append) so all six external citations still resolve.

**Two things to review:** (1) I appended a §8 correction to `model-relation-gap.md` — outside the deliverable list, but its §1 method was grep and its numbers are now false (40→54 FKs, `tf_updates` inbound 1→17, and its §6 defect 1 is actually **fixed**); appended so its citations don't shift. (2) The test shells out to the generator for byte-identity; two other tests do their own independent reflection and are what would catch a broken generator.

**Not completed:** the 213 unconstrained tables remain unconstrained, the ~80 never-analysed tables are **still** never analysed (stated in both documents, not implied), and `MirrorFactWriter fkClues`/`PeerShapeTool` remain unverified — which §7a now names as the load-bearing open question.
