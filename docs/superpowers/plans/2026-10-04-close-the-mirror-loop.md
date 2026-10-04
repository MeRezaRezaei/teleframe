# Close the Mirror Loop — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Finish the mirror-writer-integrity plan's residue, correct the foreign-key plan's stale authority figures and its one green-for-the-wrong-reason gate, and land the 265 tenant foreign keys that are currently uncommitted — leaving the tree green and the next plan's inputs trustworthy.

**Architecture:** This plan does **not** build the 119 single-parent foreign keys. It closes the loop on work already in flight: an orphaned 579-line migration is sitting uncommitted, two plans carry numbers measured against a schema that has since moved, and the previous plan left a residue list that was never worked. Every task here is a *correction or a landing*, not a new subsystem. The FK build-out is a separate plan (see "Scope Check").

**Tech Stack:** PHP 8.3, Laravel 11, PHPUnit 12, MySQL 8.4.11 (prod + gate), SQLite (default test engine), Postgres 17 (CI only).

**Spec:** `docs/verbatim-goals.md` Cycle 45 ("Also owed" section) · `docs/decisions.md` D-001…D-013 · `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md` (the first plan, now complete) · `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md` (the next plan, whose inputs this plan repairs)

---

## ⚠️ OPERATOR INPUT — READ BEFORE EXECUTING

The operator said they have justifications for this plan. **If any of the three decisions below is one you would overturn, say so before Task 1** — each is cheap to change now and expensive after Task 1 lands.

| # | Decision this plan makes | Where it is recorded | Why |
|---|---|---|---|
| 1 | **Two lying commit messages are recorded, not rebased.** `5c02b9e0` claims a rename `inserted` → `placed` that never happened and self-contradicts on cursor advancement; `0aeeafc6` quotes an unreproducible `698/927` baseline. Both are **unpushed**, so amending is possible — but 24 commits stack on `5c02b9e0` and the worktree is shared with live lanes. | `docs/decisions.md` D-013 | Trading 25 commits of rebase risk to fix two prose paragraphs is a bad deal. The **code is correct**; only the prose is wrong. |
| 2 | **The 119 single-parent FKs are a SEPARATE plan, not a task here.** | "Scope Check" below | 119 constraints across ~40 families is its own sub-project with its own dial gates. Folding it in would make this plan unreviewable. |
| 3 | **Task 1 secures the orphaned migration BEFORE anything else.** | Task 1 | 579 uncommitted lines are the single largest thing at risk of loss in this repo right now. |

If you overturn (1), the change is `git rebase -i` over `5c02b9e0..HEAD` with two reworded messages — and **no lane may be live in the worktree when you do it.**

---

## State at handoff — verified 2026-10-04

Run Task 0 to confirm this still holds before trusting any of it.

```
HEAD                    1e4b90a1  docs(decisions): D-006's caller clause RETRACTED; D-013 …
Unpushed commits        26        (5c02b9e0 .. 1e4b90a1 — none on any remote)
Tracked migrations      40
Dial pins (committed)   40        CURATED_DIAL_COUNT, MySqlDialPortabilityTest.php
                        40        assertLessThanOrEqual, ShipDialGoldenTest.php
Gates at cf0a7666       697 tests / 25160 assertions / 0 failures / 2 skipped  (Schema+Ingest+Mirror)
                        142 tests /   656 assertions / 0 failures              (Console+Backfill+Live)
                        phpstan level 5: no errors
```

### Uncommitted work in the tree — THE most fragile thing here

```
 M  tests/Schema/MySqlDialPortabilityTest.php        pins moved 40 -> 41
 M  tests/Schema/ShipDialGoldenTest.php               pins moved 40 -> 41
 M  docs/agent-registry.md                            ledger, yours
 ?? src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php   579 lines
 ?? tests/Schema/Mirror/TenantAccountForeignKeyTest.php
```

The pins are at **41** and the 41st file is the untracked `000700`. That is self-consistent, but it is **uncommitted** — and per D-012, an untracked migration sitting in the tree is exactly what made a generated file encode uncommitted foreign keys earlier today.

---

## Scope Check

