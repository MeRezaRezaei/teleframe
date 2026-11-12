You are an L2 subagent in the teleframe repo (/home/me/Documents/projects/teleframe, branch main). Your parent is an L1 goal-agent. You are L2: you do EXACTLY the narrow read-only task below, you must NOT edit ANY file in the repo, you must NOT write any test, and you must NOT widen scope, re-plan, or spawn further agents. Your output is ONE answer, not a file.

## The single question you answer

In `/home/me/Documents/projects/teleframe`, establish what it MEANS, IN THIS CODEBASE'S OWN TERMS, for a table to be a member of `UNPLACEABLE_KEY_TABLES`.

The constant/array lives in `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` (around line 154) — NOT in `src/Schema/Mirror/MirrorTableResolver.php`, as an older plan claimed. Read the WHOLE of that test file (849 lines), not just the constant.

Answer these, each backed by QUOTED CODE (with file:line), not by prose:

1. Quote the declaration of `UNPLACEABLE_KEY_TABLES` and every entry in it.
2. Find EVERY place in the repo that reads/uses `UNPLACEABLE_KEY_TABLES` (grep the whole repo) and quote each usage with file:line. Is it ONLY consumed by that one test, or does production code under `src/` consult it?
3. What EXACTLY does membership assert? Quote the assertion/comparison that uses it. Is the semantic:
   (a) "the table's key column is absent from / unfillable by the incoming payload", or
   (b) something weaker, e.g. "this table is known to be a gap-table / not placeable by the resolver", or
   (c) "we pinned it here because the assertion below cannot be satisfied for it"?
   Quote the code that decides this. The distinction decides a real engineering outcome upstream, so quote generously.
4. Read the region around lines 480-570. There is a comment around line ~480 saying peer-keyed tables were "pinned in `UNPLACEABLE_KEY_TABLES` as broken". Quote that comment verbatim with its line number, then quote the TEST BODY that comment refers to and explain what that body actually asserts. Does the test treat membership as SKIPPED, as EXEMPTED, as EXPECTED-FAILURE, or as a PASS condition?
5. Quote the docblock/class comment of the test class and any comment that defines the table's purpose.
6. Report whether `tf_message_medias` is a member, and whether `tf_messages_media` (a DIFFERENT table) is a member — the two have confusingly similar names and an older plan conflated them.

## CRITICAL DISCIPLINE

A comment is a CLAIM about the code; the code is the FACT. Where they disagree, say so explicitly and quote both. Do not reason from a comment's wording alone.

## How to work

- Every shell command MUST carry a real timeout, seconds IMMEDIATELY after the flags: `timeout -k 5 30 grep -n ...`. Exit 124 is a named failure to report, never a silent retry.
- NEVER print a session value, an access_hash value, an API hash, or a DB password. `access_hash` as a column NAME is fine to print.
- Do NOT contact Telegram, do NOT read `.env`, do NOT run artisan teleframe:backfill / migrate:fresh / teleframe:daemon / teleframe:regenerate.

## Files you MUST NOT touch

`src/Schema/Mirror/MirrorFactWriter.php` and `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` are owned by a PARALLEL agent. Do not edit anything at all.

## What you return

The report, in this exact shape:
1. The declaration, quoted with file:line.
2. Every usage, quoted with file:line.
3. Your answer to "what does membership mean", in ONE sentence, with the quoted code that proves it.
4. The ~480 comment quoted verbatim + the test body it refers to, quoted, with what the body asserts.
5. Whether `tf_message_medias` and `tf_messages_media` are members, each with the quoted evidence.
6. Every shell command you ran, with exit status.

Be honest about what you did not prove. A claim you did not measure is worse than a gap you name.

I'll start by reading the test file in full.

## 1. Declaration```php
// tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:154-160 private const UNPLACEABLE_KEY_TABLES = [
        'tf_message_actions' => ['message_action_id'],
        'tf_message_entities' => ['message_entity_id'],
        'tf_reactions' => ['reaction_id'],
        'tf_saved_reaction_tags' => ['saved_reaction_tag_id'],
        'tf_todo_lists' => ['todo_list_id'],
    ];
```

FIVE entries, `array<string, list<string>>` (table → unreachable key columns). It is `private const` inside `final class MirrorResolverKeyMatchesShippedDdlTest` (`:40`).

**There are TWO docblocks stacked on it**, and this matters:

- `:73-124` — the older one. Its `:80-85` enumerates **SIX** names: `tf_message_actions`, `tf_message_entities`, **`tf_message_medias` (`message_media_id`)**, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists`. That contradicts the 5-entry array directly beneath it.
- `:125-153` — the one PHP actually attaches to the constant (the last docblock before it), and it is the accurate one: `:130-135` — `` * `tf_message_medias` left this list on 2026-10-03 ``.

So the stale `:73-124` block is orphaned text, not a spec. I flag it because a reader who greps "message_media_id" in this file hits the stale list first.

## 2. Every usage in the repo

Whole-repo grep for `UNPLACEABLE_KEY_TABLES` (excluding `.git` internals):

| file:line | kind |
|---|---|
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:154` | declaration |
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:202` | prose in the `SCOPE_AWAITING_MIGRATION` docblock |
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:401` | **read** — `$allowList = self::UNPLACEABLE_KEY_TABLES;` |
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:480` | prose |
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:535` | prose |
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:558` | **read** — `foreach (self::UNPLACEABLE_KEY_TABLES as $tfName => $cols)` |
| `tests/Ingest/EveryCataloguedTableIsReachableTest.php:388` | prose only, in a message string |
| `docs/decisions.md:24`, `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md:59,75,342,365`, `docs/verbatim-goals.md:3924,3960`, `.superpowers/sdd/**` | docs/archive prose |

**No production code consults it.** `timeout -k 5 30 grep -rn "UNPLACEABLE" src/` → **exit 1, zero matches**. `MirrorTableResolver.php` contains no such set and no reference to any of the five column names. `docs/decisions.md:24` already records the correction: `` | `UNPLACEABLE_KEY_TABLES` in `src/Schema/Mirror/MirrorTableResolver.php` | `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:154` | the test, not the resolver | `` — so the plan's premise was wrong and is documented as wrong.

## 3. What membership asserts

