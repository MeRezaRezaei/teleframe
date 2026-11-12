You are a **Level L1 goal-agent** in the teleframe repo. You own ONE goal end to end: **Task 3 of the mirror-writer-integrity plan — resolve the unfillable `tf_message_medias` primary key.** You must not widen into a neighbouring goal and must not re-decide the goal. You MAY nest L2 subagents for narrow sub-steps (e.g. "quote these TL lines", "run this one query"), and their level is L2: they do exactly the narrow thing you ask and must not edit files you did not assign them.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe  (branch `main`)

## ⛔ A PRIOR RUN OF THIS EXACT SLICE DIED AND LEFT NOTHING ON DISK

An earlier agent worked this slice and **terminated mid-thought without writing a single file or committing**. There is no `FabricatedMediaKeyTest.php`, no change to `mirror-catalog.json`, and nothing in git. **Do not restart from zero assuming a clean slate — but equally, do not trust anything you are told below without checking it yourself.** The one salvageable observation from that run was: *"`src/Schema/Mirror/MirrorCatalog.php:177-185` already documents this exact shape."* The orchestrator has since VERIFIED that line reference by reading the file.

## THE GOAL

A live `messages.getDialogs` discovery run on 2026-10-04 lost 7 of its 10 discarded pages to:

```
Duplicate entry '1724372757-958882' for key 'tf_message_medias.PRIMARY'
insert into `tf_message_medias` (`account_id`, `message_media_id`, `constructor`, `spoiler`, `live_photo`)
values (1724372757, 958882, messageMediaPhoto, 0, 0)
```

`tf_message_medias` is declared `primary(['account_id', 'message_media_id'])`, and `message_media_id` is one of five entries in an `UNPLACEABLE_KEY_TABLES` allow-list.

## THE PREMISE — NOW SETTLED AGAINST THE PLAN, THEN SETTLED BACK AGAINST MY OWN CORRECTION. READ CAREFULLY.

`src/Schema/schema/mirror-catalog.json:1047-1052` declares:

```json
"key": ["message_media_id"],
"keyFrom": { "message_media_id": "id" },
"sources": [{ "ctor": "message", "field": "media", "context": ["id"] }]
```

It is tempting to read `keyFrom`'s `"id"` as the `messageMedia` constructor's own `id:long` field. **THAT READING IS WRONG.** The right-hand `"id"` names the **enclosing MESSAGE's** `id`, overlaid onto the nested fact through `context: ["id"]`. It is not a field of `messageMedia`.

`src/Schema/Mirror/MirrorCatalog.php:177-185` states this in the repo's own words:

> Both are context-free union stores whose shipped PK names a synthetic
> parent-link column (`message_media_id`, `message_action_id`) that **no
> `MessageMedia`/`MessageAction` constructor carries** — the value is the
> enclosing MESSAGE's `id`, overlaid by `context: ["id"]`. Without this arm both are
> unkeyable, and `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest::test_a_table_whose_key_no_payload_can_fill_is_left_undeclared`
> pins them as permanently unreachable.

So the plan's premise **stands**: `message_media_id` is a column no constructor carries. (An orchestrator decision note, `docs/decisions.md` D-001, briefly got this backwards and has been corrected in place — read D-001 so you know the trap was already paid for once.)

**THE LIKELY MECHANISM, which you must confirm or refute by execution:** `messages.getDialogs` yields `Dialog` objects. A `Dialog` carries no media field and no enclosing message `id`, so the `context: ["id"]` overlay has **nothing to supply**. The key then resolves to a constant, and every media row from every page collapses onto the same `(account_id, <constant>)` — which is exactly the duplicate-key shape the live log shows.

**Note the tension you must resolve:** the live log shows `message_media_id = 958882`, which is NOT a constant like 0. So either the overlay resolved from somewhere real on that run, or 958882 is a real message id being reused across pages. **Establish which.** This is the crux; do not paper over it.

## YOUR METHOD — establish the truth by EXECUTION, then choose

