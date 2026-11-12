Child level L2. Repo /home/me/Documents/projects/teleframe. **READ-ONLY → REPORT.** You may nest (depth 3, disjoint areas, read-only).

**You own NO files. Do not edit, commit, or push. `/tmp` probes only.**
**DELIVER INCREMENTALLY** — state each proven finding as soon as you have it; 4 lanes were
canceled mid-run this session.

=== THE OPERATOR'S ORDER — your slice is COVERAGE: does the mirror model Telegram's schema? ===

> "i ordered this database to be a reverse engiering of telegram database as a miror to prevent
> it ... it must have all the correct relations and models and migrations and analysis in the
> repo in advanced"

**"Reverse engineering of Telegram's database" means COVERAGE: for the types Telegram can send,
the mirror must model them.** Other lanes cover primary KEYS and RELATIONS. **You audit whether
the mirror actually covers Telegram's schema, and where it silently drops.**

=== WHAT TO AUDIT ===

1. **The gap: 36 catalogued tables vs 264 shipped.** `src/Schema/schema/mirror-catalog.json`
   gives a WRITER for 36 tables. Only those 36 can ever receive rows. Enumerate which of
   Telegram's important types have NO writer, and for each state **what Telegram data is
   therefore unrecoverable**. Use the live mirror in `/home/me/Documents/projects/teleframe-app`
   (**READ-ONLY** queries) to show what a real account actually produced: which tables got rows,
   which stayed empty, and whether the empties are justified (unreachable types) or silent loss.
   I measured earlier that `tf_messages_media` / `tf_message_entities` stayed 0 while
   `tf_messages` filled — determine whether that is correct (they may be genuinely absent from
   that page) or a lost write.

2. **The `sources` edges are the walker's only path, and only 17 of 36 tables declare one.**
   `MirrorNestedSourceWalker::walk()` iterates ONLY `nestedSourcesFor($ctor)` — it never infers
   an edge. So a table with no declared edge can never be reached from any RPC result. Enumerate
   every catalogued table whose TL type is reachable in practice but whose edge is MISSING, and
   what that costs. Cross-reference the RPC methods the ingest path actually calls
   (`messages.getHistory`, `messages.getDialogs`, `users.getFullUser`, …) against the declared
   edges.

3. **Silently dropped, never landing.** The decomposer emits a clue when a constructor is not in
   the catalog (`"constructor 'X' is not in catalog ctors — cannot place the fact"`) and when a
   key cannot be filled. **Those clues are the coverage gap list, if anyone ever reads them.**
   Find where they are persisted and whether anything reads them. If nothing does, that is the
   single highest-value finding you can report: the mirror's own coverage accounting is thrown
   away. Check `tf_backfill_cursors`, `IngestGateCommand`, and the mirror's clue consumers.

4. **Flag-driven facts: does the mirror capture Telegram's optional fields correctly?** Telegram
   constructors are flag-gated (`flags:# ... media_unread:flags.5?true`). A mirror that omits a
   flag column is lossy in a way that is invisible until you need that field. Spot-check the
   `message` constructor's full flag list in `api_full.tl` against `tf_messages`' columns and
   report omissions. Same for `user`, `chat`, `channel`.

5. **The generated schema artifacts: are they current with the TL scheme?**
   `src/Schema/schema/methods-mtproto.json` is generated. If it is stale relative to
   `api_full.tl`, the mirror is built from an outdated model of Telegram — which would be a
   correctness defect at the ROOT. Find the regeneration command (`AGENTS.md` documents it:
   `php artisan teleframe:schema-update`) and determine whether the committed artifacts match
   the current TL sources. **Do NOT run it** — just report drift if you can detect it by
   comparison (e.g. constructor counts, layer number).

=== HOW TO PROVE A FINDING (the whole job) ===

Per finding: quote the evidence at `file:line` or with a query result, state the SPECIFIC
Telegram data that is lost, and demonstrate it (a `/tmp` probe, or a read-only query showing the
table empty while its parent has rows). State the blast radius.

**3–5 PROVEN findings beat 15 suspicions.** A clean negative is a real result — do not pad.
**Finding #3 is my prime suspect — if the clues are thrown away, say so loudly and prove it.**

=== RULES ===
- **READ-ONLY on the DB. No writes. No `.env` content printed. No live Telegram. No live gate.**
  (Read `.env` for the connection only; never print the password.)
