Child level L2. Repo /home/me/Documents/projects/teleframe. You are a GOAL-EXTRACTION lane.

DO NOT NEST. Work solo. READ-HEAVY, then report. You own NO files — you produce a REPORT,
not a commit. Do not edit anything in src/ or tests/. Do not commit, do not push.

=== THE QUESTION ===

There is a measured list of 8 catalog tables whose shipped PRIMARY KEY names a column
that the decomposed row can never carry. Find it, then determine whether it is real data
loss or a naming artefact, and how big the blast radius is.

Start here: `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` has a constant
named `UNPLACEABLE_KEY_TABLES` (added 2026-10-02) holding the 8 entries, and a test
`test_the_set_of_tables_whose_shipped_key_a_row_cannot_cover_is_exactly_the_measured_allow_list`.

=== WHAT TO DETERMINE, each with EVIDENCE ===

1. **The 8 tables, listed by name**, and for EACH one: what the shipped PK declares, what
   key column(s) the row lacks, and WHY the constructor cannot supply it (read the TL
   constructor in `src/Schema/schema/sources/TL_telegram_v227.tl` for each).

2. **Is the row genuinely LOST, or does it degrade gracefully?** The existing claim is
   that `MirrorFactDecomposer::keyValue()` (src/Schema/Mirror/MirrorFactDecomposer.php:129)
   emits a `"keying column ... missing from payload"` clue and the row does not place.
   VERIFY this per table by reading the code path — do not take the comment's word.
   Specifically: does the row get dropped, or does it get placed as a bare insert with a
   NULL/0 key? Read `MirrorFactWriter::placeRow()` — it falls back to a bare
   `$db->table($table)->insert($row)` when the row cannot cover its live PK. **If a bare
   insert happens, the rows are NOT lost — they are written under a wrong/zero key, which
   is arguably WORSE (silent corruption) than a drop.** Settle this definitively; the two
   outcomes demand completely different fixes.

3. **Blast radius.** How many of these 8 tables does the live ingest path actually
   REACH? Cross-reference `src/Schema/schema/mirror-catalog.json` (36 catalogued tables),
   the TL constructors, and which ctors the decomposer is actually fed. For each table,
   is there a real Telegram update that produces a row for it, or is it unreachable?

4. **The fix, per table, and whether it is even possible.** For each: can the key be
   supplied (a `keyFrom` expressed derivation in the catalog, as
   `src/Schema/Mirror/MirrorCatalog.php` supports)? Or is the shipped PK simply WRONG and
   the migration should be corrected? Read how `tf_bot_infos` (key `id` derived from
   `user_id`) and `tf_saved_star_gifts` (key `id` derived from `gift.id`) solved this via
   the `keyFrom` field, and assess whether the same mechanism applies to each of the 8.

5. **RANK the 8 by blast radius × likelihood**, and name the single worst one. That is
   the goal candidate I will execute next.

=== HARD CONSTRAINTS ===

- **DO NOT touch live Telegram, DO NOT read `.env`, DO NOT run any live gate.** The
  operator has real session credentials; this repo's rule is that live gates are opt-in
  and never automated. Static reading only. If you need to run a test, you may run
  `vendor/bin/phpunit` (it uses fakes/in-memory sqlite) but NEVER a command that opens a
  socket to Telegram.
- Repo hard rule: ZERO regex (`preg_*`) in `src/` outside `src/Laravel/`, `src/Schema/`,
  `src/Bot/`. Relevant only if you end up recommending a src change — flag it if so.
- Every command must carry a timeout: `timeout -k 5 <secs> <cmd>`.

=== RETURN ===

A compact report:
- the 8 tables with their PK / missing key / reason
- the settle on question 2 (drop vs corrupt-write), with the code lines that prove it
- blast radius per table
- the ranked list and the single worst offender
- the recommended fix per table
Quote `file:line` for every claim. If you cannot determine something, say
"UNDETERMINED" and say what you tried — never guess, and never present an inference as
a measurement.

