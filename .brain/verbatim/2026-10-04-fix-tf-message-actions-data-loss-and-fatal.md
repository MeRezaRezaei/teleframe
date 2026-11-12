You are a **Level L1 agent** in /home/me/Documents/projects/teleframe (branch `main`). You own ONE goal: **fix both defects in `tf_message_actions`.** Both are already measured. **Do NOT delegate and do NOT fan out to subagents** — the previous attempt at this exact job was rejected mid-run at the moment it dispatched nested measurement agents, and it left no edits. Work inline. You already have the measurements; you do not need help.

## The probe already exists — use it, do not rebuild it

`/tmp/probe-actions.php` survives from the rejected run. It boots the real
`TlParser` → `MirrorCatalog` → `MirrorTableResolver` → `MirrorFactDecomposer` →
`MirrorNestedSourceWalker` → `MirrorFactWriter` against the shipped migrations.
Run it:

```
timeout -k 10 240 php /tmp/probe-actions.php
```

Copy it somewhere safe if you want to edit it. **Start from there, not from zero.**

## Defect 1 — SILENT DATA LOSS, the same class as the defect fixed one commit ago

`tf_message_actions`' PK is still `primary(['account_id','message_action_id'])` (`src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:208`) with `context:["id"]` alone and **no peer scope**.

Measured: the same message id `5000111` in a different dialog (`peerUser 4242`) → `inserted=1`, `fkClues=[]`, and the stored row's `title` was **replaced**. No clue, no error, data gone.

Cause: `message#7600b9d3` (`src/Schema/schema/sources/api_full.tl:121`) numbers `id:int` **per chat**, so `(account_id, message_action_id)` is not an identity.

**The fix pattern is proven and one commit old.** Read `git show 737d095d` — it fixed exactly this for `tf_message_medias` by widening to `(account_id, peer_type, peer_id, message_media_id)`, adding `scoped_by: ["peer_type","peer_id"]` to `src/Schema/schema/mirror-catalog.json`, and adding `peer_id` to the source `context`. **Mirror that pattern.** Match its naming, evidence style, and docblock discipline.

Prove it bites: the same message id under two peers → two rows. Same id, one peer, twice → converges to one row, later values win.

## Defect 2 — AN UNCAUGHT FATAL, which is worse

The catalogue declares `tf_message_actions` with `base: ["users","1:N child"]`, but `MessageAction`'s `users` is a **`Vector<long>`** — a list of user ids, not a row source. A real `messageActionChatCreate` makes `MirrorFactDecomposer::childRow()` throw a `TypeError` (`src/Schema/Mirror/MirrorFactDecomposer.php:294` → `:317`).

That `TypeError` is **not** caught by `write()`'s four clue arms — it is not a `QueryException` — so it propagates and takes the whole page. `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php` never exercises it.

**Reproduce it first** with a real `messageActionChatCreate` payload and confirm the fatal. Then decide and justify:
- the `base` declaration is **wrong** (a `Vector<long>` is not decomposable into child rows) and should be corrected or removed; or
- `childRow()` should **degrade gracefully** on a scalar/`Vector<long>` source, recording a clue rather than throwing — which is what the decomposer's design promises elsewhere.

Read the decomposer's own contract before choosing; the candidates are genuinely different. **Whichever you pick, add the test that would have caught the fatal.** If you choose graceful degradation, the clue must say what actually happened.

## A caution on the `base` declaration — check the blast radius first

`base` entries may exist for **many** tables, not just this one. Before you change this one, enumerate every catalogue entry declaring a `base` whose source field is a `Vector<long>` or a scalar in `api_full.tl`, and report how many there are. If this is a one-table typo, fix one. **If the pattern repeats, say so loudly in your report** — that is a much larger finding and the next lane should own it, not you.

## Constraints