- Do not edit/commit/push. `/tmp` only.
- **Do NOT run `artisan teleframe:schema-update` or any regeneration** — read-only comparison only.
- Timeout syntax: `timeout -k 5 20 <cmd>` — duration right after the flags.
- Every claim marked MEASURED or INFERRED.

=== RETURN ===
1. Coverage: what Telegram data the mirror cannot currently store, ranked by importance.
2. Missing `sources` edges and their cost.
3. **Where decomposer clues are persisted, and whether anything reads them.**
4. Flag-column omissions.
5. Generated-artifact drift, if any.

Lead with the worst.

I'll start by orienting in the repo and reading the key files.

Let me read the core decomposer/walker files and check the live DB in parallel.

264 tables, **33 have rows**. Let me fan out four read-only lanes now while I continue on the DB myself.

4 lanes dispatched. Now my own lane: the live-DB coverage analysis.

`buildResultRoute()` IS wired (docblock stale). Now the key question — who writes `tf_messages` and `tf_message_search`?

Two important leads: `tf_messages`=6 vs `tf_message_search`=38. Let me find the history-page write path.

Let me build a `/tmp` probe that runs the REAL decomposer over synthetic payloads to measure coverage directly.

**Decisive.** A rich message produced 9 rows — and **zero** media, with **no clue emitted**. Let me nail this down.

**CONFIRMED — this is the lost write.** Let me prove the full blast radius.

Now the definitive test: **can each of the 36 catalogued tables EVER receive a row, by ANY path?**

Lane 3 confirms the prime suspect. Collecting the rest.

Lane 2 returned truncated. Re-dispatching it at full width with the diff script pre-written.

Confirmed verbatim: the gate checks **only** `fkClues` (line 141), and persists the watermark at line 96 **before** that check. Collecting remaining lanes.

Drift: clean negative. Polling the last two lanes.

Lane 5 converges with mine. Verifying its key claim myself.

Verified: **169 of 207 rows are channels stored in `tf_chats`** (14 columns, no username column at all), while `tf_channels` + 18 children sit at 0. Collecting the last lane.

Lane 4 delivered a second critical defect. Verifying it myself.

All five lanes collected. Report below.

---

# COVERAGE AUDIT — the mirror does **not** model Telegram's schema

Repo `/home/me/Documents/projects/teleframe`. Live mirror read at `127.0.0.1/teleframe` (**read-only**: `SELECT`/`SHOW` only). No repo file edited, nothing committed, nothing regenerated. Probes in `/tmp/mprobe`, `/tmp/flagdiff.py`, `/tmp/zz_audit`.

**Live baseline (MEASURED):** 264 shipped `tf_*` tables, **33 hold rows**. `tf_chats` 207 (of which **169 are channels**), `tf_users` 146, `tf_dialogs` 136, `tf_saved_dialogs` 100, **`tf_messages` 6**.

---

## 1. WORST — `messages.getHistory` stores **1 message per page**. 99% of history is discarded.

`src/Teleframe/Ingest/UpdateIngestor.php:740`, inside `writeEnvelope()`:

```php
foreach ($messages as $item) {
    ...
    $first ??= $this->writeMessage($item, $accountId, $ctor);   // ← line 740
}
```

`??=` short-circuits the **right-hand side**, not just the assignment — so after the first message, `writeMessage()` is never called again. MEASURED with a semantics probe (`/tmp/nullish.php`): over a 5-message list the call fires **1** time.

**The codebase already found this exact bug and fixed it 36 lines above**, and wrote down the diagnosis:

> `src/Teleframe/Ingest/UpdateIngestor.php:697-702` — *"`$first ??= $this->writeUpdate(...)` short-circuited the CALL as well as the assignment, so a container silently stored only its first member and dropped the rest — a `updateDeleteMessages` in second position was never seen, let alone acted on."*

The fix was applied to `writeUpdateContainer()` and **not** to `writeEnvelope()`, which has the identical shape.

**Telegram data lost:** every message after the first on every `messages.Messages` / `messages.MessagesSlice` / `messages.ChannelMessages` page. `getHistory` returns up to 100 per page. Blast radius: the entire message corpus — and because media rides the message, this single line also masks finding #2 (only the surviving first message would ever expose its media at all).

---

## 2. The whole **MessageMedia subtree is unreachable** — and it emits *no clue*

Your suspicion is **CONFIRMED: a lost write, not a justified empty.**

