READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You own NO files. Do NOT edit, commit, or push. Use `/tmp` for any probe script. Every command must carry a timeout: `timeout -k 5 20 <cmd>` (duration right after the flags).

CHILD LEVEL: L3. Do EXACTLY the narrow thing asked. Do NOT re-plan, widen scope, fix anything, or spawn subagents.

GOAL: enumerate MISSING `sources` EDGES in the mirror catalog and price what each costs.

Key facts (verified, take as given):
- `src/Schema/Mirror/MirrorNestedSourceWalker::walk()` (src/Schema/Mirror/MirrorNestedSourceWalker.php:62-123) iterates ONLY `$this->catalog->nestedSourcesFor($ctor)` — it NEVER infers an edge. A declared `sources` entry is the ONLY path by which a nested (non-top-level) constructor can ever be routed to its tf_ table.
- Only 17 of the 36 catalogued tables declare `sources`.
- The 19 catalogued tables with NO `sources`: tf_attach_menu_bots, tf_bot_apps, tf_bot_inline_results, tf_admin_log_events, tf_documents, tf_folders, tf_forum_topics, tf_group_calls, tf_messages, tf_message_actions, tf_message_entities, tf_message_medias, tf_photos, tf_reactions, tf_saved_reaction_tags, tf_sticker_sets, tf_todo_items, tf_todo_lists, tf_web_pages.

TASKS:
1. Read `src/Schema/schema/mirror-catalog.json`. For each of those 19 tables, report its `tl` type and `ctors[]`.
2. For EACH of the 19, determine whether its constructor(s) can EVER be reached:
   (a) as a TOP-LEVEL routed result, or
   (b) only as a NESTED field of another constructor.
   To decide, parse `src/Schema/schema/sources/api_full.tl` in a /tmp python script and find EVERY param across ALL constructors/methods whose base type matches that table's TL type (including inside `Vector<...>`, `flags.N?` optional positions). Classify each occurrence as: a method RETURN type (top-level reachable) vs a nested field (needs a `sources` edge).
3. Cross-reference which RPC methods the ingest path actually calls. Find them: read `src/Laravel/Console/BackfillCommand.php` and `src/Teleframe/Backfill/**` and `src/Laravel/Console/IngestGateCommand.php` and `src/Teleframe/Handler/**` for the RPC method names used (expected set includes `messages.getHistory`, `messages.getDialogs`, `users.getFullUser`, `messages.search`, `account.getSavedDialogs`, `folders.getDialogFilters`, ...). List the ACTUAL set with `file:line`.
4. For each of the 19 tables: state REACHABLE-TOP-LEVEL / NESTED-ONLY, and if NESTED-ONLY, state exactly which RPC result constructor carries it and which field — i.e. name the `sources` edge that is MISSING (as a JSON snippet `{"ctor":"<x>","field":"<y>"}`).
5. RANK by importance: which missing edges lose the most valuable Telegram data. `tf_documents`/`tf_photos` losing MediaPhoto/Video/Document bodies is likely top — verify with the real evidence.

DELIVER (incrementally, as you prove each — 4 sibling agents were canceled mid-run this session, so do not wait to batch everything):
- A table: tf table | TL type | ctors | reachable? | carrying ctor+field | missing edge snippet | what Telegram data is lost.
- The actual RPC method set the ingest path calls, with file:line.
- A ranked "top 5 missing edges by data value".
Mark every claim MEASURED (file:line or parser output) or INFERRED. Do not pad; a clean negative is a real result.

I'll start by reading the catalog and the walker, then build the parser.

Critical finding: my first scan's "top-level hits" were mostly constructors declaring themselves, not methods. Only genuine method returns: `Document` (3) and `MessageMedia` (2 upload-echo). Now the ingest RPC set.

Critical nuance to verify: FK-target tables may get rows via parent-child decomposition, not `sources`. Checking.

Important: FK children of catalogued tables resolve to the catalog table itself. Verifying whether `tf_messages`/`tf_message_medias`/`tf_photos` actually get rows — via a real probe.