TDD and RED are mandatory: failing test first, watch it fail for the right reason, then implement. Never weaken an assertion or `markTestSkipped`. If an existing test encodes a wrong expectation, correct it and say why in its docblock.

Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags; exit 124 is a named failure, not a retry. Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never print a session value, an `access_hash` VALUE, an API hash, or a DB password. **Never contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`** — cite the recorded measurements and say that is what you did.

**A comment carrying an unmeasured number is a defect.** If you edit a header or docblock with `file:line` citations, re-resolve every citation into that file; commits today shifted lines in several files.

**Regenerate, never hand-edit, the relation graph.** If you change a migration, run `php bin/generate-relation-graph.php` and commit its output **in the same commit** — an earlier commit here changed a migration, left the stamp stale, and shipped a red gate. `RelationGraphIsCurrentTest` will catch you.

**Dial pins:** widening a key IN PLACE keeps the migration count unchanged. Verify `ls src/Laravel/Migrations/*.php | wc -l` against the pin. If it moved, move BOTH `CURATED_DIAL_COUNT` (tests/Schema/MySqlDialPortabilityTest.php) and `assertLessThanOrEqual` (tests/Schema/ShipDialGoldenTest.php) together, reason in EACH test's comment. Never delete a pin.

**⚠️ TOOL HAZARDS, both hit for real here today:** (a) the `edit` tool silently re-sorts `use` statements and re-indents on write — after editing run `git diff` and revert incidental churn; (b) **a concurrent lane ran `git add -A` and swept another lane's in-flight work into its commit.** Stage explicit paths only, never `-A`, and check `git status --short` immediately before committing.

## Gates

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```
Exact counts from real output. Anything longer belongs in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command) — report `CI running (run N)`, never call a pipeline green unobserved.

## Files you own

`src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php`, `src/Schema/schema/mirror-catalog.json`, `src/Schema/Mirror/MirrorFactDecomposer.php` (only if you choose graceful degradation), `docs/schema/mirror-relation-graph.md` (regenerate only), `src/Schema/Mirror/MirrorTableResolver.php`, and the tests you add or update.

**Do NOT touch** — other lanes own these RIGHT NOW: `docs/decisions.md`, `docs/agent-registry.md`, `docs/verbatim-goals.md`, `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php`, `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorCatalog.php`, `tests/Schema/Mirror/FabricatedMediaKeyTest.php`, `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`, `tests/Ingest/MessageMediaReachesTheWriterTest.php`. If your fix seems to need one of those, **stop and report why** instead of editing it.

## Commit

Separate commits for the two defects if they are genuinely separate concerns, otherwise one. Explicit paths, **never `git add -A`**. Repo style, body carrying measured evidence and the date.

## Return

1. Both defects: reproduced how, fixed how, and which branch you took for Defect 2 **with the reason**.
2. Your bite test for Defect 1 — same id two peers; same id one peer twice.
3. Whether `write()`'s clue arms now catch Defect 2, and where the clue lands.
4. The `base`-declaration blast radius you measured.
5. Exact gate counts.
6. Commit SHA(s) and every file changed.
7. Whether the migration count moved and what you did about the pins.
8. Anything else you found.

A claim you did not measure is worse than a gap you name. If you run short on budget, commit what is proven and say exactly where you stopped.

I'll start by orienting on the repo state and the existing probe, then work inline.

Defect 1 reproduced: same id, different peer → `inserted=1`, row count stays 1, `title` silently replaced. Now the proven reference commit:

Now the current state of the files I own:

Now let me reproduce Defect 2 with the real payload, and measure the `base` blast radius:

Defect 2 reproduced exactly. Now the blast-radius measurement — every catalogue declaration whose source field is a `Vector` of scalars or a scalar:

Confirmed: **the pattern repeats** — a second, independent table throws the identical `TypeError`. Now let me read the writer's clue arms to know where clues land:

Let me re-resolve every citation I plan to write into a docblock, before writing any of them:

Let me check whether there's any route to the peer other than `sources.context`:

Defect 1's fix necessarily collides with a do-not-touch file. Let me confirm the exact collision before deciding how to sequence:

Both scalar-vector children have exactly one non-key column (`value`). Writing the RED test now:

Three tests fail for the wrong reason — I fed the raw `messageService` where the decomposer needs the walker's fact payload. Fixing the fixture to go through the real walker:

**RED for the right reason** — all four fail with the `TypeError` at `:317` from `:294`. Now the fix:

Now the two new methods:

The main path is green. My second fixture is wrong — `tf_saved_star_gifts.id` is supplied via `keyFrom`. Let me check and correct the fixture:

GREEN — 5 tests, 27 assertions. Now the gates:

One failure. Let me verify whether it is pre-existing (my change touches no FK targets):

Pre-existing failure (identical without my change) — and note `TenantForeignKeyTargetTest.php` is **another lane's untracked file**; I will not stage it. Running the remaining gates:

All gates green. Committing Defect 2 — explicit paths only, excluding both other lanes' files:

Defect 2 committed (`9f23260b`, exactly 2 files). Now Defect 1 — let me apply it and **measure** precisely what it collides with, rather than guessing:

The catalog patch didn't match — and that partial state is itself a measured finding. Let me get the exact JSON text:

Now the bite test — the same id under two peers, then the same id twice in one peer:

The bite test now distinguishes the two dialogs. Now the convergence half — same id, same peer, twice:

Both halves of the bite test pass. Now the gates — to find the exact collision:

Exactly three failures: one pre-existing, the relation graph (which I own), and one in a do-not-touch file. Let me confirm and regenerate the graph:

Regenerating the relation graph (a file I own):

153 errors appeared mid-run — another lane has landed files into the shared tree. Let me check:

Another lane committed `4912c00a` and dropped an **in-flight untracked migration** into the shared tree (count 34→35), which breaks 153 tests for everyone. Let me measure my gates with their in-flight file set aside, then restore it:

Clean isolation: **exactly one** failure, the do-not-touch assertion. Gates 2 and 3:

Everything green except that single do-not-touch assertion. Let me save the complete patch for the owning lane, then restore the tree:

Final honest measurement of what I actually shipped — holding aside the other lane's in-flight RED migration + its test:

Credential guard passes, zero regex added. Here is the report.

---

# 1. Defect 2 — the uncaught fatal: **FIXED AND COMMITTED**

`9f23260b` — 2 files, +617/−3.

**Reproduced** with a real `messageActionChatCreate` through the shipped `TlParser` → `MirrorCatalog` → `MirrorNestedSourceWalker` → `MirrorFactDecomposer`:

```
TypeError: MirrorFactDecomposer::childRow(): Argument #5 ($item) must be of
type array, int given, called in MirrorFactDecomposer.php on line 294
  at MirrorFactDecomposer.php:317
```

**Branch taken: graceful degradation in `childRow()`, NOT a corrected `base` declaration.** Three measured reasons:

1. **The declaration is already correct.** `resolveVectorChild()` routes `1:N child` (`MirrorTableResolver.php:376-378`) to `resolveVectorFromType()`, whose own docblock states the rule in its first paragraph (`:458-460`) — *"scalar elements (`Vector<long>`, `Vector<string>`, ...) become a positioned child holding a single `value` column so no element data is dropped"* — implemented at `:523-528`, column named by `scalarValueColumn()` `:534-545`. The shipped DDL already declares `position` + `value` (`…000100…php:211-218`). Resolver and DDL agree completely; the decomposer was the only layer that could not cope. Removing the declaration would discard a correct one to dodge a missing branch.
2. **The decomposer's contract already says clue-never-throw** — class docblock `:22-24`, `castValue()` `:491-497`, `fillPeerHalf()` `:453-471`, and the positioned arm *one arm away* (`:285-289`) already records a clue for a non-list payload. The resolver is the layer that throws on a catalog bug; the decomposer is the layer that clues.
3. **Clue-and-drop would be silent loss in disguise.** The scalar is wrapped under the single non-key column the resolver made, so a filled `users` list places with **zero clues**. `scalarChildValueColumn()` returns a candidate **only when there is provably exactly one**, so a union child takes a clue instead of a guess.

## #3. Does `write()`'s clue arms now catch it? — **They never could, and they don't need to**

`write()` catches only `QueryException` (`MirrorFactWriter.php:639`); a `TypeError` is not one, so it propagated. Now nothing throws, so **no `write()` clue arm is involved**. The clue lands in the **decomposer**'s own list, returned as `clues`, for the one genuinely unplaceable case. Measured text:

```
tf_message_actions_users: vector element 1 of 'users' is neither a payload object
nor a storable scalar (type null) — cannot place the fact; the
tf_message_actions_users row at position 1 is not written and the remaining elements
keep their wire ordinals, so the list has a hole where this element was
```

It names table, wire field, **position**, and **the type actually received** — and position is *not* renumbered around the hole, because renumbering would make the survivors describe a list Telegram never sent.

---

# 2. Defect 1 — silent data loss: **BLOCKED, not fixed.** Patch is ready and measured.

**Reproduced:** same id `5000111`, different peer → `inserted=1`, `fkClues=[]`, row count stays `1`, and `title` was **replaced** with the other dialog's.

**Cause confirmed:** `messageService#7a800e0a` (`api_full.tl:122`) numbers `id:int` **per chat** and carries `peer_id:Peer` — same as `message#7600b9d3` at `:121`.

**The blocker.** `sources[0].context` is the *only* mechanism that can put `peer_id` into the fact payload (`MirrorNestedSourceWalker.php:81-85`). I measured the alternative: widening the DDL **without** the overlay gives `inserted=0` and

```
tf_message_actions: row cannot cover its primary key (account_id, peer_type,
peer_id, message_action_id) — uncovered key columns: peer_type, peer_id
```

— a louder *total* loss. So the overlay change is unavoidable, and it breaks exactly one assertion, in a file on your do-not-touch list:

```
tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:628
  self::assertSame(['id'], $sources[0]['context'] ?? null, ...)
  --- Expected: ['id']   +++ Actual: ['id', 'peer_id']
```

That file's own docblock (`:506-510`) admits it is *"under active edit"* by another lane, and `4912c00a` landed 20 minutes into my run. **I stopped rather than edit it.** I reverted my changes so the shared tree stays green; nothing of mine is left uncommitted.

**Ready to apply:** `/tmp/l1/defect1-peer-scope.patch` (4607 bytes, 3 files) — migration widen-in-place + `scoped_by` + `context: ["id","peer_id"]` + `base` peer entry, mirroring `tf_message_medias` exactly, with `php bin/generate-relation-graph.php` output included (counter 69→71, +2). The one-line fix the owning lane needs is `['id']` → `['id', 'peer_id']` at `:628`.

## #4. Your bite test for Defect 1 — **measured, both halves, against the real shipped DDL**

| case | result |
|---|---|
| id `5000111` under `peerChat 1232026269` | `inserted=1`, `fkClues=[]` |
| id `5000111` under `peerUser 4242` | `inserted=1`, `fkClues=[]` → **2 rows**, both titles intact |
| same id, same peer, twice | `inserted=1` then `inserted=1` → **1 row**, title = `SECOND title (later)` |

Resolved key went `["message_action_id"]` → `["peer_type","peer_id","message_action_id"]`.

---

# 5. `base`-declaration blast radius — **the pattern repeats. Two tables, not one.**

Measured over **all 74** fact-shape declarations in the shipped catalog (`base` + `children`, shape `FK→` or `1:N child`), cross-referenced against the real `TlScheme`:

- **2** name a wire field whose TL kind is a vector of scalars — **both raised this identical `TypeError`**:
  - `tf_message_actions` `base` `users` — `Vector<long>` (`api_full.tl:145`)
  - `tf_saved_star_gifts` `children` `collection_id` — `Vector<int>` (`savedStarGift#41df43fc`, `api_full.tl:2024`)
- **0** name a bare scalar.

**Saying it loudly, as asked:** neither declaration is *wrong*, so this is not a typo sweep — but the shared branch was unguarded, so the next `Vector<long>`/`Vector<int>` declaration lands in an already-fixed path, and the **next lane should own the audit of every non-scalar-vector fact shape**. Separately, I noticed `tf_saved_star_gifts_collection_id` ships a column named `collection_id` (`…200040…php:465-471`) while the resolver emits `value` — a real DDL/resolver divergence I did not touch.

---

# 6. Gate counts — exact, from real output

**Shipped state (`9f23260b`), measured in isolation** (concurrent lanes' in-flight files held aside; the two failures below are artifacts of that hold, caused by the other lane's uncommitted pin move to 35 and its regenerated graph):
- **Gate 1** `tests/Schema tests/Ingest tests/Mirror` → **673 tests, 24762 assertions, 2 skipped, 2 failures** — both hold artifacts
- **Gate 2** `tests/Console tests/Backfill tests/Live` → **OK (142 tests, 656 assertions)**
- **Gate 3** phpstan → **OK, no errors**
- My suite alone → **OK (5 tests, 27 assertions)**
- `php bin/scan-credentials.php` → **PASS**, exit 0, 5195 files, history complete

**With my Defect 1 patch applied** (same isolation): Gate 1 → **673 tests, 24754 assertions, 2 skipped, 1 failure** — and that single failure is the do-not-touch line 628. Nothing else.

⚠️ **The tree is currently hot.** Another lane's untracked migration `2026_10_04_000100_make_user_id_unsigned_unique.php` plus its RED test are in the working tree and drive **150 errors in Gate 1 and 50 in Gate 2** at current HEAD. Those are theirs, not mine — I restored both files exactly as found. I did not run any pipeline, so **no CI claim**.

---

# 7. Commits and files

**`9f23260b`** — `fix(mirror): a Vector<long> element is a scalar, and childRow() demanded an array`
- `src/Schema/Mirror/MirrorFactDecomposer.php` (+136/−3)
- `tests/Schema/Mirror/ScalarVectorChildElementTest.php` (new, 484 lines)

One commit — the two defects are genuinely separate, but only one was landable. Staged explicit paths; `git add -A` never used; `docs/agent-registry.md`, `TenantForeignKeyTargetTest.php` and the new migration were **never** staged.

---

# 8. Migration count and pins

**My contribution: zero.** Defect 2 touched no migration. Defect 1 widens keys **in place** (3 files changed, 0 added).

The count moved **34 → 35** because of the *other lane's* `2026_10_04_000100_make_user_id_unsigned_unique.php`, and they have already moved **both** pins to 35 uncommitted (`MySqlDialPortabilityTest.php:150,154`; `ShipDialGoldenTest.php:135`). **I moved neither pin and deleted none.** If Defect 1 lands, it is still widen-in-place and moves nothing.

---

# 9. Other findings

- **Why no shipped test caught the fatal:** `NestedEdgePlacesRealValuesTest::payloadWithServiceAction()` uses `'users' => []` — an **empty** list, so the raising loop never runs. I hit this myself: my first fixture passed the outer `messageService` straight to `decompose()`, which fails the ctor gate at `:150` — a red test for an unrelated reason. The committed test walks the real `MirrorNestedSourceWalker` instead.
- **`edit`-tool churn:** checked `git diff` after every edit — no `use` re-sorting or re-indentation occurred.
- **Citation hazard confirmed real:** my first grep reported the writer's `catch (QueryException $e)` at line **604**; re-resolution put it at **639**. Everything I cite was re-resolved with `awk`-numbered output before being written down.
- **Not done, named:** the RED bite test for Defect 1 is **not** in the patch — a committed red test is a red gate. It needs writing alongside the fix.
- No Telegram contact, no `.env` read, no `backfill` / `migrate:fresh` / `daemon` / `regenerate`.