1. **Read the TL.** `src/Schema/schema/sources/api_full.tl`. Find `messageMedia` and the `messageMedia*` constructors. Establish which fields identify one media row, and **quote the exact TL lines**. Do not assume a field's NAME is its TYPE.
2. **Read the interpreter, not just the data.** `src/Schema/Mirror/MirrorCatalog.php` is what turns `keyFrom` + `context` into a key column. Find the arm that handles a key no payload can fill (the quote above is in its comment) and establish what it does — overlay from context, or refuse the table. Read `src/Schema/Mirror/MirrorTableResolver.php::deriveKeyColumns()` (around line 159) for the counterpart.
3. **Run it.** A PHP snippet over the shipped schema beats reading. Feed the writer a `messageMediaPhoto` reached the way `getDialogs` reaches it, and print the `$key` it actually builds. Harness: `tests/Store/ShippedStoreSchema.php::capsuleFor(string ...$migrations): Capsule` — **read it before using it.** The DDL for `tf_message_medias` is in `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php` (~lines 132-140), NOT in `2026_09_14_200010_create_tf_messages_tables.php` as the plan says. (`2026_09_14_200012_create_tf_message_medias_tables.php` creates a different table, `tf_messages_media`, keyed `(account_id, message_peer_type, message_peer_id, id)` — the plan conflated them.)
4. **Read the allow-list's own test.** `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:154` holds `UNPLACEABLE_KEY_TABLES` — it is NOT in `MirrorTableResolver.php` as the plan says. Read ~lines 480-570 too. Establish what membership MEANS in code, quoted, not from a comment alone.

## THEN CHOOSE ONE OF THE PLAN'S TWO OUTCOMES — and only these two

- **A real identity exists** → declare it, add the peer scope columns the widened key requires, and add the table to the catalogue with the matching `scoped_by` so `deriveKeyColumns()` agrees.
- **No identity exists** → drop the table from `src/Schema/schema/mirror-catalog.json`, remove it from the migration, and record that the fact is not mirrorable until the TL offers one.

**Inventing a third is not permitted.** In particular, do NOT "fix" this by making an unfillable key fillable with a default — that is the exact defect this repo already wrote a long, bitter lesson about at `MirrorFactWriter.php` (the `tf_dialogs` 0/0 lie). Read that docblock before you design anything.

## DELIVERABLES

1. **A gate test.** Create `tests/Schema/Mirror/FabricatedMediaKeyTest.php`. Assert against the **shipped schema**, not a hand-written fixture. If the outcome is "no identity", the test asserts no unresolvable identity is ever declared; if the outcome is "a real identity", the test asserts the declared identity is one a constructor actually carries. **Name the file and class for what it actually asserts** — a class called `FabricatedMediaKeyTest` asserting the opposite of its name is its own kind of lie. Say why you chose the name in its docblock.
2. **RED first.** Run it and watch it fail for the right reason BEFORE changing anything to make it pass. If the behaviour already holds, your test is a **characterisation** test, not a regression gate — say so plainly in its docblock and your report rather than pretending it reproduces a bug.
3. **The fix**, only if evidence demands one, plus the two branches' collateral.
4. **DIAL PINS — only if you add or remove a migration.** Two pins guard the curated-migration count: `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php` and `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php`. Both are 34 with 34 migration files. Move BOTH together and write the reason into EACH test's own comment. Never delete a pin. Verify the on-disk count equals the new pin. Find them with `git grep -n CURATED_DIAL_COUNT tests/Schema/` and `git grep -n assertLessThanOrEqual tests/Schema/ShipDialGoldenTest.php`.
5. **COLLATERAL**: `timeout -k 10 900 vendor/bin/phpunit tests/Schema` and `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`.
6. **COMMIT**: stage EXPLICIT paths. **Never `git add -A`.** Message in the repo's style — `fix(scope):` or `test(scope):` subject, blank line, body carrying the MEASURED evidence and the date.

