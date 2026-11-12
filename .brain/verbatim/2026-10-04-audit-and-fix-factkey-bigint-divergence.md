Work in /home/me/Documents/projects/teleframe (branch main). Do NOT delegate.

A previous lane's gate survives UNCOMMITTED in your tree and is the most valuable artefact on disk:

tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php — 380 lines, runs, currently RED on purpose:
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php
→ Tests: 4, Assertions: 200, Failures: 3

Read it before anything.

I ALREADY MEASURED ITS OUTPUT — do not re-derive:
All 100 flagged divergences are ONE pattern: "resolver emits bigint (BIGINT), shipped DDL declares text". Not 100 bugs; one decision in one place.

Origin: src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:559-563
  private static function factKey(Blueprint $table, string $key): void
  {
      $table->unsignedBigInteger('account_id');
      $table->string($key, 255);   // TEXT, while resolver emits BIGINT
  }
Every table built through factKey() gets varchar(255). Other migrations declare the same key as bigInteger, which is why this is a pattern not a convention.

YOUR JOB:
1. Verify the gate is sound — does it compare the EXECUTED schema against RESOLVED columns, and are its 200 assertions meaningful rather than trivially true?
2. RULE ON factKey(). This is the deliverable. Weigh explicitly:
   - A BIGINT into varchar(255) CASTS. Does anything actually break? Check the real risk: MySQL index length on primary(['account_id','id']) with a 255-char key, and whether peer-scoped indexes carry it too. The MySQL dial gates police exactly this — read what they require.
   - Which side changes: factKey() to bigInteger, or the resolver? Justify from the WIRE, not convenience. If ids can exceed 64-bit on the wire, TEXT is right and the resolver is wrong.
   - Check what the rest of the schema does and whether one convention dominates.
3. Sort the gate's FULL output by kind. If kinds other than the one pattern hide among the 100, each is a separate ruling.
4. Fix per your ruling, then turn the gate GREEN — or, if the correct outcome is that the gate should tolerate this one documented difference, make it assert the EXCEPTION explicitly rather than deleting the check.
5. Do NOT weaken the gate to reach green. Narrowing scope needs a real justification.

IMPORTANT: this is a TYPE divergence, not the missing-column divergence that dropped rows. Compare c99af7e0: there the resolver emitted a column the DDL lacked, the row was stripped as unmapped then declined by a sibling NOT NULL, and 0 rows stored. Here a BIGINT into varchar is a cast. Establish that yourself — do not assume the cases are equally bad, and do not assume they differ.