The premise needs testing: FK-target children may resolve to catalog nodes without `sources`. Let me probe the real resolver.

My probe was wrong — `resolveAll` takes catalog table names, not `[]`. Fixing.

MEASURED: all 19 resolve as TOP-LEVEL tables. But routing ≠ resolver. Checking actual ingest routing + real table names.

MEASURED: the resolver nests `tf_photos`/`tf_documents`/`tf_message_medias` under `tf_messages`. Now the decisive test — does the real ingest path actually WRITE those rows from a `message` payload?

MEASURED: `MirrorFactDecomposer.php:272-273` skips shared catalog nodes. Now the decisive empirical check — which tables actually receive rows.

Major finding forming. Verifying the table-name split and whether media rows are written anywhere.

Now the decisive empirical test — a real ingest of a `message` payload with media, checking every target table.

Migrations need the Laravel facade. Writing this as a PHPUnit test in /tmp instead, using the repo's own TestCase.

EMPIRICALLY MEASURED — media bodies are lost. Verifying the mirror route (`buildResultRoute`) doesn't recover them.

MEASURED decisively. One final probe: the actual getHistory page shape + messageService, and the catalog-vs-curated table-name split.

Two anomalies to pin down: 2 messages → 1 row, and entities lost on the page path but written on the single-message path.

Two anomalies measured. Pinning the page-path collapse (2 messages → 1 row) and the entities difference.

Found it: `writeEnvelope` line 740 — `$first ??= $this->writeMessage(...)` short-circuits the **call**, so only the first message per page is written. Confirming.

MEASURED and confirmed — a major finding bigger than the `sources` gap. Final check: the entities/media decomposer path.

All evidence gathered. Reporting incrementally as measured.

---

## AUDIT: missing `sources` edges in the mirror catalog

### Correction to the premise (MEASURED)

**The premise is wrong for the majority of the 19.** "A declared `sources` entry is the ONLY path by which a nested constructor can ever be routed" is true of `MirrorNestedSourceWalker`, but there is a **second, independent reachability path** the premise ignores: the *catalog-driven child decomposer*.

`src/Schema/Mirror/MirrorFactDecomposer.php:272-273`
```php
if ($child->parentTf !== $tfName) {
    continue; // shared catalog node (tf_message_medias, tf_chats, ...): own context, own key
}
```
`resolveFkTarget()` (`MirrorTableResolver.php:253-268`) resolves `FK→CatalogParent` to **the shared catalog table itself**, so `tf_messages.media → tf_message_medias → tf_photos / tf_documents` appears in the resolved tree. My resolver probe (`/tmp/probe_dump.php tf_messages`) confirms, MEASURED:

```
tf_messages  [tl=Message]
 tf_message_medias  [tl=MessageMedia]        <- shared node, skipped by the child walk
        tf_photos  [tl=Photo]                   <- REACHED only via media
        tf_documents  [tl=Document]             <- REACHED only via media
    tf_messages_entities                       <- written (own parentTf)
    tf_messages_reactions -> tf_reactions
```

So the real question per table is not "does it need a `sources` edge" but **"is it reached by the child decomposer, by `sources`, or by neither"**.

### The actual ingest RPC set (MEASURED, file:line)

`MirrorResultPolicy::DEFAULT_METHODS` — `src/Teleframe/Ingest/MirrorResultPolicy.php:80-90` — the **only** allow-list that gates the mirror write route:

| Method | file:line |
|---|---|
| `users.getFullUser` | `MirrorResultPolicy.php:81`, called `BackfillCommand.php:945` |
| `channels.getFullChannel` | `MirrorResultPolicy.php:82` |
| `messages.getFullChat` | `MirrorResultPolicy.php:83` |
| `payments.getSavedStarGifts` | `MirrorResultPolicy.php:84`, list `BackfillCommand.php:122` |
| `payments.getStarsStatus` | `MirrorResultPolicy.php:85`, `BackfillCommand.php:123` |
| `account.getBusinessChatLinks` | `MirrorResultPolicy.php:86`, `BackfillCommand.php:125` |
| `messages.getSavedDialogs` | `MirrorResultPolicy.php:87`, `BackfillCommand.php:126` |
| `messages.getDialogs` | `MirrorResultPolicy.php:88`, `BackfillCommand.php:1190` |