**One sentence:** membership means *the test's own static oracle computed `isFillable() === false` for that table's key column(s), and the shipped DDL declares those columns `NOT NULL` with no default* — i.e. option **(a)**, "the key column is unfillable by the payload", as computed by a catalog/TL oracle rather than by observing a live drop.

The comparison that decides it — full-map **equality**, so membership is neither a skip nor an exemption:

```php
// tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:392-412
        foreach ($table->keyColumns as $col) {
            if ($this->isFillable($entry, $table, $scheme, $col)) {
                continue;
            }
            $unfillable[$tfName][] = $col;
        }
        ksort($unfillable);

        $allowList = self::UNPLACEABLE_KEY_TABLES;
        ksort($allowList);

        self::assertSame(
            $allowList,
            $unfillable,
            'the set of catalog tables whose shipped primary key a decomposed row cannot cover '
            .'has changed: a NEW entry means a table whose facts degrade to keying clues and never '
            .'place (add an expressed keyFrom derivation, or widen the allow-list with a reason); a '
            .'MISSING entry means a table was fixed and should be re-classified rather than left '
            .'floating in an allow-list that no longer describes reality.',
        );
```

and the second conjunct, the DDL-default shape:

```php
// tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:557-566
        // The allow-list's shape: NOT NULL, no default → a bare insert RAISES.
        foreach (self::UNPLACEABLE_KEY_TABLES as $tfName => $cols) {
            foreach ($cols as $col) {
                self::assertNull(
                    $this->columnDefault($db, $tfName, $col),
                    "{$tfName}.{$col} declares a DDL default, so this table is NOT protected by the NOT NULL drop — "
                    .'reclassify it: a table with a default can be inserted at a 0/0 key and corrupt silently',
                );
```

Three code facts that pin down the semantics and kill the weaker readings:

1. **Membership is not a skip.** The key-vs-shipped-PK gate (`:209-250`) skips only `CONTEXT_KEY_TABLES` (`:216`) and `SCOPE_AWAITING_MIGRATION` (`:232`) — `UNPLACEABLE_KEY_TABLES` tables still go through that comparison unconditionally.
2. **`isFillable()` is the definition**, and it is an *oracle*, not an observation: base column, ctor param, `keyFrom` derivation resolving to one of those, or a peer-pair half (`:675-707`, docblock `:654-674`).
3. **Membership = PASS, not expected-failure.** `:560-564` is `assertNull` — being in the list is what makes the "no default" property asserted. There is no `markTestSkipped`, no `incomplete`, no `@group`, no xfail anywhere in the file (verified by reading all 849 lines).

**Two caveats I must name rather than hide:**

- The oracle is **per-TL-type, not per-row**: `isCtorParam()` returns true if *any* ctor of the type carries the param (`:777-789`). `tf_message_medias` is classified fillable because `keyFrom: {"message_media_id": "id"}` resolves to `"id"`, and exactly **one** of the 19 `MessageMedia` ctors carries it — `src/Schema/schema/sources/api_full.tl:137`: `messageMediaStory#68cb6283 = MessageMedia;` (`… via_mention:flags.0?true peer:Peer id:int story:flags.0?StoryItem`). A `messageMediaPhoto` media row carries no `id` of its own. So "fillable" here means *some* ctor can, not *this* row can. That is precisely the seam the plan's live collision report sits in.
- `test_no_table_ships_a_key_the_payload_can_never_fill` (`:306-336`) computes the same `$unfillable` map and then **throws it away** for non-context tables:
```php
// tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:319-324
                // Context-free union stores keyed by a synthetic id are the
                // designed behaviour of the curated dial, not this defect.
                if (! in_array($tfName, self::CONTEXT_KEY_TABLES, true)) {
                    continue;
                }
                $unfillable[$tfName][] = $col;
```
  Its own docblock (`:301-304`) claims "a future catalog entry whose key the payload cannot supply … fails here". **It does not** — a new unfillable non-context table is silently skipped here, and only the `:383` test catches it. Comment overstates code.

## 4. The ~480 comment and the body it refers to

Verbatim, `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:478-489`:

```php
    /**
     * The regression that motivated the peer branch in `isFillable()`: the two
     * peer-keyed tables were pinned in `UNPLACEABLE_KEY_TABLES` as broken when
     * they place perfectly. This asserts it end to end — real decomposer, real
     * writer, real shipped migration — so a future oracle that forgets the peer
     * pair again fails HERE first, with a symptom a reader can believe.
     *
     * A peer key is two columns from one payload field, so the assertion is on
     * BOTH halves landing with the wire's own peer: `peer_type` is the
     * canonical enum (1=user, 2=chat, 3=channel) and `peer_id` the id Telegram
     * supplied. Zero clues, zero write clues.
     */
```

The body, `:490-529` (abridged to its assertions, all quoted):

```php
    public function test_a_peer_keyed_table_places_its_whole_key_pair_with_no_clue(): void
    {
        $db = $this->shippedSchema(
            self::PACKAGE_ROOT.'/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php',
        );
        …
        $fact = $decomposer->decompose('tf_dialogs', 1, [
            '_' => 'dialog',
            'peer' => ['_' => 'peerUser', 'user_id' => 777],
            …
        ]);
        …
        self::assertIsArray($row, 'no tf_dialogs row was decomposed');
        self::assertSame([], $fact['clues'], 'a dialog carrying a real peer must place with no clue at all');
        self::assertSame(1, (int) ($row['peer_type'] ?? 0), 'peer_type must carry the canonical user enum (1)');
        self::assertSame(777, (int) ($row['peer_id'] ?? 0), 'peer_id must carry the id the wire supplied');

        $write = (new MirrorFactWriter)->write($db, [['table' => 'tf_dialogs', 'row' => $row]]);
        self::assertSame(1, $write['inserted'], 'the dialog row must place into the shipped DDL');
        self::assertSame([], $write['fkClues'], 'the dialog row must place with no write clue at all');

        $stored = $db->table('tf_dialogs')->where('account_id', 1)->where('peer_type', 1)->where('peer_id', 777)->first();
        self::assertNotNull($stored, 'the row must be addressable on the peer pair that IS its primary key');
    }
```