This plan covers **two** things that are genuinely independent:

1. **Close the writer-integrity residue** (Tasks 3–6) — correcting falsified numbers and closing an unenforced hazard class in code that already exists.
2. **Repair the FK plan's inputs and land the in-flight tenant FKs** (Tasks 1–2) — one orphaned migration plus two stale documents.

They are bundled because **Task 1 is urgent and must land first**, and because both share the same gate surface (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`). Splitting them would mean touching those two pin files from two plans in sequence, which is how pins drift.

**Deliberately excluded:** the 119 single-parent FK build-out. That becomes `docs/superpowers/plans/2026-10-04-fk-single-parent-buildout.md`, written *after* Task 2 has refreshed the figures it depends on.

---

## Global Constraints

- **TDD, and the RED step is not optional.** Every task writes the failing test, runs it, watches it fail **for the right reason**, then implements. A test that was supposed to be red and came back green guards nothing — find out why before continuing.
- **Never weaken an assertion.** If an existing test encodes a defect, correct the FIXTURE and keep or raise the assertion strength, saying why in its docblock. Never `markTestSkipped` to get green.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Core/**` and `src/Teleframe/**` are strictly zero-regex. Prefer `str_contains` / `in_array` / `array_key_exists`.
- **A comment carrying an unmeasured number is a defect, not a style nit.** Every number published must come from a command you ran in this task, and you must say which.
- **A commit message is not evidence.** It is a claim about a diff, written by whoever wrote the diff, and nothing checks it. That is why `docs/decisions.md` exists. When your message states a number, state the command too.
- **Every command carries a real timeout**: `timeout -k <n> <secs> <cmd>` — the seconds go IMMEDIATELY after the flags, e.g. `timeout -k 10 300 vendor/bin/phpunit …`. Writing `timeout -k 5 php -l f` makes `timeout` consume `-l` and fail with exit 125. **Exit 124 is a named failure you report, never a silent retry loop.**
- **Generated artifacts are never hand-edited**: `src/Schema/Generated/**`, `src/Schema/schema/methods-*.json`, `src/Schema/skills/**`, and `docs/schema/mirror-relation-graph.md`. Regenerate with `php bin/generate-relation-graph.php` — **and regenerate from a CLEAN tree** (D-012).
- **Dial pins move together.** `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php` and `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php`. Never delete a pin. Adding or removing a migration moves **both**, with the reason written into **each** test's own comment.
- **A fix to an already-shipped migration lands in a NEW file.** `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php` ships in tags v1.3.0/v1.3.1/v1.3.2; `2026_09_29_000100` is in **no** tag and is safe to edit in place. Check with `git cat-file -e <tag>:<path>` before choosing.
- **Never print a session value, an `access_hash` VALUE, an API hash, or a DB password.** `access_hash` as a COLUMN NAME is fine.
- **Operator-only, never from an automated agent:** contacting Telegram, reading `.env`, and `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. Live evidence comes from `/tmp/nf5-discover.log`.
- **Long runs go to GitLab CI** via `glab` (host `gitlab.pubg-sell.ir`; set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command). Report `CI running (run N)` — never claim a pipeline is green without having observed it.
- **Commit per task. Stage explicit paths. Never `git add -A`** — it has already swept one lane's in-flight work into another's commit twice today.

---

## File Structure

| Path | Responsibility | Task |
|---|---|---|
| `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` | 265 tenant FKs → `telegram_accounts.user_id`. **Untracked, 579 lines.** | 1 |
| `tests/Schema/Mirror/TenantAccountForeignKeyTest.php` | The gate for the above. **Untracked.** | 1 |
| `tests/Schema/MySqlDialPortabilityTest.php` · `tests/Schema/ShipDialGoldenTest.php` | The two dial pins. | 1, 4 |
| `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md` | The next plan. Its authority figures are stale and one gate is green for the wrong reason. | 2 |
| `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php` | Carries four falsified numbers. | 3 |
| `src/Schema/Mirror/MirrorCatalog.php` | `load()` synthesises an entry absent from the JSON — every API-derived count is off by one. | 4 |
| `src/Schema/Mirror/MirrorFactWriter.php` | Files a UNIQUE violation into a bucket *named* foreign key. | 5 |
| `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` | The generic column-contract gate — the pattern to copy for Task 6. | 6 |

Nothing else changes. If you find yourself editing a file not in this table, you have crossed into the FK build-out — stop.

---

### Task 1: Land the orphaned tenant-FK migration

**Files:**
- Modify (already modified): `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`
- Add (already untracked): `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`, `tests/Schema/Mirror/TenantAccountForeignKeyTest.php`
- Modify: `docs/agent-registry.md`

**Interfaces:**
- Consumes: `33d16b65` (already landed) which made `telegram_accounts.user_id` `BIGINT UNSIGNED` — D-005 proved the ordering is **forced** (`ERROR 3780`), because `tf_*.account_id` is `unsignedBigInteger` and the parent was signed.
- Produces: 41 tracked migrations, both pins at 41, a green `RelationIntegrityTest`.

- [ ] **Step 1: Re-orient, and confirm the handoff state still holds**

```bash
cd /home/me/Documents/projects/teleframe
timeout -k 5 30 git log --oneline -3
timeout -k 5 30 git status --short
timeout -k 5 30 git ls-files src/Laravel/Migrations/*.php | wc -l   # expect 40
timeout -k 20 60 grep -n "CURATED_DIAL_COUNT = " tests/Schema/MySqlDialPortabilityTest.php
```

Expected: HEAD `1e4b90a1`; the five dirty/untracked paths listed under *State at handoff*; **40** tracked; pin reads **41**.

**If HEAD has moved past `1e4b90a1`,** another lane committed. Re-read the *State at handoff* section against reality before continuing — do not assume the numbers above still hold.

- [ ] **Step 2: Read the migration before you trust it**

```bash
timeout -k 5 30 sed -n '1,60p' src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php
timeout -k 5 30 grep -c "foreignId\|foreign(" src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php
```

It must declare **265** constraints, each `ON DELETE CASCADE`, each pointing at `telegram_accounts.user_id`. If the count differs, the pin movement is wrong — stop and report.

- [ ] **Step 3: Confirm the ordering precondition actually holds in the shipped DDL**

```bash
timeout -k 20 60 grep -n "user_id" src/Laravel/Migrations/*telegram_account* 2>/dev/null | head -5
timeout -k 20 60 grep -rn "unsignedBigInteger('account_id')" src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php | head -2
```

`user_id` must read **unsigned** and `account_id` must read **unsigned**. D-005 measured on MySQL 8.4.11 that a signed parent makes the constraint **uncreatable**, not merely inadvisable.

- [ ] **Step 4: Run the gate RED-first — confirm the test actually fails without the migration**

The migration is already on disk, so move it aside rather than deleting it:

```bash
timeout -k 5 30 mv src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php /tmp/parked-000700.php
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/TenantAccountForeignKeyTest.php
```

Expected: FAIL. **If it passes, stop** — the gate cannot fail, so it guards nothing, and that is a worse finding than the one you were sent to fix.

- [ ] **Step 5: Restore, and confirm it goes GREEN**

```bash
timeout -k 5 30 mv /tmp/parked-000700.php src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/TenantAccountForeignKeyTest.php
```

Expected: PASS.

- [ ] **Step 6: Verify both pins agree with disk, and that the count is 41**

```bash
timeout -k 5 30 ls src/Laravel/Migrations/*.php | wc -l                        # expect 41
timeout -k 20 60 grep -n "CURATED_DIAL_COUNT = " tests/Schema/MySqlDialPortabilityTest.php   # expect 41
timeout -k 20 60 grep -n "assertLessThanOrEqual(41" tests/Schema/ShipDialGoldenTest.php
```

Read the **reason comment** already added to `MySqlDialPortabilityTest.php` — it records that MySQL's 64-character identifier cap was measured one character at a time (64 accepted, 65 refused) and that the constraints live inside `Schema::table` so rule 4's primary-key sub-rules do not apply. **Verify that reasoning still holds** rather than trusting it.

- [ ] **Step 7: Regenerate the relation graph — from a CLEAN tree (D-012)**

```bash
timeout -k 5 30 git status --short          # must show ONLY the five paths above
timeout -k 10 200 php bin/generate-relation-graph.php
timeout -k 5 30 git diff --stat docs/schema/mirror-relation-graph.md
```

The graph will now report **265** `tf_*` tables with FK instead of 53. **That number is the point of this task** — it is the first time the tenant FKs are counted rather than intended.

**If `git status` shows anything else, park it first.** Regenerating in a tree holding another lane's untracked migration is exactly the near-miss D-012 records.

- [ ] **Step 8: Run the gates**

```bash
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
timeout -k 5 300 php bin/scan-credentials.php
timeout -k 5 300 php bin/standalone-smoke.php
```

Report exact counts. **Known prior art:** `RelationGraphIsCurrentTest` has been red on committed HEAD twice today, both times from a stale generated stamp — if it fails, regenerate, do not hand-edit.

- [ ] **Step 9: Commit — explicit paths**

```bash
git add src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php \
        tests/Schema/Mirror/TenantAccountForeignKeyTest.php \
        tests/Schema/MySqlDialPortabilityTest.php \
        tests/Schema/ShipDialGoldenTest.php \
        docs/schema/mirror-relation-graph.md \
        docs/agent-registry.md
git commit -m "fix(schema): 265 tenant foreign keys -> telegram_accounts.user_id

D-005 measured on MySQL 8.4.11 that the ordering is FORCED, not advisory: with
telegram_accounts.user_id signed, ERROR 3780 makes the constraint uncreatable.
33d16b65 already made the parent BIGINT UNSIGNED; this lands the children.

Dial pins 40 -> 41 together, each with its own reason. The generated relation
graph is regenerated in THIS commit (D-012) so the tenant FKs are counted, not
intended."
```

---

### Task 2: Repair the foreign-key plan's authority figures and its wrong gate

**Files:**
- Modify: `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md`

**Interfaces:**
- Consumes: Task 1's regenerated `docs/schema/mirror-relation-graph.md` (265 FK-bearing tables).
- Produces: a plan whose every number is reproducible from a command, and whose example gate fails for the right reason.

- [ ] **Step 1: Establish the plan's figures are stale, with evidence**

```bash
timeout -k 20 60 grep -nE "all 34 migrations|\| \`root\` \||\| \`fk\` \||\| \`soft\` \|" \
  docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md
```

The plan's authority line cites **34** migrations. Task 1 leaves **41**. Every downstream figure — 266 `tf_*` tables, 53 with FK, 171 soft, 119 single-parent — was measured against 34.

- [ ] **Step 2: Re-measure the three buckets from the regenerated graph**

```bash
timeout -k 10 200 php bin/generate-relation-graph.php
timeout -k 5 60 grep -nE "migration files executed|tables created|with at least one FOREIGN KEY|soft" \
  docs/schema/mirror-relation-graph.md | head -12
```

Record the four numbers with the command that produced each. **Do not transcribe the plan's old figures and do not estimate** — if a bucket cannot be derived from the generated graph, say so rather than publishing a number you did not measure.

- [ ] **Step 3: Fix the gate that is green for the wrong reason**

The plan's Task 1 gates on an orphan insert into **`tf_messages_reply_markup_rows`** raising. Measured: that table is the **parent** half and declares **no** foreign key — only `…_buttons` is constrained. Its row carries `parent_position`, a column belonging to the buttons table, so the insert raises on `no column named parent_position` and `expectException(QueryException::class)` is satisfied **without any constraint being consulted**.

```bash
timeout -k 20 60 grep -n "Schema::create('tf_messages_reply_markup_rows'" -A 14 \
  src/Laravel/Migrations/*.php | head -20
timeout -k 20 60 grep -n "reply_markup_rows" docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md
```

Replace the example with a genuinely constrained table — **`tf_messages_entities`** is the candidate, and **verify it declares a FK before you name it.** Then state in the plan why the original was wrong, so the next reader does not restore it.

- [ ] **Step 4: Fix the "every table is in one bucket" framing if the re-measurement contradicts it**

The plan opens by saying "213 tables have no FK **overstates** the work". Keep that correction — it is right in kind — but re-derive its number.

- [ ] **Step 5: Commit**

```bash
git add docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md
git commit -m "docs(plan): re-measure the FK plan against 41 migrations; fix a gate green for the wrong reason

Its authority line cited the executed DDL of 34 migrations, so every figure
downstream (266 tables / 53 fk / 171 soft / 119 single-parent) was measured
against a schema that has since moved. Re-derived from the regenerated graph.

Its Task 1 gate names tf_messages_reply_markup_rows, which declares NO foreign
key - it is the parent half. The insert raises on a missing column, so the
expectation passes without a constraint being consulted. Replaced, with the
reason recorded so it is not restored."
```

---

### Task 3: Correct the four falsified numbers in `MirrorDeclaredSourcesPlaceRowTest`

**Files:**
- Modify: `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php`

**Interfaces:**
- Consumes: nothing. Independent of Tasks 1–2.
- Produces: a test file whose every count is measured, and which no longer contradicts `UNPLACEABLE_KEY_TABLES`.

- [ ] **Step 1: Re-measure all four, individually**

```bash
timeout -k 5 30 php -r '$r=json_decode(file_get_contents("src/Schema/schema/mirror-catalog.json"),true,512,JSON_THROW_ON_ERROR);
$e=0;$w=0; foreach($r as $t=>$d){ if(!empty($d["sources"])){ $e+=count($d["sources"]); $w++; } }
echo count($r)." tables, $w edge-bearing, $e source entries\n";'
```

Expected: **36 tables, 29 edge-bearing, 37 source entries.**

- [ ] **Step 2: Correct `:383` — "twenty-one edges rather than five"**

→ **thirty-seven edges across twenty-nine edge-bearing tables.** The "five" baseline is real and stays; only the count was wrong.

- [ ] **Step 3: Correct `:26` — "Thirty-four tables shipped with no edge"**

→ **36**, and say that **zero of 36** carried a `sources` key at all at first commit `07aef20`.

- [ ] **Step 4: Correct `:440-447` — "the actions edge was REVERTED"**

It never was. `mirror-catalog.json:955-963` declares `key`, `keyFrom` **and** `sources` for `tf_message_actions`, and a real `messageService.action` payload places with **zero clues**. The allow-list decision that followed is recorded in `UNPLACEABLE_KEY_TABLES` (`tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`) — **cite the constant name, not a line number**, since that file moves.

- [ ] **Step 5: State the counting method where each number lives**

The discriminator matters: `grep -c '= MessageMedia;'` returns **21** because `messages.uploadMedia` and `messages.uploadImportedMedia` also return that type; `grep -c '^messageMedia'` returns **19**. Also: `MirrorCatalog::load()` **synthesises** `tf_messages_service`, absent from the JSON — so **any count taken from the API is off by one** (Task 4 fixes the cause). Label each count *JSON* or *API*.

- [ ] **Step 6: Run it, then commit**

```bash
timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php
git add tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php
git commit -m "test(mirror): correct four falsified counts, each re-measured

'twenty-one edges' is 37 across 29 tables; 'thirty-four tables' is 36; and the
tf_message_actions edge was never REVERTED - the catalogue declares key, keyFrom
and sources, and a real messageService.action places with zero clues.

Each count now names its method, because '= MessageMedia;' returns 21 (it also
matches two methods' return type) where '^messageMedia' returns 19."
```

---

### Task 4: Close the `MirrorCatalog::load()` off-by-one

**Files:**
- Modify: `src/Schema/Mirror/MirrorCatalog.php`
- Test: `tests/Schema/MirrorCatalogShipsInMigrationsTest.php`

**Interfaces:**
- Consumes: Task 3's note that API counts are off by one.
- Produces: `tableNames()` equal to the JSON's table count, or a documented, asserted reason why it differs.

- [ ] **Step 1: Prove the divergence**

```bash
timeout -k 5 30 php -r 'require "vendor/autoload.php";
$c=json_decode(file_get_contents("src/Schema/schema/mirror-catalog.json"),true);
echo "json tables: ".count($c)."\n";'
```

`MirrorCatalog::load()` reports **37**. `array_diff($catalog->tableNames(), array_keys($json))` yields exactly `['tf_messages_service']`.

- [ ] **Step 2: Decide whether synthesis is correct**

It may well be deliberate. Read the `load()` comment and `EveryCataloguedTableIsReachableTest.php` before changing anything.

- [ ] **Step 3: Either remove it, or make the divergence explicit and asserted**

If it stays: `load()` must document why, and a test must assert `tableNames()` is `json keys + ['tf_messages_service']` — so the next reader gets a number they can trust. **If you remove it, check whether any consumer depends on the entry** before you do.

- [ ] **Step 4: Commit**

---

### Task 5: Decide whether a UNIQUE violation belongs in a bucket named `fkClues`

**Files:**
- Modify: `src/Schema/Mirror/MirrorFactWriter.php`
- Modify: every consumer you prove needs changing
- Test: `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php` (read-only unless you change the shape)

**Interfaces:**
- Consumes: `7c8498c5`, which added a UNIQUE arm and filed it in `fkClues` with the wart acknowledged in-comment.
- Produces: a decision with evidence — **possibly "cosmetic, leave it".**

- [ ] **Step 1: Enumerate the consumers and classify each**

`grep -rn "fkClues" src/` — for each site record what it does and whether a distinguishable bucket would change it. Four sites iterate `TfIngestClue::buckets()`; the rest name buckets explicitly. **Report the counts plainly, including if most are benign.**

- [ ] **Step 2: Establish the real cost — where the ledger is terminally read**

Force a real UNIQUE violation and render the clue at each terminal surface: `IngestGateCommand`'s warn loop, `BackfillCommand`'s three `mirror FK clue:` loops, `UpdateIngestor`'s log. **Is a duplicate byte-identical to a missing parent anywhere a human reads it?** If every consumer already renders the driver message — which *does* say `Duplicate entry … for key …` — the wart is cosmetic.

- [ ] **Step 3: Act on your finding**

- **Cosmetic** → change no code; record the finding and what would make it non-cosmetic.
- **Costly** → give UNIQUE its own bucket and update every consumer you identified, **proving each still handles the new shape** (a consumer that ignores an unknown bucket silently drops its clue, which is worse than the wart).

- [ ] **Step 4: Commit — or commit nothing and report**

---

### Task 6: Gate the hazard that six untracked tables would wake

**Files:**
- Create: `tests/Schema/Mirror/CataloguedTablesCarryNoNonPrimaryUniqueIndexTest.php`
- Read-only: `src/Schema/schema/mirror-catalog.json`

**Interfaces:**
- Consumes: nothing.
- Produces: a gate that fails the day a catalogued table grows a second unique index.

- [ ] **Step 1: Write the failing-shaped gate first**

The hazard: MySQL's `on duplicate key update` fires on **any** unique key. `upsert()` (Task 1 of the *first* plan) therefore relies on the conflict target being the only unique key. Six shipped tables carry a non-primary unique index — `telegram_accounts`, `telegram_apps`, `tf_backfill_cursors`, `tf_store_backup_runs`, `tg_update_routing`, `tl_user_bindings`. **None is catalogued today.** If one ever is, `upsert()` silently **UPDATEs** the colliding row instead of raising, turning a detectable error into a silent wrong write.

- [ ] **Step 2: Confirm all six are genuinely uncatalogued**

```bash
timeout -k 5 30 php -r '$d=json_decode(file_get_contents("src/Schema/schema/mirror-catalog.json"),true);
foreach(["telegram_accounts","telegram_apps","tf_backfill_cursors","tf_store_backup_runs","tg_update_routing","tl_user_bindings"] as $t)
  echo $t, ": ", isset($d[$t])?"CATALOGUED":"not catalogued", "\n";'
```

- [ ] **Step 3: Prove the gate bites before trusting it**

Add a bogus catalogued table carrying a non-primary unique index and confirm the gate fails; then remove it. A gate never observed failing is not a gate. **Write it over the executed schema via `ShippedStoreSchema::capsuleFor()`, and over every catalogued table — not over a list you typed.** A test named at the six tables you happen to know about catches only those six; that is the mistake D-010 records.

- [ ] **Step 4: Commit**

```bash
git add tests/Schema/Mirror/CataloguedTablesCarryNoNonPrimaryUniqueIndexTest.php
git commit -m "test(mirror): gate that no catalogued table carries a non-primary unique index

upsert() relies on its conflict target being the ONLY unique key, because MySQL's
on duplicate key update fires on any of them. Six shipped tables carry a second
unique index and none is catalogued today; cataloguing one would turn a detectable
duplicate into a silent wrong write. The gate is written over every catalogued
table, not over the six we happen to know about (D-010)."
```

---

### Task 7: Independent verification of this whole plan

**Files:**
- Modify: `docs/decisions.md` (append), `docs/verbatim-goals.md` (check-mark Cycle 45's "Also owed")
- Create: nothing

**Interfaces:**
- Consumes: every commit Tasks 1–6 produced.
- Produces: **DONE-AS-INTENDED** or **ANOTHER-PLAN-NEEDED**, plus the next goal.

- [ ] **Step 1: Dispatch a verifier that wrote none of it**

It must: reproduce the overwrite rather than trust the gate; **revert each fix and confirm its gate fails**; check every commit message against its own diff; and run the gates **from a clean `git worktree` of HEAD**, not the shared tree — a dirty tree produced 4 spurious failures today that looked real.

- [ ] **Step 2: Record the verdict honestly, including what it refuted**

The last verifier found a false clause in **my own** D-006 and two lying commit messages I had not caught. Assume this one will too. **Retract in place rather than editing history** — that is D-013's standing decision.

- [ ] **Step 3: Extract the next goal**

Per the ladder, the next rung is the FK build-out. Write it into `docs/verbatim-goals.md` and check off Cycle 45's residue.

---

## Self-Review

**1. Spec coverage.** Cycle 45's "Also owed" lists four items and a hazard. `:383`/`:26`/`:440-447` → **Task 3**. The `MirrorCatalog::load()` off-by-one → **Task 4**. The `fkClues` wart → **Task 5**. The six unique-index tables → **Task 6**. Cycle 45's two headline defects (silent loss, uncaught fatal) were already fixed and verified in the prior cycle — **Task 7 re-verifies them rather than re-doing them.** The FK plan's stale figures and wrong gate → **Task 2**. The uncommitted migration → **Task 1**. No gap.

**2. Placeholder scan.** Every task carries literal commands with literal expected values. The two places that defer a judgement — Task 4 (remove or document the synthesis) and Task 5 (cosmetic or costly) — do so because **the answer is a measurement, not a preference**, and each names the measurement that settles it. Neither defers a decision the plan could have made.

**3. Type consistency.** `CURATED_DIAL_COUNT` / `assertLessThanOrEqual` are the two real pin names, used consistently in Tasks 1, 2, and 4. `UNPLACEABLE_KEY_TABLES` is named by constant, never by line. `tableNames()` is the real `MirrorCatalog` accessor. `ShippedStoreSchema::capsuleFor()` is the harness used in Tasks 3 and 6.

**4. One thing this plan deliberately does not do.** It does not build the 119 FKs, and it does not re-run any live measurement — no agent contacts Telegram. Both are stated in *Scope Check* and in the constraints rather than left to be discovered.

## What this plan does NOT deliver

- **The 119 single-parent foreign keys.** That is the next plan, written after Task 2 refreshes its inputs.
- **Any live-traffic verification.** Every number here comes from the executed DDL, the generated graph, or a recorded log. Only the operator can re-measure against real Telegram traffic.
- **`UpdateStored` firing on a destroying write.** Judged acceptable-with-a-record by the verifier, and recorded at `MirrorUpdateIngester.php:67-85`. Turning `inserted` into a row count would emit *fewer* events for work that did happen.
- **The two lying commit messages, rewritten.** Recorded in D-013 instead; see the *Operator input* table if you want that overturned.