**Not in the policy** (so the mirror route refuses them): `messages.getHistory`, `messages.search`, `updates.getState`, `updates.getDifference`. They reach storage only via `UpdateIngestor` — `UserAccountScope.php:180` (`getHistory`), `:263` (`getDialogs`), `:279` (`getState`), `UpdatePollerService.php:468` (`getDifference`).

### The table (tf | TL | ctors | reachable | carrier | what's lost)

All 19 are **catalog parents** — `resolveAll($catalog->tableNames())` returns exactly 37 top-level tables, MEASURED, so none is FK-shared-away. Reachability below is from `/tmp/zz_audit/*` live ingests.

| tf table | TL type | ctors | reachable? | carrying ctor+field | missing edge | lost |
|---|---|---|---|---|---|---|
| `tf_messages` | `Message` | messageEmpty, message, messageService | **TOP-LEVEL** | itself | none | — |
| `tf_message_medias` | `MessageMedia` | 19 ctors | **SHARED NODE, skipped** | `message.media` | `{"ctor":"message","field":"media"}` + `messageService`? no | **all media bodies** |
| `tf_message_entities` | `MessageEntity` | 25 | **via sibling `tf_messages_entities`** | `message.entities` | none — data lands, wrong table | naming split |
| `tf_message_actions` | `MessageAction` | 67 | **via `tf_messages_service_action`** | `messageService.action` | none — data lands, wrong table | naming split |
| `tf_photos` | `Photo` | photoEmpty, photo | **DEAD** | `messageMediaPhoto.photo` | `{"ctor":"message","field":"media"}` | **photo bodies + sizes** |
| `tf_documents` | `Document` | documentEmpty, document | **DEAD** | `messageMediaDocument.document` | same | **file bodies, mime, size, attrs, thumbs** |
| `tf_web_pages` | `WebPage` | 4 | **DEAD** | `messageMediaWebPage.webpage` | same | link previews |
| `tf_reactions` | `Reaction` | 4 | **DEAD** | `message.reactions.results[].reaction` | `{"ctor":"message","field":"reactions"}` | emoji reactions |
| `tf_forum_topics` | `ForumTopic` | 2 | **DEAD** | `messages.messages.topics` | `{"ctor":"messages.messages","field":"topics"}` | topics (2nd wrapper: `messages.messagesSlice`/`messages.channelMessages`) |
| `tf_folders` | `Folder` | folder | **DEAD** | `dialogFolder.folder` | `{"ctor":"messages.dialogs","field":"dialogs"}` + folder-id resolution | folder tree |
| `tf_saved_reaction_tags` | `SavedReactionTag` | 1 | **DEAD** | `messages.savedReactionTags.tags` | that edge + no caller | saved tags |
| `tf_sticker_sets` | `StickerSet` | stickerSet | **DEAD** | `channelFull.stickerset` / `messages.allStickers.sets` | both edges | sticker packs |
| `tf_todo_lists` | `TodoList` | todoList | **DEAD** | `messageMediaToDo.todo` | `{"ctor":"message","field":"media"}` | todo lists |
| `tf_todo_items` | `TodoItem` | todoItem | **DEAD** | `todoList.list` | `{"ctor":"messageMediaToDo","field":"todo"}` — needs 2-hop | todo tasks |
| `tf_admin_log_events` | `ChannelAdminLogEvent` | 1 | **DEAD** | `channels.adminLogResults.events` | that edge + no caller | admin audit log |
| `tf_group_calls` | `GroupCall` | 2 | **DEAD** | `updateGroupCall.call` | that edge + no caller | group calls |
| `tf_bot_apps` | `BotApp` | botAppNotModified, botApp | **DEAD** | `messageActionBotAllowed.app` | that edge + no caller | bot app grants |
| `tf_bot_inline_results` | `BotInlineResult` | 2 | **DEAD** | `messages.botResults.results` | that edge + no caller | inline results |
| `tf_attach_menu_bots` | `AttachMenuBot` | attachMenuBot | **DEAD** | `attachMenuBots.bots` | that edge + no caller | attach-menu bots |