I'll start by reading the key files.

Critical: `placeRow()` bare-inserts when the row lacks a PK column. Now the decomposer + DDL nullability.

Now the DDL nullability + resolver + catalog.

Now the resolver's peer handling, the ingester factory, and the `keyFrom` mechanism.

Key insight forming: peer columns are handled BEFORE key columns in the decomposer. Let me verify empirically.

Major structural finding forming. Let me verify empirically — write a probe script.

Now let me settle this empirically with a real probe against the actual catalog, resolver, decomposer and an in-memory sqlite writer.

Now the decisive empirical test: run the real decomposer + real writer against in-memory sqlite.

tf_dialogs decomposed **fully** — no clue. Let me get the DDL actually created to settle the write path.

Huge finding: `tf_dialogs`/`tf_saved_dialogs` rows **DO** carry the key. Now I must settle the write path with real DDL.

Definitive settle achieved. Now reachability — the walker, result ingester, and policy.

Now the decisive reachability probe: feed real parent payloads through the actual decomposer and see which of the 8 ever get a row.

Now the definitive reachability test — feed real parent updates through the actual pipeline.

Missing trailing comma on the updateBotMessageReaction entry.

Line 51 needs a trailing comma to close that entry.

My edit mangled line 51. Fixing it properly.

Critical: `tf_message_medias` never got a row despite `media` being an FK→ child. Let me pin down why.

Now let me verify the parentTf mechanism and the BackfillCommand dialog path.

Now let me verify the `parentTf: ''` skip and whether `tf_dialogs`/`tf_todo_lists` are ever reached.

Let me finish the reachability detail and the FK-amplification check.

Let me test the one path that could actually silently corrupt: an unresolvable peer on `tf_dialogs` (whose `peer_type` has `->default(0)`).

My label trick broke it. Let me use a separate table/label pair.

Let me make the unreachability claim airtight.

One more check: is `tf_messages_media` (the positioned child that *should* carry media) ever produced?

One final verification on the oracle's blindness and the catalog count.

Report complete. All findings measured against the real code with real migrations on in-memory sqlite.

---

# GOAL-EXTRACTION REPORT — the 8 `UNPLACEABLE_KEY_TABLES`

## 0. The headline: the allow-list is half wrong

`UNPLACEABLE_KEY_TABLES` (`tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:91-100`) asserts 8 tables. **Two of them are false entries**: `tf_dialogs` and `tf_saved_dialogs` are listed as having an uncoverable key, but both **place successfully, with zero clues**, on a real payload. The test's own oracle (`isFillable()`, :343-366) cannot see it, because it only models three sources — base column, ctor param, `keyFrom` path — and **the decomposer's peer-pair path (`fillPeerHalf`, MirrorFactDecomposer.php:304-353) is a fourth source the oracle does not model**.

Measured (`tf_dialogs`, real migration DDL, real decomposer + writer):

```
ROW: {"account_id":1,"constructor":"dialog","peer_type":1,"peer_id":777,...}
DECOMPOSE CLUES: []
WRITE: inserted=1 fkClues=[]
DB[tf_dialogs] after=1  NEW ROWS: [{"account_id":1,"peer_type":1,"peer_id":777,...}]
```

So the real list is **6, not 8**, and the gate is currently pinning two tables as broken that are provably fine.

---

## 1. The 8 tables: PK / missing key / why the ctor cannot supply it