**What the body asserts:** a strictly positive end-to-end fact about `tf_dialogs` — a real `peerUser` payload decomposes with **zero** clues, both peer halves carry the wire's own values, `MirrorFactWriter::write()` reports `inserted === 1` with **zero** write clues, and the row is addressable on its real primary key `(1, 1, 777)`.

**How it treats membership: none of skipped / exempted / expected-failure.** The body never reads `UNPLACEABLE_KEY_TABLES`. It is an independent *positive* assertion that a table which is **not** a member places correctly. The comment is describing a **historical, already-reverted** state: `tf_dialogs` and `tf_saved_dialogs` were removed on 2026-10-02 (`:87-96`), and neither appears in the array today. The coupling to the constant is *indirect and enforced*: if `isFillable()` lost its peer branch, `tf_dialogs` would re-enter `$unfillable`, `assertSame` at `:404` would fail with a readable diff, and this test would be the corroborating symptom.

Also note the second consumer, `test_a_peer_keyed_table_with_a_ddl_default_would_corrupt_silently_not_drop_loudly` (`:549-586`), whose docblock `:543-547` is explicit that the `tf_dialogs` hazard is deliberately **not** an allow-list entry: `` *"deliberately NOT a runtime guard, and deliberately NOT an allow-list entry"* `` — with `:569-573` asserting `tf_dialogs.peer_type` still defaults to `'0'` and `:579-585` asserting the bare insert still lands at `(1, 0, 0)`.

## 5. Class docblock

```php
// tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:20-39
/**
 * Cycle 31 gate: the key MirrorTableResolver writes must be the key the
 * shipped DDL declares.
 *
 * `MirrorCatalogShipsInMigrationsTest` (added 2026-09-29, commit 380aff82)
 * asserts the catalog and the shipped set agree on table NAMES. Names are not
 * enough: `MirrorIngesterFactory` resolves a decoded constructor to a table,
 * `MirrorFactDecomposer` fills that table's `keyColumns` from the payload, and
 * `MirrorFactWriter` inserts the row. If the resolved key is not the shipped
 * PRIMARY KEY the row cannot place — and nothing in the suite compared the
 * two, so the divergence was invisible.
 *
 * The finding that motivated this test named four tables. Ground truth, read
 * from the resolver, the shipped `Schema::create` blocks and the models, is
 * that only ONE of the four was a key-NAMING divergence. The other three are
 * worse and are not fixable by declaring a key — see
 * `test_three_tables_ship_a_designer_key_the_payload_never_carries`, which
 * pins them as a named, asserted, still-open class rather than a green suite
 * bought by widening scope.
 */
```

**A doc that names a method that does not exist:** `test_three_tables_ship_a_designer_key_the_payload_never_carries` is not among the 8 test methods in the file (methods are: `test_every_catalog_table_ships_the_key_the_resolver_writes`, `test_the_scope_awaiting_migration_set_is_exactly_the_measured_one`, `test_no_table_ships_a_key_the_payload_can_never_fill`, `test_the_set_of_tables_whose_shipped_key_a_row_cannot_cover_is_exactly_the_measured_allow_list`, `test_business_chat_link_places_on_the_link_the_ddl_declares`, `test_a_declared_key_the_payload_cannot_carry_is_rejected_at_load`, `test_a_peer_keyed_table_places_its_whole_key_pair_with_no_clue`, `test_a_peer_keyed_table_with_a_ddl_default_would_corrupt_silently_not_drop_loudly`). It was evidently renamed to the `..._allow_list` name at `:383`. Dangling reference; the intent survives in that method's own docblock at `:338-382`.

The purpose-defining comment for the set itself is `:338-382`, notably `:361-364`:

```php * So the set below is asserted EQUAL to a closed, measured allow-list.
     * That direction is the point: it fails when a table JOINS the set (a new
     * unfillable key is a regression) as well as when one leaves it (a fixed
     * table must be re-classified rather than silently forgotten).
```
and `:374-378`: `` * This set describes tables that never PLACE. It is not a register of every * key-hazard in the catalog — a table whose key column carries a DDL default * can be inserted with a 0/0 key and corrupt silently while still placing, * and no membership here says anything about that. ``

## 6. `tf_message_medias` vs `tf_messages_media`

**`tf_message_medias` (gap table, `message_media_id`) — NOT a member.**
Evidence, `:154-160`: the array has exactly five keys and `tf_message_medias` is not among them. Mechanism, `src/Schema/schema/mirror-catalog.json:1045-1052`:
```json
  "key": [
   "message_media_id"
  ],
  "keyFrom": {
   "message_media_id": "id"
  },
  "sources": [
   {
    "ctor": "message",
    "field": "media",
    "context": [
     "id"
    ]
   }
```
The live docblock records the removal, `:130-135`: `` * `tf_message_medias` left this list on 2026-10-03: its key column `message_media_id` is still not a `MessageMedia` constructor parameter, but it is now supplied by the `sources.context: ["id"]` overlay ``. `isFillable()` (`:693-695`) takes `keySource('message_media_id') === 'id'` → `isCtorParam(MessageMedia, 'id')` → **true** via `messageMediaStory` (`api_full.tl:137`). So the oracle classifies it fillable, and `assertSame` at `:404` demands its absence — removal is what keeps the suite green today. Shipped DDL: `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:132`.

**`tf_messages_media` (curated media table) — NOT a member, and it is not even reachable by this test.**
Evidence: absent from the `:154-160` array; and `timeout -k 5 30 grep -n "tf_messages_media" src/Schema/schema/mirror-catalog.json` → **exit 1, no match** — it is not a catalog entry, so the loops at `:311`/`:388` (`foreach ($catalog->tableNames() as $tfName)`) never visit it and membership could not be expressed for it. Its shipped DDL is `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php:25`, keyed on `id` with a `message_peer_*` scope, and `src/Teleframe/Mirror/Models/TfMessageMedia.php:38` maps to it.