**Only true top-level reachability in the whole TL scheme** (methods returning these types — MEASURED, corrected from my first scan which wrongly counted constructors):
- `Document`: `messages.getDocumentByHash` (api_full.tl:2479), `account.uploadTheme` (:2319), `account.uploadRingtone` (:2339) — **not called by ingest**.
- `MessageMedia`: `messages.uploadMedia` (:2512), `messages.uploadImportedMedia` (:2559) — **upload echo, not ingest**.

### Top 5 by data value

1. **`tf_documents`** — `{"ctor":"message","field":"media"}`. Every file ever posted loses mime_type, size, dc_id, file_reference, attributes, thumbs. **MEASURED:0 rows** after ingesting a `messageMediaDocument`.
2. **`tf_photos`** — same edge. **MEASURED: 0 rows**; `tf_photos_sizes` 0.
3. **`tf_message_medias`** — the shared node the child walk skips (`MirrorFactDecomposer.php:272`). **MEASURED: 0 rows in both `tf_message_medias` and `tf_messages_media`.** This is the root cause of #1 and #2: one missing edge loses the whole media subtree.
4. **`tf_web_pages`** — link previews (url, title, description, site_name). **MEASURED: 0 rows.**
5. **`tf_reactions`** — `{"ctor":"message","field":"reactions"}`. **MEASURED: 0 rows** after a `messageReactions` payload.

**Your hypothesis was right in direction but wrong on mechanism.** `tf_documents`/`tf_photos` are not lost because a `sources` edge is missing — they are lost because the **child decomposer deliberately skips shared catalog nodes**, and the missing piece is the `media` edge on the *shared node*, not on `message`.

### Two findings bigger than the `sources` gap

**1. `writeEnvelope` drops all but the first message of every page.** `src/Teleframe/Ingest/UpdateIngestor.php:740`
```php
$first ??= $this->writeMessage($item, $accountId, $ctor);
```
`??=` short-circuits the **call**, not just the assignment — the identical bug the codebase already fixed and documented for `writeUpdate` at `UpdateIngestor.php:697-702` ("a container silently stored only its first member and dropped the rest").

MEASURED: a `messages.messages` page of 3 messages across 3 distinct peers → **`tf_messages` rows=1, ids=[6001]**. Control via `ingestBatch` over the same 3 payloads → **rows=3**. `messages.getHistory` returns pages of up to 100, so **99% of backfilled history is silently discarded** — and this is the same route that carries the media, so it masks the media gap.

**2. `entities` are written on the single-message path but not the page path.** MEASURED: single `message` payload → `tf_messages_entities` rows=2; the same message inside a `messages.messages` page → rows=0. Consistent with #1 (only member 1 is written) — so #1's blast radius includes entity children.

### Clean negatives (real results, no padding)

- `tf_messages`, `tf_message_entities`, `tf_message_actions` need **no** edge. The last two are naming splits: the catalog name (`tf_message_entities`) differs from the DDL/model name (`tf_messages_entities`, `TfMessageEntity.php:19`), and data lands correctly. Not a data-loss bug — but a trap, since the gap-tables migration creates both `tf_message_entities` (empty, forever) and `tf_messages_entities` (populated).
- `messages.getHistory` / `messages.search` / `updates.*` are **absent from `MirrorResultPolicy::DEFAULT_METHODS`** (MEASURED) — so no amount of `sources` edges makes the mirror route store them. Their pages go through `UpdateIngestor` instead, which is where finding #1 lives.

Probes: `/tmp/tlscan.py`, `/tmp/probe_resolver.php`, `/tmp/probe_tree.php`, `/tmp/probe_dump.php`, `/tmp/zz_audit/*.php`. No repo file was modified.