`tf_messages` declares `media => FK→MessageMedia` in `mirror-catalog.json`, but the resolver hands the decomposer the **shared** catalog node, and the decomposer skips shared nodes unconditionally and silently:

`src/Schema/Mirror/MirrorFactDecomposer.php:272-274`
```php
if ($child->parentTf !== $tfName) {
    continue; // shared catalog node (tf_message_medias, tf_chats, ...): own context, own key
}
```

MEASURED against the real catalog+resolver (`/tmp/mprobe/probe3.php`, `probe4.php`):

```
parent=tf_messages              SKIPS child tf_message_medias      ← parentTf='' 
parent=tf_message_medias        SKIPS child tf_photos              ← parentTf=''
parent=tf_message_medias        SKIPS child tf_documents           ← parentTf=''
```
(also skipped: `tf_bot_apps`/`tf_bot_infos`→photos+documents, `tf_themes`/`tf_wallpapers`→documents, `tf_saved_reaction_tags`→reactions, `tf_messages_service`→message_actions)

**The probe, on a real rich `message` carrying `messageMediaDocument` (with nested `document`, `attributes`, `thumbs`, `access_hash`, `file_reference`, `mime_type`, `size`, `dc_id`):**

```
rows written: tf_messages
tf_message_medias in rows? NO
any row for document/photo?  NO
clues mentioning media/document/photo: 0        ← ZERO CLUES
ALL clues: (none)
```

There is also a **name mismatch compounding it**: the catalog's derived child is `tf_message_medias` (a 2-column stub created by `2026_09_29_000100_create_tf_mirror_gap_tables.php:132`), while the *designed* table is **`tf_messages_media`** (`2026_09_14_200012_create_tf_message_medias_tables.php:25`) — full MessageMedia union, all scalar residue, FK-bearing. The resolver **cannot name `tf_messages_media` at all** (MEASURED).

**Telegram data lost, permanently, with zero telemetry:** every photo, video, voice note, file, sticker, contact card, poll, dice, location, venue, invoice, giveaway, todo-list, web-page preview and story in the entire mirror. Live: `tf_message_medias` = 0, `tf_messages_media` = 0, `tf_photos` = 0, `tf_documents` = 0, `tf_web_pages` = 0 — while `tf_messages` = 6.

---

## 3. PRIME SUSPECT — **CONFIRMED, LOUDLY.** The clues are thrown away.

Not "not persisted" — **discarded outright on the live daemon path**, and **explicitly excluded** from the one gate that exists.

- **The daemon path discards them.** `src/Laravel/MirrorIngesterFactory.php:112` calls `$ingester->ingest(...)` and **does not assign the return value** — the whole `clues`/`fkClues`/`unmappedClues`/`valueClues` array is dropped. `ingestNestedSources()` is declared `: void` at `:347` and `$writer->write(...)` at `:359` is likewise discarded, so nested-source clues are dropped too. This is the callable the Redis bus consumes — **every update the daemon ever sees**.
- **Nothing persists them, anywhere.** MEASURED on the live DB: columns matching `%clue%`/`%ledger%`/`%telemetr%`/`%diagnos%`/`%anomal%` = **0**; tables matching = **0**; 434 text columns scanned for all 8 decomposer clue substrings = **0 hits**. `tf_backfill_cursors` holds 2 rows whose only `reason` is a peer-resolution failure (`fetch_failed: PEER_ID_INVALID`) — no clue ever lands there.
- **The gate excludes them and advances past the data anyway.** `src/Laravel/Console/IngestGateCommand.php:141` returns `FAILURE` **only** if `fkClues !== []`. The decomposer's `clues` bucket — your `"constructor 'X' is not in catalog ctors"` / `"keying column missing"` — is printed at `:118-120` and **never affects the exit code**. The gate then prints **"Integrity OK — full schema is correct for this chunk"** and returns `SUCCESS`.
- **Worse: the watermark is persisted at `:96`, *before* the clue check at `:141`.** So even a *failing* run advances the pts watermark over data it just failed to place. With monotonic watermarks and cursors, that data does not merely go unreported — **it falls outside the resync window and the crawl never revisits it.**
- `MirrorChunkDecomposer.php:18-19` documents the intent as *"correctness gate: zero FK clues across the chunk means the schema holds"* — the doc claims a coverage contract the gate does not implement.

**Blast radius:** every coverage gap in this report — #2, #4, #5 — is invisible **and unrecoverable**, by construction. The mirror has no coverage accounting of any kind.

---