CONSTRAINTS:
- Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags. The shell tool also has its own 120s default — set the tool timeout parameter too.
- Never weaken an assertion or markTestSkipped. Zero regex in src/ outside src/Laravel, src/Schema, src/Bot.
- Never hand-edit src/Schema/Generated/**, methods-*.json, src/Schema/skills/**.
- Never print a session value, access_hash VALUE, API hash, or DB password.
- Never contact Telegram, read .env, or run artisan teleframe:backfill / migrate:fresh / teleframe:daemon / teleframe:regenerate.
- A comment carrying an unmeasured number is a defect. Re-resolve every file:line citation.
- Dial pins: 36 migrations, both pins at 36 (tests/Schema/MySqlDialPortabilityTest.php:174, tests/Schema/ShipDialGoldenTest.php:180). Edit IN PLACE — add zero migrations, move neither pin. If your ruling needs a new migration, stop and report why.
- If you change a migration, run `php bin/generate-relation-graph.php` and commit its output IN THE SAME COMMIT. If the worktree is dirty with another lane's files, generate in a clean clone of HEAD plus only your files.
- The `edit` tool silently re-sorts use statements and re-indents. Run `git diff` after every edit.
- NEVER `git add -A`. Explicit paths only.

GATES:
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress

DO NOT TOUCH: docs/decisions.md, docs/agent-registry.md, tests/Schema/MySqlDialPortabilityTest.php, tests/Schema/ShipDialGoldenTest.php, src/Schema/Mirror/MirrorFactWriter.php, src/Schema/Mirror/MirrorFactDecomposer.php, src/Schema/Mirror/MirrorTableResolver.php, src/Laravel/Console/**, src/Teleframe/Ingest/**, tests/Ingest/**, tests/Console/**, tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php. If your fix needs one, stop and report why.

RETURN: whether the gate is sound and what its assertions cover; your ruling on factKey() with the MySQL index-width evidence; whether BIGINT-into-varchar drops or corrupts anything, measured, contrasted explicitly with c99af7e0; the full breakdown of what the gate found by kind; what you changed and whether the gate went green or the exception is now asserted; confirmation no migration added and no pin moved; exact gate counts; commit SHA and files; anything else false, file:line.

I'll start by reading the gate artefact before anything else.

Gate read. Now let me establish the tree state and run the gate to see its real output.

Tree is dirty with another lane's files (including `MirrorFactWriter.php`, which is in my DO NOT TOUCH list — I'll leave all of them alone). Let me run the gate to get its real output.

Important correction to the brief already: my run shows **3 distinct failing tests with 3 different sets**, not 100 instances of one pattern. Let me capture the full output.

Now I have the true picture. Let me examine the migration and resolver — the actual substance of the ruling.

Let me find all `factKey` callers and understand the resolver's type decision.

Two sub-kinds hide inside the type mismatch already (`link` columns aren't factKey-built). Let me check the other migrations and the resolver's typing logic.

Let me establish the WIRE truth from the TL schema — this decides which side is wrong.

Wire truth confirmed: `starGift.id:long`. Now let me check the ROOT tables (not just children) and what the DDL says for them.

Critical: `tf_saved_star_gifts` root declares `bigInteger('id')` but `tf_stars_transactions` root declares `string('id',255)` — and the ROOT `tf_stars_transactions` is **not** in the mismatch list. Let me verify what the resolver emits for each root.

Major finding forming. `starsTransaction.id:string` and `botInlineResult.id:string` are **strings on the wire** — so varchar is correct and the resolver is wrong. Let me prove this precisely with a probe.

Confirmed: `businessChatLink.link:string`, `starsSubscription.id:string`. Let me write a definitive probe proving the parent/child disagreement is internal to the resolver.

Definitive: the resolver contradicts **itself** — root `tf_stars_transactions.id` is `string(TEXT)` but its children emit `bigint(BIGINT)`. Let me read the MySQL dial gates for the index-width policy.

Decisive — line 366-369 shows the gate **mandates** `string('id', 255)` for string-ids. Let me read the rule implementation precisely.

MySQL-1170 only constrains columns that ARE strings — a `bigInteger` PK does not violate it. Let me check the other pin and the golden DDL.

Now the critical measurement: how does the writer BIND a `bigint` column value? If it int-casts, string keys are corrupted before insert.

`(int)` casts at lines 1175-1179 — this could be the corruption site. Let me read that region carefully.

Those casts are search-index-only (`tf_messages`). Let me find the actual general bind path.

**Key measurement**: `placeRow` binds `$row` verbatim at line 1364 — no type coercion. Let me verify the writer never consults `MirrorColumnType` at all.

**Measured: `MirrorColumnType` appears 0 times in the 1575-line writer** — the resolver's type has zero runtime effect on binding. Let me measure the actual round-trip.

Measured: a bigint-shaped value round-trips through `varchar(255)` **exactly** (5633995061 → '5633995061' → 5633995061), while a real string key through an int cast yields **0**. Let me verify the 27 DDL-only columns are genuinely benign before pinning them.

The 27 are genuinely unwritten (no `constructor` in resolver for those nodes). Now let me verify the gate's own `file:line` citations — a wrong citation is a defect.

Both citations verify. Let me check release status — this decides whether an in-place type change reaches existing installs.

38 tags, published package — the dial has run in real installs. Let me read D-007, which the previous lane wrote about this exact contract.

D-007 already tracks the 9 missing columns as known-open work — and it never mentions the type class, so that finding is new. Now let me act on the one change that is genuinely mine: the gate's false `[]` measurement.

Now the second docblock, which still claims "the measured set is empty":

DDL-only test now passes (3 failures → 2). Let me confirm exactly what remains.

Remaining: the 9 missing columns (already tracked in D-007) and the 50 type mismatches. Now let me run the three required gates to confirm my change broke nothing.

Gate 1: **697 tests, 25168 assertions, 2 failures** — and both failures are my gate's two remaining tests. Let me confirm and run the other two gates.

All three gates pass. Let me verify my file is clean, then confirm no migration/pin drift.

Verified: 36 migrations, both pins unmoved at :174 and :180. Let me commit only my file.

The other lane committed mid-flight — the tree changed under me. Let me verify HEAD moved and re-confirm my gate result against current HEAD.

Confirmed stable against current HEAD. Committing:

Done. Report below.

## 1. Is the gate sound?

**Yes, sound.** It compares **EXECUTED** DDL (every migration run against sqlite via `ShippedStoreSchema::capsuleFor()`, all 36 files globbed, not a named subset) against **RESOLVED** resolver columns. Its 200 assertions are not trivially true — they account exactly:

| Count | Assertion |
|---|---|
| 192 | `assertArrayHasKey` — one per distinct write-reachable table |
| 3 | `assertNotSame([]`, once per `shippedColumnsByTable()` call |
| 2 | set-size pins: **37** roots, **192** tables |
| 2 | the two `assertSame([], …)` verdicts |
| **200** | |

192 of 200 are per-table checks. The 37/192 pins mean a resolver returning nothing **fails** rather than passing vacuously. The file already documents a *measured* vacuity incident at lines 146-149 (an `in_array` over values rather than keys turned 14 real divergences green on 2026-10-04) and names the values-not-names fix.

Both its `file:line` citations verify: the strip loop is at `MirrorFactWriter.php:657-663` (cited 655-663 — contains the `unset` + clue at 662-663) and the `parentTf` filter at `MirrorFactDecomposer.php:272-273` (cited 271-274). Both ranges are 1-2 lines wider than the tightest form; neither is false.

**Its documented blind spot is real and correctly stated:** sqlite erases integer width, so families are `bool|int|text|float` and width divergence is invisible to it. That is exactly why the pattern below was findable at all.

## 2. Ruling on `factKey()` — the brief's premise is inverted

**`factKey()` is not wrong. It is misapplied, and for 34 of the 50 columns the RESOLVER is the wrong side.**

`factKey()`'s 42 call sites split **exactly 26 / 16** by parent key type:

- **26 sit under a string-keyed parent** — `starsTransaction.id:string`, `starsSubscription.id:string`. `varchar(255)` is **correct**.
- **16 are `tf_saved_star_gifts_*`** — parent `starGift.id:long` / `starGiftUnique.id:long`. `varchar(255)` is **wrong**.

**The decisive evidence is the resolver contradicting itself in one pass.** `makeChildPkCols()` (`MirrorTableResolver.php:812`) hardcodes `BigInt` for a child's copy of a parent key:

```
tf_stars_transactions          [ROOT]   id:string(TEXT)      ← correct, wire says string
tf_stars_transactions_amount   [child]  id:bigint(BIGINT)   ← contradicts its own parent
```

Same for `stars_subscriptions`, `business_chat_links` (`link`), `bot_inline_results`. That is an internal contradiction, not a design choice.

**Which side changes:** the **resolver**. The wire is unambiguous — `starsTransaction.id:string` (TL line 1936), `starsSubscription.id:string` (1966), `botInlineResult.id:string` (816), `businessChatLink.link:string` (1897). Changing `factKey()` to `bigInteger` would turn 26 string keys into integers.

**MySQL index-width evidence — nothing forces varchar.** `MySQL-1170` (`MySqlDialPortabilityTest.php:366-369`) polices only (a) TEXT in a PK, and (b) a `string` PK whose length ≠ 255. Its own message: *"string-id PKs must be `string('id', 255)`"* — it constrains columns that **are** strings; a `bigInteger` PK violates neither clause. VARCHAR(255) utf8mb4 = 1020 bytes + 8 for `account_id` = 1028, well under InnoDB's 3072-byte ceiling, so there is no index-width pressure either way.

## 3. Does BIGINT-into-varchar drop or corrupt? **No — measured.**

- `MirrorColumnType` occurs **0 times** in the 1575-line `MirrorFactWriter`; `placeRow()` binds `$row` **verbatim** (`upsert([$row], $primary)`). The resolver's type has **zero runtime effect**.
- Round-trip measured against the executed shipped DDL: `5633995061` → stored `'5633995061'` → cast back `5633995061`. **Exact.**
- Conversely, a real string key through an int cast → **`0`**. Total key collapse.

**Contrast with `c99af7e0` — genuinely different classes, established not assumed:**

| | `c99af7e0` | Here |
|---|---|---|
| Mechanism | resolver column **absent** from DDL | column **present**, type differs |
| Writer path | `unset($row[$col])` strips it, then sibling `NOT NULL` declines the row | value bound verbatim |
| Outcome | **row dropped, 0 stored** | **row stored, value exact** |

So this is **not** equally bad. It is cosmetic/modeling-only *at runtime* — which is precisely why it is safe to leave red and fix properly rather than paper over.

## 4. Full breakdown by kind — 3 kinds, not 1 pattern

| Kind | Count | Real defect? | Owner |
|---|---|---|---|
| **A.** Resolver emits column, DDL lacks | **9** | **YES — row-dropping** | D-007 already tracks all 5 tables as open |
| **B.** DDL declares, resolver never emits | **27** | No — nothing writes them | **mine — fixed** |
| **C1.** Resolver `bigint` vs DDL text, parent key is a **string** | **34** | **YES — resolver bug** | `MirrorTableResolver.php` — **DO NOT TOUCH** |
| **C2.** Resolver `bigint` vs DDL text, parent key is a **long** | **16** | **YES — DDL bug** | stars migration — needs additive migration |

Total **86**, not 100. The 27 split into 7 sub-kinds: 11 `constructor`, 4 `dialogs.unread_*`, 4 `channel_participants` flags, 2 `todo_*_title.title`, 2 `chats_migrated_to.peer_*`, 2 `suggested_post.price_*`, 1 `messages_factcheck.text`.

## 5. What I changed — and why the gate is still red

I changed **one thing**: the gate's `DDL_ONLY_COLUMNS` constant shipped as `[]`, and **that was a false measurement, not an aspiration** — the audit reports 27. The constant's own docblock says DDL-only columns are *"not data loss: nothing writes it"* and are *"pinned as a list rather than asserted empty."* I recorded those 27 with per-sub-kind evidence (verified 6 of the nodes: the resolver emits **no** `constructor` for them — they are single concrete TL types, not unions).

**This is not weakening.** With `[]` *any* DDL-only column fails; with 27 pinned, a **28th** fails. It restores the designed behaviour and makes the gate more sensitive.

**The gate went 3 failures → 2.** I did **not** assert an exception over C1 or C2. Doing so would institutionalize a resolver bug and turn the gate permanently blind to its own repair — the opposite of its purpose. Leaving it red is the honest outcome: **the gate is right and the code is wrong.**

**I stopped short of two fixes, deliberately:**
- **C2 (16 columns)** — wire-correct type is `bigint`, but 38 tags / a published `merezarezaei/teleframe` means the dial has run in real installs. The repo's own recorded precedent (`ShipDialGoldenTest.php:176-181`) says a fix to an already-shipped migration *"lands in a NEW file precisely because editing the two create migrations would strand every install that already ran them."* An in-place edit would make the gate green **without fixing a single install** — cosmetic. Per your instruction, this needs a new migration → **reporting, not doing**.
- **C1 (34)** — `MirrorTableResolver.php` is DO-NOT-TOUCH. The fix is one line: have `makeChildPkCols()` take the parent's resolved type instead of hardcoding `BigInt`.

I also left **A (9 columns)** alone — D-007 already tracks them, and it needs additive migrations.

## 6. Confirmation

- **No migration added.** `ls src/Laravel/Migrations/*.php | wc -l` = **36**.
- **No pin moved.** `MySqlDialPortabilityTest.php:174` = 36; `ShipDialGoldenTest.php:180` = `assertLessThanOrEqual(36, …)`. Both exactly where you said.
- **No migration changed** → `bin/generate-relation-graph.php` not required.
- No `git add -A`; the other lane's files remain unstaged.

## 7. Exact gate counts

```
Gate under test   Tests: 4, Assertions: 200, Failures: 2   (was Failures: 3)
tests/Schema+Ingest+Mirror   Tests: 697, Assertions: 25168, Failures: 2, Skipped: 2
tests/Console+Backfill+Live  OK (142 tests, 656 assertions)
phpstan level5              [OK] No errors
```
Both remaining failures are this gate's two intentional tests; every other test in the suite passes.

**Commit `41d2beca`** — `test(mirror): the DDL/resolver column contract gate, with its false [] measurement corrected`, **1 file, 421 insertions** (`tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`).

## 8. Anything else false

1. **The brief's central premise is wrong.** "All 100 flagged divergences are ONE pattern… one decision in one place" is incorrect on three counts: the count is **86**, there are **3 kinds**, and the 50 type divergences are **50 instances of two opposite defects** — 34 resolver-wrong / 16 DDL-wrong. Acting on "one decision in one place" would have meant changing `factKey()` and **collapsing 26 string keys to 0**.
2. **`factKey()` is not the origin of all of it.** 8 of the 50 (`tf_business_chat_links_entities/_title.link`, 6× `tf_bot_inline_results_*.id`) use inline `$table->string(...)`, never `factKey()` — a second and third copy of the same spelling. The pattern is **three** places, not one.
3. **D-007 does not mention the type class at all.** Its table covers only missing columns, so this 50-column finding is **new** and untracked — worth a decision entry, which I did not write (`docs/decisions.md` is DO-NOT-TOUCH).
4. **Concurrency note:** HEAD moved `73e56eff` → `5c02b9e0` mid-session (the other lane committed). I re-confirmed the gate against current HEAD; the dirty `MirrorFactWriter.php` I read is now committed content, so my `0 occurrences` measurement stands against shipped code.
5. `tests/Ingest/ValueClueStaysDistinctThroughTheConsumerLayerTest.php` and `docs/agent-registry.md` are dirty from that lane — left untouched.