| table | shipped PK | missing key | TL ctor proof | reality |
|---|---|---|---|---|
| `tf_dialogs` | `(account_id, peer_type, peer_id)` — `2026_09_14_200004:71` | none — **oracle artifact** | `dialog#fc89f7f3 ... peer:Peer ...` (TL:212) | **PLACES OK** |
| `tf_saved_dialogs` | `(account_id, peer_type, peer_id)` — `2026_09_14_200050:59` | none — **oracle artifact** | `savedDialog#bd87cb6c ... peer:Peer` (TL:1807) | **PLACES OK** |
| `tf_message_entities` | `(account_id, message_entity_id)` — `2026_09_29_000100:129` | `message_entity_id` | `messageEntityUrl#6ed02538 offset:int length:int` (TL:729) — **no id param on any of the 25 ctors** | genuine gap |
| `tf_message_medias` | `(account_id, message_media_id)` — `:139` | `message_media_id` | `messageMediaEmpty#... = MessageMedia` (zero params) | genuine gap |
| `tf_message_actions` | `(account_id, message_action_id)` — `:156` | `message_action_id` | `messageActionEmpty#... = MessageAction` (zero params) | genuine gap |
| `tf_reactions` | `(account_id, reaction_id)` — `:57` | `reaction_id` | `reactionEmoji#1b2286b8 emoticon:string` (TL:1611) — only `emoticon` | genuine gap |
| `tf_saved_reaction_tags` | `(account_id, saved_reaction_tag_id)` — `:111` | `saved_reaction_tag_id` | `savedReactionTag#cb6ff828 reaction:Reaction title:flags.0?string count:int` (TL:1814) | genuine gap |
| `tf_todo_lists` | `(account_id, todo_list_id)` — `2026_09_14_200050:166` | `todo_list_id` | `todoList#49b92a26 flags:# others_can_append:flags.0?true ... title:TextWithEntities list:Vector<TodoItem>` (TL:2067) | genuine gap |

The 6 synthetic keys are `deriveKeyColumns()` falling through to rule 5/4 (MirrorTableResolver.php:132-136, :168-169) — fabricated `{singular}_id`, precisely the case the docblock at MirrorTableResolver.php:267-269 claims they were built for.

---

## 2. SETTLED: **DROP, not corrupt-write** — but only by accident of DDL

**The two outcomes are not the same, and I measured both.**

The chain is: decomposer emits clue → **but still returns the row** (`$rows[] = ['table'=>$tfName,'row'=>$parentRow]` at MirrorFactDecomposer.php:166 is unconditional) → writer filters columns → `placeRow()` finds the row lacks a PK column → **bare `$db->table($table)->insert($row)`** (MirrorFactWriter.php:315-319) → the DDL's NOT NULL, no-default synthetic column rejects it → caught at MirrorFactWriter.php:187-188 as an `fkClues` entry. Measured for all 6:

```
tf_message_entities  CLUES: ["keying column 'message_entity_id' missing from payload — cannot place the fact"]
WRITE: inserted=0 fkClues=["NOT NULL constraint failed ... tf_message_entities.message_entity_id"]
DB before=0 after=0
```

`inserted=0`, row count unchanged — **a loud, reported drop, not a silent corrupt write.**

**Proof the drop is a DDL accident, not a designed safeguard:** the 6 columns are declared `$table->bigInteger('reaction_id')` with **no `->default()` and no `->autoIncrement()`** (verified: zero `->default`/`autoIncrement` matches on those 6 lines). The writer's bare insert is reached *only because* the column is NOT NULL with no default. Had any of these been `->default(0)` — exactly as `tf_dialogs.peer_type` is (`2026_09_14_200004:53-54`) — the bare insert would have **succeeded** and written a row keyed `(account_id, 0, 0)`. I proved that variant exists:

```
tf_dialogs, NO peer in payload:
  ROW: {"account_id":1,"constructor":"dialog","top_message":5,...}   <- no peer_type, no peer_id
  WRITE: inserted=1  fkClues=[]
  DB after=1  NEW ROWS: [{"account_id":1,"peer_type":0,"peer_id":0,"constructor":"dialog",...}]
```

**That is genuine silent corruption and it is live on `tf_dialogs` today** — an unresolvable/missing peer writes every such dialog into one `(account_id, 0, 0)` row, later ones overwriting earlier ones. `MirrorFactDecomposer.php:344-350` explicitly refuses to write 0/0 for peers ("instead of silently writing 0/0 into the mirror"), and the DDL's `->default(0)` then does exactly that one layer down. `tf_saved_dialogs.peer_id` has no default (`2026_09_14_200050:56`) so it correctly drops.