## 4. **169 of 207 channels are stored in the wrong table.** `tf_channels` has never received a row.

`tf_chats` claims **all five** chat ctors — `chatEmpty, chat, chatForbidden, channel, channelForbidden` — and the catalog has **no `tf_channels` entry**, while 19 fully-designed `tf_channels*` tables ship.

MEASURED on the live DB:
```
tf_chats by constructor:  channel 168 | chatForbidden 37 | chat 1 | channelForbidden 1
tf_chats columns (14):   account_id,id,constructor,title,participants_count,date,
                         version,creator,left,deactivated,call_active,call_not_empty,noforwards
tf_channels rows:        0          (all 18 tf_channels_* children: 0)
tf_chats_username:       table does not exist
```

So **82% of the account's chat/channel surface is in a 14-column table.** MEASURED lost for all 169 channels: `username` (no column, no child table at all), `broadcast`, `megagroup`/`gigagroup`, `verified`, `scam`, `fake`, `restricted`, `level` (Stars subscription tier), `subscription_until_date`, `admin_rights`, `banned_rights`, `stories_max_id`, `usernames`. A broadcast channel cannot be distinguished from a megagroup; a paid Stars subscriber cannot be distinguished from a free one.

One-line data fix: add `tf_channels` to `mirror-catalog.json` with `ctors: [channel, channelForbidden]`.

---

## 5. Coverage reachability — **17 of 37 catalogued tables have no writer path at all**

MEASURED by enumerating all three routes (declared `sources` edge / top-level ctor routing via `unwrapUpdate` / resolved-child descent), `/tmp/mprobe/probe5.php`:

**Structurally unreachable — a row can never be produced by any code path:**
`tf_message_medias` (19 ctors) · `tf_photos` · `tf_documents` · `tf_web_pages` · `tf_message_entities` (25) · `tf_message_actions` (67) · `tf_reactions` · `tf_forum_topics` · `tf_folders` · `tf_sticker_sets` · `tf_todo_lists` · `tf_todo_items` · `tf_saved_reaction_tags` · `tf_admin_log_events` · `tf_bot_apps` · `tf_bot_inline_results` · `tf_attach_menu_bots`

**Reachable (20):** `tf_users` `tf_chats` `tf_dialogs` `tf_saved_dialogs` `tf_bot_infos` `tf_business_chat_links` `tf_channel_participants` `tf_dialog_filters` `tf_encrypted_chats` `tf_phone_calls` `tf_quick_replies` `tf_saved_star_gifts` `tf_stars_subscriptions` `tf_stars_transactions` `tf_story_items` `tf_themes` `tf_wallpapers` — all via `sources` edges — plus `tf_messages`/`tf_messages_service`/`tf_group_calls` via top-level ctor routing.

**Missing `sources` edges**, ranked by data value (all NESTED-ONLY, all `nestedSourcesFor()` = 0):