## HARD CONSTRAINTS (not negotiable)

- **TDD, RED mandatory.** Never implement before watching the test fail for the right reason.
- **Never weaken an assertion to make a test pass. Never `markTestSkipped`.** If an existing test encodes a defect, fix the FIXTURE and keep or raise the assertion, and say why in its docblock.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `mirror-catalog.json` is data.
- **Every command carries a real timeout**: `timeout -k <n> <secs> <cmd>` — the seconds go IMMEDIATELY after the flags, e.g. `timeout -k 10 300 vendor/bin/phpunit ...`. Writing `timeout -k 5 php -l f` makes `timeout` consume `-l` and fail with exit 125. Exit 124 is a named failure you report, never a silent retry loop.
- **Generated artifacts are never hand-edited**: `src/Schema/Generated/**`, `src/Schema/schema/methods-*.json`, `src/Schema/skills/**`.
- **Never print a session value, an `access_hash` VALUE, an API hash, or a DB password.** `access_hash` as a COLUMN NAME is fine. `/tmp/nf5-discover.log` holds the live run's log — read it for failure shapes, never copy a credential-shaped value out.
- **NEVER, from an automated agent:** contact Telegram, read `.env`, or run `artisan teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`. Operator-only.
- **Do not block on a long run.** A full suite or long build belongs in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command). Report `CI running (run N)`; never claim a pipeline is green without having observed it.
- **A comment carrying a wrong number is a defect.** Every number you publish must be one you measured, with the command.
- **If you edit a file's header, re-resolve every `file:line` citation pointing into that file.**
- **Untracked probe files exist at the repo root from a parallel agent** (`probe_pk.php`, `probe_tx.php`). **Do not delete them and do not commit them** — they are not yours.

## FILES YOU OWN

- `tests/Schema/Mirror/FabricatedMediaKeyTest.php` (create — or a truthfully-named equivalent)
- `src/Schema/schema/mirror-catalog.json` — only if evidence proves it wrong
- `src/Schema/Mirror/MirrorCatalog.php` / `MirrorTableResolver.php` — only if evidence proves them wrong
- `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php` — only if the DDL is wrong, and then you MUST move both dial pins
- `tests/Schema/MySqlDialPortabilityTest.php` / `ShipDialGoldenTest.php` — only for the dial pins, only with both moved together

**A PARALLEL AGENT OWNS `src/Schema/Mirror/MirrorFactWriter.php` AND `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` RIGHT NOW. DO NOT TOUCH EITHER.** If you conclude your fix requires `MirrorFactWriter.php`, STOP and report why in your final message instead of making the edit.

## WHAT TO RETURN

A single final message containing:
1. **The verdict**: one sentence, no hedging — is `tf_message_medias`' key sound, unfillable, or something else?
2. **Which of the two plan branches you took**, and the evidence that forced that choice.
3. **The TL lines you relied on**, quoted, with file and line.
4. **What `keyFrom` + `context` actually produce at runtime** for a `messageMediaPhoto` reached via `getDialogs`, and how you established it — including whether the resolved `message_media_id` is a constant or a real id, given the live log's `958882`.
5. **What `UNPLACEABLE_KEY_TABLES` means in this codebase**, quoted from the code.
6. The gate test's RED and GREEN output, and whether it is a regression gate or a characterisation test.
7. Exact test counts from the collateral runs, quoted from real output.
8. The commit SHA and every file you changed.
9. Anything contradicting the plan or D-001. A prior proven wrong is a first-class finding — report it plainly.

**A claim you did not measure is worse than a gap you name.** If you run out of budget before finishing, say exactly where you stopped and what is already proven — a partial result clearly bounded is worth more than a complete-looking one you are guessing at.

I'll start by establishing ground truth from the files themselves.

Major finding already. Let me verify the peer-scope question in the TL and prove it by execution.

Now let me prove it by execution rather than by reading.

A parallel process just changed the catalog under me. Checking.