**Verdict:** the 6 synthetic-id tables are **loudly dropped** (data loss, correctly reported). `tf_dialogs` on an unresolvable peer is **silently corrupted** (worse, and *not* in the allow-list).

---

## 3. Blast radius — **6 of the 8 are UNREACHABLE**

Measured by feeding realistic decoded payloads through the real walker + real top-level ctor routing + real decomposer:

```
tf_dialogs               ["bare dialog (top level)"]     <- but see below
tf_saved_dialogs         ["messages.savedDialogs"]      <- REACHED, and places
tf_message_entities      NEVER REACHED
tf_message_medias        NEVER REACHED
tf_message_actions       NEVER REACHED
tf_reactions             NEVER REACHED
tf_saved_reaction_tags   NEVER REACHED
tf_todo_lists            NEVER REACHED
```

Two independent proofs of unreachability for the 6:

**(A) Top-level ctor routing cannot fire.** No ctor of any of the 8 is an `Update` constructor (verified against the full `Update` type), and the bus carries Updates. `tableForCtor()` on an unwrapped update never lands on these.

**(B) The walker cannot route them.** `MirrorNestedSourceWalker` follows **only** declared `sources` (MirrorNestedSourceWalker.php:74, :105). Of the 8, **only `tf_saved_dialogs` declares any** (`mirror-catalog.json`, verified: the other 7 have `sources: null`). `messages.dialogs`, `messages.savedReactionTags`, `message`, `messageService` are all **NOT declared source parents**, so the walker never descends into them.

And the FK→ child edge is explicitly **skipped**: `tf_message_medias`, `tf_message_actions`, `tf_reactions` DO appear as child nodes — but with `parentTf=''`, and MirrorFactDecomposer.php:170-171 skips any child whose `parentTf !== $tfName` ("shared catalog node ... own context, own key"). Confirmed: feeding `message.media`, `messageMediaWebPage`, `messageService.action`, and `message.reactions.results` produces **only** `tf_messages` / `tf_messages_service` / `tf_messages_reactions`. **Not** `tf_message_medias`, `tf_message_actions`, `tf_reactions`, and **not** `tf_messages_media`, `tf_messages_entities`, `tf_messages_service_action` either.

`tf_dialogs` is reachable **only** as a bare top-level ctor, which requires a `messages.getDialogs` result routed as a top-level payload — but the result route has **no top-level routing at all** (MirrorResultIngester.php:85 walks only the walker) and `BackfillCommand::fetchDialogsPage` feeds `DialogDiscovery`, not the mirror (BackfillCommand.php:140-150). So `tf_dialogs` is effectively unreachable too, though not provably so under every future wiring.

---

## 4. The fix, per table — `keyFrom` does **not** apply to any of the 6

`keyFrom` (MirrorCatalog.php:290-297, MirrorTableEntry.php:79-82) requires the value to exist on the wire as `param` or `fkField.param` of a **declared `FK→` base field**. Checked each:

- `tf_reactions` / `tf_saved_reaction_tags` / `tf_message_medias` / `tf_message_actions` — the nested object that *would* supply context lives under a parent field (`reactions.results`, `savedReactionTag.reaction`, `message.media`, `messageService.action`), and none of the 8 declares a matching `FK→` base field. `keyFrom` **cannot** express it. The `assertDerivable` guard would reject it at load.
- `tf_message_entities` — `entities` is `1:N child`, not `FK→`, and the parent key (`message.id`) is the enclosing context, not a payload field. Same blocker as `CONTEXT_KEY_TABLES`/`tf_channel_participants`.
- `tf_todo_lists` — `title` is `FK→TextWithEntities`; no id there. `list` is `1:N child`. `keyFrom` cannot reach it.