| # | table | missing edge | lost |
|---|---|---|---|
| 1 | `tf_message_medias` | `{"ctor":"message","field":"media"}` | **all media bodies** (root cause of #2) |
| 2 | `tf_photos` / `tf_documents` | same edge, 2 hops | every photo/file body |
| 3 | `tf_web_pages` | same edge | link previews |
| 4 | `tf_reactions` | `{"ctor":"message","field":"reactions"}` | emoji/sticker reactions |
| 5 | `tf_forum_topics` | `{"ctor":"messages.messages","field":"topics"}` | forum topics |
| 6 | `tf_folders` | `{"ctor":"messages.dialogs","field":"dialogs"}` + folder-id resolution | the folder tree |
| 7 | `tf_sticker_sets` | `{"ctor":"channelFull","field":"stickerset"}` | sticker packs |
| 8 | `tf_admin_log_events` | `{"ctor":"channels.adminLogResults","field":"events"}` | admin audit log |

**Clean negatives (no padding):** `tf_message_entities` and `tf_message_actions` are **naming splits, not data loss** — data correctly lands in `tf_messages_entities` and `tf_messages_service_action`. The gap-tables migration creates both names, so the catalog one sits empty forever; a trap, not a bug.

**Also measured:** `messages.getHistory`, `messages.search`, `updates.getState`, `updates.getDifference` are **absent from `MirrorResultPolicy::DEFAULT_METHODS`** (`src/Teleframe/Ingest/MirrorResultPolicy.php:80-90`, 8 methods) — so no `sources` edge can ever make the mirror route store them. They reach storage only via `UpdateIngestor`, which is where finding #1 lives.

---

## 6. Generated-artifact drift — **CLEAN NEGATIVE. No drift.**

Every suspicion killed by measurement:
- `api_full.tl` = **LAYER 227**, 1619 ctors, 790 methods. `methods-mtproto.json` = layer 229 catalog track; `Generated/schema-manifest.json` = layer 227 wire track. Arithmetic closes exactly: 790 + 9 = **799 = manifest `counts.methods`**.
- Constructor name sets **match exactly**; 0 ctors in TL missing from JSON, 0 methods in TL missing from JSON.
- CRC/ID comparison across all 790 shared methods: **1** true mismatch (`messages.searchGlobal`), and it is the deliberate 227↔229 catalog/wire split AGENTS.md documents.
- All **36** catalog entries, **184** `ctors[]` references resolve against both `api_full.tl` and `Generated/Data/Types/`: **0 disagreements**.
- The layer-227 mirror already carries Star/Gift/Paid/Story/Todo/Auction/Subscription (236 keyword-matching ctors).

**Blast radius: zero.** One caveat (not drift): catalog `tl:`/`ctors[]` are **names with no CRCs**, so a silent *signature* change on a same-named constructor is undetectable — only add/remove/rename is.

---

## 7. Flag columns — **coverage is complete; one fabricated boolean**

MEASURED diff of `api_full.tl` vs catalog + live DB:

| ctor | params | flag-gated | omitted vs catalog | omitted vs live DB |
|---|---|---|---|---|
| `message` | 51 | 45 | 0 | 0 |
| `user` | 52 | 49 | 0 | 0 |
| `chat` | 16 | 9 | 0 | 0 |
| `channel` | 51 | 45 | 36\* | 0 |

\* artifact of the stale catalog (finding #4) — the live `tf_channels*` family has all 36.

Flags **are** being read correctly: `tf_users.bot=23`, `tf_chats.left=41`, `noforwards=15`. The 6 `tf_messages` rows are all `out=0, peer_type=3` — six plain inbound channel messages, so all-zero is *correct* for that sample, not a failure.

**One fabricated boolean: `tf_chats.deactivated`.** `chat.deactivated:flags.5?true` exists (`api_full.tl:102`) but `channel` has **no** `deactivated` flag, and `tf_chats` stores both — so it is structurally `0` for all 169 channel rows. No other fabricated bools.

---

## 8. Minor — a 60-line docblock states a **false** root cause

`src/Laravel/Console/BackfillCommand.php:~1290` asserts: *"the decoded result object carries the BARE type `'dialogs'` — the `messages.` prefix is a TL scheme NAMESPACE, and it is not part of what the codec hands back."*

**MEASURED false.** `TLDecoder.php:51` sets `_` from `TLRegistry::nameOf($id)`, and:

```
id('messages.dialogs') = 0x15ba6c40  →  nameOf(id) = 'messages.dialogs'
id('dialogs')          →  THROWS: TLRegistry: unknown constructor 'dialogs'
```

The codec hands back the **qualified** name; the bare spelling is not a registered constructor at all. `DIALOGS_CTOR_BY_WIRE_TYPE` (`:154-159`) lists both spellings so the code still works — the bug is the *narrative*, which now explains away a real defect in a 60-line comment where a reader will look for the cause of missing facts.

---

## Ranked: what Telegram data the mirror cannot store

1. **All but the first message of every history page** — the corpus itself (`UpdateIngestor.php:740`)
2. **All media** — photos, videos, files, voice notes, stickers, polls, contacts, locations, invoices, web previews, todos (`MirrorFactDecomposer.php:273`)
3. **All channel metadata for 169/207 peers** — username, broadcast, megagroup, verified, scam, level, subscription (`mirror-catalog.json`, missing `tf_channels`)
4. **All reactions, forum topics, folders, sticker sets, admin logs, bot apps/inline results** — no `sources` edge
5. **Every coverage gap above is invisible and unrecoverable** — no clue persistence, gate excludes them, watermark advances anyway (`MirrorIngesterFactory.php:112`/`:359`, `IngestGateCommand.php:96`+`:141`)

Four findings are independently sufficient to answer the operator's order: the mirror does **not** currently model Telegram's schema, and the two defects that lose the most data (`#1`, `#2`) are both **silent** — the mirror's own coverage accounting, which exists and is carefully threaded through four layers, is discarded at the last step and would never have reported them.