**The older plan conflated them, in the opposite direction from what I expected.** `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md:57-60` claims: `` **`tf_message_medias` keys on `message_media_id`**, which is one of the five `UNPLACEABLE_KEY_TABLES` entries left over from Task 2.1 — a fabricated column that no constructor carries. `` Two refutable parts: (i) `tf_message_medias` is **not** one of the five entries, and `message_media_id` is **not** an entry column (`'tf_message_actions' => ['message_action_id']` is the action entry); (ii) "no constructor carries" is false — `messageMediaStory` carries `id:int`. Its live collision evidence at `:362-366` (`Duplicate entry '1724372757-958882' for key 'tf_message_medias.PRIMARY'`) may still be a real runtime defect, but it is **not** explained by allow-list membership, and this suite cannot see it: the oracle is per-type, so it certifies `message_media_id` as fillable on the strength of one of nineteen constructors. I did not reproduce the collision and am not claiming it is bogus — only that the plan's stated *reason* is contradicted by the code.

## 7. Commands run (all with `timeout -k 5`)

| # | command | exit |
|---|---|---|
| 1 | `timeout -k 5 30 wc -l tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` | 0 (849) |
| 2 | `timeout -k 5 30 grep -rn "UNPLACEABLE_KEY_TABLES" . --include=*` | 0 |
| 3 | `timeout -k 5 30 grep -rn "tf_message_medias\|tf_messages_media" src/ --include=*.php --include=*.json \| head -40` | 0 |
| 4 | `timeout -k 5 30 grep -rn "UNPLACEABLE" src/` | **1 — no matches (the

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

Registration was already banked by the pre-interruption run (`| \`l2-derivekeycolumns-tf_message_medias\` | L2 | VERIFY (execute-dont-read) | L1 goal-agent … |` is the tail row of `docs/agent-registry.md`), so no file was touched this run — consistent with the task's "edit nothing" constraint. Report follows, complete and standalone.

---

# 1. The declaration

```php
// tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:154-160
    private const UNPLACEABLE_KEY_TABLES = [
        'tf_message_actions' => ['message_action_id'],
        'tf_message_entities' => ['message_entity_id'],
        'tf_reactions' => ['reaction_id'],
        'tf_saved_reaction_tags' => ['saved_reaction_tag_id'],
        'tf_todo_lists' => ['todo_list_id'],
    ];
```

Five entries, shape `array<string, list<string>>` = table → unreachable key columns. It is `private const` on `final class MirrorResolverKeyMatchesShippedDdlTest` (`:40`).

**Two docblocks are stacked on it, and they disagree:**

- `:73-124` (older) enumerates **SIX** names at `:80-85`, including `` `tf_message_medias` (`message_media_id`) `` — directly contradicting the five-entry array beneath it.
- `:125-153` is the one PHP actually attaches to the constant (last docblock wins), and it is the accurate one: `:130-135` `` * `tf_message_medias` left this list on 2026-10-03 ``.

So `:73-124` is orphaned text. Flagged because anyone grepping `message_media_id` in this file lands on the stale list first.

# 2. Every usage in the repo

Whole-repo grep for `UNPLACEABLE_KEY_TABLES`:

| file:line | kind |
|---|---|
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:154` | declaration |
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:202` | prose in `SCOPE_AWAITING_MIGRATION` docblock |
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:401` | **read** — `$allowList = self::UNPLACEABLE_KEY_TABLES;` |
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:480` | prose |
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:535` | prose |
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:558` | **read** — `foreach (self::UNPLACEABLE_KEY_TABLES as $tfName => $cols)` |
| `tests/Ingest/EveryCataloguedTableIsReachableTest.php:388` | prose inside a failure-message string |
| `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:506` | prose (a claim, refuted below) |
| `docs/decisions.md:24`; `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md:59,75,342,365`; `docs/verbatim-goals.md:3924,3960`; `.superpowers/sdd/**` | docs / archive prose |

**Only two executable reads, both in the same test file. No production code consults it:** `timeout -k 5 30 grep -rn "UNPLACEABLE" src/` → **exit 1, zero matches**. `MirrorTableResolver.php` has no such set and no mention of any of the five column names. `docs/decisions.md:24` already records the plan's error: `` | `UNPLACEABLE_KEY_TABLES` in `src/Schema/Mirror/MirrorTableResolver.php` | `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:154` | the test, not the resolver | ``.

# 3. What membership means — ONE sentence

**Membership means the test's own static oracle computed `isFillable() === false` for that table's key column(s) *and* the shipped DDL declares those columns `NOT NULL` with no default — i.e. option (a), "the key column is unfillable by the payload", as computed from catalog + TL rather than observed from a live drop.**

Deciding code — full-map **equality**, so membership is neither a skip nor an exemption nor an expected-failure:

```php
// tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:392-412
        foreach ($table->keyColumns as $col) {
            if ($this->isFillable($entry, $table, $scheme, $col)) {
                continue;
            }
            $unfillable[$tfName][] = $col;
        }
        ksort($unfillable);

        $allowList = self::UNPLACEABLE_KEY_TABLES;
        ksort($allowList);

        self::assertSame(
            $allowList,
            $unfillable,
            'the set of catalog tables whose shipped primary key a decomposed row cannot cover '
            .'has changed: a NEW entry means a table whose facts degrade to keying clues and never '
            .'place (add an expressed keyFrom derivation, or widen the allow-list with a reason); a '
            .'MISSING entry means a table was fixed and should be re-classified rather than left '
            .'floating in an allow-list that no longer describes reality.',
        );
```

Second conjunct, the DDL-default shape:

```php
// tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:557-566
        // The allow-list's shape: NOT NULL, no default → a bare insert RAISES.
        foreach (self::UNPLACEABLE_KEY_TABLES as $tfName => $cols) {
            foreach ($cols as $col) {
                self::assertNull(
                    $this->columnDefault($db, $tfName, $col),
                    "{$tfName}.{$col} declares a DDL default, so this table is NOT protected by the NOT NULL drop — "
                    .'reclassify it: a table with a default can be inserted at a 0/0 key and corrupt silently',
                );
```

Three code facts that kill the weaker readings:

1. **Membership is not a skip.** The key-vs-shipped-PK gate (`:209-250`) skips only `CONTEXT_KEY_TABLES` (`:216`) and `SCOPE_AWAITING_MIGRATION` (`:232`). `UNPLACEABLE_KEY_TABLES` tables still go through that comparison unconditionally.
2. **`isFillable()` is the definition** (`:675-707`, docblock `:654-674`): declared base column, ctor param, `keyFrom` derivation resolving to one of those, or a peer-pair half.
3. **Membership is a PASS condition.** `:560-564` is `assertNull` — being in the list is what *makes* the "no default ⇒ loud drop" property asserted. There is no `markTestSkipped`, no `incomplete`, no xfail in the file (verified by reading all 849 lines). The intent is stated at `:361-364`: `` * So the set below is asserted EQUAL to a closed, measured allow-list. * That direction is the point: it fails when a table JOINS the set (a new * unfillable key is a regression) as well as when one leaves it (a fixed * table must be re-classified rather than silently forgotten). ``

**Two caveats I will not hide:**

- **The oracle is per-TL-type, not per-row.** `isCtorParam()` returns true if *any* ctor of the type carries the param (`:777-789`). So "fillable" means *some* constructor could, not *this row* will. That seam is exactly where the plan's live collision report sits (§6).
- **`test_no_table_ships_a_key_the_payload_can_never_fill` (`:306-336`) discards its own result for non-context tables:**
```php
// tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:319-324
                // Context-free union stores keyed by a synthetic id are the
                // designed behaviour of the curated dial, not this defect.
                if (! in_array($tfName, self::CONTEXT_KEY_TABLES, true)) {
                    continue;
                }
                $unfillable[$tfName][] = $col;
```
  Its docblock `:301-304` claims "a future catalog entry whose key the payload cannot supply … fails here". **It does not** — a new unfillable non-context table is skipped silently; only the `:383` test catches it. Comment overstates code.

# 4. The ~480 comment, and the body it refers to

Verbatim, `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:478-489`:

```php
    /**
     * The regression that motivated the peer branch in `isFillable()`: the two
     * peer-keyed tables were pinned in `UNPLACEABLE_KEY_TABLES` as broken when
     * they place perfectly. This asserts it end to end — real decomposer, real
     * writer, real shipped migration — so a future oracle that forgets the peer
     * pair again fails HERE first, with a symptom a reader can believe.
     *
     * A peer key is two columns from one payload field, so the assertion is on
     * BOTH halves landing with the wire's own peer: `peer_type` is the
     * canonical enum (1=user, 2=chat, 3=channel) and `peer_id` the id Telegram
     * supplied. Zero clues, zero write clues.
     */
```

The body, `:490-529` (assertions quoted, payload elided):

```php
    public function test_a_peer_keyed_table_places_its_whole_key_pair_with_no_clue(): void
    {
        $db = $this->shippedSchema(
            self::PACKAGE_ROOT.'/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php',
        );
        …
        $fact = $decomposer->decompose('tf_dialogs', 1, [
            '_' => 'dialog',
            'peer' => ['_' => 'peerUser', 'user_id' => 777],
            …
        ]);
        …
        self::assertIsArray($row, 'no tf_dialogs row was decomposed');
        self::assertSame([], $fact['clues'], 'a dialog carrying a real peer must place with no clue at all');
        self::assertSame(1, (int) ($row['peer_type'] ?? 0), 'peer_type must carry the canonical user enum (1)');
        self::assertSame(777, (int) ($row['peer_id'] ?? 0), 'peer_id must carry the id the wire supplied');

        $write = (new MirrorFactWriter)->write($db, [['table' => 'tf_dialogs', 'row' => $row]]);
        self::assertSame(1, $write['inserted'], 'the dialog row must place into the shipped DDL');
        self::assertSame([], $write['fkClues'], 'the dialog row must place with no write clue at all');

        $stored = $db->table('tf_dialogs')->where('account_id', 1)->where('peer_type', 1)->where('peer_id', 777)->first();
        self::assertNotNull($stored, 'the row must be addressable on the peer pair that IS its primary key');
    }
```

**What the body asserts:** a strictly *positive* end-to-end fact — a real `peerUser` payload decomposes with **zero** clues; both peer halves carry the wire's own values; `MirrorFactWriter::write()` returns `inserted === 1` with **zero** write clues; the row is addressable on its real PK `(1, 1, 777)`.

**Membership treatment: none of skipped / exempted / expected-failure.** The body never reads the constant. It asserts that a table which is **not** a member places correctly. The comment describes a **historical, already-reverted** state: `tf_dialogs` and `tf_saved_dialogs` were removed on 2026-10-02 (`:87-96`) and neither is in the array today. Coupling to the constant is indirect but enforced — if `isFillable()` lost its peer branch, `tf_dialogs` re-enters `$unfillable`, `assertSame` at `:404` fails with a readable diff, and this test supplies the believable symptom.

Related, `test_a_peer_keyed_table_with_a_ddl_default_would_corrupt_silently_not_drop_loudly` (`:549-586`) is explicit that the `tf_dialogs` hazard is deliberately **not** an entry: `:543-547` *"Deliberately NOT a runtime guard, and deliberately NOT an allow-list entry"*; `:569-573` asserts `tf_dialogs.peer_type` still defaults to `'0'`; `:579-585` asserts a bare insert still lands at `(1, 0, 0)`.

# 5. Class docblock, and the doc that defines the set's purpose

```php
// tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:20-39
/**
 * Cycle 31 gate: the key MirrorTableResolver writes must be the key the
 * shipped DDL declares.
 *
 * `MirrorCatalogShipsInMigrationsTest` (added 2026-09-29, commit 380aff82)
 * asserts the catalog and the shipped set agree on table NAMES. Names are not
 * enough: `MirrorIngesterFactory` resolves a decoded constructor to a table,
 * `MirrorFactDecomposer` fills that table's `keyColumns` from the payload, and
 * `MirrorFactWriter` inserts the row. If the resolved key is not the shipped
 * PRIMARY KEY the row cannot place — and nothing in the suite compared the
 * two, so the divergence was invisible.
 *
 * The finding that motivated this test named four tables. Ground truth, read
 * from the resolver, the shipped `Schema::create` blocks and the models, is
 * that only ONE of the four was a key-NAMING divergence. The other three are
 * worse and are not fixable by declaring a key — see
 * `test_three_tables_ship_a_designer_key_the_payload_never_carries`, which
 * pins them as a named, asserted, still-open class rather than a green suite
 * bought by widening scope.
 */
```

**Dangling reference:** `test_three_tables_ship_a_designer_key_the_payload_never_carries` does not exist. The file's eight methods are `test_every_catalog_table_ships_the_key_the_resolver_writes`, `test_the_scope_awaiting_migration_set_is_exactly_the_measured_one`, `test_no_table_ships_a_key_the_payload_can_never_fill`, `test_the_set_of_tables_whose_shipped_key_a_row_cannot_cover_is_exactly_the_measured_allow_list`, `test_business_chat_link_places_on_the_link_the_ddl_declares`, `test_a_declared_key_the_payload_cannot_carry_is_rejected_at_load`, `test_a_peer_keyed_table_places_its_whole_key_pair_with_no_clue`, `test_a_peer_keyed_table_with_a_ddl_default_would_corrupt_silently_not_drop_loudly`. It was evidently renamed to the `..._allow_list` name at `:383`.

The purpose-defining comment for the set is `:338-382`, notably `:374-378`: `` * This set describes tables that never PLACE. It is not a register of every * key-hazard in the catalog — a table whose key column carries a DDL default * can be inserted with a 0/0 key and corrupt silently while still placing, * and no membership here says anything about that. ``

# 6. `tf_message_medias` vs `tf_messages_media`

**`tf_message_medias` (gap table, `message_media_id`) — NOT a member.**
Evidence: the array at `:154-160` has exactly five keys and this is not one of them. Mechanism, `src/Schema/schema/mirror-catalog.json:1045-1052`:
```json
  "key": [
   "message_media_id"
  ],
  "keyFrom": {
   "message_media_id": "id"
  },
  "sources": [
 {
    "ctor": "message",
    "field": "media",
    "context": [
     "id"
    ]
   }
```
Live docblock `:130-135`: `` * `tf_message_medias` left this list on 2026-10-03: its key column `message_media_id` is still not a `MessageMedia` constructor parameter, but it is now supplied by the `sources.context: ["id"]` overlay ``. `isFillable()` (`:693-695`) takes `keySource('message_media_id') === 'id'` → `isCtorParam(MessageMedia, 'id')` → **true**, because exactly one of nineteen ctors carries it: `src/Schema/schema/sources/api_full.tl:137` `messageMediaStory#68cb6283 … peer:Peer id:int story:flags.0?StoryItem = MessageMedia;`. Hence the green `assertSame` at `:404` *requires* its absence. DDL: `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:132`.

**`tf_messages_media` (curated media table) — NOT a member, and not even reachable by this test.**
Absent from `:154-160`; and `grep -n "tf_messages_media" src/Schema/schema/mirror-catalog.json` → **exit 1, no match**. It is not a catalog entry, so the loops at `:311`/`:388` (`foreach ($catalog->tableNames() as $tfName)`) never visit it and membership could not be expressed for it. Its DDL is `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php:25` (keyed on `id` with a `message_peer_*` scope); model at `src/Teleframe/Mirror/Models/TfMessageMedia.php:38`.

**Where the older plan conflated them — and it errs in the opposite direction from expected.** `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md:57-60`: `` **`tf_message_medias` keys on `message_media_id`**, which is one of the five `UNPLACEABLE_KEY_TABLES` entries left over from Task 2.1 — a fabricated column that no constructor carries. `` Two refutable parts: (i) `tf_message_medias` is **not** one of the five entries, and `message_media_id` is not an entry column at all (the action entry is `message_action_id`); (ii) "no constructor carries" is false — `messageMediaStory` does. Its live evidence at `:362-366` (`Duplicate entry '1724372757-958882' for key 'tf_message_medias.PRIMARY'`) may still describe a real runtime defect, but **not** via allow-list membership, and this suite is structurally blind to it: the oracle is per-type, so it certifies `message_media_id` as fillable on the strength of 1 of 19 constructors. I did not reproduce the collision and do not claim it is bogus — only that the plan's stated *reason* is refuted by the code.

**One more comment-vs-code disagreement, found this run.** `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:505-515` claims `` * The catalog is authoritative for what places, so `tf_message_actions` was * REMOVED from the `UNPLACEABLE_KEY_TABLES` constant in `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` `` and that "the other four keep their place". **False as of the tree:** `tf_message_actions` **is** in the array (`:155`), and the sibling file's own current docblock at `:137-146` explains why — `` * `tf_message_actions` was MEASURED as parallel … its `keyFrom` + `sources` were * written, load-validated, and then REVERTED, so it correctly sits in this * list again. `` The very next assertion in that file (`:520`) uses the four non-action names, so only its comment is stale. Two files now disagree about whether `tf_message_actions` is a member; the array and the green `assertSame` say it **is**.

# 7. Commands run, with exit status

| # | command (all `timeout -k 5`) | exit | note |
|---|---|---|---|
| 1 | `timeout -k 5 30 wc -l tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` | 0 | 849 |
| 2 | `timeout -k 5 30 grep -rn "UNPLACEABLE_KEY_TABLES" . --include=*` | 0 | §2 table |
| 3 | `timeout -k 5 30 grep -rn "tf_message_medias\|tf_messages_media" src/ --include=*.php --include=*.json \| head -40` | 0 | §6 |
| 4 | `timeout -k 5 30 grep -rn "UNPLACEABLE" src/` | **1** | **no matches — production never reads it** |
| 5 | `timeout -k 5 30 grep -n "tf_messages_media" src/Schema/schema/mirror-catalog.json` | **1** | not a catalog table |
| 6 | `timeout -k 5 30 grep -c "tf_message_medias" src/Schema/schema/mirror-catalog.json` | 0 | count 1 |
| 7 | `timeout -k 5 30 sed -n '125,135p' …2026_09_29_000100_create_tf_mirror_gap_tables.php` | 0 | |
| 8 | `timeout -k 5 30 sed -n '20,45p' …2026_09_14_200012_create_tf_message_medias_tables.php` | 0 | |
| 9 | `timeout -k 5 240 vendor/bin/phpunit tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php --filter 'allow_list\|peer_keyed'` | 0 | `OK (3 tests, 15 assertions)` |
| 10 | `timeout -k 5 30 sed -n '1024,1060p' src/Schema/schema/mirror-catalog.json` | 0 | |
| 11 | `timeout -k 5 240 vendor/bin/phpunit tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` | 0 | `OK (8 tests, 24 assertions)` |
| 12 | `timeout -k 5 30 grep -rn "message_media_id\|message_entity_id\|reaction_id\|todo_list_id\|saved_reaction_tag_id" src/Schema/Mirror/MirrorTableResolver.php` | 1 | no matches (resolver knows nothing of the set) |
| 13 | `timeout -k 5 30 sed -n '20,28p' docs/decisions.md`; `… '55,62p'` and `'360,370p'` of the mirror-writer-integrity plan | 0 | §2, §6 |
| 14 | `timeout -k 5 30 grep -n "^messageMedia[A-Za-z]*#" src/Schema/schema/sources/TL_telegram_v227.tl` | **2** | wrong path — test uses repo-root `schema/` symlink-free copy |
| 15 | `timeout -k 5 30 grep -rn "^messageMedia[A-Za-z]*#" src/Schema/schema/sources/*.tl \| head -25` | 0 | `messageMediaStory` carries `id:int` |
| 16 | `timeout -k 5 30 ls -ld schema src/Schema` | 0 | root `schema/sources/TL_telegram_v227.tl` exists, hence the suite runs |
| 17 | `timeout -k 5 30 git status --short \| head -20` | 0 | beat; residue is other lanes' — **none of my quoted files are dirty** |
| 18 | `timeout -k 5 30 tail -6 docs/agent-registry.md` | 0 | my L2 row present |
| 19 | `timeout -k 5 30 ls tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php tests/Schema/MirrorScopedKeyDeclarationTest.php` | 0 | both exist (refs at `:386` valid) |
| 20 | `timeout -k 5 30 grep -rn "class MirrorResolverKeyMatchesShippedDdlTest\|UNPLACEABLE" src/ tests/ --include=*.php \| grep -v "^tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php"` | 0 | found `MirrorDeclaredSourcesPlaceRowTest.php:506` |
| 21 | `timeout -k 5 30 sed -n '495,525p' tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php` | 0 | stale-comment evidence |

Read-tool reads: the full 849-line

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

Registration already banked (`| \`l2-derivekeycolumns-tf_message_medias\` | L2 | VERIFY (execute-dont-read) | L1 goal-agent … |` is in `docs/agent-registry.md`, now above other agents' rows). No file edited this run — the task forbids it. Final report:

---

## 1. The declaration

`tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:154-160`
```php
    private const UNPLACEABLE_KEY_TABLES = [
        'tf_message_actions' => ['message_action_id'],
        'tf_message_entities' => ['message_entity_id'],
        'tf_reactions' => ['reaction_id'],
        'tf_saved_reaction_tags' => ['saved_reaction_tag_id'],
        'tf_todo_lists' => ['todo_list_id'],
    ];
```
Five entries; shape `array<string, list<string>>` = table → unreachable key columns; `private const` on `final class MirrorResolverKeyMatchesShippedDdlTest` (`:40`).

**Two docblocks are stacked on it and they disagree.** `:73-124` (older) lists **SIX** names at `:80-85`, including `` `tf_message_medias` (`message_media

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

Report was completed in full in my prior turns; condensed restatement so it lands complete:

**1. Declaration** — `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:154-160`, five entries: `tf_message_actions=>['message_action_id']`, `tf_message

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

The file changed under me — another lane edited it. Re-verifying before I report.

All re-verified against the **current** file (it changed under me mid-task: 849→1163 lines, constant moved `:154`→`:225`, `tf_message_actions` removed, `isContextSupplied()` added). Report below is against the tree as it stands now.

## 1. Declaration — `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:225-230`

```php
    private const UNPLACEABLE_KEY_TABLES = [
        'tf_message_entities' => ['message_entity_id'],
        'tf_reactions' => ['reaction_id'],
        'tf_saved_reaction_tags' => ['saved_reaction_tag_id'],
        'tf_todo_lists' => ['todo_list_id'],
    ];
```

**FOUR** entries (was five when I first read it at `:154`, `tf_message_actions` removed 2026-10-04). Shape `array<string, list<string>>` = table → unreachable key column. Two docblocks are still stacked on it (`:74-128`, `:129-224`); `:129-224` is the attached one. The older `:81-85` now agrees with the array (it was the stale six-name one).

## 2. Every usage (whole-repo grep)

Executable reads — **two, both in this file**:
- `:473` — `$allowList = self::UNPLACEABLE_KEY_TABLES;`
- `:819` — `foreach (self::UNPLACEABLE_KEY_TABLES as $tfName => $cols) {`

Prose only: this file `:100`, `:272`, `:552`, `:606`, `:796`; `tests/Ingest/EveryCataloguedTableIsReachableTest.php:388`; `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:506`; `docs/decisions.md:24`; `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md:59,75,342,365`; `docs/verbatim-goals.md:3924,3960`; `.superpowers/sdd/**`.

**Production never consults it.** `grep -rn "UNPLACEABLE" src/` → **exit 1, zero matches**. `MirrorTableResolver.php` names none of the four columns. `docs/decisions.md:24` already records the plan's error (test file, not the resolver).

## 3. Membership means — one sentence

**The test's static oracle computed `isFillable() === false` for that table's key column *and* the shipped DDL gives that column no default — i.e. option (a), "unfillable by the payload", derived from catalog+TL, never observed from a live drop.**

```php
// :464-484 foreach ($table->keyColumns as $col) {
                if ($this->isFillable($entry, $table, $scheme, $col)) {
                    continue;
                }
                $unfillable[$tfName][] = $col;
            }
        }
        ksort($unfillable);

        $allowList = self::UNPLACEABLE_KEY_TABLES;
        ksort($allowList);

        self::assertSame(
            $allowList,
            $unfillable,
```
Full-map **equality** — not a skip, not an exemption, not an xfail (no `markTestSkipped`/`incomplete` in the file). Second conjunct at `:817-826`: `self::assertNull($this->columnDefault($db, $tfName, $col), …)` — membership is what makes "NOT NULL ⇒ loud drop" a PASS condition.

Three facts that fix the reading:
1. **Not a skip.** The key-vs-PK gate `:279+` skips only `CONTEXT_KEY_TABLES` (`:286`) and `SCOPE_AWAITING_MIGRATION` (empty, `:277`); unplaceable tables still go through it.
2. **`isFillable()` `:936-979` is the definition** — base column, peer-pair half (`:950`), **context overlay (`:961`)**, or `keyFrom` derivation (`:965-978`).
3. **New since my first read:** the context-overlay branch `:961` → `isContextSupplied()` `:1007-1021` — *"a `sources` edge overlays the parent fields it declares in `context` UNDER the nested payload … so a key column the entry's own constructors never carry is still filled"*. Its docblock `:992-1005` states why: *"none of the 67 `MessageAction` constructors … carries a bare `id:int`, so the ctor-param branch genuinely cannot see this key — the overlay is the ONLY source, and an oracle that models only constructors calls a placing table unplaceable."* **This is the answer to the upstream engineering question: a prior oracle modelled constructors only and produced false "unplaceable" verdicts.**

## 4. The ~552 comment and its test body

`:550-561` verbatim (the sentence you quoted moved from `:480` to `:552`):
```php
     * The regression that motivated the peer branch in `isFillable()`: the two
     * peer-keyed tables were pinned in `UNPLACEABLE_KEY_TABLES` as broken when
     * they place perfectly. This asserts it end to end — real decomposer, real
     * writer, real shipped migration — so a future oracle that forgets the peer
     * pair again fails HERE first, with a symptom a reader can believe.
```
Body `test_a_peer_keyed_table_places_its_whole_key_pair_with_no_clue()` `:562-601` asserts, for `tf_dialogs` on a real `peerUser` payload: `$fact['clues'] === []` (`:591`), `peer_type === 1` (`:592`), `peer_id === 777` (`:593`), `$write['inserted'] === 1` (`:596`), `$write['fkClues'] === []` (`:597`), row addressable on its real PK (`:599-600`).

**Treatment of membership: none of skipped / exempted / expected-failure.** The body never reads the constant; it is a positive assertion about a table that is *not* a member. The comment describes a reverted historical state (`tf_dialogs`/`tf_saved_dialogs`, removed 2026-10-02, `:87-96`).

## 5. Class docblock `:20-39`

> "Cycle 31 gate: the key MirrorTableResolver writes must be the key the shipped DDL declares … `MirrorFactDecomposer` fills that table's `keyColumns` from the payload, and `MirrorFactWriter` inserts the row. If the resolved key is not the shipped PRIMARY KEY the row cannot place — and nothing in the suite compared the two, so the divergence was invisible."

It still cites `test_three_tables_ship_a_designer_key_the_payload_never_carries`, which does not exist (the file now has 10 tests, all green). Set-purpose comment `:446-450`: *"This set describes tables that never PLACE. It is not a register of every key-hazard in the catalog — a table whose key column carries a DDL default can be inserted with a 0/0 key and corrupt silently while still placing, and no membership here says anything about that."*

## 6. `tf_message_medias` vs `tf_messages_media`

**Neither is a member.** `tf_message_medias` was removed 2026-10-03 (`:138-145`); `tf_messages_media` is absent from the catalog entirely (verified: `tf_messages_media in catalog: False`), so the loops at `:460` never visit it — membership could not be expressed for it. Catalog now: `tf_message_actions` and `tf_message_medias` both carry `keyFrom {…:"id"}`, `scoped_by ["peer_type","peer_id"]`, `sources context ["id","peer_id"]`; the four unplaceable tables carry none of these.

**The 2026-10-04 plan's premise is now doubly refuted by the tree.** Its `:59`/`:365` claim that `tf_message_medias` is "one of the five `UNPLACEABLE_KEY_TABLES` entries" and keys on a "fabricated column that no constructor carries" is false on both counts (not a member; `messageMediaStory` does carry `id`, which is why `:147-160` had to add a correction). Worse, its live `Duplicate entry … tf_message_medias.PRIMARY` evidence was **the same defect re-measured and fixed**: `:197-217` documents it, and `:620-647` records the identical silent-overwrite shape for `tf_message_actions`, fixed by widening the overlay and PK. **The collision was real; the allow-list was never its cause, and treating membership as the bug was a misread.** Note `docs/superpowers/plans/…:342` still says "Modify: `MirrorTableResolver.php` (the `UNPLACEABLE_KEY_TABLES` set)" — do not act on it.

One live stale comment: `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:505-515` claims `tf_message_actions` "was REMOVED" — now true, but it was written when the array still had five; its "the other four keep their place" is the current state, so this one is finally consistent.

## 7. Commands (all `timeout -k 5`)

`wc -l` 849→**0**; `grep -rn UNPLACEABLE_KEY_TABLES .` **0**; `grep -rn "tf_message_medias\|tf_messages_media" src/` **0**; `grep -rn UNPLACEABLE src/` **1 (none)**; `grep -n tf_messages_media mirror-catalog.json` **1**; `grep -c tf_message_medias mirror-catalog.json` **0 (count 1)**; `sed` gap/media migrations **0,0**; `phpunit --filter 'allow_list|peer_keyed'` **0 — OK (3 tests, 15 assertions)**; `sed` catalog 1024-1060 **0**; `phpunit <file>` (first pass) **0 — OK (8 tests, 24 assertions)**; `grep` key cols in MirrorTableResolver **1 (none)**; `sed` decisions.md + plan **0**; `grep` on `…/TL_telegram_v227.tl` **2 (bad path; root `schema/` copy exists)**; `grep` on `src/Schema/schema/sources/*.tl` **0**; `ls -ld schema src/Schema` **0**; `git status --short` **0** (none of my quoted files dirty *at that time*); `tail`/`grep -c` registry **0**; `grep -n UNPLACEABLE_KEY_TABLES <file>` (re-verify) **0**; `sed154,160p` → **proved the file had changed**; `sed 60-299`, `440-649`, `925-1024` (read tool); `phpunit <file>` (re-run) **0 — OK (10 tests, 40 assertions)**; `python3` catalog dump **0**.

**Not proven:** I did not reproduce the plan's live duplicate-key collision, did not run the full suite, and did not execute `isFillable()` per-table directly — the `tf_message_actions`/`tf_message_medias` fillability rests on the green `assertSame` (a full-map comparison, so it *is* proof of absence) plus the catalog dump.