**Conclusion: for all 6 the shipped PK is simply WRONG** — a synthetic autoincrement-shaped column that neither the wire nor the catalog can fill. The two mechanisms that *would* work:

1. **`->autoIncrement()` on the synthetic column** + drop it from the composite PK — the DDL already uses bare `bigInteger('reaction_id')` with no default, i.e. it was *shaped* for autoincrement and never wired. Cheap, and it makes the bare insert at MirrorFactWriter.php:317 land correctly. **Caveat: this trades "loud drop" for "rows that can never be re-addressed", and `updateOrInsert` convergence is lost for these tables.**
2. **Key on the real Telegram coordinate** — the pattern the sibling tables already solved: `tf_messages_entities` / `tf_messages_media` / `tf_messages_service_action` are positioned children keyed `(account_id, id, position)` and DO place correctly. The fix is to **make the catalog produce those rows** (i.e. give the 6 a `sources`-equivalent or fix the `parentTf` skip), and treat the 6 context-free tables as dead DDL.

For the 2 false entries: **remove `tf_dialogs` and `tf_saved_dialogs` from the allow-list**, and fix the oracle so `isFillable()` models `fillPeerHalf` — otherwise the gate keeps asserting two healthy tables are broken.

---

## 5. Ranking by blast radius × likelihood

| # | table | radius | likelihood | note |
|---|---|---|---|---|
| 1 | **`tf_reactions`** | **HIGHEST** | **HIGHEST** | The only one with a *frequently-occurring* wire carrier: `message.reactions.results` and `messageService.reactions` arrive on **every** reacted message/chat (`messages.reactions#eafdf716 reactions:Vector<Reaction>`, TL:1620). Silent, permanent, unbounded-row-count data loss. |
| 2 | `tf_message_medias` | high | high | `message.media` on every media message. Same `parentTf` skip. |
| 3 | `tf_message_actions` | medium | medium | `messageService.action` — service messages only. |
| 4 | `tf_message_entities` | high | medium | Every formatted message, but `tf_messages_entities` (positioned) already captures it — so this is **duplication, not net loss**. |
| 5 | `tf_todo_lists` | low | low | Only via `messageMediaToDo.todo` (TL:141) — and that whole path is gated behind the media defect. 3 shipped child tables (`_title`, `_list`) FK off it and are unreachable too. |
| 6 | `tf_saved_reaction_tags` | low | low | Needs `messages.getSavedReactionTags` (TL:2624) which is **not** in `MirrorResultPolicy::DEFAULT_METHODS` (MirrorResultPolicy.php:76-84) — never dialled. |
| 7 | `tf_saved_dialogs` | — | — | **NOT BROKEN.** Reached and places. Allow-list entry is false. |
| 8 | `tf_dialogs` | — | — | Key is fine; but on an unresolvable peer it **silently writes `(account_id,0,0)`** — a live corruption path *not* covered by the allow-list. |

### Single worst offender: **`tf_reactions`**

Highest radius (every reaction on every message/chat), highest likelihood (unconditional on any reaction), and it is **silent** — the walker never routes it, the FK child edge is skipped, and there is no competing positioned child table to catch the data the way there is for entities.

### The finding that outranks all 8

The **real** defect is not the PK. It is that **6 tables are unreachable**, and the `parentTf=''` skip at **MirrorFactDecomposer.php:170-171** is the single line that makes `tf_message_medias`, `tf_message_actions` and `tf_reactions` dead. Fixing the synthetic PKs on tables nothing routes to would deliver zero data.

**Recommended goal:** make the 6 reachable first (the `parentTf` skip / missing `sources`), and only then decide PK shape. Separately and cheaply: correct the allow-list (drop the 2 false entries) and close the `tf_dialogs` `->default(0)` corruption.

*Zero-regex flag:* if the fix touches `src/Schema/`, `preg_*` is **allowed** there per AGENTS.md — no constraint violated. No src files were edited; report only.