Critical: the registry shows **a duplicate dispatch of my own slice**. Let me read the other agent's in-flight work before touching anything.

The other agent's work is mid-flight and its verdict matches my independent reading. Let me verify by execution before deciding anything.

I have enough to decide. Let me get real collateral numbers without touching the other agent's files.

Two hard gates are red. Let me check whether the tree is still moving before I touch anything.

Tree quiescent for 3.5 min. Making the two minimal gate fixes.

Now the collateral assertion broken by the catalog change.

The other agent just fixed that too — the tree is live. Let me re-check current state.

## Report

### 1. Verdict

**`tf_message_medias`' key was neither sound nor unfillable — it was *under-scoped*.** `message_media_id` is genuinely fillable with a real message id; the defect is that `(account_id, message_media_id)` is not an identity, because `message#7600b9d3` numbers `id:int` **per chat**.

### 2. Branch taken, and what forced it

**Branch A (a real identity exists).** Forced by execution, not reading — §4. Not taken: "make the key fillable with a default." The peer scope is carried by the wire (`message` has `peer_id:Peer`), so nothing needed inventing.

### 3. TL lines relied on

`src/Schema/schema/sources/api_full.tl:121`
```
message#7600b9d3 flags:# ... id:int from_id:flags.8?Peer ... peer_id:Peer ... media:flags.9?MessageMedia ... = Message;
```
`:279`
```
messages.dialogs#15ba6c40 dialogs:Vector<Dialog> messages:Vector<Message> chats:Vector<Chat> users:Vector<User> = messages.Dialogs;
```
`:125`
```
messageMediaPhoto#e216eb63 flags:# spoiler:flags.3?true live_photo:flags.4?true photo:flags.0?Photo ttl_seconds:flags.2?int video:flags.4?Document = MessageMedia;
```
**19** `messageMedia*` constructors, `api_full.tl:124-142`.

### 4. What `keyFrom` + `context` actually produce — and the `958882` crux

Executed (`/tmp/codeg-acp/2052-e71318c5/probe2.php`, real walker + decomposer + writer, shipped catalog, executed shipped migration):

- **The premise's mechanism is REFUTED.** `messages.getDialogs` does **not** reach media through a `Dialog`. It reaches it through `messages.dialogs.messages:Vector<Message>` (TL:279); the walker's wrapper-descent arm enters each `Message`, whose `media` is the declared edge, and whose own `id` supplies the overlay. A `messageMediaPhoto` reached this way resolves `message_media_id` to a **real, distinct message id** — measured `[4242, 958879]` for a page carrying messages 958879 and 4242. **It is not a constant.**
- So **`958882` is a real message id.** The plan's "collapses onto a constant" story cannot produce it, and `docs/decisions.md`'s repeated "`getDialogs`-specific … a `Dialog` carries no media … the key resolves to a constant" is **wrong**.
- The real defect, measured: ingest message id `555000` in `peerChat#700`, then `555000` in `peerUser#424242`. Against the widened key **both facts survive (4 rows)**; the key is then an identity.

### 5. What `UNPLACEABLE_KEY_TABLES` means — quoted

`tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:154-160` — `tf_message_actions`, `tf_message_entities`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists`. It is **not** a permission list and **not** a "skip this table" exemption. It is a **closed set asserted for equality in both directions**, `:404-412`:

> `'the set of catalog tables whose shipped primary key a decomposed row cannot cover has changed: a NEW entry means a table whose facts degrade to keying clues and never place …; a MISSING entry means a table was fixed and should be re-classified rather than left floating in an allow-list that no longer describes reality.'`

Its second consumer, `:558-566`, asserts each member's key column has **no DDL default**.

**Consequence for the plan:** the plan wanted to *add* `tf_message_medias` to this list. It was removed on 2026-10-03 (`:130`), and `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:455` no longer contains it. **`MirrorCatalog.php:177-185` — the comment my brief cited as the settled premise — is stale**: it claims that test "pins them as permanently unreachable", but that test's array is four *other* tables.

### 6. Gate test

`tests/Schema/Mirror/FabricatedMediaKeyTest.php` exists and **passes**, but **I did not write it.** See §9. Its docblock contains one wrong claim:

> "finds 19 constructors and NOT ONE `id` parameter between them"

**Measured false.** `api_full.tl:137`:
```
messageMediaStory#68cb6283 flags:# via_mention:flags.1?true peer:Peer id:int story:flags.0?StoryItem = MessageMedia;
```
One does — the referenced *StoryItem*'s id, `int`, a different namespace. The conclusion survives (a story id cannot be `message_media_id`), but the stated evidence is wrong and should be corrected.

RED was **not** witnessed by me — the file and the fix landed together, authored by the other agent.

### 7. Collateral — measured

```
vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress   →  [OK] No errors
vendor/bin/phpunit tests/Schema tests/Ingest                    →  Tests: 571, Assertions: 20158, Failures: 1, Skipped: 1
```
The single failure is `RepeatedEntityConvergesTest::test_a_user_repeated_while_a_concurrent_writer_commits_converges` — the **other lane's own RED**, in a file I am forbidden to touch. It reproduces the live failure's Postgres form (`SQLSTATE[40001] … could not serialize access due to concurrent update`).

**Dial pins: no move required, and none made.** `ls src/Laravel/Migrations/*.php | wc -l` = **34**; `CURATED_DIAL_COUNT = 34` (`MySqlDialPortabilityTest.php:134`); `assertLessThanOrEqual(34, …)` (`ShipDialGoldenTest.php:135`); `git diff --stat` on both = **0 lines**. The migration was widened **in place**, so the file count is unchanged and both pins stay correct.

### 8. Commit — **none, deliberately**

**I did not commit.** This slice was **already implemented by a live second agent**, so the tree's content is theirs:

`docs/agent-registry.md:…` — `2026-10-04T07:43:33 | open_code/MediaKeyTruth-L1 | L1 | execute | … | tests/Schema/Mirror/FabricatedMediaKeyTest.php …`

**Files I changed — exactly one:** `src/Schema/Mirror/MirrorTableResolver.php` — removed a no-op `array_values()` in the new `keyCarriesScope()` that phpstan flagged as `arrayValues.list`. That was the only red gate in my slice; it is now `[OK]`.

I left `mirror-catalog.json`, the gap migration, `FabricatedMediaKeyTest.php`, and the two dial pins untouched.

### 9. Contradicting the plan and D-001 — a first-class finding

1. **Duplicate dispatch.** The brief said the prior run "died and left nothing on disk." **It did not die — it was alive and mid-flight.** A second L1 (`MediaKeyTruth-L1`, 07:43:33) holds my exact artifact list in this same worktree. Task 1 is *also* double-dispatched (`WriterIntegrity-1-2` 07:41:17 and `MirrorWriterIntegrity-Task1` 08:02:00 both own `MirrorFactWriter.php`). Two agents per slice, one worktree, no collision analysis.
2. **The plan's premise "unfillable PK" is false**, and its mechanism ("key resolves to a constant", "`Dialog` carries no media") is false. `docs/decisions.md` asserts that mechanism twice and must be corrected.
3. **`MirrorCatalog.php:177-185` is stale** — the comment that anchored my brief.
4. **`messageMediaStory` carries `id:int`** — one wrong number already published in a test docblock.
5. **`tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:467-472`** says "**Two** tables now DO carry an edge" while its array holds **one**.

**Unattributed, from the live log** (`/tmp/nf5-discover.log`, read for shape only): the 10 duplicates are **7 `tf_message_medias` + 2 `tf_users` + 1 `tf_chats`**. `tf_users`/`tf_chats` are keyed on globally-unique ids, so those two cannot be the under-scoped defect — they are the convergence/serialization defect, which is the other lane's. `tf_message_medias` is the only one this slice owns.
